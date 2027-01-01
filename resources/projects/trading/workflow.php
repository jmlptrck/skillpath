<?php

use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

$title = 'Sales and inventory';
$roles = ['employee'];
$ledger = static fn () => $db->table('lines as l')
    ->join('orders as o', 'o.id', '=', 'l.order_id')
    ->join('customers as c', 'c.id', '=', 'o.customer_id')
    ->join('products as p', 'p.id', '=', 'l.product_id')
    ->join('order_items as i', fn ($q) => $q->on('i.order_id', '=', 'o.id')->on('i.product_id', '=', 'p.id'))
    ->select('o.placed_at', 'o.import_key', 'p.sku', 'c.code', 'i.id', 'i.units', 'i.unit_cost', 'i.paid_unit_price', 'l.sales', 'l.refund', 'l.net', 'l.cogs')
    ->selectRaw('(select coalesce(sum(r.units),0) from sales_returns r where r.item_id=i.id) as returned');
$snapshot = static function () use ($db, $ledger) {
    $payload = [
        'version' => 1,
        'lines' => $ledger()->orderBy('i.id')->get(),
        'stock' => $db->table('stock')->orderBy('sku')->get(),
        'movements' => $db->table('inventory_transactions as m')->join('products as p', 'p.id', '=', 'm.product_id')->orderBy('m.id')->get(['p.sku', 'm.reason', 'm.delta']),
        'payments' => $db->table('payments')->sum('amount'),
    ];

    return json_encode($payload, JSON_THROW_ON_ERROR);
};
$read = function () use ($request, $db, $ledger, $snapshot, $actor) {
    if ($request->boolean('snapshot')) {
        return new Response($db->transaction($snapshot), 200, ['Content-Type' => 'application/json', 'Content-Disposition' => 'attachment; filename=snapshot.json']);
    }
    $from = (string) $request->string('from');
    $until = (string) $request->string('until');
    $search = trim((string) $request->string('search'));
    $page = max(1, min(100000, $request->integer('page', 1)));
    $query = $ledger()->when($from !== '', fn ($q) => $q->where('o.placed_at', '>=', $from))
        ->when($until !== '', fn ($q) => $q->where('o.placed_at', '<=', $until))
        ->when($search !== '', fn ($q) => $q->where(fn ($b) => $b->where('p.sku', 'like', "%$search%")->orWhere('o.import_key', 'like', "%$search%")->orWhere('c.code', 'like', "%$search%")));
    if ($request->boolean('csv')) {
        $handle = fopen('php://temp', 'wb+');
        $columns = ['placed_at', 'import_key', 'sku', 'code', 'units', 'returned', 'sales', 'refund', 'net', 'cogs'];
        fputcsv($handle, $columns, escape: '');
        foreach ($query->orderBy('i.id')->cursor() as $row) {
            fputcsv($handle, array_map(fn ($key) => $row->$key, $columns), escape: '');
        }
        rewind($handle);

        return new Response(stream_get_contents($handle), 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename=sales.csv']);
    }
    $totals = $db->query()->fromSub(clone $query, 'f')->selectRaw('count(*) as entries,count(distinct import_key) as orders,count(distinct code) as buyers,coalesce(sum(sales),0) as sales,coalesce(sum(refund),0) as refund,coalesce(sum(net),0) as net,coalesce(sum(cogs),0) as cogs')->first();
    $lines = $query->orderByDesc('i.id')->forPage($page, 10)->get();
    $products = $db->table('products as p')->join('stock as s', 'p.sku', '=', 's.sku')->orderBy('p.sku')->get(['p.*', 's.available']);
    $categories = $db->table('categories')->get();
    $customers = $db->table('customers')->get();
    $suppliers = $db->table('suppliers')->get();
    $analysis = null;
    $path = __DIR__.'/private/analysis.json';
    if (is_file($path) && filesize($path) < 1000000) {
        $candidate = json_decode(file_get_contents($path), true, 10);
        if (is_array($candidate) && ($candidate['source'] ?? null) === hash('sha256', $db->transaction($snapshot))
            && is_array($candidate['rank'] ?? null) && ($candidate['net'] ?? null) === $db->table('lines')->sum('net')
            && ($candidate['net'] ?? null) === $db->table('payments')->sum('amount')
            && ($candidate['cogs'] ?? null) === $db->table('lines')->sum('cogs')) {
            $analysis = $candidate;
        }
    }

    return compact('from', 'until', 'search', 'page', 'totals', 'lines', 'products', 'categories', 'customers', 'suppliers', 'analysis');
};
$write = function (string $action) use ($db, $actor, $request, $field, $number) {
    $day = now('Asia/Manila')->toDateString();
    $code = static function (string $key) use ($field) {
        $value = strtoupper($field($key));
        if (! preg_match('/^[A-Z0-9][A-Z0-9_-]{0,40}$/D', $value)) {
            throw new DomainException('Use a business key starting with a letter or number.');
        }

        return $value;
    };
    if ($action === 'customer') {
        $db->table('customers')->insert(['code' => $code('code'), 'name' => $field('name')]);

        return;
    }
    if ($action === 'sale' || $action === 'return') {
        $ref = $code('reference');
        $units = $number('units');
        if ($units > 10000) {
            throw new DomainException('Use at most 10,000 units per sale.');
        }
        if ($action === 'sale') {
            $product = $db->table('products')->find($number('product'));
            $discount = $number('discount', 0);
            $customer = $number('customer');
            if (! $product || ! $db->table('customers')->find($customer) || $discount > 99) {
                throw new DomainException('Choose a customer and product with a discount below 100 percent.');
            }
            $order = $db->table('orders')->insertGetId(['import_key' => $ref, 'placed_at' => $day, 'user_id' => $actor->id, 'customer_id' => $customer]);
            $item = $db->table('order_items')->insertGetId(['order_id' => $order, 'product_id' => $product->id, 'unit_cost' => $product->cost, 'list_price' => $product->price, 'units' => $units, 'discount_bps' => $discount * 100]);
            $line = $db->table('order_items')->find($item);
            $delta = -$units;
        } else {
            $line = $db->table('order_items')->find($number('item'));
            if (! $line || $units + $db->table('sales_returns')->where('item_id', $line->id)->sum('units') > $line->units) {
                throw new DomainException('Return exceeds remaining sale.');
            }
            $db->table('sales_returns')->insert(['item_id' => $line->id, 'units' => $units, 'resalable' => 1, 'returned_at' => $day, 'reference' => $ref]);
            $product = $db->table('products')->find($line->product_id);
            $delta = $units;
        }
        if (! $line->paid_unit_price || $delta + $db->table('stock')->where('sku', $product->sku)->value('available') < 0) {
            throw new DomainException('Insufficient inventory or zero discounted price.');
        }
        $db->table('payments')->insert(['order_id' => $line->order_id, 'reference' => $ref, 'recorded_at' => $day, 'amount' => -$delta * $line->paid_unit_price]);
        $db->table('inventory_transactions')->insert(['actor_id' => $actor->id, 'product_id' => $product->id, 'reason' => $action, 'delta' => $delta, 'reference' => $ref, 'recorded_at' => $day]);

        return;
    }
    if ($actor->role !== 'manager') {
        throw new AccessDeniedHttpException;
    }
    if ($action === 'category') {
        $db->table('categories')->insert(['name' => $field('name')]);
    } elseif ($action === 'supplier') {
        $db->table('suppliers')->insert(['name' => $field('name'), 'lead_days' => $number('days', 0)]);
    } elseif ($action === 'product' && $db->table('categories')->find($number('category')) && $db->table('suppliers')->find($number('supplier'))) {
        $db->table('products')->insert(['sku' => $code('sku'), 'name' => $field('name'), 'cost' => $number('cost', 0), 'price' => $number('price'), 'reorder_point' => $number('threshold', 0), 'category_id' => $number('category'), 'supplier_id' => $number('supplier')]);
    } elseif ($action === 'adjust' && ($product = $db->table('products')->find($number('product')))) {
        $change = $number('units') * ($request->boolean('remove') ? -1 : 1);
        if ($change + $db->table('stock')->where('sku', $product->sku)->value('available') < 0) {
            throw new DomainException('Insufficient inventory.');
        }
        $db->table('inventory_transactions')->insert(['product_id' => $product->id, 'actor_id' => $actor->id, 'reason' => 'adjustment', 'delta' => $change, 'reference' => $code('reference'), 'recorded_at' => $day]);
    } else {
        throw new DomainException('Choose valid entries.');
    }
};
