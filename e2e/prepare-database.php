<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

// Builds the separate database the browser tests use (salla_e2e), so they never touch the shop's own data.
// Run by e2e/global-setup.js with DB_DATABASE=salla_e2e; refuses to run against any other database.

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$name = config('database.connections.mysql.database');
if ($name !== 'salla_e2e' || config('database.default') !== 'mysql') {
    fwrite(STDERR, "Refusing: the browser tests must use the salla_e2e MySQL database, not '{$name}'.\n");
    exit(1);
}

$c = config('database.connections.mysql');
$pdo = new PDO("mysql:host={$c['host']};port={$c['port']}", $c['username'], $c['password']);
$pdo->exec('CREATE DATABASE IF NOT EXISTS `salla_e2e` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');

if (DB::connection()->getDatabaseName() !== 'salla_e2e') {
    fwrite(STDERR, "Refusing: connected to the wrong database.\n");
    exit(1);
}

exit($kernel->call('migrate:fresh', ['--seed' => true, '--force' => true]));
