<?php

const ROLES = ['tenant', 'cashier', 'manager'];

function workflow(Desk $desk): void
{
    $db = $desk->db;

    if (! $desk->account) {
        return;
    }
    $desk->action('Assign room', 'manager', ['room' => 'text', 'tenant' => 'text', 'starts' => 'date'], function ($r) use ($desk, $db) {
        $desk->accountFor($r['tenant'], 'tenant');
        $db->table('leases')->insert($r);
    });
    $desk->action('Post entry', 'manager cashier', ['reference' => 'text', 'lease' => 'positive', 'entry' => ['rent', 'payment', 'correction'], 'centavos' => 'signed', 'note' => 'text'], function ($r) use ($desk, $db) {
        $desk->check($r['centavos'] !== 0 && ($r['entry'] === 'correction' ? $desk->role === 'manager' : $r['centavos'] > 0), 'Use positive amounts for rent and payments. Only managers post signed corrections.');
        if ($r['entry'] === 'payment') {
            $r['centavos'] = -$r['centavos'];
        }
        $db->table('ledger')->insert($r + ['posted_by' => $desk->account]);
    });
    $filter = $desk->role === 'tenant' ? ' WHERE l.tenant=?' : '';
    $args = $filter ? [$desk->account] : [];
    $desk->rows('Balances in centavos', 'SELECT l.id,l.room,l.tenant,l.starts,max(coalesce(sum(e.centavos),0),0) AS due,max(-coalesce(sum(e.centavos),0),0) AS credit FROM leases l LEFT JOIN ledger e ON e.lease=l.id'.$filter.' GROUP BY l.id', $args);
    $desk->rows('Statements and receipts', 'SELECT e.* FROM ledger e JOIN leases l ON l.id=e.lease'.$filter.' ORDER BY e.rowid DESC', $args);
}
