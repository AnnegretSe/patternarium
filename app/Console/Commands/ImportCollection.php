<?php

namespace App\Console\Commands;

use App\Collection\CollectionImporter;
use App\Collection\CollectionImportFailed;
use App\Collection\CollectionState;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('collection:import {path : ZIP file of a collection export} {--force : Do not ask before importing}')]
#[Description('Import a collection export into this installation (only while it is empty)')]
class ImportCollection extends Command
{
    public function handle(CollectionImporter $importer): int
    {
        $path = (string) $this->argument('path');
        if (! is_file($path)) {
            $this->error("No file at {$path}.");

            return self::FAILURE;
        }
        if (! CollectionState::isEmpty()) {
            $this->error((new CollectionImportFailed('not_empty'))->translated());

            return self::FAILURE;
        }
        if (! $this->option('force') && ! $this->confirm('The export replaces the database of this installation, including the people and their passwords. Continue?')) {
            return self::FAILURE;
        }

        $bar = $this->output->createProgressBar(100);
        try {
            $manifest = $importer->import($path, fn (int $percent) => $bar->setProgress($percent));
        } catch (CollectionImportFailed $failure) {
            $this->newLine(2);
            $this->error($failure->translated());

            return self::FAILURE;
        }
        $bar->finish();
        $this->newLine(2);

        $this->info("Imported {$manifest['patterns']} patterns (export of ".($manifest['exported_at'] ?? '?').', version '.($manifest['app_version'] ?? '?').').');
        $this->line('Everyone signs in again with the people and passwords of the export.');

        return self::SUCCESS;
    }
}
