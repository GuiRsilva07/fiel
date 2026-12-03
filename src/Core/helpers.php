<?php
declare(strict_types=1);

/* ---------- Saída e formatos brasileiros ---------- */

function e(mixed $v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** R$ 1.234,56 a partir de centavos. */
function money(int $cents, bool $symbol = true): string
{
    $neg = $cents < 0;
    $s = number_format(abs($cents) / 100, 2, ',', '.');
    return ($neg ? '−' : '') . ($symbol ? 'R$ ' : '') . $s;
}

/** Valor curto para eixo de gráfico: R$ 1,2 mil. */
function money_short(int $cents): string
{
    $v = $cents / 100;
    if (abs($v) >= 1000) return 'R$ ' . number_format($v / 1000, 1, ',', '.') . ' mil';
    return 'R$ ' . number_format($v, 0, ',', '.');
}

function pct(float $v, int $dec = 0): string
{
    return number_format($v, $dec, ',', '.') . '%';
}

/** 29/11 21:41 (ou 29/11/2025 quando é de outro ano). */
function dt(?string $iso, bool $time = true): string
{
    if (!$iso) return '—';
    $ts = strtotime($iso);
    $fmt = date('Y', $ts) === date('Y') ? 'd/m' : 'd/m/Y';
    return date($fmt . ($time ? ' H:i' : ''), $ts);
}

function date_br(?string $iso): string
{
    return $iso ? date('d/m/Y', strtotime($iso)) : '—';
}

function days_label(int $d): string
{
    return $d === 1 ? '1 dia' : $d . ' dias';
}

/** "R$ 12,50", "12.5", "12,50" ou "1.234,56" → centavos. */
function parse_money(string $raw): int
{
    $s = preg_replace('/[^\d,.\-]/', '', $raw) ?? '';
    if ($s === '') return 0;
    if (str_contains($s, ',')) {
        $s = str_replace('.', '', $s);
        $s = str_replace(',', '.', $s);
    } elseif (substr_count($s, '.') > 1) {
        $s = str_replace('.', '', $s);
    }
    return (int)round((float)$s * 100);
}

function money_input(int $cents): string
{
    return number_format($cents / 100, 2, ',', '.');
}

function only_digits(string $s): string
{
    return preg_replace('/\D+/', '', $s) ?? '';
}

/** (11) 98765-4321 */
function phone_br(string $raw): string
{
    $d = only_digits($raw);
    if (str_starts_with($d, '55') && strlen($d) > 11) $d = substr($d, 2);
    if (strlen($d) === 11) return sprintf('(%s) %s-%s', substr($d, 0, 2), substr($d, 2, 5), substr($d, 7));
    if (strlen($d) === 10) return sprintf('(%s) %s-%s', substr($d, 0, 2), substr($d, 2, 4), substr($d, 6));
    return $raw;
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $a = mb_substr($parts[0] ?? '?', 0, 1);
    $b = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';
    return mb_strtoupper($a . $b);
}

function first_name(string $name): string
{
    return explode(' ', trim($name))[0] ?? $name;
}

/* ---------- Situação: o tom vem SEMPRE daqui ---------- */

/**
 * Única fonte do tom de cada situação. Tela nova usa esta função em vez de escolher cor à mão.
 * @return array{0:string,1:string} [tom, rótulo]
 */
function tone_for(string $situation): array
{
    return match ($situation) {
        'em_dia'      => ['good', 'Em dia'],
        'aberto'      => ['neutral', 'Em aberto'],
        'limite'      => ['warn', 'Perto do limite'],
        'vencido'     => ['warn', 'Vencido'],
        'atrasado'    => ['crit', 'Atrasado'],
        'bloqueado'   => ['crit', 'Bloqueado'],
        'sale'        => ['brand', 'Compra'],
        'payment'     => ['good', 'Pagamento'],
        'demo'        => ['info', 'Demonstração'],
        default       => ['neutral', ucfirst($situation)],
    };
}

function badge(string $situation): string
{
    [$tone, $label] = tone_for($situation);
    return '<span class="ds-badge" data-tone="' . e($tone) . '">' . e($label) . '</span>';
}

/* ---------- Requisição, sessão, CSRF ---------- */

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function input(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function redirect(string $to): never
{
    header('Location: ' . $to, true, 303);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = $_POST['_csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        render('pages/error', ['title' => 'Sessão expirada', 'message' => 'A página ficou aberta por muito tempo. Volte, recarregue e tente de novo.'], 'bare');
        exit;
    }
}

function flash(string $message, string $tone = 'good'): void
{
    $_SESSION['flash'][] = ['m' => $message, 't' => $tone];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function old(string $key, string $default = ''): string
{
    return e($_POST[$key] ?? $default);
}

function nonce(): string
{
    static $n = null;
    return $n ??= base64_encode(random_bytes(16));
}

function base_url(): string
{
    $env = getenv('APP_URL');
    if ($env) return rtrim($env, '/');
    $https = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}

function asset(string $path): string
{
    $file = dirname(__DIR__, 2) . '/public/assets/' . $path;
    $v = is_file($file) ? substr((string)filemtime($file), -6) : '1';
    return '/assets/' . $path . '?v=' . $v;
}

/* ---------- Visão ---------- */

function render(string $template, array $data = [], string $layout = 'app'): void
{
    $data['__template'] = $template;
    extract($data, EXTR_SKIP);
    $root = dirname(__DIR__, 2) . '/templates/';
    ob_start();
    require $root . $template . '.php';
    $content = ob_get_clean();
    require $root . 'layouts/' . $layout . '.php';
}

function partial(string $__partial, array $__data = []): void
{
    extract($__data, EXTR_SKIP);
    require dirname(__DIR__, 2) . '/templates/partials/' . $__partial . '.php';
}

function greeting(): string
{
    $h = (int)date('G');
    return $h < 12 ? 'Bom dia' : ($h < 18 ? 'Boa tarde' : 'Boa noite');
}

function not_found(): never
{
    http_response_code(404);
    render('pages/error', ['title' => 'Página não encontrada', 'message' => 'O endereço não existe ou o item foi apagado.'], current_user() ? 'app' : 'bare');
    exit;
}

function token(int $bytes = 12): string
{
    return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '=');
}

function method_label(string $m): string
{
    return match ($m) { 'pix' => 'Pix', 'dinheiro' => 'Dinheiro', 'cartao' => 'Cartão', default => $m ?: '—' };
}
