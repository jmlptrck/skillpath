<?php

const ROLES = ['storekeeper', 'purchasing'];

function workflow(Desk $desk): void
{
    $db = $desk->db;

    if (! $desk->account) {
        return;
    }
    $desk->action('Create product', 'purchasing', ['sku' => 'text', 'supplier' => 'text', 'minimum' => 'integer'], fn ($r) => $db->table('products')->insert($r));
    $desk->action('Post movement', 'storekeeper', ['reference' => 'text', 'sku' => 'text', 'units' => 'signed', 'reason' => ['receipt', 'dispatch']], function ($r) use ($desk, $db) {
        $desk->check($r['reason'] === 'receipt' ? $r['units'] > 0 : $r['units'] < 0, 'Use positive receipts and negative dispatches.');
        $db->table('movements')->insert($r + ['actor' => $desk->account, 'approved_by' => $desk->account]);
        $db->table('products')->where('sku', $r['sku'])->increment('stock', $r['units']);
    });
    $desk->action('Request correction', 'storekeeper', ['reference' => 'text', 'sku' => 'text', 'units' => 'signed', 'reason' => 'text'], function ($r) use ($desk, $db) {
        $desk->check($r['units'] !== 0, 'Enter a nonzero adjustment.');
        $db->table('movements')->insert($r + ['actor' => $desk->account]);
    });
    $desk->action('Approve correction', 'purchasing', ['reference' => 'text'], function ($r) use ($desk, $db) {
        $pending = $db->table('movements')->whereNull('approved_by')->where($r);
        $movement = $pending->first();
        $desk->check($movement !== null, 'Choose a pending correction.');
        $pending->update(['approved_by' => $desk->account]);
        $db->table('products')->where('sku', $movement->sku)->increment('stock', $movement->units);
    });
    $desk->rows('Stock', 'SELECT *,stock<=minimum AS reorder FROM products');
    $desk->rows('Movement history', 'SELECT * FROM movements ORDER BY rowid DESC');
}
