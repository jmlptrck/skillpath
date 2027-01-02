<?php

require getenv('SKILLPATH_PRACTICE');
$db = $app['db']->connection();
$db->statement('create table products(id integer primary key, stock integer, price integer)');
$db->statement('create table orders(id integer primary key, customer integer, token text, amount integer, unique(customer,token))');
$db->table('products')->insert(['id' => 1, 'stock' => 2, 'price' => 10000]);
$buy = function (int $customer, string $key) use ($db) {
    return $db->transaction(function () use ($db, $customer, $key) {
        $order = ['customer' => $customer, 'token' => $key];
        $found = $db->table('orders')->where($order)->first();
        if ($found) {
            return $found->id;
        }
        $product = $db->table('products')->where('id', 1);
        if (! $product->where('stock', '>', 0)->decrement('stock')) {
            throw new DomainException('Unavailable');
        }

        return $db->table('orders')->insertGetId($order + ['amount' => $db->table('products')->where('id', 1)->value('price')]);
    });
};
if ($buy(7, 'checkout-A') !== $buy(7, 'checkout-A')) {
    throw new LogicException('Retry duplicated');
}
$db->table('products')->update(['price' => 20000]);
if ($db->table('products')->value('stock') !== 1 || $db->table('orders')->sum('amount') !== 10000) {
    throw new LogicException('Changed history');
}
echo $db->table('orders')->where('customer', 7)->get()->toJson();
