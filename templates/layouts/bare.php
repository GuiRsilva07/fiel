<!doctype html>
<html lang="pt-BR">
<head><?php partial('head', ['title' => $title ?? 'Fiel']) ?></head>
<body class="bare">
<?= $content ?>
<?php partial('flashes') ?>
<?php partial('scripts') ?>
</body>
</html>
