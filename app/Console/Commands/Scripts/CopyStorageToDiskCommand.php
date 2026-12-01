<?php

declare(strict_types=1);

namespace App\Console\Commands\Scripts;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('storage:copy-to-disk {from : Disk to read} {to : Disk to write} {--dry-run : Only count the files to copy}')]
#[Description('Copy every file of one disk to another under the same path, skipping files already there')]
class CopyStorageToDiskCommand extends Command
{
    public function handle(): int
    {
        $source = Storage::disk($this->argument('from'));
        $target = Storage::disk($this->argument('to'));
        $copied = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($source->allFiles() as $path) {
            if ($target->exists($path)) {
                $skipped++;

                continue;
            }

            if ($this->option('dry-run') || $target->writeStream($path, $source->readStream($path))) {
                $copied++;

                continue;
            }

            $failed++;
            $this->error("failed: {$path}");
        }

        $this->info("copied={$copied} skipped={$skipped} failed={$failed}");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
