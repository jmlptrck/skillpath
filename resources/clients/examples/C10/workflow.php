<?php

const ROLES = ['clerk', 'mediator', 'administrator'];

function workflow(Desk $desk): void
{
    $db = $desk->db;

    $desk->action('Register fictional case', 'clerk administrator', ['complainant' => 'text', 'respondent' => 'text', 'category' => ['noise', 'property', 'other'], 'opened' => 'date', 'mediator' => 'text'], function ($r) use ($desk, $db) {
        $desk->accountFor($r['mediator'], 'mediator');
        $db->table('cases')->insert($r);
    });
    $assigned = function ($id) use ($desk, $db) {
        $q = $db->table('cases')->where('id', $id)->whereNull('resolution');
        if ($desk->role === 'mediator') {
            $q->where('mediator', $desk->account);
        }
        $desk->check($q->exists(), 'Select an open assigned case.');

        return $q;
    };
    $desk->action('Schedule hearing', 'mediator administrator', ['case_id' => 'positive', 'scheduled' => 'datetime-local', 'notes' => 'text'], function ($r) use ($assigned, $db) {
        $assigned($r['case_id']);
        $db->table('hearings')->insert($r);
    });
    $desk->action('Resolve case', 'mediator administrator', ['id' => 'positive', 'resolution' => 'text'], fn ($r) => $assigned($r['id'])->update(['resolution' => $r['resolution']]));
    $desk->rows('Monthly public summary', 'SELECT substr(opened,1,7) AS month,category,count(*) AS cases FROM cases GROUP BY month,category ORDER BY month DESC');
    if ($desk->account) {
        $filter = $desk->role === 'mediator' ? ' WHERE c.mediator=?' : '';
        $args = $filter ? [$desk->account] : [];
        $desk->rows('Case register', 'SELECT c.* FROM cases c'.$filter, $args);
        $desk->rows('Hearing history', 'SELECT h.* FROM hearings h JOIN cases c ON h.case_id=c.id'.$filter, $args);
    }
}
