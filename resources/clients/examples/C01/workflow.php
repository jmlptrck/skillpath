<?php

const ROLES = ['owner', 'barista'];

function workflow(Desk $desk): void
{
    $db = $desk->db;

    $desk->action('Publish drink', 'owner', ['category' => 'text', 'drink' => 'text', 'size' => 'text', 'price_php' => 'positive', 'begins' => 'date', 'expires' => 'date'], function ($r) use ($desk, $db) {
        $desk->check($r['begins'] <= $r['expires'], 'Check campaign dates.');
        $db->table('drinks')->insert($r);
    });
    $desk->action('Set availability', 'owner barista', ['id' => 'positive', 'available' => ['yes', 'no']], function ($r) use ($db, $desk) {
        $desk->check($db->table('drinks')->where('id', $r['id'])->update(['available' => $r['available']]) === 1, 'Choose a drink ID.');
    });
    $desk->action('Opening hours', 'owner', ['day' => 'text', 'hours' => 'text'], fn ($r) => $db->table('hours')->updateOrInsert(['day' => $r['day']], $r));
    $desk->rows('Opening hours', 'SELECT * FROM hours');
    $desk->rows('Today’s menu', "SELECT category,drink,size,price_php FROM drinks WHERE available='yes' AND ? BETWEEN begins AND expires ORDER BY category,drink", [date('Y-m-d')]);
    if ($desk->account) {
        $desk->rows('Staff inventory', 'SELECT * FROM drinks');
    }
}
