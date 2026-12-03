<?php
declare(strict_types=1);

function dispatch(string $method, string $path): void
{
    $path = rtrim($path, '/') ?: '/';
    $routes = [
        ['GET',  '#^/$#', 'page_home'],
        ['GET',  '#^/healthz$#', fn() => print('ok')],
        ['ANY',  '#^/entrar$#', 'page_login'],
        ['ANY',  '#^/criar-conta$#', 'page_signup'],
        ['POST', '#^/sair$#', 'action_logout'],
        ['POST', '#^/demo$#', 'action_demo'],
        ['GET',  '#^/painel$#', 'page_dashboard'],
        ['GET',  '#^/clientes$#', 'page_customers'],
        ['ANY',  '#^/clientes/novo$#', 'page_customer_new'],
        ['GET',  '#^/clientes/(\d+)$#', 'page_customer'],
        ['ANY',  '#^/clientes/(\d+)/editar$#', 'page_customer_edit'],
        ['POST', '#^/clientes/(\d+)/lancar$#', 'action_entry'],
        ['POST', '#^/clientes/(\d+)/cobrar$#', 'action_remind'],
        ['POST', '#^/clientes/(\d+)/bloqueio$#', 'action_block'],
        ['POST', '#^/lancamentos/(\d+)/excluir$#', 'action_entry_delete'],
        ['ANY',  '#^/lancar$#', 'page_quick_entry'],
        ['GET',  '#^/lancamentos$#', 'page_entries'],
        ['GET',  '#^/cobrancas$#', 'page_collections'],
        ['ANY',  '#^/configuracoes$#', 'page_settings'],
        ['POST', '#^/configuracoes/equipe$#', 'action_team_add'],
        ['GET',  '#^/plano$#', 'page_plan'],
        ['GET',  '#^/ajuda$#', 'page_help'],
        ['GET',  '#^/c/([A-Za-z0-9_-]{16,40})$#', 'page_public_statement'],
    ];
    foreach ($routes as [$m, $re, $handler]) {
        if (($m === 'ANY' || $m === $method) && preg_match($re, $path, $mt)) {
            if ($method === 'POST') csrf_check();
            array_shift($mt);
            $handler(...array_map(fn($v) => ctype_digit($v) ? (int)$v : $v, $mt));
            return;
        }
    }
    not_found();
}

/* ============ Público ============ */

function page_home(): void
{
    render('pages/home', ['title' => 'Fiel — o fiado do seu comércio, sob controle'], 'site');
}

function page_login(): void
{
    if (current_user()) redirect('/painel');
    $error = null;
    if (is_post()) {
        if (login_throttled()) {
            $error = 'Muitas tentativas seguidas. Espere 10 minutos e tente de novo.';
        } else {
            $u = one('SELECT * FROM users WHERE email = ?', [input('email')]);
            if ($u && password_verify(input('password'), $u['password_hash'])) {
                login_user((int)$u['id']);
                $to = $_SESSION['after_login'] ?? '/painel';
                unset($_SESSION['after_login']);
                redirect(str_starts_with($to, '/') && !str_starts_with($to, '//') ? $to : '/painel');
            }
            login_failed();
            $error = 'E-mail ou senha não conferem.';
        }
    }
    render('pages/login', ['title' => 'Entrar', 'error' => $error], 'auth');
}

function page_signup(): void
{
    if (current_user()) redirect('/painel');
    $errors = [];
    if (is_post()) {
        $store = input('store'); $name = input('name'); $email = input('email'); $pass = input('password');
        if (mb_strlen($store) < 2) $errors['store'] = 'Informe o nome do comércio.';
        if (mb_strlen($name) < 2) $errors['name'] = 'Informe o seu nome.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Confira o e-mail.';
        elseif (one('SELECT 1 FROM users WHERE email = ?', [$email])) $errors['email'] = 'Já existe uma conta com este e-mail. Entre por "Já tenho conta".';
        if (strlen($pass) < 8) $errors['password'] = 'A senha precisa de pelo menos 8 caracteres.';
        if (!$errors) {
            $pdo = db();
            $pdo->beginTransaction();
            q('INSERT INTO stores (name, segment, city, pix_name, reminder_template) VALUES (?,?,?,?,?)',
              [$store, input('segment', 'mercadinho'), input('city', 'Mogi das Cruzes'), $store, default_reminder_template()]);
            $sid = (int)$pdo->lastInsertId();
            q('INSERT INTO users (store_id, name, email, password_hash, role) VALUES (?,?,?,?,?)',
              [$sid, $name, $email, password_hash($pass, PASSWORD_DEFAULT), 'owner']);
            $uid = (int)$pdo->lastInsertId();
            $pdo->commit();
            login_user($uid);
            flash('Conta criada. Cadastre a chave Pix para cobrar com um toque.');
            redirect('/painel');
        }
    }
    render('pages/signup', ['title' => 'Criar conta', 'errors' => $errors], 'auth');
}

function action_logout(): void
{
    logout_user();
    redirect('/');
}

function action_demo(): void
{
    $uid = create_demo_store();
    login_user($uid);
    flash('Você está numa loja de demonstração com dados fictícios. Fique à vontade para lançar, cobrar e apagar.', 'good');
    redirect('/painel');
}

function page_public_statement(string $token): void
{
    $c = one('SELECT * FROM customers WHERE public_token = ?', [$token]);
    if (!$c) not_found();
    $store = one('SELECT * FROM stores WHERE id = ?', [$c['store_id']]);
    $l = ledger_customer((int)$store['id'], (int)$c['id']);
    $entries = all('SELECT * FROM entries WHERE customer_id = ? ORDER BY created_at DESC, id DESC LIMIT 60', [$c['id']]);
    $amount = $l['overdue'] > 0 ? $l['overdue'] : $l['balance'];
    $pix = ($store['pix_key'] && $amount > 0)
        ? pix_payload($store['pix_key'], $store['pix_name'] ?: $store['name'], $store['city'], $amount, 'FIEL' . $c['id'])
        : null;
    header('X-Robots-Tag: noindex');
    render('pages/statement', ['title' => 'Extrato de ' . first_name($c['name']) . ' — ' . $store['name'], 'store' => $store, 'c' => $l, 'entries' => $entries, 'pix' => $pix, 'amount' => $amount], 'bare');
}

/* ============ Painel ============ */

function page_dashboard(): void
{
    $sid = store_id();
    $ledger = ledger_for_store($sid);
    $receivable = array_sum(array_map(fn($c) => max(0, $c['balance']), $ledger));
    $overdue = array_sum(array_column($ledger, 'overdue'));
    $late = array_filter($ledger, fn($c) => $c['overdue'] > 0);
    $active = array_filter($ledger, fn($c) => $c['balance'] > 0);
    $onTime = count($ledger) ? count(array_filter($ledger, fn($c) => $c['overdue'] <= 0)) / count($ledger) * 100 : 100;

    $monthStart = date('Y-m-01 00:00:00');
    $receivedMonth = (int)scalar("SELECT COALESCE(SUM(amount_cents),0) FROM entries WHERE store_id = ? AND kind = 'payment' AND created_at >= ?", [$sid, $monthStart]);
    $soldMonth = (int)scalar("SELECT COALESCE(SUM(amount_cents),0) FROM entries WHERE store_id = ? AND kind = 'sale' AND created_at >= ?", [$sid, $monthStart]);
    $recoveredAfterReminder = (int)scalar("SELECT COALESCE(SUM(e.amount_cents),0) FROM entries e WHERE e.store_id = ? AND e.kind='payment' AND e.created_at >= datetime('now','-30 days')
        AND EXISTS (SELECT 1 FROM reminders r WHERE r.customer_id = e.customer_id AND r.created_at <= e.created_at AND r.created_at >= datetime(e.created_at,'-10 days'))", [$sid]);

    // 8 semanas: fiado lançado × recebido
    $weeks = [];
    $start = strtotime('monday this week', time()) - 7 * 7 * 86400;
    for ($i = 0; $i < 8; $i++) {
        $a = date('Y-m-d 00:00:00', $start + $i * 7 * 86400);
        $b = date('Y-m-d 00:00:00', $start + ($i + 1) * 7 * 86400);
        $row = one("SELECT COALESCE(SUM(CASE WHEN kind='sale' THEN amount_cents END),0) s, COALESCE(SUM(CASE WHEN kind='payment' THEN amount_cents END),0) p
                    FROM entries WHERE store_id = ? AND created_at >= ? AND created_at < ?", [$sid, $a, $b]);
        $weeks[] = ['label' => date('d/m', strtotime($a)), 's' => (int)$row['s'], 'p' => (int)$row['p']];
    }

    $top = $active;
    usort($top, fn($a, $b) => $b['balance'] <=> $a['balance']);
    $lateList = $late;
    usort($lateList, fn($a, $b) => [$b['days_late'], $b['overdue']] <=> [$a['days_late'], $a['overdue']]);

    $recent = all('SELECT e.*, c.name AS customer_name FROM entries e JOIN customers c ON c.id = e.customer_id WHERE e.store_id = ? ORDER BY e.created_at DESC, e.id DESC LIMIT 6', [$sid]);

    render('pages/dashboard', [
        'title' => 'Painel', 'nav' => 'painel', 'ledger' => $ledger,
        'receivable' => $receivable, 'overdue' => $overdue, 'lateCount' => count($late), 'activeCount' => count($active),
        'onTime' => $onTime, 'receivedMonth' => $receivedMonth, 'soldMonth' => $soldMonth, 'recovered' => $recoveredAfterReminder,
        'weeks' => $weeks, 'top' => array_slice($top, 0, 6), 'lateList' => array_slice($lateList, 0, 5), 'recent' => $recent,
    ]);
}

function page_customers(): void
{
    $sid = store_id();
    $ledger = ledger_for_store($sid);
    $q = input('q');
    $filter = input('situacao', 'todos');
    $counts = ['todos' => count($ledger), 'aberto' => 0, 'vencido' => 0, 'em_dia' => 0, 'bloqueado' => 0];
    foreach ($ledger as $c) {
        if ($c['balance'] > 0) $counts['aberto']++;
        if ($c['overdue'] > 0) $counts['vencido']++;
        if ($c['balance'] <= 0 && !$c['blocked']) $counts['em_dia']++;
        if ($c['blocked']) $counts['bloqueado']++;
    }
    $list = array_filter($ledger, function ($c) use ($q, $filter) {
        if ($q !== '' && !str_contains(mb_strtolower($c['name'] . ' ' . only_digits($c['phone'])), mb_strtolower($q))) return false;
        return match ($filter) {
            'aberto' => $c['balance'] > 0,
            'vencido' => $c['overdue'] > 0,
            'em_dia' => $c['balance'] <= 0 && !$c['blocked'],
            'bloqueado' => (bool)$c['blocked'],
            default => true,
        };
    });
    usort($list, fn($a, $b) => [$b['overdue'] > 0, $b['balance']] <=> [$a['overdue'] > 0, $a['balance']]);
    render('pages/customers', ['title' => 'Clientes', 'nav' => 'clientes', 'list' => $list, 'q' => $q, 'filter' => $filter, 'counts' => $counts]);
}

function customer_form_save(?array $existing): array
{
    $errors = [];
    $name = input('name');
    $phone = only_digits(input('phone'));
    $limit = parse_money(input('limit'));
    $term = (int)input('term', '30');
    if (mb_strlen($name) < 2) $errors['name'] = 'Informe o nome do cliente.';
    if ($phone !== '' && (strlen($phone) < 10 || strlen($phone) > 13)) $errors['phone'] = 'Telefone com DDD, como (11) 98765-4321.';
    if ($limit < 0) $errors['limit'] = 'O limite não pode ser negativo.';
    if ($term < 1 || $term > 120) $errors['term'] = 'Prazo entre 1 e 120 dias.';
    if ($errors) return $errors;

    $sid = store_id();
    if ($existing) {
        q('UPDATE customers SET name=?, phone=?, notes=?, credit_limit_cents=?, term_days=? WHERE id=? AND store_id=?',
          [$name, $phone, input('notes'), $limit, $term, $existing['id'], $sid]);
        flash('Cliente atualizado.');
        redirect('/clientes/' . $existing['id']);
    }
    $store = current_store();
    $plan = plan_info($store['plan']);
    if ((int)scalar('SELECT COUNT(*) FROM customers WHERE store_id = ?', [$sid]) >= $plan['customers']) {
        flash('O plano ' . $plan['name'] . ' chegou ao limite de ' . $plan['customers'] . ' clientes. Veja os planos para continuar cadastrando.', 'warn');
        redirect('/plano');
    }
    q('INSERT INTO customers (store_id, name, phone, notes, credit_limit_cents, term_days, public_token) VALUES (?,?,?,?,?,?,?)',
      [$sid, $name, $phone, input('notes'), $limit, $term, token(18)]);
    $id = (int)db()->lastInsertId();
    flash('Cliente cadastrado. Já dá para lançar o primeiro fiado.');
    redirect('/clientes/' . $id);
}

function page_customer_new(): void
{
    $store = current_store();
    $errors = is_post() ? customer_form_save(null) : [];
    render('pages/customer_form', ['title' => 'Novo cliente', 'nav' => 'clientes', 'errors' => $errors, 'c' => [
        'name' => '', 'phone' => '', 'notes' => '', 'credit_limit_cents' => $store['default_limit_cents'], 'term_days' => $store['default_term_days'],
    ]]);
}

function find_customer(int $id): array
{
    $c = one('SELECT * FROM customers WHERE id = ? AND store_id = ?', [$id, store_id()]);
    if (!$c) not_found();
    return $c;
}

function page_customer_edit(int $id): void
{
    $c = find_customer($id);
    $errors = is_post() ? customer_form_save($c) : [];
    render('pages/customer_form', ['title' => 'Editar cliente', 'nav' => 'clientes', 'errors' => $errors, 'c' => $c]);
}

function page_customer(int $id): void
{
    find_customer($id);
    $store = current_store();
    $l = ledger_customer((int)$store['id'], $id);
    $entries = all('SELECT e.*, u.name AS user_name FROM entries e LEFT JOIN users u ON u.id = e.created_by WHERE e.customer_id = ? AND e.store_id = ? ORDER BY e.created_at DESC, e.id DESC', [$id, $store['id']]);
    $reminders = all('SELECT * FROM reminders WHERE customer_id = ? ORDER BY created_at DESC LIMIT 5', [$id]);
    $link = base_url() . '/c/' . $l['public_token'];
    render('pages/customer', [
        'title' => $l['name'], 'nav' => 'clientes', 'c' => $l, 'entries' => $entries, 'reminders' => $reminders,
        'link' => $link, 'store' => $store, 'message' => reminder_text($store, $l, $link),
    ]);
}

function save_entry(array $c, string $back): void
{
    $kind = input('kind') === 'payment' ? 'payment' : 'sale';
    $amount = parse_money(input('amount'));
    if ($amount <= 0) { flash('Informe um valor maior que zero.', 'crit'); redirect($back); }
    if ($amount > 100000000) { flash('Valor alto demais para um lançamento. Confira os dígitos.', 'crit'); redirect($back); }

    $l = ledger_customer(store_id(), (int)$c['id']);
    if ($kind === 'sale' && $l['blocked'] && input('force') !== '1') {
        flash($c['name'] . ' está bloqueado para fiado. Desbloqueie na ficha do cliente para lançar.', 'warn');
        redirect($back);
    }
    $due = date('Y-m-d', strtotime('+' . (int)$c['term_days'] . ' days'));
    q('INSERT INTO entries (store_id, customer_id, kind, amount_cents, description, method, due_date, created_by) VALUES (?,?,?,?,?,?,?,?)',
      [store_id(), $c['id'], $kind, $amount, mb_substr(input('description'), 0, 140), $kind === 'payment' ? input('method', 'pix') : '', $kind === 'sale' ? $due : null, require_login()['id']]);

    $after = ledger_customer(store_id(), (int)$c['id']);
    if ($kind === 'sale') {
        $msg = 'Fiado de ' . money($amount) . ' lançado para ' . first_name($c['name']) . '. Saldo: ' . money($after['balance']) . '.';
        flash($msg, $after['balance'] > $c['credit_limit_cents'] ? 'warn' : 'good');
        if ($after['balance'] > $c['credit_limit_cents']) flash('Passou do limite de ' . money((int)$c['credit_limit_cents']) . '.', 'warn');
    } else {
        flash('Pagamento de ' . money($amount) . ' registrado. ' . ($after['balance'] <= 0 ? first_name($c['name']) . ' está em dia.' : 'Falta ' . money($after['balance']) . '.'));
    }
    redirect($back);
}

function action_entry(int $id): void
{
    $c = find_customer($id);
    save_entry($c, '/clientes/' . $id);
}

function page_quick_entry(): void
{
    $sid = store_id();
    if (is_post()) {
        $cid = (int)input('customer_id');
        if (!$cid) {
            $match = one('SELECT id FROM customers WHERE store_id = ? AND name = ? COLLATE NOCASE', [$sid, input('customer_name')]);
            $cid = $match ? (int)$match['id'] : 0;
        }
        if (!$cid) { flash('Escolha um cliente da lista. Cliente novo? Cadastre em "Novo cliente".', 'warn'); redirect('/lancar'); }
        $c = find_customer($cid);
        save_entry($c, input('back') === 'painel' ? '/painel' : '/lancar');
    }
    $customers = all('SELECT id, name, phone FROM customers WHERE store_id = ? ORDER BY name', [$sid]);
    $recent = all('SELECT e.*, c.name AS customer_name FROM entries e JOIN customers c ON c.id = e.customer_id WHERE e.store_id = ? ORDER BY e.created_at DESC, e.id DESC LIMIT 8', [$sid]);
    render('pages/quick_entry', ['title' => 'Lançar', 'nav' => 'lancar', 'customers' => $customers, 'recent' => $recent, 'ledger' => ledger_for_store($sid)]);
}

function action_entry_delete(int $id): void
{
    require_owner();
    $e = one('SELECT * FROM entries WHERE id = ? AND store_id = ?', [$id, store_id()]);
    if (!$e) not_found();
    q('DELETE FROM entries WHERE id = ? AND store_id = ?', [$id, store_id()]);
    flash(($e['kind'] === 'sale' ? 'Compra' : 'Pagamento') . ' de ' . money((int)$e['amount_cents']) . ' apagado.');
    redirect(input('back') === 'lancamentos' ? '/lancamentos' : '/clientes/' . $e['customer_id']);
}

function action_remind(int $id): void
{
    find_customer($id);
    $store = current_store();
    $l = ledger_customer((int)$store['id'], $id);
    if ($l['balance'] <= 0) { flash(first_name($l['name']) . ' não deve nada.', 'warn'); redirect('/clientes/' . $id); }
    if (only_digits($l['phone']) === '') { flash('Cadastre o WhatsApp de ' . first_name($l['name']) . ' para cobrar.', 'warn'); redirect('/clientes/' . $id . '/editar'); }
    q('INSERT INTO reminders (store_id, customer_id, amount_cents, created_by) VALUES (?,?,?,?)', [$store['id'], $id, $l['overdue'] ?: $l['balance'], require_login()['id']]);
    $text = reminder_text($store, $l, base_url() . '/c/' . $l['public_token']);
    header('Location: ' . whatsapp_url($l['phone'], $text), true, 303);
    exit;
}

function action_block(int $id): void
{
    $c = find_customer($id);
    $new = $c['blocked'] ? 0 : 1;
    q('UPDATE customers SET blocked = ? WHERE id = ? AND store_id = ?', [$new, $id, store_id()]);
    flash($new ? first_name($c['name']) . ' bloqueado para novas compras no fiado.' : first_name($c['name']) . ' liberado para comprar no fiado.', $new ? 'warn' : 'good');
    redirect('/clientes/' . $id);
}

function page_entries(): void
{
    $sid = store_id();
    $kind = input('tipo', 'todos');
    $period = input('periodo', '30');
    $params = [$sid];
    $where = 'e.store_id = ?';
    if (in_array($kind, ['sale', 'payment'], true)) { $where .= ' AND e.kind = ?'; $params[] = $kind; }
    if ($period !== 'todos') { $where .= " AND e.created_at >= datetime('now', ?)"; $params[] = '-' . (int)$period . ' days'; }
    $rows = all("SELECT e.*, c.name AS customer_name, u.name AS user_name FROM entries e JOIN customers c ON c.id = e.customer_id LEFT JOIN users u ON u.id = e.created_by WHERE $where ORDER BY e.created_at DESC, e.id DESC LIMIT 400", $params);
    $sum = ['sale' => 0, 'payment' => 0];
    foreach ($rows as $r) $sum[$r['kind']] += $r['amount_cents'];
    render('pages/entries', ['title' => 'Lançamentos', 'nav' => 'lancamentos', 'rows' => $rows, 'kind' => $kind, 'period' => $period, 'sum' => $sum]);
}

function page_collections(): void
{
    $store = current_store();
    $ledger = ledger_for_store((int)$store['id']);
    $late = array_filter($ledger, fn($c) => $c['overdue'] > 0);
    usort($late, fn($a, $b) => [$b['days_late'], $b['overdue']] <=> [$a['days_late'], $a['overdue']]);
    $soon = array_filter($ledger, fn($c) => $c['overdue'] <= 0 && $c['next_due'] && $c['next_due'] <= date('Y-m-d', strtotime('+7 days')));
    usort($soon, fn($a, $b) => $a['next_due'] <=> $b['next_due']);
    $sent = (int)scalar("SELECT COUNT(*) FROM reminders WHERE store_id = ? AND created_at >= datetime('now','-30 days')", [$store['id']]);
    render('pages/collections', ['title' => 'Cobranças', 'nav' => 'cobrancas', 'late' => $late, 'soon' => $soon, 'sent' => $sent, 'store' => $store]);
}

function page_settings(): void
{
    $store = current_store();
    $errors = [];
    if (is_post()) {
        require_owner();
        $name = input('name');
        if (mb_strlen($name) < 2) $errors['name'] = 'Informe o nome do comércio.';
        $term = (int)input('default_term_days', '30');
        if ($term < 1 || $term > 120) $errors['default_term_days'] = 'Prazo entre 1 e 120 dias.';
        $tpl = input('reminder_template');
        if ($tpl !== '' && !str_contains($tpl, '{link}')) $errors['reminder_template'] = 'Mantenha {link} na mensagem: é por ele que o cliente vê o extrato e paga.';
        if (!$errors) {
            q('UPDATE stores SET name=?, segment=?, city=?, pix_key=?, pix_name=?, default_term_days=?, default_limit_cents=?, reminder_template=? WHERE id=?',
              [$name, input('segment', 'mercadinho'), input('city'), input('pix_key'), input('pix_name'), $term, parse_money(input('default_limit')), $tpl ?: default_reminder_template(), $store['id']]);
            flash('Configurações salvas.');
            redirect('/configuracoes');
        }
    }
    $team = all('SELECT id, name, email, role, created_at FROM users WHERE store_id = ? ORDER BY id', [$store['id']]);
    $pixPreview = $store['pix_key'] ? pix_payload($store['pix_key'], $store['pix_name'] ?: $store['name'], $store['city'], 1000, 'TESTE') : null;
    render('pages/settings', ['title' => 'Configurações', 'nav' => 'configuracoes', 'store' => $store, 'errors' => $errors, 'team' => $team, 'pixPreview' => $pixPreview]);
}

function action_team_add(): void
{
    require_owner();
    $store = current_store();
    $plan = plan_info($store['plan']);
    if ((int)scalar('SELECT COUNT(*) FROM users WHERE store_id = ?', [$store['id']]) >= $plan['users']) {
        flash('O plano ' . $plan['name'] . ' permite ' . $plan['users'] . ' pessoa(s) na equipe.', 'warn');
        redirect('/plano');
    }
    $email = input('email'); $name = input('name');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($name) < 2) { flash('Informe nome e e-mail válidos.', 'crit'); redirect('/configuracoes#equipe'); }
    if (one('SELECT 1 FROM users WHERE email = ?', [$email])) { flash('Este e-mail já tem conta no Fiel.', 'crit'); redirect('/configuracoes#equipe'); }
    $pass = strtolower(substr(token(9), 0, 10));
    q('INSERT INTO users (store_id, name, email, password_hash, role) VALUES (?,?,?,?,?)', [$store['id'], $name, $email, password_hash($pass, PASSWORD_DEFAULT), 'staff']);
    flash('Acesso criado para ' . first_name($name) . '. Senha provisória: ' . $pass . ' (anote agora, ela não aparece de novo).');
    redirect('/configuracoes#equipe');
}

function page_plan(): void
{
    $store = current_store();
    $customers = (int)scalar('SELECT COUNT(*) FROM customers WHERE store_id = ?', [$store['id']]);
    $users = (int)scalar('SELECT COUNT(*) FROM users WHERE store_id = ?', [$store['id']]);
    render('pages/plan', ['title' => 'Plano', 'nav' => 'plano', 'store' => $store, 'plan' => plan_info($store['plan']), 'customersCount' => $customers, 'usersCount' => $users]);
}

function page_help(): void
{
    render('pages/help', ['title' => 'Ajuda', 'nav' => 'ajuda']);
}
