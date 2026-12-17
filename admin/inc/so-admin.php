<?php
require __DIR__ . '/sessao.php';
exigir_instalacao();

$utilizadorAdmin = utilizador_atual();
if (!$utilizadorAdmin) {
    header('Location: ' . RAIZ_URL . 'login.php');
    exit;
}

// Confirma sempre o papel na base de dados
$stmtAdmin = db()->prepare('SELECT role FROM users WHERE id = ?');
$stmtAdmin->execute([$utilizadorAdmin['id']]);
if ($stmtAdmin->fetchColumn() !== 'admin') {
    header('Location: ' . RAIZ_URL . 'perfil.php');
    exit;
}
