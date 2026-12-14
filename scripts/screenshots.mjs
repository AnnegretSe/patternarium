// Takes the screenshots for the READMEs and the user guide (release 4.1, ticket 01).
//
//   npm run screenshots            all motifs, English and German
//   npm run screenshots -- --keep  leave the demo app running afterwards (http://127.0.0.1:8124)
//
// Builds a demo collection in storage/demo (own SQLite file and storage folder, never the
// real collection), starts the app on it, photographs the pages with Playwright's
// Chromium and writes PNGs to docs/screenshots/<language>/. Needs `npx playwright install
// chromium` once; pngquant (optional) makes the files smaller.

import { spawn, spawnSync } from 'node:child_process';
import { existsSync, mkdirSync, readFileSync, rmSync, statSync, writeFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium, expect } from '@playwright/test';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const demo = join(root, 'storage', 'demo');
const output = join(root, 'docs', 'screenshots');
const port = 8124;
const base = `http://127.0.0.1:${port}`;
const keep = process.argv.includes('--keep');
const viewport = { width: 1280, height: 800 };

const env = {
    ...process.env,
    LARAVEL_STORAGE_PATH: demo,
    DB_CONNECTION: 'sqlite',
    DB_DATABASE: join(demo, 'database.sqlite'),
    QUEUE_CONNECTION: 'sync',
    APP_URL: base,
    APP_DEBUG: 'false',
    PHP_INI_SCAN_DIR: `:${join(root, 'docker', 'php')}`,
    PHP_CLI_SERVER_WORKERS: '4',
};

function run(command, args) {
    const result = spawnSync(command, args, { cwd: root, env, stdio: 'inherit' });
    if (result.status !== 0) {
        throw new Error(`${command} ${args.join(' ')} failed`);
    }
}

function prepareDemo() {
    if (existsSync(join(root, 'bootstrap', 'cache', 'config.php'))) {
        throw new Error('The config is cached (php artisan config:clear first): the demo settings would not apply.');
    }
    rmSync(demo, { recursive: true, force: true });
    for (const dir of ['app', 'framework/cache/data', 'framework/sessions', 'framework/views', 'logs']) {
        mkdirSync(join(demo, dir), { recursive: true });
    }
    writeFileSync(join(demo, 'database.sqlite'), '');
    console.log('Building the demo collection …');
    run('php', ['artisan', 'migrate', '--force', '--quiet']);
    run('php', ['artisan', 'db:seed', '--class=DemoSeeder', '--force']);
}

async function startServer() {
    // Laravel's router script expects to run inside public/, like `php artisan serve` does
    // (which cannot be used here: it drops environment variables such as DB_DATABASE).
    const router = join(root, 'vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php');
    // EGPCS: Laravel reads LARAVEL_STORAGE_PATH from $_ENV/$_SERVER, which the built-in
    // server does not fill with the environment otherwise.
    const server = spawn('php', ['-d', 'variables_order=EGPCS', '-S', `127.0.0.1:${port}`, router], {
        cwd: join(root, 'public'),
        env,
        stdio: 'ignore',
    });
    for (let i = 0; i < 50; i++) {
        try {
            const response = await fetch(`${base}/up`);
            if (response.ok) {
                await assertDemoStorage(server);
                return server;
            }
        } catch {
            // not up yet
        }
        await new Promise((r) => setTimeout(r, 200));
    }
    server.kill();
    throw new Error(`The demo app did not start on port ${port} (in use?).`);
}

/**
 * Makes sure the running app reads files from the demo folder and not from the real
 * collection: a tile image it serves must be the very file in storage/demo.
 */
async function assertDemoStorage(server) {
    const id = Object.values(patterns())[0];
    const served = Buffer.from(await (await fetch(`${base}/patterns/${id}/thumbnail`)).arrayBuffer());
    const expected = readFileSync(join(demo, 'app', 'patterns', String(id), 'thumbnail.jpg'));
    if (!served.equals(expected)) {
        server.kill();
        throw new Error('The demo app does not use storage/demo: stopped before taking any screenshot.');
    }
}

const patterns = () => JSON.parse(readFileSync(join(demo, 'demo-patterns.json'), 'utf8'));

/** Preferences are plain cookies (App\Support\Preferences); the library is chosen per motif. */
function cookies(language, { style = 'steampunk', mode = 'light', library = 'all', view = 'grid' } = {}) {
    const values = { locale: language, style, theme: mode, library, library_view: view, tile_size: 'medium' };
    return Object.entries(values).map(([name, value]) => ({ name, value, url: base }));
}

/** Waits until every image on the page has loaded, so no tile is caught half-drawn. */
async function settle(page) {
    await page.waitForLoadState('networkidle');
    await page.evaluate(async () => {
        await document.fonts.ready;
        await Promise.all([...document.images].map((img) => (img.complete ? null : new Promise((r) => { img.onload = img.onerror = r; }))));
    });
}

function compress(file) {
    const result = spawnSync('pngquant', ['--quality=75-95', '--skip-if-larger', '--strip', '--force', '--ext', '.png', file]);
    if (result.error && result.error.code === 'ENOENT' && !compress.warned) {
        console.warn('pngquant not found: screenshots stay uncompressed.');
        compress.warned = true;
    }
}

async function shoot(browser, language, name, options, action) {
    const context = await browser.newContext({ viewport, locale: language, colorScheme: options.mode ?? 'light', reducedMotion: 'reduce' });
    await context.addCookies(cookies(language, options));
    const page = await context.newPage();
    await action(page);
    await settle(page);
    const file = join(output, language, `${name}.png`);
    await page.screenshot({ path: file, animations: 'disabled', caret: 'hide' });
    compress(file);
    console.log(`  ${language}/${name}.png (${Math.round(statSync(file).size / 1024)} KB)`);
    await context.close();
}

async function motifs(browser, language) {
    const ids = patterns();
    const open = (path) => async (page) => { await page.goto(`${base}${path}`); };

    // In the READMEs: library, detail page, import preview, theme gallery.
    await shoot(browser, language, 'library-grid', { library: 'sewing' }, open('/'));
    await shoot(browser, language, 'pattern-detail', { library: 'crochet' }, open(`/patterns/${ids['Igel Stachelbert']}`));
    await shoot(browser, language, 'import-preview', { library: 'knitting' }, async (page) => {
        await page.goto(`${base}/import`);
        await page.locator('input[name="craft"][value="knitting"]').check();
        await page.locator('input[type="file"][webkitdirectory]').setInputFiles(join(demo, 'demo-import', 'Strickmuster'));
        await page.locator('[data-import-totals]').waitFor({ timeout: 60000 });
        // Shows the bulk manufacturer: tick the whole folder and set one for all patterns in it.
        await page.locator('input[wire\\:model\\.live="selected"]').first().check();
        const set = page.locator('form[wire\\:submit="applyManufacturer"] button[type="submit"]');
        await expect(set).toBeEnabled();
        await page.locator('#bulk-manufacturer').fill('Maschenmond');
        await set.click();
        await expect(page.locator('input[id^="manufacturer-"]').first()).toHaveValue('Maschenmond');
    });
    const gallery = { steampunk: 'sewing', atelier: 'knitting', garnkorb: 'crochet' };
    for (const [style, library] of Object.entries(gallery)) {
        for (const mode of ['light', 'dark']) {
            await shoot(browser, language, `theme-${style}-${mode}`, { style, mode, library }, open('/'));
        }
    }

    // For the user guide (ticket 02).
    await shoot(browser, language, 'library-list', { view: 'list' }, open('/'));
    await shoot(browser, language, 'pattern-edit', { library: 'plotting' }, open(`/patterns/${ids['Laubbläser-Set']}/edit`));
    await shoot(browser, language, 'inbox', {}, open('/inbox'));
    await shoot(browser, language, 'hints', {}, open('/todo'));
    await shoot(browser, language, 'settings', {}, open('/settings'));
}

let server;
for (const signal of ['SIGINT', 'SIGTERM']) {
    process.on(signal, () => {
        server?.kill();
        process.exit(130);
    });
}
try {
    prepareDemo();
    server = await startServer();
    const browser = await chromium.launch();
    for (const language of ['en', 'de']) {
        mkdirSync(join(output, language), { recursive: true });
        console.log(`Screenshots (${language}):`);
        await motifs(browser, language);
    }
    await browser.close();
    if (keep) {
        console.log(`The demo app keeps running on ${base} (Ctrl+C to stop).`);
        await new Promise(() => {});
    }
} finally {
    if (server && !keep) {
        server.kill();
    }
}
