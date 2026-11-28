<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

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
