<?php
declare(strict_types=1);

/**
 * Loja de demonstração: dados fictícios para a banca e para quem quer testar sem cadastrar nada.
 * Cada visita cria a própria loja (ninguém mexe nos dados de ninguém) e lojas de demonstração com
 * mais de 24 horas são apagadas.
 */
function create_demo_store(): int
{
    q("DELETE FROM stores WHERE is_demo = 1 AND created_at < datetime('now','-1 day')");

    $pdo = db();
    $pdo->beginTransaction();
    try {
        q("INSERT INTO stores (name, segment, city, pix_key, pix_name, default_term_days, default_limit_cents, reminder_template, plan, is_demo)
           VALUES ('Mercadinho Bom Preço', 'mercadinho', 'Mogi das Cruzes', 'pix.demonstracao@fiel.app', 'Mercadinho Bom Preco', 30, 30000, ?, 'pro', 1)",
          [default_reminder_template()]);
        $storeId = (int)$pdo->lastInsertId();

        $email = 'demo-' . strtolower(token(6)) . '@demo.fiel.app';
        q('INSERT INTO users (store_id, name, email, password_hash, role) VALUES (?, ?, ?, ?, ?)',
          [$storeId, 'Cida Ramos', $email, password_hash(token(16), PASSWORD_DEFAULT), 'owner']);
        $userId = (int)$pdo->lastInsertId();

        seed_customers($storeId, $userId);
        $pdo->commit();
        return $userId;
    } catch (Throwable $t) {
        $pdo->rollBack();
        throw $t;
    }
}

function seed_customers(int $storeId, int $userId): void
{
    mt_srand(crc32((string)$storeId) ^ 20261130);

    // perfil: pontual | atrasa_pouco | atrasa_muito | no_limite | novo | quitado | bloqueado
    $people = [
        ['Maria Aparecida Souza', 'pontual', 40000],
        ['José Carlos Ferreira', 'atrasa_muito', 30000],
        ['Ana Paula Ribeiro', 'pontual', 30000],
        ['Antônio Pereira', 'atrasa_pouco', 25000],
        ['Francisca Lima', 'no_limite', 20000],
        ['João Batista Rocha', 'pontual', 50000],
        ['Luciana Martins', 'atrasa_pouco', 30000],
        ['Sebastião Alves', 'bloqueado', 20000],
        ['Patrícia Gomes', 'quitado', 30000],
        ['Marcos Vinícius Dias', 'novo', 15000],
        ['Rosângela Barbosa', 'pontual', 35000],
        ['Edson Nogueira', 'atrasa_muito', 25000],
        ['Juliana Castro', 'no_limite', 30000],
        ['Benedito Moraes', 'pontual', 30000],
        ['Cláudia Teixeira', 'atrasa_pouco', 40000],
        ['Raimundo Nascimento', 'quitado', 20000],
    ];
    $items = ['Pão francês e leite', 'Arroz 5 kg e feijão', 'Carne moída 1 kg', 'Café e açúcar', 'Botijão de gás', 'Frango e legumes',
              'Produtos de limpeza', 'Frios e pão de forma', 'Refrigerante e salgadinho', 'Óleo, sal e macarrão', 'Frutas da semana',
              'Iogurte e biscoito', 'Ração do cachorro', 'Fralda e leite em pó', 'Mistura do almoço', 'Cerveja e carvão'];
    $notes = ['', '', 'Paga sempre no dia 5, quando recebe.', 'Mora na rua de trás. Filho busca as compras.', '', 'Prefere que avise pelo WhatsApp.', ''];

    $insC = db()->prepare('INSERT INTO customers (store_id, name, phone, notes, credit_limit_cents, term_days, blocked, public_token, created_at) VALUES (?,?,?,?,?,?,?,?,?)');
    $insE = db()->prepare('INSERT INTO entries (store_id, customer_id, kind, amount_cents, description, method, due_date, created_by, created_at) VALUES (?,?,?,?,?,?,?,?,?)');
    $insR = db()->prepare('INSERT INTO reminders (store_id, customer_id, amount_cents, created_by, created_at) VALUES (?,?,?,?,?)');

    $now = time();
    $today = strtotime('today');
    foreach ($people as $i => [$name, $profile, $limit]) {
        $startDays = $profile === 'novo' ? 9 : mt_rand(70, 110);
        $created = date('Y-m-d H:i:s', $now - $startDays * 86400);
        $phone = '119' . str_pad((string)mt_rand(60000000, 99999999), 8, '0', STR_PAD_LEFT);
        $insC->execute([$storeId, $name, $phone, $notes[$i % count($notes)], $limit, 30, $profile === 'bloqueado' ? 1 : 0, token(18), $created]);
        $cid = (int)db()->lastInsertId();

        $balance = 0;
        $payEvery = match ($profile) { 'pontual', 'quitado' => 30, 'atrasa_pouco' => 42, 'no_limite' => 38, default => 999 };
        $lastPay = $startDays;
        for ($d = $startDays; $d >= 0; $d--) {
            $chance = match ($profile) { 'no_limite' => 30, 'atrasa_muito', 'bloqueado' => 22, 'novo' => 35, default => 25 };
            if (($profile === 'atrasa_muito' || $profile === 'bloqueado') && $d < 40) $chance = 4;
            if (mt_rand(1, 100) <= $chance) {
                $amount = mt_rand(8, 95) * 100 + mt_rand(0, 9) * 10;
                if ($balance + $amount > $limit * 1.05 && $profile !== 'bloqueado') $amount = max(800, (int)($limit * 1.02) - $balance);
                if ($amount > 0 && $balance + $amount <= $limit * 1.1) {
                    $ts = min($now - 600, $today - $d * 86400 + mt_rand(7, 20) * 3600 + mt_rand(0, 59) * 60);
                    $insE->execute([$storeId, $cid, 'sale', $amount, $items[mt_rand(0, count($items) - 1)], '', date('Y-m-d', $ts + 30 * 86400), $userId, date('Y-m-d H:i:s', $ts)]);
                    $balance += $amount;
                }
            }
            if ($lastPay - $d >= $payEvery && $balance > 0) {
                $pay = in_array($profile, ['pontual', 'quitado'], true) ? $balance : (int)round($balance * (mt_rand(45, 80) / 100) / 100) * 100;
                if ($pay > 0) {
                    $ts = min($now - 300, $today - $d * 86400 + mt_rand(8, 19) * 3600 + mt_rand(0, 59) * 60);
                    $insE->execute([$storeId, $cid, 'payment', $pay, '', ['pix', 'pix', 'dinheiro', 'cartao'][mt_rand(0, 3)], null, $userId, date('Y-m-d H:i:s', $ts)]);
                    $balance -= $pay;
                }
                $lastPay = $d;
            }
        }
        if ($profile === 'quitado' && $balance > 0) {
            $insE->execute([$storeId, $cid, 'payment', $balance, '', 'pix', null, $userId, date('Y-m-d H:i:s', $now - 2 * 86400)]);
            $balance = 0;
        }
        if (in_array($profile, ['atrasa_muito', 'atrasa_pouco', 'bloqueado'], true) && $balance > 0) {
            $insR->execute([$storeId, $cid, $balance, $userId, date('Y-m-d H:i:s', $now - mt_rand(3, 12) * 86400)]);
        }
    }
}
