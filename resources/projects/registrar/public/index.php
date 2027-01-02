<?php

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

header('Cache-Control: no-store');
header('Content-Security-Policy: default-src \'self\'; style-src \'unsafe-inline\'; frame-ancestors \'none\'; base-uri \'none\'; form-action \'self\'');
if (! preg_match('/^127\.0\.0\.1:\d+$/D', $_SERVER['HTTP_HOST'] ?? '')) {
    http_response_code(403);
    exit;
}
session_name('campus'.substr(hash('sha256', __DIR__), 0, 12));
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Strict', 'use_strict_mode' => true]);
$_SESSION['token'] ??= bin2hex(random_bytes(32));
require dirname(__DIR__).'/bootstrap.php';
$request = $app['request'];
$actor = $db->table('users')->find($_SESSION['account'] ?? 0);
$router->get('/', function () use ($db, $actor, $request, $app) {
    $page = max(1, min(100000, $request->integer('page', 1)));
    $term = $request->string('term', '2026-A')->toString();
    $search = $request->string('search')->trim()->limit(60)->toString();
    $filter = $request->string('status')->toString();
    $error = $_SESSION['message'] ?? null;
    unset($_SESSION['message']);
    $token = $_SESSION['token'];
    $data = compact('actor', 'term', 'page', 'search', 'filter', 'error', 'token');
    if ($actor) {
        $directory = $db->table('students')->join('users', 'students.user_id', '=', 'users.id')
            ->select('students.*', 'users.account')->orderBy('name')->orderBy('students.id');
        $enrolled = $db->table('enrollments as e')->join('students as s', 'e.student_id', '=', 's.id')
            ->join('subjects as j', 'e.subject_id', '=', 'j.id')->join('courses as c', 'j.course_id', '=', 'c.id')
            ->where('e.term', $term);
        if ($actor->role === 'student') {
            $directory->where('user_id', $actor->id);
            $enrolled->where('s.user_id', $actor->id);
        }
        if ($search !== '') {
            $directory->where(fn ($q) => $q->where('name', 'like', "%$search%")->orWhere('account', 'like', "%$search%"));
        }
        if (in_array($filter, ['0', '1'], true)) {
            $directory->where('active', (int) $filter);
        }
        $data['total'] = (clone $directory)->count();
        $data['students'] = $directory->forPage($page, 10)->get();
        $data['subjects'] = $db->table('subjects as j')->join('courses as c', 'j.course_id', '=', 'c.id')
            ->select('j.id', 'j.title', 'c.title as course')->orderBy('course')->orderBy('j.title')->get();
        $data['courses'] = $db->table('courses')->orderBy('title')->get();
        $data['rows'] = $enrolled->select('s.id', 's.name', 'c.title as course', 'j.title as subject')->orderBy('s.name')->get();
        if ($request->boolean('report')) {
            $file = fopen('php://temp', 'w+');
            fputcsv($file, ['student_id', 'name', 'course', 'subject', 'term'], escape: '');
            foreach ($data['rows'] as $row) {
                $values = [$row->id, $row->name, $row->course, $row->subject, $term];
                fputcsv($file, array_map(fn ($v) => preg_match('/^\s*[=+@-]/u', (string) $v) ? "'".$v : $v, $values), escape: '');
            }
            rewind($file);

            return new Response(stream_get_contents($file), 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename=roster.csv']);
        }
    }

    return $app['view']->make('campus', $data);
});
$router->post('/', function () use ($request, $actor, $db) {
    if (! hash_equals($_SESSION['token'], (string) $request->string('token'))) {
        return new Response('Refresh the form.', 419);
    }
    $action = (string) $request->string('action');
    if ($action === 'logout') {
        $_SESSION = [];
        session_regenerate_id(true);

        return new Response('', 303, ['Location' => '/']);
    }
    if ($actor && $actor->role !== 'registrar' || ! $actor && ! in_array($action, ['login', 'register'], true)) {
        return new Response('Access denied', 403);
    }
    $field = static function (string $key) use ($request) {
        $text = trim((string) $request->string($key));
        if ($text === '' || mb_strlen($text) > 80 || preg_match('/[\x00-\x1f]/', $text)) {
            throw new DomainException('Enter a short, nonempty '.$key.'.');
        }

        return $text;
    };
    try {
        $db->transaction(function () use ($db, $request, $action, $field) {
            if (in_array($action, ['login', 'register', 'lecturer'], true)) {
                $account = strtolower($field('account'));
                $password = (string) $request->string('password');
                if (! preg_match('/^[a-z0-9_-]{3,32}$/D', $account) || strlen($password) < 12 || strlen($password) > 72) {
                    throw new DomainException('Check the account format and passphrase length.');
                }
                if ($action === 'login') {
                    $user = $db->table('users')->where('account', $account)->first();
                    if (! $user || ! password_verify($password, $user->password)) {
                        throw new DomainException('Check your sign-in details.');
                    }
                    session_regenerate_id(true);
                    $_SESSION = ['account' => $user->id];
                } else {
                    $id = $db->table('users')->insertGetId(['account' => $account, 'role' => $action === 'register' ? 'student' : 'lecturer', 'password' => password_hash($password, PASSWORD_DEFAULT)]);
                    if ($action === 'register') {
                        $db->table('students')->insert(['user_id' => $id, 'name' => $field('name')]);
                    }
                }

                return;
            }
            $student = $db->table('students')->find($request->integer('student'));
            $subject = $db->table('subjects')->find($request->integer('subject'));
            $course = $db->table('courses')->find($request->integer('course'));
            if ($action === 'profile' && $student) {
                $db->table('students')->where('id', $student->id)->update(['name' => $field('name'), 'active' => (int) $request->boolean('active')]);
            } elseif ($action === 'course' || $action === 'subject' && $course) {
                $table = $action === 'course' ? 'courses' : 'subjects';
                $data = ['title' => $field('title')];
                if ($action === 'subject') {
                    $data['course_id'] = $course->id;
                }
                if ($request->integer('edit')) {
                    $query = $db->table($table)->where('id', $request->integer('edit'));
                    if (! $query->exists() || ($action === 'subject' && (int) $query->value('course_id') !== $course->id)) {
                        throw new DomainException('Check the original catalog entry.');
                    }
                    $query->update($data);
                } else {
                    $db->table($table)->insert($data);
                }
            } elseif ($action === 'enroll' && $student?->active && $subject && preg_match('/^\d{4}-[A-Z]$/D', $field('term'))) {
                $db->table('enrollments')->insert(['student_id' => $student->id, 'subject_id' => $subject->id, 'term' => $field('term')]);
            } else {
                throw new DomainException('Check the term, active student and catalog selection.');
            }
        });
        $_SESSION['message'] = 'Saved.';
    } catch (UniqueConstraintViolationException) {
        $_SESSION['message'] = 'Duplicate entry. No records changed.';
    } catch (DomainException $e) {
        $_SESSION['message'] = $e->getMessage();
    }

    return new Response('', 303, ['Location' => '/?term='.rawurlencode((string) $request->string('term', '2026-A'))]);
});
try {
    $router->dispatch($request)->send();
} catch (HttpExceptionInterface $e) {
    http_response_code($e->getStatusCode());
    echo 'Route unavailable.';
}
