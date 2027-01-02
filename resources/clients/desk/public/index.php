<?php

use Illuminate\Database\QueryException;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

if (PHP_SAPI !== 'cli-server' || ! preg_match('/^127\.0\.0\.1:\d+$/D', $_SERVER['HTTP_HOST'] ?? '')) {
    http_response_code(403);
    exit;
}
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
session_name('client'.substr(hash('sha256', __DIR__), 0, 16));
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Strict', 'use_strict_mode' => true]);
$_SESSION['token'] ??= bin2hex(random_bytes(32));
require dirname(__DIR__).'/boot.php';
$router = $app['router'];
$router->get('/', function () use ($app, $db, $brief, $request) {
    $actor = $db->table('users')->where('account', $_SESSION['account'] ?? '')->first();
    $desk = new Desk($db, $request, $actor);
    workflow($desk);
    if (isset($desk->tables['Monthly public summary']) && $request->boolean('csv')) {
        $stream = fopen('php://temp', 'w+');
        fputcsv($stream, ['month', 'category', 'cases'], escape: '');
        foreach ($desk->tables['Monthly public summary'] as $record) {
            fputcsv($stream, (array) $record, escape: '');
        }
        rewind($stream);

        return new Response(stream_get_contents($stream), 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="monthly.csv"']);
    }
    $token = $_SESSION['token'];
    $message = $_SESSION['message'] ?? null;
    unset($_SESSION['message']);

    return new Response($app['view']->make('home', compact('desk', 'token', 'message', 'brief'))->render());
});
$router->post('/', function () use ($db, $request) {
    if (! hash_equals($_SESSION['token'], (string) $request->string('_token'))) {
        return new Response('Refresh this form.', 419);
    }
    try {
        $action = $request->input('action');
        if ($action === 'Sign in') {
            $account = $request->string('account')->toString();
            $actor = $db->table('users')->where('account', $account)->first();
            if (! $actor || ! password_verify((string) $request->string('password'), $actor->password)) {
                throw new DomainException('Check the practice account and password.');
            }
            session_regenerate_id(true);
            $_SESSION = ['account' => $actor->account];
        } elseif ($action === 'Sign out') {
            session_regenerate_id(true);
            $_SESSION = [];
        } else {
            $db->transaction(function () use ($request, $db) {
                $actor = $db->table('users')->where('account', $_SESSION['account'] ?? '')->first();
                if (! $actor) {
                    throw new DomainException('Sign in first.');
                }
                $desk = new Desk($db, $request, $actor);
                workflow($desk);
                $desk->check($desk->handled, 'This action is unavailable for your role.');
            });
            $_SESSION['message'] = 'Saved.';
        }
    } catch (DomainException $error) {
        $_SESSION['message'] = $error->getMessage();
    } catch (QueryException $error) {
        $_SESSION['message'] = 'Check for a duplicate, missing reference or invalid quantity. No changes saved.';
    }

    return new Response('', 303, ['Location' => '/']);
});
try {
    $router->dispatch($request)->send();
} catch (HttpExceptionInterface $error) {
    http_response_code($error->getStatusCode());
    echo 'Unknown page or method.';
}
