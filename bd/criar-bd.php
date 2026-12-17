<?php
$ficheiroBD = __DIR__ . '/serena.sqlite';

try {
    $bd = new PDO('sqlite:' . $ficheiroBD);   // se o ficheiro não existir, o SQLite cria-o
    $bd->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $bd->exec('PRAGMA foreign_keys = ON');

    // exec() aceita vários comandos SQL separados por ponto e vírgula
    $bd->exec(file_get_contents(__DIR__ . '/esquema.sql'));
    $bd->exec(file_get_contents(__DIR__ . '/dados.sql'));

    $servicos     = $bd->query('SELECT COUNT(*) FROM servicos')->fetchColumn();
    $utilizadores = $bd->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $marcacoes    = $bd->query('SELECT COUNT(*) FROM marcacoes')->fetchColumn();

    $mensagem = "Base de dados pronta: $servicos serviços, $utilizadores utilizadores e $marcacoes marcações.";
} catch (PDOException $erro) {
    http_response_code(500);
    $mensagem = 'Erro ao criar a base de dados: ' . $erro->getMessage();
}

if (PHP_SAPI === 'cli') {
    echo $mensagem . PHP_EOL;
} else {
    echo '<!DOCTYPE html><meta charset="utf-8"><title>Criar base de dados</title>';
    echo '<p>' . htmlspecialchars($mensagem) . '</p>';
}
