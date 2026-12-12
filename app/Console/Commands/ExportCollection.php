<?php

namespace App\Console\Commands;

use App\Collection\CollectionExporter;
use App\Collection\ExportFiles;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Number;

#[Signature('collection:export {path? : ZIP file or folder to write to (default: storage/app/private/exports)}')]
#[Description('Export the whole collection (database, files, images) into one ZIP')]
class ExportCollection extends Command
{
    public function handle(CollectionExporter $exporter, ExportFiles $exports): int
    {
        $path = $this->argument('path');
        if ($path === null) {
            $path = $exports->newPath();
        } elseif (is_dir($path)) {
            $path = rtrim($path, '/').'/'.ExportFiles::fileName();
        }

        $bar = $this->output->createProgressBar(100);
        $manifest = $exporter->exportTo($path, fn (int $percent) => $bar->setProgress($percent));
        $bar->finish();
        $this->newLine(2);

        $this->info("Exported {$manifest['patterns']} patterns and {$manifest['files']} files to {$path} (".Number::fileSize((int) filesize($path)).').');

        return self::SUCCESS;
    }
}
