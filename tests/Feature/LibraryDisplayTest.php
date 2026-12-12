<?php

use App\Enums\Craft;
use App\Livewire\Library;
use App\Livewire\Settings;
use App\Models\Category;
use App\Models\Manufacturer;
use App\Models\Pattern;
use App\Models\Tag;
use Illuminate\Support\Facades\Cookie;
use Livewire\Livewire;

describe('view and tile size', function () {
    it('starts with medium tiles and remembers the choice in cookies', function () {
        Pattern::factory()->create();

        Livewire::test(Library::class)
            ->assertSet('view', 'grid')
            ->assertSeeHtml('data-tile-size="medium"')
            ->set('tileSize', 'large')
            ->assertSeeHtml('data-tile-size="large"')
            ->set('view', 'list')
            ->assertSeeHtml('data-pattern-list');

        expect(Cookie::queued('tile_size')?->getValue())->toBe('large')
            ->and(Cookie::queued('library_view')?->getValue())->toBe('list');
    });

    it('reads the cookies and ignores invalid values', function () {
        Pattern::factory()->create(['title' => 'Bluse Lotte']);

        $this->withUnencryptedCookie('library_view', 'list')->withUnencryptedCookie('tile_size', 'small')
            ->get(route('library'))->assertSeeHtml('data-pattern-list')->assertSee('Bluse Lotte');
        $this->withUnencryptedCookie('library_view', 'cards')->withUnencryptedCookie('tile_size', 'huge')
            ->get(route('library'))->assertSeeHtml('data-tile-size="medium"');
    });

    it('lists patterns compactly with link, manufacturer and hint pin', function () {
        $pattern = Pattern::factory()->create(['title' => 'Bluse Lotte', 'manufacturer_id' => Manufacturer::create(['name' => 'nadelwerk'])->id]);
        $pattern->hints()->create(['rule' => 'no_category']);

        Livewire::test(Library::class)->set('view', 'list')
            ->assertSeeHtml('href="'.route('patterns.show', $pattern).'" data-nav-item')
            ->assertSee('nadelwerk')
            ->assertSee(__('hints.tile'));
    });

    it('explains the keyboard', function () {
        Pattern::factory()->create();

        Livewire::test(Library::class)->assertSee(__('library.keyboard_help'))->assertSeeHtml('x-data="patternGrid"');
    });
});

describe('empty states', function () {
    it('shows a spool for an empty library and a pincushion when nothing matches', function () {
        Livewire::test(Library::class)->assertSeeHtml('data-empty-state="spool"');

        Pattern::factory()->create(['title' => 'Bluse']);
        Livewire::test(Library::class)->set('q', 'Hose')->assertSeeHtml('data-empty-state="pincushion"');
    });

    it('illustrates the empty inbox and an empty "Nacharbeiten"', function () {
        $this->get(route('inbox'))->assertSee('data-empty-state="spool"', false);
        $this->get(route('hints'))->assertSee('data-empty-state="pincushion"', false);
    });
});

describe('paper texture', function () {
    it('is on by default and can be switched off', function () {
        $this->get(route('library'))->assertSee('data-texture="on"', false);
        $this->withUnencryptedCookie('texture', 'off')->get(route('library'))->assertSee('data-texture="off"', false);

        Livewire::test(Settings::class)->assertSet('texture', true)
            ->set('texture', false)
            ->assertDispatched('texture-changed', texture: 'off');
        expect(Cookie::queued('texture')?->getValue())->toBe('off');
    });
});

describe('selecting several patterns', function () {
    it('shows the bar for the selection and clears it', function () {
        [$a, $b] = Pattern::factory()->count(2)->create(['craft' => Craft::Sewing]);

        Livewire::test(Library::class)
            ->set('selected', [(string) $a->id, (string) $b->id])
            ->assertSeeHtml('data-bulk-bar')
            ->assertSee(trans_choice('library.bulk.selected', 2))
            ->assertSeeHtml('data-selected')
            ->call('clearSelection')
            ->assertSet('selected', [])
            ->assertDontSeeHtml('data-bulk-bar');
    });

    it('keeps only patterns that are still visible', function () {
        $a = Pattern::factory()->create(['title' => 'Bluse']);
        $b = Pattern::factory()->create(['title' => 'Hose']);

        Livewire::test(Library::class)
            ->set('selected', [$a->id, $b->id])
            ->set('q', 'Hose')
            ->assertSet('selected', [$b->id]);
    });

    it('adds a category to every selected pattern and updates their hints', function () {
        $patterns = Pattern::factory()->count(2)->create(['craft' => Craft::Sewing]);
        $patterns[0]->hints()->create(['rule' => 'no_category']);
        $category = Category::where('craft', Craft::Sewing)->firstOrFail();

        Livewire::test(Library::class)
            ->set('selected', $patterns->modelKeys())
            ->set('bulkCategory', (string) $category->id)
            ->call('assignCategory')
            ->assertHasNoErrors()
            ->assertSet('selected', [])
            ->assertSee(trans_choice('library.bulk.done_category', 2, ['name' => $category->name]));

        foreach ($patterns as $pattern) {
            expect($pattern->categories()->pluck('categories.id')->all())->toBe([$category->id])
                ->and($pattern->hints()->where('rule', 'no_category')->exists())->toBeFalse();
        }
    });

    it('offers categories only when all selected patterns are from one library', function () {
        $sewing = Pattern::factory()->create(['craft' => Craft::Sewing]);
        $knitting = Pattern::factory()->create(['craft' => Craft::Knitting]);
        $category = Category::where('craft', Craft::Sewing)->firstOrFail();

        Livewire::test(Library::class)
            ->set('selected', [$sewing->id, $knitting->id])
            ->assertSee(__('library.bulk.mixed_libraries'))
            ->set('bulkCategory', (string) $category->id)
            ->call('assignCategory')
            ->assertHasErrors('bulkCategory');

        expect($sewing->categories()->exists())->toBeFalse();
    });

    it('refuses a category of another library', function () {
        $pattern = Pattern::factory()->create(['craft' => Craft::Sewing]);

        Livewire::test(Library::class)
            ->set('selected', [$pattern->id])
            ->set('bulkCategory', (string) Category::where('craft', Craft::Knitting)->firstOrFail()->id)
            ->call('assignCategory')
            ->assertHasErrors('bulkCategory');
    });

    it('adds an existing or new tag without touching other tags', function () {
        [$a, $b] = Pattern::factory()->count(2)->create();
        $kept = Tag::create(['name_de' => 'Sommer']);
        $tagsBefore = Tag::count();
        $a->tags()->attach($kept);

        Livewire::test(Library::class)
            ->set('selected', [$a->id, $b->id])
            ->set('bulkTag', 'Lieblingsstück')
            ->call('addTag')
            ->assertHasNoErrors();
        Livewire::test(Library::class)->set('selected', [$b->id])->set('bulkTag', 'sommer')->call('addTag');

        expect($a->tags()->pluck('name_de')->sort()->values()->all())->toBe(['Lieblingsstück', 'Sommer'])
            ->and($b->tags()->pluck('name_de')->sort()->values()->all())->toBe(['Lieblingsstück', 'Sommer'])
            ->and(Tag::count())->toBe($tagsBefore + 1);
    });

    it('sets or removes the manufacturer of every selected pattern', function () {
        [$a, $b] = Pattern::factory()->count(2)->create();
        $other = Pattern::factory()->create();

        Livewire::test(Library::class)->set('selected', [$a->id, $b->id])->set('bulkManufacturer', 'nadelwerk')->call('setManufacturer');
        expect($a->fresh()->manufacturer->name)->toBe('nadelwerk')
            ->and($b->fresh()->manufacturer->name)->toBe('nadelwerk')
            ->and($other->fresh()->manufacturer)->toBeNull()
            ->and($a->hints()->where('rule', 'missing_manufacturer')->exists())->toBeFalse();

        Livewire::test(Library::class)->set('selected', [$a->id])->set('bulkManufacturer', '')->call('setManufacturer')
            ->assertSee(trans_choice('library.bulk.done_no_manufacturer', 1));
        expect($a->fresh()->manufacturer)->toBeNull()
            ->and($a->hints()->where('rule', 'missing_manufacturer')->exists())->toBeTrue();
    });
});

describe('contrast (WCAG AA)', function () {
    /** Theme tokens of a mode, read from app.css. */
    /**
     * Theme tokens of a style and mode, read from app.css. A style block only overrides some
     * tokens of the steampunk block, so the two are merged.
     */
    function tokens(string $mode): array
    {
        $css = file_get_contents(resource_path('css/app.css'));
        $read = function (string $selector) use ($css): array {
            $block = substr($css, strpos($css, $selector));
            $block = substr($block, 0, strpos($block, '}'));
            preg_match_all('/--theme-([a-z-]+):\s*(#[0-9a-f]{6})/i', $block, $matches);

            return array_map(fn (string $hex) => sscanf($hex, '#%02x%02x%02x'), array_combine($matches[1], $matches[2]));
        };

        return match ($mode) {
            'light' => $read(':root {'),
            'dark' => $read(":root[data-theme='dark'] {"),
            'atelier light' => [...$read(':root {'), ...$read(":root[data-style='atelier'] {")],
            'atelier dark' => [...$read(":root[data-theme='dark'] {"), ...$read(":root[data-style='atelier'][data-theme='dark'] {")],
            'garnkorb light' => [...$read(':root {'), ...$read(":root[data-style='garnkorb'] {")],
            'garnkorb dark' => [...$read(":root[data-theme='dark'] {"), ...$read(":root[data-style='garnkorb'][data-theme='dark'] {")],
        };
    }

    function luminance(array $rgb): float
    {
        [$r, $g, $b] = array_map(function ($c) {
            $c /= 255;

            return $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, $rgb);

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }

    function contrast(array $a, array $b): float
    {
        [$high, $low] = [max(luminance($a), luminance($b)), min(luminance($a), luminance($b))];

        return ($high + 0.05) / ($low + 0.05);
    }

    /** Like Tailwind's colour/opacity on a background. */
    function blend(array $color, array $background, float $alpha): array
    {
        return array_map(fn ($c, $b) => $c * $alpha + $b * (1 - $alpha), $color, $background);
    }

    it('reaches AA for text, controls and states in both modes', function (string $mode) {
        $t = tokens($mode);
        foreach (['bg', 'surface'] as $ground) {
            foreach (['ink', 'patina', 'oxblood'] as $text) {
                expect(contrast($t[$text], $t[$ground]))->toBeGreaterThanOrEqual(4.5, "{$mode}: {$text} on {$ground}");
            }
            // muted text (text-ink/75) and control borders (border-ink/55)
            expect(contrast(blend($t['ink'], $t[$ground], 0.75), $t[$ground]))->toBeGreaterThanOrEqual(4.5, "{$mode}: ink/75 on {$ground}")
                ->and(contrast(blend($t['ink'], $t[$ground], 0.55), $t[$ground]))->toBeGreaterThanOrEqual(3.0, "{$mode}: ink/55 on {$ground}")
                // pins, selection outline and hover rings
                ->and(contrast($t['amber'], $t[$ground]))->toBeGreaterThanOrEqual(2.5, "{$mode}: amber on {$ground}")
                ->and(contrast($t['copper'], $t[$ground]))->toBeGreaterThanOrEqual(3.0, "{$mode}: copper on {$ground}");
        }
        // ticket 02: the metallic sheen runs from brass-hi mixed into brass down to brass
        expect(contrast($t['on-brass'], blend($t['brass-hi'], $t['brass'], 0.55)))->toBeGreaterThanOrEqual(4.5, "{$mode}: on-brass on the sheen");
        expect(contrast($t['on-brass'], $t['brass']))->toBeGreaterThanOrEqual(4.5, "{$mode}: on-brass on brass")
            ->and(contrast($t['on-amber'], $t['amber']))->toBeGreaterThanOrEqual(4.5, "{$mode}: on-amber on amber")
            // delete buttons: surface-coloured text on oxblood
            ->and(contrast($t['surface'], $t['oxblood']))->toBeGreaterThanOrEqual(4.5, "{$mode}: surface on oxblood");
    })->with(['light', 'dark', 'atelier light', 'atelier dark', 'garnkorb light', 'garnkorb dark']);

    it('keeps the garnkorb-only fills readable in both modes', function (string $mode) {
        $t = tokens($mode);
        $tint = $mode === 'garnkorb light' ? 0.45 : 0.20;
        $placeholder = blend($t['wool'], $t['surface'], $tint);

        // format badges: dark text on mint
        expect(contrast($t['on-brass'], $t['wool']))->toBeGreaterThanOrEqual(4.5, "{$mode}: on-brass on wool")
            // placeholder covers: muted text on a mint tint of the surface
            ->and(contrast(blend($t['ink'], $placeholder, 0.75), $placeholder))->toBeGreaterThanOrEqual(4.5, "{$mode}: ink/75 on the placeholder");
    })->with(['garnkorb light', 'garnkorb dark']);

    it('keeps low-contrast combinations out of the views', function () {
        $forbidden = [
            '/text-ink\/[1-6]\d\b(?![^"]*aria-hidden)/' => 'muted text below ink/75',
            '/border-ink\/[1-4]\d\b/' => 'control border below ink/55',
            '/hover:text-copper/' => 'copper text in light mode',
            '/text-on-brass[^"]*hover:bg-copper/' => 'text on copper',
        ];
        $found = [];
        foreach (glob(resource_path('views/{,*/,*/*/}*.blade.php'), GLOB_BRACE) as $file) {
            foreach (file($file) as $number => $line) {
                // decorative or graphic: icons need 3:1 only, and are checked with the tokens
                if (str_contains($line, 'aria-hidden') || str_contains($line, '<x-icons.')) {
                    continue;
                }
                foreach ($forbidden as $pattern => $why) {
                    if (preg_match($pattern, $line)) {
                        $found[] = basename($file).':'.($number + 1)." ({$why})";
                    }
                }
            }
        }

        expect($found)->toBe([]);
    });
});
