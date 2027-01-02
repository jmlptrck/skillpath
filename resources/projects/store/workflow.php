<?php

use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

$title = 'Pickup shop';
$roles = ['customer', 'clerk'];
$read = function () use ($actor, $request, $db) {
    $isCustomer = $actor->role === 'customer';
    $category = $request->integer('category');
    $categories = $db->table('categories')->orderBy('name')->get();
    $products = $db->table('products')->when($category, fn ($q) => $q->where('category', $category))->orderBy('name')->get();
    $sales = $db->table('sales')->when($isCustomer, fn ($q) => $q->where('customer', $actor->id))->orderByDesc('id');
    if ($request->has('order') && ! (clone $sales)->where('id', $request->integer('order'))->exists()) {
        throw new AccessDeniedHttpException;
    }
    if ($request->boolean('report')) {
        if ($actor->role !== 'manager') {
            throw new AccessDeniedHttpException;
        }
        $output = fopen('php://temp', 'w+');
        fputcsv($output, ['order_id', 'at_utc', 'status', 'amount_centavos'], escape: '');
        foreach ($sales->cursor() as $row) {
            fputcsv($output, [$row->id, $row->at, $row->status, $row->amount], escape: '');
        }
        rewind($output);

        return new Response(stream_get_contents($output), 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename=sales.csv']);
    }
    $orders = $sales->when($request->has('order'), fn ($q) => $q->where('id', $request->integer('order')))->get();
    $items = $db->table('items')->whereIn('order_id', $orders->pluck('id'))->get()->groupBy('order_id');
    $cart = $db->table('cart_lines as l')->join('products as p', 'p.id', '=', 'l.product')->where('customer', $actor->id)
        ->get(['p.name', 'p.price', 'l.*']);
    $checkout = $db->table('carts')->where('customer', $actor->id)->value('token');
    $customers = $actor->role === 'manager' ? $db->table('users as u')->leftJoin('profiles as p', 'u.id', '=', 'p.customer')
        ->where('u.role', 'customer')->get(['u.id', 'u.account', 'p.display']) : [];

    return compact('category', 'categories', 'products', 'orders', 'items', 'cart', 'checkout', 'customers');
};
$write = function (string $action) use ($db, $actor, $request, $field, $number) {
    if ($actor->role === 'manager') {
        if ($action === 'category') {
            $db->table('categories')->insert(['name' => $field('name')]);

            return;
        }
        if ($action === 'product' && $db->table('categories')->find($number('category'))) {
            $db->table('products')->insert(['name' => $field('name'), 'category' => $number('category'), 'price' => $number('price'), 'stock' => $number('stock', 0)]);

            return;
        }
        if ($action === 'restock') {
            $p = $db->table('products')->where('id', $number('product'));
            if (! $p->exists()) {
                throw new DomainException('Unknown product.');
            }
            $p->increment('stock', $number('extra', 0), ['price' => $number('price')]);

            return;
        }
        if ($action === 'profile' && $db->table('users')->where('role', 'customer')->find($number('customer'))) {
            $db->table('profiles')->updateOrInsert(['customer' => $number('customer')], ['display' => $field('display')]);

            return;
        }
    }
    if ($action === 'advance' && in_array($actor->role, ['manager', 'clerk'], true)) {
        $prior = $field('prior');
        $next = match ($prior) {
            'Paid' => 'Packed','Packed' => 'Collected',default => throw new DomainException('Order already collected.')
        };
        if ($db->table('orders')->where('id', $number('order'))->where('status', $prior)->update(['status' => $next]) !== 1) {
            throw new DomainException('Check the current order state.');
        }

        return;
    }
    if ($actor->role !== 'customer') {
        throw new AccessDeniedHttpException;
    }
    $customer = $actor->id;
    if ($action === 'cart') {
        $product = $number('product');
        $units = $number('units', 0);
        $item = $db->table('products')->find($product);
        if (! $item || $item->stock < $units || $units > 1000) {
            throw new DomainException('Check available units. Maximum 1,000 per product.');
        }
        $db->table('carts')->updateOrInsert(compact('customer'), ['token' => bin2hex(random_bytes(24))]);
        $key = compact('customer', 'product');
        if ($units) {
            $db->table('cart_lines')->updateOrInsert($key, compact('units'));
        } else {
            $db->table('cart_lines')->where($key)->delete();
        }

        return;
    }
    if ($action === 'checkout') {
        $token = $field('checkout');
        if ($db->table('orders')->where(compact('customer', 'token'))->exists()) {
            return;
        }
        if (! $db->table('carts')->where(compact('customer', 'token'))->exists()) {
            throw new DomainException('Refresh the changed cart.');
        }
        $lines = $db->table('cart_lines')->where('customer', $customer)->get();
        $amount = 0;
        if ($lines->isEmpty()) {
            throw new DomainException('Cart is empty.');
        }
        $id = $db->table('orders')->insertGetId(compact('customer', 'token'));
        foreach ($lines as $line) {
            $item = $db->table('products')->find($line->product);
            if (! $db->table('products')->where('id', $line->product)->where('stock', '>=', $line->units)->decrement('stock', $line->units)) {
                throw new DomainException('Insufficient inventory. Review cart.');
            }
            $amount += $item->price * $line->units;
            $db->table('items')->insert(['order_id' => $id, 'product' => $item->id, 'title' => $item->name, 'price' => $item->price, 'units' => $line->units]);
        }
        if ((string) $amount !== $field('quote')) {
            throw new DomainException('Price changed. Check the new total before confirming.');
        }
        $db->table('cart_lines')->where('customer', $customer)->delete();
        $db->table('carts')->where('customer', $customer)->delete();

        return;
    }
    throw new AccessDeniedHttpException;
};
