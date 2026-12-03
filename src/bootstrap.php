<?php
declare(strict_types=1);

date_default_timezone_set(getenv('TZ') ?: 'America/Sao_Paulo');
mb_internal_encoding('UTF-8');

require __DIR__ . '/Core/db.php';
require __DIR__ . '/Core/helpers.php';
require __DIR__ . '/Core/auth.php';
require __DIR__ . '/Core/pix.php';
require __DIR__ . '/Core/ledger.php';
require __DIR__ . '/Core/seed.php';

$secure = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
session_name('fiel');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
session_start();

// Política de conteúdo: script e estilo só do próprio site; script de tela leva o nonce.
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-" . nonce() . "'; style-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self' https://wa.me https://api.whatsapp.com");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
