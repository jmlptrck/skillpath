<?php

if (PHP_SAPI !== 'cli') {
    exit(1);
}
if (is_file(__DIR__.'/private/campus.sqlite')) {
    exit("Already installed. Choose another empty exercise folder.\n");
}
echo 'New registrar passphrase (visible locally, 12 to 72 bytes) > ';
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
    $db->getPdo()->exec(file_get_contents(__DIR__.'/schema.sql'));
    $db->table('users')->insert(['account' => 'registrar', 'role' => 'registrar', 'password' => password_hash($password, PASSWORD_DEFAULT)]);
});
echo "Installed. Sign in as registrar.\n";
