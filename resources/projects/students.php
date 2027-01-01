<?php

require getenv('SKILLPATH_PRACTICE');
$db = $app['db']->connection();
$db->statement('create table students (id integer primary key, name text not null)');
$db->statement('create table courses (id integer primary key, title text not null)');
$db->statement('create table subjects (id integer primary key, course integer references courses(id), title text)');
$db->statement('create table enrollments (student integer references students(id), subject integer references subjects(id), term text, primary key(student,subject,term))');
$db->table('students')->insert(['id' => 1, 'name' => 'Luna Reyes']);
$db->table('courses')->insert(['id' => 1, 'title' => 'Computing']);
foreach (['Databases', 'Web'] as $i => $title) {
    $db->table('subjects')->insert(['id' => $i + 1, 'course' => 1, 'title' => $title]);
    $db->table('enrollments')->insert(['student' => 1, 'subject' => $i + 1, 'term' => 'A']);
}
$roster = $db->table('enrollments')->join('students', 'students.id', '=', 'student')->where('term', 'A');
if ((clone $roster)->count() !== 2 || (clone $roster)->distinct()->count('student') !== 1) {
    throw new LogicException('Wrong grain');
}
echo $roster->where('name', 'like', 'Luna%')->orderBy('subject')->forPage(1, 10)->get()->toJson();
