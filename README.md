# Fiel: o fiado do comércio de bairro, sob controle

**Fiel** é um SaaS que substitui o caderno de fiado de mercadinhos, padarias, açougues e bares de bairro. O dono lança a compra em 5 segundos no balcão. O sistema controla limite e prazo de cada cliente, mostra quem passou do vencimento e cobra pelo WhatsApp com um toque. A mensagem já leva o valor certo e um link onde o cliente confere o próprio extrato e paga com **Pix (QR Code ou copia e cola), direto na conta da loja e sem taxa**.

Projeto do **Startup Challenge UMC 2026** (UMC + Mestres da Web).

---

## O problema

Vender fiado é como o comércio de bairro fideliza o cliente, e é também por onde ele perde dinheiro:

1. **O caderno não avisa.** Ninguém sabe quem passou do prazo até a conta não fechar no fim do mês.
2. **Cobrar é constrangedor.** O dono conhece o cliente pelo nome; sem um número certo e um jeito fácil de pagar, a cobrança fica para depois.
3. **Briga por valor.** Sem extrato que o cliente possa conferir, cada cobrança vira palavra contra palavra.

## A solução

| Para o dono da loja | Para o cliente do fiado |
|---|---|
| Lançamento rápido no balcão, com aviso de limite e de bloqueio | Link pessoal com todas as compras e pagamentos |
| Painel: quanto há para receber, quanto venceu e quem cobrar hoje | Pix com QR Code e copia e cola, no valor certo |
| Cobrança pelo WhatsApp com mensagem pronta e gentil | Sem baixar app, sem cadastro, sem senha |
| Vencido calculado por compra (o pagamento quita a mais antiga primeiro) | |
| Bloqueio de fiado por cliente, equipe de balcão com permissão reduzida | |

## Modelo de negócio (SaaS)

| Plano | Preço | Para quem |
|---|---|---|
| Grátis | R$ 0 | Até 30 clientes, 1 pessoa: porta de entrada |
| Pro | R$ 29,90/mês | Até 500 clientes, 3 pessoas no balcão |
| Rede | R$ 79,90/mês | Várias lojas, até 15 pessoas |

- **Por que o lojista paga:** basta recuperar **um** fiado atrasado para pagar a mensalidade.
- **Sem taxa por Pix:** o Pix é estático (padrão BR Code do Banco Central) e cai direto na conta da loja. O Fiel não toca no dinheiro, o que tira o risco regulatório e a objeção de "mais uma maquininha cobrando taxa".
- **Crescimento:** cada cobrança enviada leva "Extrato gerado pelo Fiel" até o celular do cliente final, e esse cliente costuma ser vizinho ou fornecedor de outro comércio do bairro.
- **Próximas receitas:** Pix dinâmico com baixa automática (parceria com PSP), lembrete automático antes do vencimento e análise de crédito do cliente do fiado, com o histórico de pagamentos.

> **Mercado e validação:** preencha esta seção com os números e as provas do time: quantos comércios foram entrevistados, quantos usam o Fiel, quanto fiado foi lançado e recuperado. A banca dá 35% do peso para **problema e mercado**, então evidência real vale mais que estimativa.

## Experimente

- **Demonstração sem cadastro:** na página inicial, clique em **“Testar agora, sem cadastro”**. Cada visita cria a própria loja fictícia (16 clientes, 3 meses de movimento). Lojas de demonstração são apagadas após 24 h.
- **Conta real:** “Criar conta grátis”.

Fluxo sugerido para a banca: Painel → **Cobranças** → abrir um cliente atrasado → **Cobrar no WhatsApp** → **Ver como o cliente vê** (extrato com QR Code Pix) → lançar uma compra e um pagamento.

## Tecnologia

- **PHP 8.3 + SQLite**, sem framework e sem dependências (sobe em qualquer hospedagem PHP ou no Docker).
- Gráficos em SVG e **gerador de QR Code próprios** (`public/assets/js/charts.js`, `qr.js`), validados com um leitor real.
- **Pix BR Code** com CRC16-CCITT (`src/Core/pix.php`), conferido com o exemplo do manual do Banco Central.
- Segurança: senhas com `password_hash`, sessão com cookie `HttpOnly`/`SameSite`, CSRF em todo POST, consultas preparadas, isolamento por loja em toda consulta, limite de tentativas de login e **Content-Security-Policy** com nonce (script e estilo só do próprio site).
- Acessível: foco visível, navegação por teclado (Ctrl K, N, setas no gráfico), estado sempre em texto e em cor, tabela de dados ao lado de cada gráfico e respeito a "menos movimento".

### Estrutura

```
public/            index.php (front controller), assets/ (css, js, fonts)
src/Core/          db, helpers (tone_for, money, dt), auth, pix, ledger (saldo e vencido), seed (demonstração)
src/routes.php     rotas e telas
templates/         layouts/, pages/, partials/ (icon.php)
```

## Rodar localmente

```bash
php -S localhost:8000 -t public public/index.php
```

Abra http://localhost:8000. O banco é criado sozinho em `data/fiel.sqlite`.

## Publicar (link do MVP)

**Render (grátis, 3 minutos):** em render.com, clique em *New → Blueprint*, aponte para este repositório e confirme. O `render.yaml` e o `Dockerfile` já estão prontos. No plano grátis o disco é temporário: os dados somem quando o serviço reinicia, o que não atrapalha a demonstração. Para guardar contas reais, adicione um disco persistente e defina `FIEL_DB=/var/data/fiel.sqlite`.

**Hospedagem PHP comum:** envie os arquivos, aponte o domínio para a pasta `public/` e dê permissão de escrita em `data/`.

Variáveis opcionais: `APP_URL` (endereço público, usado nos links de extrato), `FIEL_DB` (caminho do banco) e `TZ`.

## Design system: "Nanquim e lavanda"

O visual parte de um design system de painel operacional (tokens, componentes e regras) com nova paleta:

- **Lavanda é marca, não estado.** Verde, laranja, vermelho e azul só aparecem quando há estado (em dia, vencido, atrasado, informação).
- **Componente lê token, nunca cor literal:** `grep '#' public/assets/css/components.css` volta vazio. Cada cor do escuro nasce uma vez num `--d-*`.
- Tipografia: IBM Plex Sans (texto), Saira (títulos e números), JetBrains Mono (dinheiro e códigos), servidas pelo próprio site.
- Contraste conferido: todos os pares de texto passam de 4,5:1, nos temas claro e escuro.
- A situação de cada cliente tem um tom só, definido em `tone_for()` (`src/Core/helpers.php`).
