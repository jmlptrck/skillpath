<?php

const ROLES = ['merchant'];
const FILTERS = ['search' => 'Search', 'min' => 'Minimum PHP', 'max' => 'Maximum PHP'];
const PAGE_SIZE = 8;
function workflow(Desk $desk): void
{
    $db = $desk->db;

    $desk->action('Add variant', 'merchant', ['category' => 'text', 'variant' => 'text', 'description' => 'text', 'price_php' => 'positive', 'cost_php' => 'integer', 'state' => ['draft', 'listed', 'unavailable']], fn ($r) => $db->table('products')->insert($r));
    $desk->action('Change listing', 'merchant', ['id' => 'positive', 'state' => ['draft', 'listed', 'unavailable']], function ($r) use ($desk, $db) {
        $desk->check($db->table('products')->where('id', $r['id'])->update(['state' => $r['state']]) === 1, 'Choose a product.');
    });
    $q = $desk->request;
    $min = $q->integer('min');
    $max = $q->filled('max') ? $q->integer('max') : 100000000;
    $term = '%'.$q->string('search')->trim()->limit(80).'%';
    $offset = (max(1, min($q->integer('page', 1), 100000)) - 1) * PAGE_SIZE;
    $desk->rows('Catalog', "SELECT category,variant,description,price_php FROM products WHERE state='listed' AND price_php BETWEEN ? AND ? AND (variant LIKE ? OR description LIKE ? OR category LIKE ?) ORDER BY price_php,id LIMIT ? OFFSET ?", [$min, $max, $term, $term, $term, PAGE_SIZE, $offset]);
    if ($desk->account) {
        $desk->rows('Merchant list', 'SELECT * FROM products');
    }
}
