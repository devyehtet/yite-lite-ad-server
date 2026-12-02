<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

Artisan::command('admin:password', function () {
    $password = (string) $this->secret('New admin password');
    if (mb_strlen($password) < 12 || strlen($password) > 72) {
        $this->error('Use 12 characters or more, and no more than 72 bytes.');

        return 1;
    }
    if (! hash_equals($password, (string) $this->secret('Repeat it'))) {
        $this->error('The passwords do not match.');

        return 1;
    }
    $this->line("ADMIN_PASSWORD_HASH='".Hash::make($password)."'");

    return 0;
})->purpose('Make the ADMIN_PASSWORD_HASH value for .env');

Artisan::command('db:backup', function () {
    $db = (string) config('database.connections.sqlite.database');
    if (config('database.default') !== 'sqlite' || ! is_file($db)) {
        $this->error('db:backup copies the SQLite database. Use the host\'s backups for other databases.');

        return 1;
    }
    $tmp = tempnam(sys_get_temp_dir(), 'ytl');
    @unlink($tmp);
    $pdo = new PDO('sqlite:'.$db);
    $pdo->prepare('VACUUM INTO ?')->execute([$tmp]);
    $pdo = null;

    $disk = Storage::disk((string) config('app.backup_disk'));
    $name = 'backups/db-'.now()->format('Y-m-d-His').'.sqlite';
    $stream = fopen($tmp, 'rb');
    $disk->put($name, $stream);
    fclose($stream);
    @unlink($tmp);

    $keep = max(1, (int) config('app.backup_keep'));
    collect($disk->files('backups'))->filter(fn ($f) => str_ends_with($f, '.sqlite'))->sort()->reverse()
        ->slice($keep)->each(fn ($f) => $disk->delete($f));

    $this->info("Saved $name");

    return 0;
})->purpose('Copy the SQLite database to the backup disk and keep the newest copies');

Schedule::command('db:backup')->dailyAt('03:00');

Artisan::command('ads:prune-clicks', function () {
    $n = \App\Models\AdClick::where('created_at', '<', now()->subDays(90))->delete();
    $this->info("Removed $n old click IDs");
})->purpose('Delete click IDs older than 90 days');

Schedule::command('ads:prune-clicks')->dailyAt('03:30');
