<?php
declare(strict_types=1);

function current_user(): ?array
{
    static $user = false;
    if ($user !== false) return $user;
    $id = $_SESSION['uid'] ?? null;
    $user = $id ? one('SELECT u.*, s.name AS store_name FROM users u JOIN stores s ON s.id = u.store_id WHERE u.id = ?', [$id]) : null;
    return $user;
}

function current_store(): array
{
    static $store = null;
    $u = require_login();
    return $store ??= one('SELECT * FROM stores WHERE id = ?', [$u['store_id']]);
}

function store_id(): int
{
    return (int)require_login()['store_id'];
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '/painel';
        redirect('/entrar');
    }
    return $u;
}

function require_owner(): void
{
    if ((require_login()['role'] ?? '') !== 'owner') {
        flash('Só o dono da conta pode fazer isso.', 'warn');
        redirect('/painel');
    }
}

function login_user(int $id): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = $id;
    unset($_SESSION['csrf']);
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool)$p['secure'], (bool)$p['httponly']);
    }
    session_destroy();
}

/** Limite simples contra força bruta: 8 tentativas por IP a cada 10 minutos. */
function login_throttled(): bool
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0';
    q("DELETE FROM login_attempts WHERE created_at < datetime('now','-10 minutes')");
    return (int)scalar('SELECT COUNT(*) FROM login_attempts WHERE ip = ?', [$ip]) >= 8;
}

function login_failed(): void
{
    q('INSERT INTO login_attempts (ip) VALUES (?)', [$_SERVER['REMOTE_ADDR'] ?? '0']);
}
