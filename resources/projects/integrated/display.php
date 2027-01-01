<?php

// Run from the same private exercise directory as the two SQL files and report.json.
require getenv('SKILLPATH_PRACTICE');
$db = $app['db']->connection();
foreach (['schema.sql', 'fixture.sql'] as $file) {
    $db->getPdo()->exec(file_get_contents(__DIR__.'/'.$file));
}
$report = json_decode(file_get_contents(__DIR__.'/report.json'), true, 12, JSON_THROW_ON_ERROR)['sample'];
$line = $db->table('lines')->sole();
$expected = ['sales' => $line->sales, 'refund' => $line->refund, 'net' => $line->net, 'cogs' => $line->cogs, 'profit' => $line->net - $line->cogs];
$expected['margin'] = $line->net ? round(100 * $expected['profit'] / $line->net, 2) : null;
$expected['orders'] = $db->table('orders')->count();
$expected['customers'] = $db->table('orders')->distinct()->count('customer_id');
foreach ($expected as $key => $value) {
    if (! array_key_exists($key, $report) || $report[$key] !== $value) {
        throw new DomainException('Mismatch for '.$key);
    }
}
$stock = $db->table('stock')->pluck('available', 'sku')->all();
if ($stock !== $report['stock'] || $db->table('payments')->sum('amount') !== $line->net) {
    throw new DomainException('Movement or payment mismatch');
}
$db->table('analytics_reports')->insert(['user_id' => 1, 'generated_at' => gmdate('c'), 'snapshot' => 'sample', 'result' => json_encode($report, JSON_THROW_ON_ERROR)]);
$html = $app['view']->file(__DIR__.'/summary.blade.php', ['report' => $report, 'stock' => $stock])->render();
$file = fopen(__DIR__.'/validated.html', 'x');
if (! $file) {
    throw new RuntimeException('Choose a fresh folder');
}
fwrite($file, $html);
fclose($file);
echo 'Normalized Laravel tables, Python, payments and stock agree.'.PHP_EOL;
