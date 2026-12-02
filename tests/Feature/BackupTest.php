<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BackupTest extends TestCase
{
    public function test_backup_copies_the_database_and_keeps_the_newest(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'db');
        (new \PDO('sqlite:'.$file))->exec('CREATE TABLE ads (id INTEGER PRIMARY KEY); INSERT INTO ads VALUES (7);');
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => $file, 'app.backup_disk' => 'local', 'app.backup_keep' => 2]);
        Storage::fake('local');

        for ($n = 0; $n < 3; $n++) {
            $this->travel(1)->seconds();
            $this->artisan('db:backup')->assertSuccessful();
        }
        $files = Storage::disk('local')->files('backups');
        $this->assertCount(2, $files);

        $copy = tempnam(sys_get_temp_dir(), 'copy');
        file_put_contents($copy, Storage::disk('local')->get($files[0]));
        $this->assertSame(7, (int) (new \PDO('sqlite:'.$copy))->query('SELECT id FROM ads')->fetchColumn());
        @unlink($file);
        @unlink($copy);
    }
}
