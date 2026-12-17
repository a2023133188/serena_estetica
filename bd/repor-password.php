<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Este script só pode ser usado no terminal.');
}

if ($argc !== 3) {
    exit("Uso: php bd/repor-password.php EMAIL NOVA_PALAVRA_PASSE\n");
}

[, $email, $nova] = $argv;

if (strlen($nova) < 8 || !preg_match('/[A-Za-z]/', $nova) || !preg_match('/\d/', $nova)) {
    exit("A palavra-passe deve ter pelo menos 8 caracteres, com letras e números.\n");
}

$bd = new PDO('sqlite:' . __DIR__ . '/serena.sqlite');
$bd->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$stmt = $bd->prepare('UPDATE users SET password_hash = ? WHERE email = ?');
$stmt->execute([password_hash($nova, PASSWORD_DEFAULT), $email]);

if ($stmt->rowCount() === 0) {
    echo "Não existe nenhuma conta com o email $email.\n\nContas existentes:\n";
    foreach ($bd->query('SELECT email, role FROM users') as $u) {
        echo "  - {$u['email']} ({$u['role']})\n";
    }
    exit(1);
}
echo "Palavra-passe de $email atualizada. Já pode entrar.\n";
