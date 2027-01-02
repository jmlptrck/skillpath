<?php

if (PHP_SAPI !== 'cli') {
    exit(1);
}
if (file_exists(__DIR__.'/private/campus.sqlite')) {
    exit("An installation already exists. Use an empty project directory.\n");
}
echo 'New manager passphrase (visible locally, 12 to 72 bytes) > ';
$password = rtrim((string) fgets(STDIN), "\r\n");
if (strlen($password) < 12 || strlen($password) > 72) {
    exit("Check the passphrase length.\n");
}
if (! is_dir(__DIR__.'/private/views')) {
    mkdir(__DIR__.'/private/views', 0700, true);
}
require __DIR__.'/bootstrap.php';
fclose(fopen(__DIR__.'/private/campus.sqlite', 'x'));
$db->transaction(function () use ($db, $password) {
    $db->statement('create table users (id integer primary key, account text not null unique, password text not null, role text not null)');
    $db->getPdo()->exec(file_get_contents(__DIR__.'/schema.sql'));
    $db->table('users')->insert(['account' => 'manager', 'role' => 'manager', 'password' => password_hash($password, PASSWORD_DEFAULT)]);
});
echo "Installed. Sign in as manager.\n";
