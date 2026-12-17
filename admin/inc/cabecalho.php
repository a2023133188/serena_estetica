<?php
$tituloAdmin = $tituloAdmin ?? 'Painel';
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($tituloAdmin) ?> · Serena Admin</title>
    <link rel="stylesheet" href="<?= RAIZ_URL ?>css/style.css">
</head>
<body>
    <header class="admin-topo">
        <a href="<?= ADMIN_URL ?>painel.php" class="admin-marca"><img src="<?= RAIZ_URL ?>img/logo.png" alt="Serena Estética"> <span>Administração</span></a>
        <nav class="admin-links" aria-label="Admin">
            <a href="<?= RAIZ_URL ?>perfil.php" class="btn-pequeno">&larr; Voltar ao perfil</a>
        </nav>
    </header>
    <main>
<?php $mensagens = flash_obter(); ?>
<?php if ($mensagens): ?>
        <div class="flash-wrapper">
<?php foreach ($mensagens as $m): ?>
            <div class="flash flash-<?= esc($m['tipo']) ?>" role="<?= $m['tipo'] === 'erro' ? 'alert' : 'status' ?>"><?= esc($m['msg']) ?></div>
<?php endforeach; ?>
        </div>
<?php endif; ?>
