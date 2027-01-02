<?php

const ROLES = ['cashier', 'manager', 'stock'];

function workflow(Desk $desk): void
{
    $db = $desk->db;

    if (! $desk->account) {
        return;
    }
    $desk->action('Register item', 'stock manager', ['sku' => 'text', 'units' => 'integer', 'price_centavos' => 'positive'], fn ($r) => $db->table('items')->insert($r));
    $desk->action('Sell line', 'cashier', ['receipt' => 'text', 'sku' => 'text', 'units' => 'positive', 'discount_pct' => 'integer'], function ($r) use ($desk, $db) {
        $item = $db->table('items')->where('sku', $r['sku'])->first();
        $desk->check($item && $item->units >= $r['units'] && $r['discount_pct'] <= 100, 'Check discount and available stock.');
        $paid = intdiv($item->price_centavos * (100 - $r['discount_pct']) + 50, 100);
        unset($r['discount_pct']);
        $db->table('sales')->insert($r + ['paid_unit' => $paid, 'cashier' => $desk->account]);
        $db->table('items')->where('sku', $item->sku)->decrement('units', $r['units']);
    });
    $desk->action('Return units', 'manager', ['sale' => 'positive', 'units' => 'positive', 'resalable' => ['yes', 'no']], function ($r) use ($desk, $db) {
        $sale = $db->table('sales')->find($r['sale']);
        $returned = $db->table('refunds')->where('sale', $r['sale'])->sum('units');
        $desk->check($sale && $sale->units >= $returned + $r['units'], 'Exceeds the quantity still eligible for return.');
        $db->table('refunds')->insert($r + ['refund' => $sale->paid_unit * $r['units']]);
        if ($r['resalable'] === 'yes') {
            $db->table('items')->where('sku', $sale->sku)->increment('units', $r['units']);
        }
    });
    $desk->rows('Products', 'SELECT * FROM items');
    $desk->rows('Simulated payments in centavos', 'SELECT s.*,s.units*s.paid_unit-coalesce((SELECT sum(refund) FROM refunds WHERE sale=s.id),0) AS net_centavos FROM sales s');
    $desk->rows('Refunds in centavos', 'SELECT * FROM refunds');
}
