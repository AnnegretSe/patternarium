<?php

/*
 * Guards for the Docker setup (ticket 23). Building and starting the image is checked by
 * hand (see the ticket); these keep the essentials from slipping.
 */

it('keeps real patterns, local data and secrets out of the image', function () {
    $ignored = array_map('trim', file(base_path('.dockerignore')));

    expect($ignored)->toContain('examples', 'storage/app/*', 'database/*.sqlite*', '.env', 'vendor', 'node_modules', '.git');
});

it('keeps only the files and the database in volumes, shared by app, worker and scheduler', function () {
    $compose = file_get_contents(base_path('compose.yaml'));

    expect(substr_count($compose, '- patterns:/var/www/html/storage/app'."\n"))->toBe(3)
        ->and(substr_count($compose, '- database:/data'))->toBe(3)
        ->and($compose)->toContain('command: ["worker"]', 'command: ["scheduler"]');
});

it('runs the scheduler for the automatic backup and offers a volume for the backups (release 3, ticket 05)', function () {
    $compose = file_get_contents(base_path('compose.yaml'));
    $entrypoint = file_get_contents(base_path('docker/entrypoint.sh'));

    expect($entrypoint)->toContain('scheduler)', 'php artisan schedule:work', 'storage/app/backups')
        ->and($compose)->toContain(':/var/www/html/storage/app/backups');
});

it('migrates on start and lets web server and worker share the SQLite file', function () {
    $entrypoint = file_get_contents(base_path('docker/entrypoint.sh'));
    $dockerfile = file_get_contents(base_path('Dockerfile'));

    expect($entrypoint)->toContain('php artisan migrate --force', 'queue:work')
        ->and($dockerfile)->toContain('DB_DATABASE=/data/database.sqlite', 'DB_JOURNAL_MODE=wal', 'ghostscript', 'imagick', 'intl');
});
