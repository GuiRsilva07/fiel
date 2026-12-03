<?php
declare(strict_types=1);

/**
 * Saldo de cada cliente, com o vencido calculado em ordem de compra (o pagamento quita a compra mais antiga primeiro).
 * Devolve [customer_id => resumo].
 */
function ledger_for_store(int $storeId, ?int $customerId = null): array
{
    $params = [$storeId];
    $where = 'c.store_id = ?';
    if ($customerId) { $where .= ' AND c.id = ?'; $params[] = $customerId; }

    $customers = all("SELECT c.* FROM customers c WHERE $where ORDER BY c.name", $params);
    $entries = all("SELECT e.customer_id, e.kind, e.amount_cents, e.due_date, e.created_at FROM entries e
                    JOIN customers c ON c.id = e.customer_id WHERE $where ORDER BY e.created_at, e.id", $params);
    $lastReminders = [];
    foreach (all("SELECT r.customer_id, MAX(r.created_at) AS last FROM reminders r JOIN customers c ON c.id = r.customer_id WHERE $where GROUP BY r.customer_id", $params) as $r) {
        $lastReminders[$r['customer_id']] = $r['last'];
    }

    $by = [];
    foreach ($entries as $e) $by[$e['customer_id']][] = $e;

    $today = date('Y-m-d');
    $out = [];
    foreach ($customers as $c) {
        $list = $by[$c['id']] ?? [];
        $sales = 0; $paid = 0; $lastPayment = null; $lastSale = null;
        foreach ($list as $e) {
            if ($e['kind'] === 'sale') { $sales += $e['amount_cents']; $lastSale = $e['created_at']; }
            else { $paid += $e['amount_cents']; $lastPayment = $e['created_at']; }
        }
        $pool = $paid; $overdue = 0; $oldestDue = null; $nextDue = null;
        foreach ($list as $e) {
            if ($e['kind'] !== 'sale') continue;
            $open = $e['amount_cents'] - min($pool, $e['amount_cents']);
            $pool = max(0, $pool - $e['amount_cents']);
            if ($open <= 0) continue;
            $due = $e['due_date'] ?: $today;
            if ($due < $today) { $overdue += $open; $oldestDue ??= $due; }
            else { $nextDue = $nextDue === null ? $due : min($nextDue, $due); }
        }
        $balance = $sales - $paid;
        $daysLate = $oldestDue ? (int)floor((strtotime($today) - strtotime($oldestDue)) / 86400) : 0;
        $limit = (int)$c['credit_limit_cents'];
        $usage = $limit > 0 ? $balance / $limit : 0;

        $situation = match (true) {
            (bool)$c['blocked']             => 'bloqueado',
            $overdue > 0 && $daysLate > 15  => 'atrasado',
            $overdue > 0                    => 'vencido',
            $balance > 0 && $usage >= 0.9   => 'limite',
            $balance > 0                    => 'aberto',
            default                         => 'em_dia',
        };

        $out[$c['id']] = $c + [
            'balance' => $balance,
            'overdue' => $overdue,
            'days_late' => $daysLate,
            'oldest_due' => $oldestDue,
            'next_due' => $nextDue,
            'available' => max(0, $limit - $balance),
            'usage' => $usage,
            'situation' => $situation,
            'last_payment' => $lastPayment,
            'last_sale' => $lastSale,
            'last_reminder' => $lastReminders[$c['id']] ?? null,
            'total_sales' => $sales,
            'total_paid' => $paid,
        ];
    }
    return $out;
}

function ledger_customer(int $storeId, int $customerId): ?array
{
    return ledger_for_store($storeId, $customerId)[$customerId] ?? null;
}

/** Monta a mensagem de cobrança a partir do modelo da loja. */
function reminder_text(array $store, array $c, string $link): string
{
    $tpl = trim($store['reminder_template']) ?: default_reminder_template();
    $amount = $c['overdue'] > 0 ? $c['overdue'] : $c['balance'];
    return strtr($tpl, [
        '{nome}' => first_name($c['name']),
        '{valor}' => money($amount),
        '{saldo}' => money($c['balance']),
        '{loja}' => $store['name'],
        '{link}' => $link,
        '{vencimento}' => $c['oldest_due'] ? date_br($c['oldest_due']) : ($c['next_due'] ? date_br($c['next_due']) : ''),
    ]);
}

function default_reminder_template(): string
{
    return "Oi, {nome}! Aqui é do {loja}. Seu fiado está em {valor}. Dá para pagar pelo Pix, com o extrato completo, neste link: {link}\nObrigado pela confiança!";
}

function whatsapp_url(string $phone, string $text): string
{
    $d = only_digits($phone);
    if ($d !== '' && !str_starts_with($d, '55')) $d = '55' . $d;
    return 'https://wa.me/' . $d . '?text=' . rawurlencode($text);
}

function plan_info(string $plan): array
{
    return match ($plan) {
        'pro'  => ['name' => 'Pro', 'price' => 2990, 'customers' => 500, 'users' => 3],
        'rede' => ['name' => 'Rede', 'price' => 7990, 'customers' => 5000, 'users' => 15],
        default => ['name' => 'Grátis', 'price' => 0, 'customers' => 30, 'users' => 1],
    };
}
