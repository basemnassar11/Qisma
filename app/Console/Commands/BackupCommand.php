<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

#[Signature('qisma:backup {--connection= : Database connection to snapshot (default: the default connection)}')]
#[Description('Snapshot the SQLite database, zip it with the receipts, upload it to the backups disk and prune old archives')]
class BackupCommand extends Command
{
    private const KEEP_DAYS = 14;

    public function handle(): int
    {
        $name = 'qisma-'.now()->format('Y-m-d-His').'.zip';
        $work = sys_get_temp_dir().'/'.uniqid('qisma-backup-', true);
        mkdir($work);
        $snapshot = $work.'/database.sqlite';
        $archive = $work.'/'.$name;

        try {
            $pdo = DB::connection($this->option('connection'))->getPdo();
            $pdo->exec('VACUUM INTO '.$pdo->quote($snapshot));

            $zip = new ZipArchive;
            if ($zip->open($archive, ZipArchive::CREATE) !== true) {
                throw new RuntimeException('Could not create the archive.');
            }
            $zip->addFile($snapshot, 'database.sqlite');
            $receipts = Storage::disk('local');
            foreach ($receipts->allFiles('receipts') as $file) {
                $zip->addFile($receipts->path($file), $file);
            }
            $zip->close();

            Storage::disk('backups')->putFileAs('', new File($archive), $name);
        } finally {
            array_map('unlink', glob($work.'/*') ?: []);
            rmdir($work);
        }

        $this->prune();
        $this->info("Backup uploaded: {$name}");

        return self::SUCCESS;
    }

    private function prune(): void
    {
        $disk = Storage::disk('backups');
        $cutoff = now()->subDays(self::KEEP_DAYS)->timestamp;

        foreach ($disk->files() as $file) {
            if (str_ends_with($file, '.zip') && $disk->lastModified($file) < $cutoff) {
                $disk->delete($file);
            }
        }
    }
}
