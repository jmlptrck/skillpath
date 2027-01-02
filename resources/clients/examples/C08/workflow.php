<?php

const ROLES = ['patient', 'receptionist', 'dentist'];

function workflow(Desk $desk): void
{
    $db = $desk->db;

    if (! $desk->account) {
        return;
    }
    $slot = ['chair' => ['1', '2'], 'slot' => 'datetime-local'];
    $reserve = function ($r) use ($db, $desk) {
        $desk->check(str_ends_with($r['slot'], ':00') || str_ends_with($r['slot'], ':30'), 'Choose the start of a half-hour slot.');
        if (isset($r['patient'])) {
            $desk->accountFor($r['patient'], 'patient');
            $desk->accountFor($r['dentist'], 'dentist');
        }
        $db->table('schedule')->insert($r);
    };
    $desk->action('Reserve visit', 'receptionist', $slot + ['patient' => 'text', 'dentist' => 'text'], $reserve);
    $desk->action('Block maintenance', 'receptionist', $slot, $reserve);
    $desk->action('Cancel reservation', 'receptionist', ['id' => 'positive'], function ($r) use ($desk, $db) {
        $desk->check($db->table('schedule')->where($r)->where('cancelled', 0)->update(['cancelled' => 1]) === 1, 'Choose an active slot.');
    });
    if ($desk->role === 'receptionist') {
        $desk->rows('Half-hour appointments and maintenance', 'SELECT * FROM schedule ORDER BY slot');
    } else {
        $desk->rows('My appointments', 'SELECT * FROM schedule WHERE '.$desk->role.'=? ORDER BY slot', [$desk->account]);
    }
}
