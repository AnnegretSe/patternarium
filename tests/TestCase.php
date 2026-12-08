<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Feature tests must not depend on a prior `npm run build`.
        $this->withoutVite();

        // Every disk is faked for every test. The test database starts at id 1 again, so a
        // test that writes or deletes storage/app/patterns/{id} would otherwise hit the
        // real collection.
        foreach (array_keys(config('filesystems.disks')) as $disk) {
            Storage::fake($disk);
        }
        Storage::fake(FileUploadConfiguration::disk()); // Livewire's temporary uploads
    }
}
