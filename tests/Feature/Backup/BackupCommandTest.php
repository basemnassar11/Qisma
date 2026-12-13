<?php

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    // :memory: cannot be snapshotted by another handle, so use a real file DB.
    $this->dbFile = tempnam(sys_get_temp_dir(), 'qisma-db-');
    Config::set('database.connections.backup_test', [
        'driver' => 'sqlite', 'database' => $this->dbFile, 'prefix' => '',
    ]);
    DB::purge('backup_test');
    DB::connection('backup_test')->statement('create table notes (body text)');
    DB::connection('backup_test')->table('notes')->insert(['body' => 'hello-backup']);

    Storage::fake('local');
    Storage::disk('local')->put('receipts/r1.jpg', 'receipt-bytes');
    Storage::fake('backups');
});

afterEach(function () {
    DB::purge('backup_test');
    @unlink($this->dbFile);
});

test('it uploads an archive with the database snapshot and the receipts', function () {
    $this->artisan('qisma:backup', ['--connection' => 'backup_test'])->assertSuccessful();

    $files = Storage::disk('backups')->files();
    expect($files)->toHaveCount(1);

    $local = tempnam(sys_get_temp_dir(), 'qisma-zip-');
    file_put_contents($local, Storage::disk('backups')->get($files[0]));
    $zip = new ZipArchive;
    $zip->open($local);

    expect($zip->getFromName('receipts/r1.jpg'))->toBe('receipt-bytes');

    $snapshot = tempnam(sys_get_temp_dir(), 'qisma-snap-');
    file_put_contents($snapshot, $zip->getFromName('database.sqlite'));
    $zip->close();
    $rows = (new PDO('sqlite:'.$snapshot))->query('select body from notes')->fetchAll(PDO::FETCH_COLUMN);
    unlink($local);
    unlink($snapshot);

    expect($rows)->toBe(['hello-backup']);
});

test('it prunes archives older than 14 days and keeps recent ones', function () {
    $disk = Storage::disk('backups');
    $disk->put('qisma-2000-01-01-000000.zip', 'old');
    touch($disk->path('qisma-2000-01-01-000000.zip'), now()->subDays(15)->timestamp);
    $disk->put('qisma-recent.zip', 'recent');
    touch($disk->path('qisma-recent.zip'), now()->subDays(13)->timestamp);

    $this->artisan('qisma:backup', ['--connection' => 'backup_test'])->assertSuccessful();

    expect($disk->exists('qisma-2000-01-01-000000.zip'))->toBeFalse()
        ->and($disk->exists('qisma-recent.zip'))->toBeTrue()
        ->and($disk->files())->toHaveCount(2);
});

test('it is scheduled nightly', function () {
    $event = collect(Schedule::events())->first(fn ($e) => str_contains($e->command, 'qisma:backup'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 2 * * *');
});
