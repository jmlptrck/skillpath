<?php

// Trusted standalone CLI example. Money in integer centavos.
require getenv('SKILLPATH_PRACTICE');
$db = $app['db']->connection();
$db->statement('create table products(sku text primary key, opening integer, stock integer check(stock>=0), cost integer, price integer)');
$db->statement('create table orders(token text primary key, customer text not null, sku text references products(sku), quantity integer, returned integer, price integer, cost integer)');
$db->table('products')->insert([
    ['sku' => 'A', 'opening' => 10, 'stock' => 10, 'cost' => 6000, 'price' => 10000],
    ['sku' => 'B', 'opening' => 4, 'stock' => 4, 'cost' => 500, 'price' => 1500],
]);
$record = function (string $token, string $customer, string $sku, int $qty, int $discount, int $returned) use ($db) {
    $db->transaction(function () use ($db, $token, $customer, $sku, $qty, $discount, $returned) {
        if (! trim($customer) || ! trim($token) || $qty <= 0 || $discount < 0 || $discount > 100 || $returned < 0 || $returned > $qty) {
            throw new DomainException('Invalid data');
        }
        if ($db->table('orders')->where('token', $token)->exists()) {
            throw new DomainException('Replay');
        }
        $product = $db->table('products')->where('sku', $sku)->first();
        if (! $product || ! $db->table('products')->where('sku', $sku)->where('stock', '>=', $qty)->decrement('stock', $qty)) {
            throw new DomainException('Stock unavailable');
        }
        $price = intdiv($product->price * (100 - $discount) + 50, 100);
        $db->table('orders')->insert(compact('token', 'customer', 'sku', 'price', 'returned') + ['quantity' => $qty, 'cost' => $product->cost]);
        $db->table('products')->where('sku', $sku)->increment('stock', $returned);
    });
};
$export = function () use ($db) {
    $orders = $db->table('orders')->get();
    $summary = $db->table('orders')->selectRaw('coalesce(sum(price*quantity),0) as sales, coalesce(sum(price*returned),0) as refund, coalesce(sum(cost*(quantity-returned)),0) as cogs')->first();
    $summary->net = $summary->sales - $summary->refund;
    $summary->profit = $summary->net - $summary->cogs;
    $summary->margin = $summary->net ? round(100 * $summary->profit / $summary->net, 2) : null;

    return ['orders' => $orders, 'products' => $db->table('products')->get(), 'totals' => $summary];
};
$out = ['empty' => $export()];
$record('001', 'C1', 'A', 3, 10, 1);
$out['sample'] = $export();
foreach ([['001', 'C1', 'A', 1, 0, 0], ['002', '', 'A', 1, 0, 0], ['002', 'C2', 'A', -1, 0, 0], ['002', 'C2', 'A', 9, 0, 0], ['002', 'C2', 'A', 1, 0, 2]] as $invalid) {
    try {
        $record(...$invalid);
        throw new LogicException('Expected rejection');
    } catch (DomainException) {
    }
    if ($out['sample'] != $export()) {
        throw new LogicException('Rejection changed balances');
    }
}
$record('002', 'C2', 'B', 3, 0, 3);
$out['returned'] = $export();
$record('003', 'C2', 'B', 2, 0, 0);
$out['combined'] = $export();
echo json_encode($out, JSON_THROW_ON_ERROR);
