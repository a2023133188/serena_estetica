<?php
$ficheiroDB = __DIR__ . '/serena.sqlite';

if (!file_exists($ficheiroDB)) {
    throw new RuntimeException('Base de dados não criada');
}

$bd = new PDO('sqlite:' . $ficheiroDB);
$bd->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$bd->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$bd->exec('PRAGMA foreign_keys = ON');   // o SQLite só verifica as FOREIGN KEY se lho pedirmos
