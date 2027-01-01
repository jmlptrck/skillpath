<?php

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

header("Content-Security-Policy: default-src 'self'; style-src 'unsafe-inline'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
if (! preg_match('/^127\.0\.0\.1:\d+$/D', $_SERVER['HTTP_HOST'] ?? '')) {
    http_response_code(403);
    exit;
}
session_name('project'.substr(hash('sha256', __DIR__), 0, 12));
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Strict', 'use_strict_mode' => true]);
$_SESSION['token'] ??= bin2hex(random_bytes(32));
require dirname(__DIR__).'/bootstrap.php';
$request = $app['request'];
$actor = $db->table('users')->find($_SESSION['account'] ?? 0);
$field = static function (string $key) use ($request) {
    $value = trim((string) $request->string($key));
    if ($value === '' || mb_strlen($value) > 100 || preg_match('/[\x00-\x1F]/', $value)) {
        throw new DomainException("Provide a short value for $key.");
    }

    return $value;
};
$number = static function (string $key, int $minimum = 1) use ($field) {
    $raw = $field($key);
    if (! preg_match('/^\d{1,8}$/D', $raw) || (int) $raw < $minimum) {
        throw new DomainException("Check the whole number for $key.");
    }

    return (int) $raw;
};
require dirname(__DIR__).'/workflow.php';
$router->get('/', function () use ($app, $actor, $roles, $title, $read) {
    $data = ['title' => $title, 'actor' => $actor, 'token' => $_SESSION['token'], 'roles' => $roles, 'message' => $_SESSION['message'] ?? ''];
    unset($_SESSION['message']);
    $result = $actor ? $read() : [];
    if ($result instanceof Response) {
        return $result;
    }

    return $app['view']->make('layout', $data + $result);
});
$router->post('/', function () use ($db, $actor, $request, $roles, $field, $write) {
    if (! hash_equals($_SESSION['token'], (string) $request->string('token'))) {
        return new Response('Reload the page.', 419);
    }
    $action = (string) $request->string('action');
    if (! $actor && $action !== 'login' || $action === 'account' && $actor?->role !== 'manager') {
        return new Response('Access denied', 403);
    }
    try {
        if ($action === 'logout') {
            session_regenerate_id(true);
            $_SESSION = [];
        } elseif ($action === 'login' || $action === 'account') {
            $name = strtolower($field('account'));
            $pass = (string) $request->string('password');
            if (! preg_match('/^[a-z0-9_-]{3,32}$/D', $name) || strlen($pass) < 12 || strlen($pass) > 72) {
                throw new DomainException('Check the account and passphrase format.');
            }
            if ($action === 'login') {
                $user = $db->table('users')->where('account', $name)->first();
                if (! $user || ! password_verify($pass, $user->password)) {
                    throw new DomainException('Check your sign-in details.');
                }
                session_regenerate_id(true);
                $_SESSION = ['account' => $user->id];
            } else {
                $role = $field('role');
                if (! in_array($role, $roles, true)) {
                    return new Response('Unknown role', 403);
                }
                $db->table('users')->insert(['account' => $name, 'password' => password_hash($pass, PASSWORD_DEFAULT), 'role' => $role]);
            }
        } else {
            $db->transaction(fn () => $write($action));
        }
        $_SESSION['message'] = 'Saved.';
    } catch (DomainException $error) {
        $_SESSION['message'] = $error->getMessage();
    } catch (UniqueConstraintViolationException) {
        $_SESSION['message'] = 'Duplicate entry. Changes rolled back.';
    }

    return new Response('', 303, ['Location' => '/']);
});
try {
    $router->dispatch($request)->send();
} catch (HttpExceptionInterface $e) {
    http_response_code($e->getStatusCode());
    echo 'Access denied or route unavailable.';
}
