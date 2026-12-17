<?php
$titulo = $titulo ?? 'Serena Estética';
$pagina = $pagina ?? '';
$utilizador = utilizador_atual();
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Serena Estética | <?= esc($titulo) ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <!-- CABEÇALHO E MENU -->
    <header class="header-principal">
        <a href="index.php" class="logo-container">
            <img src="img/logo.png" alt="Logótipo Serena Estética" class="logo-img">
        </a>
        <nav aria-label="Menu Principal">
            <ul class="nav-menu">
                <li><a href="index.php"<?= menu_ativo('inicio', $pagina) ?>>Início</a></li>
                <li class="item-mobile-bottom"><a href="sobrenos.php"<?= menu_ativo('sobre', $pagina) ?>>Sobre Nós</a></li>
                <li class="item-mobile-bottom"><a href="servicos.php"<?= menu_ativo('servicos', $pagina) ?>>Serviços</a></li>
<?php if (!eh_admin()): ?>
                <li class="item-mobile-bottom"><a href="marcacoes.php"<?= menu_ativo('marcacoes', $pagina) ?>>Marcações</a></li>
<?php endif; ?>
                <li class="item-mobile-bottom"><a href="contactos.php"<?= menu_ativo('contactos', $pagina) ?>>Contactos</a></li>
<?php if ($utilizador): ?>
                <li class="item-mobile-bottom"><a href="perfil.php"<?= menu_ativo('perfil', $pagina) ?>>Perfil</a></li>
                <li><a href="logout.php" class="btn-registo">Terminar sessão</a></li>
<?php else: ?>
                <li><a href="login.php" class="btn-login<?= $pagina === 'login' ? ' ativo' : '' ?>">Login</a></li>
                <li><a href="registo.php" class="btn-registo<?= $pagina === 'registo' ? ' ativo' : '' ?>">Registo</a></li>
<?php endif; ?>
            </ul>
        </nav>
    </header>

    <!-- CONTEÚDO PRINCIPAL -->
    <main>
<?php $mensagens = flash_obter(); ?>
<?php if ($mensagens): ?>
        <div class="flash-wrapper">
<?php foreach ($mensagens as $m): ?>
            <div class="flash flash-<?= esc($m['tipo']) ?>" role="<?= $m['tipo'] === 'erro' ? 'alert' : 'status' ?>"><?= esc($m['msg']) ?></div>
<?php endforeach; ?>
        </div>
<?php endif; ?>
