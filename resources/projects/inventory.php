<?php

require getenv('SKILLPATH_PRACTICE');
$db = $app['db']->connection();
$db->statement('create table products(sku text primary key, stock integer check(stock>=0), minimum integer)');
$db->statement('create table movements(id integer primary key, sku text references products(sku), delta integer not null)');
$db->table('products')->insert(['sku' => 'P1', 'stock' => 0, 'minimum' => 3]);
$move = function (int $delta) use ($db) {
    $db->transaction(function () use ($db, $delta) {
        if (! $delta || ! $db->table('products')->where('sku', 'P1')->where('stock', '>=', -$delta)->increment('stock', $delta)) {
            throw new DomainException('Refused');
        }
        $db->table('movements')->insert(['sku' => 'P1', 'delta' => $delta]);
    });
};
$move(12);
$move(-9);
try {
    $move(-4);
} catch (DomainException) {
}
if ($db->table('movements')->sum('delta') !== 3 || $db->table('movements')->count() !== 2) {
    throw new LogicException('Unbalanced ledger');
}
echo $db->table('products')->whereColumn('stock', '<=', 'minimum')->get()->toJson();
