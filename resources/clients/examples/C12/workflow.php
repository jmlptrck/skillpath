<?php

const ROLES = ['attendee', 'organizer', 'door'];

function workflow(Desk $desk): void
{
    $db = $desk->db;

    if (! $desk->account) {
        return;
    }
    $desk->action('Create session', 'organizer', ['title' => 'text', 'starts' => 'datetime-local', 'capacity' => 'positive'], fn ($r) => $db->table('sessions')->insert($r));
    $desk->action('Register', 'attendee', ['session' => 'positive'], function ($r) use ($db, $desk) {
        $event = $db->table('sessions')->find($r['session']);
        $desk->check($event !== null, 'Choose a valid session.');
        $reserved = $db->table('seats')->where($r)->whereIn('state', ['confirmed', 'offered'])->count();
        $db->table('seats')->insert($r + ['participant' => $desk->account, 'state' => $reserved < $event->capacity ? 'confirmed' : 'waiting']);
    });
    $desk->action('Cancel place', 'attendee', ['id' => 'positive'], function ($r) use ($desk, $db) {
        $q = $db->table('seats')->where($r)->where('participant', $desk->account)->where('arrived', 0)->where('state', '!=', 'cancelled');
        $place = $q->first();
        $desk->check($place !== null, 'Choose your own unused place.');
        $q->update(['state' => 'cancelled']);
        if ($place->state === 'waiting') {
            return;
        }
        $next = $db->table('seats')->where('session', $place->session)->where('state', 'waiting')->orderBy('id')->first();
        if ($next) {
            $db->table('seats')->where('id', $next->id)->update(['state' => 'offered']);
        }
    });
    $desk->action('Accept offer', 'attendee', ['id' => 'positive'], function ($r) use ($desk, $db) {
        $desk->check($db->table('seats')->where($r)->where('participant', $desk->account)->where('state', 'offered')->update(['state' => 'confirmed']) === 1, 'Choose your offered place.');
    });
    $desk->action('Check in', 'door organizer', ['id' => 'positive'], function ($r) use ($desk, $db) {
        $desk->check($db->table('seats')->where($r)->where('state', 'confirmed')->where('arrived', 0)->update(['arrived' => 1]) === 1, 'Already scanned or not confirmed.');
    });
    $desk->rows('Event program', 'SELECT * FROM sessions');
    if ($desk->role === 'attendee') {
        $desk->rows('My places', 'SELECT * FROM seats WHERE participant=?', [$desk->account]);
    } else {
        $desk->rows('Attendance register', 'SELECT * FROM seats');
    }
}
