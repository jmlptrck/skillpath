<?php

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require __DIR__.'/boot.php';
if (! is_dir(__DIR__.'/private/views')) {
    mkdir(__DIR__.'/private/views', 0700, true);
}
$file = @fopen(__DIR__.'/private/demo.sqlite', 'x');
if (! $file) {
    fwrite(STDERR, "Existing installation or inaccessible folder. Nothing changed.\n");
    exit(1);
}
fclose($file);
$logins = $db->transaction(function () use ($db) {
    $db->statement('CREATE TABLE users(account TEXT PRIMARY KEY, role TEXT NOT NULL, password TEXT NOT NULL)');
    $db->getPdo()->exec(file_get_contents(__DIR__.'/schema.sql'));
    $logins = [];
    foreach (ROLES as $role) {
        foreach ([1, 2] as $number) {
            $account = $role.$number;
            $password = bin2hex(random_bytes(10));
            $db->table('users')->insert(['account' => $account, 'role' => $role, 'password' => password_hash($password, PASSWORD_DEFAULT)]);
            $logins[$account] = $password;
        }
    }

    return $logins;
});
echo json_encode($logins, JSON_PRETTY_PRINT).PHP_EOL;
