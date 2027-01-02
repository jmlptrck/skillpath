<?php

const ROLES = ['editor', 'member'];

function workflow(Desk $desk): void
{
    $db = $desk->db;

    $desk->action('Write post', 'editor', ['kind' => ['announcement', 'event'], 'title' => 'text', 'body' => 'text', 'state' => ['draft', 'published'], 'publish_at' => 'datetime-local'], fn ($r) => $db->table('posts')->insert($r + ['author' => $desk->account]));
    $desk->action('Schedule draft', 'editor', ['id' => 'positive', 'publish_at' => 'datetime-local'], function ($r) use ($db, $desk) {
        $desk->check($db->table('posts')->where('id', $r['id'])->where('state', 'draft')->update(['state' => 'published', 'publish_at' => $r['publish_at']]) === 1, 'Select a draft.');
    });
    $desk->action('Retire my publishing access', 'editor', ['confirm' => ['retire']], fn () => $db->table('users')->where('account', $desk->account)->update(['role' => 'member']));
    $desk->rows('Announcements and events', "SELECT kind,title,body,author,publish_at FROM posts WHERE state='published' AND publish_at<=? ORDER BY publish_at DESC", [date('Y-m-d\TH:i')]);
    if ($desk->allow('editor')) {
        $desk->rows('Editorial queue', 'SELECT * FROM posts');
    }
}
