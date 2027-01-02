<?php

const ROLES = ['student', 'adviser', 'registrar'];

function workflow(Desk $desk): void
{
    $db = $desk->db;

    if (! $desk->account) {
        return;
    }
    $desk->action('Open section', 'registrar', ['term' => 'text', 'subject' => 'text', 'code' => 'text', 'prerequisite' => 'text', 'capacity' => 'positive'], fn ($r) => $db->table('sections')->insert($r));
    $desk->action('Record credit', 'registrar', ['student' => 'text', 'subject' => 'text'], function ($r) use ($db, $desk) {
        $desk->accountFor($r['student'], 'student');
        $db->table('completions')->insert($r);
    });
    $desk->action('Register', 'student', ['section' => 'positive'], function ($r) use ($desk, $db) {
        $section = $db->table('sections')->find($r['section']);
        $desk->check($section !== null, 'Unknown section.');
        $desk->check($section->prerequisite === 'none' || $db->table('completions')->where(['subject' => $section->prerequisite, 'student' => $desk->account])->exists(), 'Prerequisite credit required.');
        $count = $db->table('registrations')->where($r)->where('state', 'active')->count();
        $db->table('registrations')->insert($r + ['student' => $desk->account, 'state' => $count < $section->capacity ? 'active' : 'waiting']);
    });
    $desk->action('Drop my registration', 'student', ['id' => 'positive'], function ($r) use ($desk, $db) {
        $reg = $db->table('registrations')->where($r)->where('student', $desk->account)->where('state', '!=', 'dropped')->first();
        $desk->check($reg !== null, 'Choose your own current registration.');
        $db->table('registrations')->where($r)->update(['state' => 'dropped']);
        if ($reg->state === 'active') {
            $next = $db->table('registrations')->where('section', $reg->section)->where('state', 'waiting')->orderBy('id')->first();
            if ($next) {
                $db->table('registrations')->where('id', $next->id)->update(['state' => 'active']);
            }
        }
    });
    $desk->rows('Sections · enter none for no prerequisite', 'SELECT * FROM sections');
    if ($desk->role === 'student') {
        $desk->rows('My registrations', 'SELECT * FROM registrations WHERE student=?', [$desk->account]);
    } else {
        $desk->rows('Registration history', 'SELECT * FROM registrations');
    }
}
