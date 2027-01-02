<?php

use Illuminate\Database\Connection;
use Illuminate\Http\Request;

final class Desk
{
    public array $forms = [];

    public array $tables = [];

    public bool $handled = false;

    public string $account;

    public string $role;

    public function __construct(public Connection $db, public Request $request, ?object $user)
    {
        $this->account = $user->account ?? '';
        $this->role = $user->role ?? 'guest';
    }

    public function allow(string $roles): bool
    {
        return in_array($this->role, explode(' ', $roles), true);
    }

    public function check(bool $ok, string $error): void
    {
        if (! $ok) {
            throw new DomainException($error);
        }
    }

    public function accountFor(string $account, string $role): string
    {
        $this->check($this->db->table('users')->where(compact('account', 'role'))->exists(), "Choose an existing $role account.");

        return $account;
    }

    public function rows(string $title, string $sql, array $bindings = []): void
    {
        if ($this->request->isMethod('GET')) {
            $this->tables[$title] = $this->db->select($sql, $bindings);
        }
    }

    public function action(string $label, string $roles, array $fields, Closure $apply): void
    {
        if (! $this->allow($roles)) {
            return;
        }
        $this->forms[$label] = $fields;
        if (! $this->request->isMethod('POST') || $this->request->input('action') !== $label) {
            return;
        }
        $this->check(! $this->handled, 'Choose only one action.');
        $this->handled = true;
        $values = [];
        foreach ($fields as $name => $kind) {
            $value = $this->request->input($name);
            $this->check(is_string($value) && trim($value) !== '' && mb_strlen($value) <= 180, "Check $name.");
            $value = trim($value);
            if (is_array($kind)) {
                $this->check(in_array($value, $kind, true), "Choose a listed $name.");
            } elseif (in_array($kind, ['positive', 'integer', 'signed'], true)) {
                $n = filter_var($value, FILTER_VALIDATE_INT);
                $this->check($n !== false && abs($n) <= 100000000 && ($kind === 'signed' || $n >= ($kind === 'positive' ? 1 : 0)), "Check the integer range for $name.");
                $value = $n;
            } elseif (in_array($kind, ['date', 'datetime-local', 'month'], true)) {
                $pattern = match ($kind) {
                    'date' => 'Y-m-d','month' => 'Y-m',default => 'Y-m-d\TH:i'
                };
                $stamp = DateTimeImmutable::createFromFormat('!'.$pattern, $value);
                $this->check($stamp && $stamp->format($pattern) === $value, "Check the date for $name.");
            }
            $values[$name] = $value;
        }
        $apply($values);
    }
}
