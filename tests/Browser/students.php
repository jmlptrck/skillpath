<?php

// Run ONLY the reviewed practice bundle in a newly allocated scratch directory.
$root = dirname(__DIR__, 2);
putenv('SKILLPATH_PRACTICE='.$root.'/resources/courses/laravel/setups/practice.php');
$data = json_decode(file_get_contents($root.'/resources/coding/students.json'), true, flags: JSON_THROW_ON_ERROR);
foreach ($data as $version => $files) {
    $folder = $root.'/storage/app/students-'.bin2hex(random_bytes(10));
    if (! mkdir($folder)) {
        throw new RuntimeException('Cannot prepare test directory');
    }
    foreach ($files as $name => $content) {
        if ($name !== basename($name)) {
            throw new RuntimeException('Invalid fixture');
        }
        file_put_contents($folder.'/'.$name, $content);
    }
    $command = escapeshellarg(PHP_BINARY).' '.escapeshellarg($folder.'/verify.php').' 2>&1';
    $lines = [];
    exec($command, $lines, $code);
    $output = implode("\n", $lines);
    if ($version === 'starter' ? ($code === 0 || ! str_contains($output, 'Review: Create both tables')) : ($code !== 0 || substr_count($output, 'PASS ') !== 9)) {
        throw new RuntimeException($output);
    }
    echo $version." verified\n";
    foreach (new DirectoryIterator($folder) as $entry) {
        if ($entry->isFile() && ! $entry->isLink()) {
            unlink($entry->getPathname());
        }
    }
    rmdir($folder);
}
