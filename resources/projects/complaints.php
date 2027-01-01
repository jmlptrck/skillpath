<?php

require getenv('SKILLPATH_PRACTICE');
$db = $app['db']->connection();
$db->statement('create table complaints(id integer primary key, officer integer, resolution text, archived integer default 0)');
$db->statement('create table hearings(case_id integer references complaints(id), room text, slot text, unique(room,slot))');
$db->table('complaints')->insert(['id' => 1, 'officer' => 3]);
$db->table('hearings')->insert(['case_id' => 1, 'room' => 'A', 'slot' => '2027-02-01T10:00']);
$archive = fn (int $actor) => $db->table('complaints')->where('id', 1)->where('officer', $actor)->whereNotNull('resolution')->where('archived', 0)->update(['archived' => 1]);
if ($archive(3)) {
    throw new LogicException('Still open');
}
$db->table('complaints')->where('id', 1)->update(['resolution' => 'Fictional mediation completed']);
if ($archive(4) || ! $archive(3) || $archive(3)) {
    throw new LogicException('Invalid transition');
}
echo $db->table('complaints')->selectRaw('archived, count(*) as cases')->groupBy('archived')->get()->toJson();
