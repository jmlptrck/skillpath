<?php

use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

$title = 'Cooperative stockroom';
$roles = ['clerk', 'auditor'];
$read = function () use ($db, $request) {
    $search = trim((string) $request->string('search'));
    $products = $db->table('valuation')->orderBy('sku')->get();
    if ($products->contains(fn ($p) => $p->balance !== $p->ledger)) {
        throw new DomainException('Reconcile movement history first.');
    }
    $items = $products->filter(fn ($p) => str_contains(strtolower($p->sku.' '.$p->name), strtolower($search)));
    if ($request->boolean('report')) {
        $out = fopen('php://temp', 'w+');
        fputcsv($out, ['SKU', 'balance', 'reorder', 'unit_cost_centavos', 'stock_value_centavos'], escape: '');
        foreach ($items as $p) {
            fputcsv($out, [$p->sku, $p->balance, $p->threshold, $p->cost, $p->value], escape: '');
        }
        rewind($out);

        return new Response(stream_get_contents($out), 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename=valuation.csv']);
    }
    $history = $db->table('movements as m')->join('products as p', 'm.product', '=', 'p.id')->join('users as u', 'm.actor', '=', 'u.id')
        ->whereIn('p.id', $items->pluck('id'))->orderByDesc('m.id')->get(['m.*', 'u.account', 'p.sku']);

    return compact('products', 'search', 'items', 'history') + [
        'categories' => $db->table('categories')->orderBy('name')->get(),
        'suppliers' => $db->table('suppliers')->orderBy('name')->get(),
    ];
};
$write = function (string $action) use ($actor, $db, $field, $number, $request) {
    if ($action === 'move' && in_array($actor->role, ['manager', 'clerk'], true)) {
        $product = $number('product');
        $units = $number('units');
        $change = match ($field('direction')) {
            'in' => $units,'out' => -$units,default => throw new DomainException('Choose a direction.')
        };
        $reference = strtoupper($field('reference'));
        $count = $db->table('products')->where('id', $product)->whereBetween('balance', [max(0, -$change), min(99999999, 99999999 - $change)])->increment('balance', $change);
        if ($count !== 1) {
            throw new DomainException('Check available stock and product.');
        }
        $db->table('movements')->insert(['product' => $product, 'actor' => $actor->id, 'reference' => $reference, 'change' => $change]);

        return;
    }
    if ($actor->role !== 'manager' || ! in_array($action, ['categories', 'suppliers', 'products'], true)) {
        throw new AccessDeniedHttpException;
    }
    $data = ['name' => $field('name')];
    if ($action === 'products') {
        $sku = strtoupper($field('sku'));
        if (! preg_match('/^[A-Z][A-Z0-9-]{0,30}$/D', $sku)) {
            throw new DomainException('Use a SKU starting with a letter, followed by letters, digits or hyphens.');
        }
        $data += ['sku' => $sku, 'threshold' => $number('threshold', 0), 'cost' => $number('cost', 0), 'category' => $number('category'), 'supplier' => $number('supplier')];
        if (! $db->table('categories')->find($data['category']) || ! $db->table('suppliers')->find($data['supplier'])) {
            throw new DomainException('Select existing catalog records.');
        }
    }
    if ($id = $request->integer('edit')) {
        if (! $db->table($action)->find($id)) {
            throw new DomainException('Unknown entry.');
        }
        $db->table($action)->where('id', $id)->update($data);
    } else {
        $db->table($action)->insert($data);
    }
};
