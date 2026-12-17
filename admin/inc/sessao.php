<?php
/*Credenciais de acesso da administração:
email: admin.serenaestetica@gmail.com
password: Serenaestetica2026
*/
$pastaAdmin    = realpath(__DIR__ . '/..');
$pastaServidor = realpath($_SERVER['DOCUMENT_ROOT']);
$caminhoAdmin  = str_replace('\\', '/', substr($pastaAdmin, strlen($pastaServidor)));

define('ADMIN_URL', rtrim($caminhoAdmin, '/') . '/');
define('RAIZ_URL', rtrim(str_replace('\\', '/', dirname(ADMIN_URL)), '/') . '/');

require_once __DIR__ . '/../../inc/funcoes.php';
