<?php

/*
 * Guards for the Docker setup (ticket 23). Building and starting the image is checked by
 * hand (see the ticket); these keep the essentials from slipping.
 */

it('keeps real patterns, local data and secrets out of the image', function () {
    $ignored = array_map('trim', file(base_path('.dockerignore')));

    expect($ignored)->toContain('examples', 'storage/app/*', 'database/*.sqlite*', '.env', 'vendor', 'node_modules', '.git');
});

it('keeps only the files and the database in volumes, shared by app and worker', function () {
    $compose = file_get_contents(base_path('compose.yaml'));

    expect(substr_count($compose, '- patterns:/var/www/html/storage/app'))->toBe(2)
        ->and(substr_count($compose, '- database:/data'))->toBe(2)
        ->and($compose)->toContain('command: ["worker"]');
});

it('migrates on start and lets web server and worker share the SQLite file', function () {
    $entrypoint = file_get_contents(base_path('docker/entrypoint.sh'));
    $dockerfile = file_get_contents(base_path('Dockerfile'));

    expect($entrypoint)->toContain('php artisan migrate --force', 'queue:work')
        ->and($dockerfile)->toContain('DB_DATABASE=/data/database.sqlite', 'DB_JOURNAL_MODE=wal', 'ghostscript', 'imagick', 'intl');
});
