<?php

const ROLES = ['customer', 'dispatcher', 'technician'];

function workflow(Desk $desk): void
{
    $db = $desk->db;

    if (! $desk->account) {
        return;
    }
    $times = ['technician' => 'text', 'starts' => 'datetime-local', 'ends' => 'datetime-local'];
    $save = function ($r) use ($desk, $db) {
        $id = $r['id'] ?? 0;
        $desk->accountFor($r['technician'], 'technician');
        $desk->check($r['starts'] < $r['ends'], 'End must follow start.');
        $conflict = $db->table('visits')->where('id', '!=', $id)->where('status', 'confirmed')
            ->where('technician', $r['technician'])->where('starts', '<', $r['ends'])->where('ends', '>', $r['starts'])->exists();
        $desk->check(! $conflict, 'Technician already booked.');
        if ($id) {
            unset($r['id']);
            $desk->check($db->table('visits')->where('id', $id)->where('status', 'confirmed')->update($r) === 1, 'Choose a confirmed visit.');
        } else {
            $db->table('visits')->insert($r + ['customer' => $desk->account]);
        }
    };
    $desk->action('Book', 'customer', $times, $save);
    $desk->action('Reschedule', 'dispatcher', ['id' => 'positive'] + $times, $save);
    $desk->action('Cancel', 'customer', ['id' => 'positive'], function ($r) use ($desk, $db) {
        $desk->check($db->table('visits')->where('id', $r['id'])->where('customer', $desk->account)->where('status', 'confirmed')->update(['status' => 'cancelled']) === 1, 'Choose your own confirmed booking.');
    });
    $desk->rows('Reserved times', "SELECT technician,starts,ends FROM visits WHERE status='confirmed' ORDER BY starts");
    if ($desk->allow('dispatcher')) {
        $desk->rows('Dispatch', 'SELECT * FROM visits');
    } else {
        $desk->rows('My calendar', 'SELECT * FROM visits WHERE '.$desk->role.'=? ORDER BY starts', [$desk->account]);
    }
}
