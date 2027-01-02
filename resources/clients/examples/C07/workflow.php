<?php

const ROLES = ['member', 'librarian'];

function workflow(Desk $desk): void
{
    $db = $desk->db;

    if (! $desk->account) {
        return;
    }
    $desk->action('Add copy', 'librarian', ['accession' => 'text', 'title' => 'text'], fn ($r) => $db->table('copies')->insert($r));
    $desk->action('Issue copy', 'librarian', ['accession' => 'text', 'member' => 'text', 'due' => 'date'], function ($r) use ($db, $desk) {
        $desk->accountFor($r['member'], 'member');
        $db->table('loans')->insert($r);
    });
    $desk->action('Receive copy', 'librarian', ['accession' => 'text'], function ($r) use ($desk, $db) {
        $desk->check($db->table('loans')->where($r)->whereNull('returned')->update(['returned' => date('Y-m-d')]) === 1, 'No active loan for this copy.');
    });
    $desk->rows('Available copies', 'SELECT * FROM copies WHERE accession NOT IN (SELECT accession FROM loans WHERE returned IS NULL)');
    if ($desk->role === 'member') {
        $desk->rows('My loans', 'SELECT * FROM loans WHERE member=?', [$desk->account]);
    } else {
        $desk->rows('Overdue · print this page', 'SELECT * FROM loans WHERE returned IS NULL AND due<? ORDER BY due', [date('Y-m-d')]);
        $desk->rows('Active loans', 'SELECT * FROM loans WHERE returned IS NULL');
    }
}
