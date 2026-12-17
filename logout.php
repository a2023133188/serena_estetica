<?php
require_once __DIR__ . '/inc/funcoes.php';

if (utilizador_atual()) {
    terminar_sessao_utilizador();
    flash('info', 'Sessão terminada. Até breve!');
}
redirecionar('index.php');
