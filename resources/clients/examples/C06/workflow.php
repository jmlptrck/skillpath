<?php

const ROLES = ['worker', 'supervisor', 'payroll'];

function workflow(Desk $desk): void
{
    $db = $desk->db;

    if (! $desk->account) {
        return;
    }
    $desk->action('Clock in', 'worker', ['clock_in' => 'datetime-local'], function ($r) use ($desk, $db) {
        $desk->check(! $db->table('shifts')->where('worker', $desk->account)->where('clock_out', '>', $r['clock_in'])->exists(), 'New shift must follow the last exit.');
        $db->table('shifts')->insert($r + ['worker' => $desk->account]);
    });
    $desk->action('Clock out', 'worker', ['clock_out' => 'datetime-local', 'break_minutes' => 'integer'], function ($r) use ($desk, $db) {
        $shift = $db->table('shifts')->where('worker', $desk->account)->whereNull('clock_out')->first();
        $desk->check($shift !== null, 'Clock in first.');
        $duration = (strtotime($r['clock_out']) - strtotime($shift->clock_in)) / 60;
        $desk->check($duration > $r['break_minutes'] && $duration <= 1440, 'Check time order, break and 24-hour limit.');
        $db->table('shifts')->where('id', $shift->id)->update($r + ['minutes' => $duration - $r['break_minutes']]);
    });
    if ($desk->role === 'worker') {
        $desk->rows('My attendance', 'SELECT * FROM shifts WHERE worker=?', [$desk->account]);
    } else {
        $desk->rows('Missing exits', 'SELECT worker,clock_in FROM shifts WHERE clock_out IS NULL');
        $desk->rows('Paid minutes by start month', 'SELECT substr(clock_in,1,7) AS month,worker,sum(minutes) AS minutes FROM shifts WHERE clock_out IS NOT NULL GROUP BY month,worker');
    }
}
