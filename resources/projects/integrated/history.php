<?php

// Run only in the separate exercise directory. Rebuild a deterministic ledger in memory.
require getenv('SKILLPATH_PRACTICE');
$db = $app['db']->connection();
foreach (['schema.sql', 'fixture.sql'] as $name) {
    $db->getPdo()->exec(file_get_contents(__DIR__.'/'.$name));
}
$db->transaction(function () use ($db) {
    foreach (range(3, 42) as $id) {
        $db->insert('insert into customers values(?,?,?)', [$id, sprintf('C%03d', $id), "Shop $id"]);
    }
    $start = new DateTimeImmutable('2026-01-05');
    foreach ([1, 2] as $sku) {
        $db->insert("insert into inventory_transactions(product_id,actor_id,delta,reason,reference,recorded_at) values(?,1,?,'adjustment',?,'2026-01-04')", [$sku, 1200, "receipt-$sku"]);
    }
    for ($day = 0; $day < 182; $day++) {
        $date = $start->modify("+$day days")->format('Y-m-d');
        $buyer = $day % 3 === 0 ? 1 + $day % 5 : 6 + ($day * 13) % 37;
        $order = $db->table('orders')->insertGetId(['customer_id' => $buyer, 'user_id' => 2, 'placed_at' => $date, 'import_key' => "day-$day"]);
        foreach ([1, 2] as $sku) {
            $units = ($sku === 2 ? 3 : 1) + ($day * $sku % 4) + ($day % 7 >= 5 ? 2 : 0);
            if ($day === 148 && $sku === 1) {
                $units = 35;
            }
            $db->insert('insert into order_items(order_id,product_id,units,unit_cost,list_price,discount_bps) select ?,id,?,cost,price,? from products where id=?', [$order, $units, $day % 10 ? 0 : 1000, $sku]);
            $db->insert("insert into inventory_transactions(product_id,actor_id,delta,reason,reference,recorded_at) values(?,2,?,'sale',?,?)", [$sku, -$units, "order-$order-$sku", $date]);
        }
        $db->insert('insert into payments(order_id,amount,reference,recorded_at) select order_id,sum(net),?,? from lines where order_id=? group by order_id', ["payment-$order", $date, $order]);
    }
    $db->update("update products set reorder_point=450 where sku='B'");
});
$lines = $db->select('select o.id as ticket, o.placed_at as day, c.code as customer, p.sku, i.units, l.net, l.cogs
    from lines l join orders o on l.order_id=o.id join customers c on c.id=o.customer_id
    join products p on p.id=l.product_id join order_items i on i.order_id=o.id and i.product_id=p.id
    where o.placed_at >= ? order by o.id, p.sku', ['2026-01-05']);
$stock = $db->select('select s.sku,s.available,p.reorder_point from stock s join products p on s.sku=p.sku order by s.sku');
$source = json_encode(['version' => 1, 'lines' => $lines, 'stock' => $stock], JSON_THROW_ON_ERROR);
if (($argv[1] ?? '') !== 'view') {
    echo $source;
    exit;
}
$report = json_decode(file_get_contents(__DIR__.'/history.json'), true, 12, JSON_THROW_ON_ERROR);
if ($report['version'] !== 1 || ! hash_equals(hash('sha256', $source), $report['source']) || $report['stock'] !== json_decode(json_encode($stock), true)) {
    throw new DomainException('Stale snapshot or inventory mismatch');
}
foreach (['2026-01-05', '2026-06-08'] as $from) {
    $summary = $report['periods'][$from];
    $controls = $db->selectOne('select sum(l.net) as revenue, sum(l.net-l.cogs) as profit,
        count(distinct o.customer_id) as customers, count(distinct o.id) as orders
        from lines l join orders o on o.id=l.order_id where o.placed_at>=?', [$from]);
    $paid = $db->table('payments')->where('recorded_at', '>=', $from)->sum('amount');
    foreach ($controls as $field => $expected) {
        if (($summary[$field] ?? null) !== $expected) {
            throw new DomainException('Mismatch in '.$field);
        }
    }
    if ($paid !== $controls->revenue) {
        throw new DomainException('Blocked publication. Check ticket joins, periods and payments.');
    }
}
$html = $app['view']->file(__DIR__.'/history.blade.php', ['report' => $report])->render();
$out = fopen(__DIR__.'/history.html', 'x');
if (! $out) {
    throw new RuntimeException('Choose a fresh output directory');
}
fwrite($out, $html);
fclose($out);
echo "Finance and inventory checks passed.\n";
