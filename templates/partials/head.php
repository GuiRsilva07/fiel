<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Fiel') ?><?= isset($title) && !str_contains($title, 'Fiel') ? ' · Fiel' : '' ?></title>
<meta name="description" content="Fiel é o caderno de fiado digital para mercadinhos, padarias e comércios de bairro: limite por cliente, cobrança pelo WhatsApp e Pix na hora.">
<meta name="theme-color" content="#6650E0">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<script nonce="<?= e(nonce()) ?>">try{var t=localStorage.getItem('fiel-tema');if(t==='light'||t==='dark')document.documentElement.dataset.theme=t}catch(e){}</script>
<link rel="stylesheet" href="<?= asset('css/fonts.css') ?>">
<link rel="stylesheet" href="<?= asset('css/tokens.css') ?>">
<link rel="stylesheet" href="<?= asset('css/components.css') ?>">
<link rel="stylesheet" href="<?= asset('css/screens.css') ?>">
<link rel="stylesheet" href="<?= asset('css/interactive.css') ?>">
<link rel="stylesheet" href="<?= asset('css/motion.css') ?>">
<link rel="stylesheet" href="<?= asset('css/fiel.css') ?>">
