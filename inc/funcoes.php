<?php
date_default_timezone_set('Europe/Lisbon');
if (!function_exists('mb_strlen')) {
    function mb_strlen(string $texto, ?string $codificacao = null): int
    {
        return (int) preg_match_all('/./us', $texto);
    }
}

define('RAIZ', dirname(__DIR__));
define('DB_FICHEIRO', RAIZ . '/bd/serena.sqlite');
define('ESQUEMA_FICHEIRO', RAIZ . '/bd/esquema.sql');
define('DADOS_FICHEIRO', RAIZ . '/bd/dados.sql');
define('UPLOADS_DIR', RAIZ . '/uploads');
define('UPLOADS_URL', 'uploads');
define('MAX_IMAGEM_BYTES', 2 * 1024 * 1024);   
define('DIAS_ANTECEDENCIA_MAX', 90);            
define('PASSO_MINUTOS', 30);                    

define('VALE_DESCONTO_PCT', 10);

const PAGAMENTOS = [
    'local'  => 'Dinheiro no local',
    'online' => 'Online (cartão)',
];

const ABREV_DIAS = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
const NOMES_DIAS = ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'];
const NOMES_MESES = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
/** Hora de fecho da clínica por dia da semana (domingo = fechado) */
const FECHO_CLINICA = [1 => '20:00', 2 => '20:00', 3 => '20:00', 4 => '20:00', 5 => '20:00', 6 => '18:00'];

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function db(): PDO
{
    global $bd;
    if (!($bd instanceof PDO)) {
        // Diagnóstico claro: cada causa possível tem a sua mensagem
        if (!extension_loaded('pdo_sqlite')) {
            http_response_code(500);
            exit('A extensão pdo_sqlite não está ativa no PHP. Abra o php.ini e retire o ";" de '
                . '"extension=pdo_sqlite" e "extension=sqlite3"; depois reinicie o servidor (php -S).');
        }
        if (!is_file(DB_FICHEIRO)) {
            @touch(DB_FICHEIRO);                        
        }
        try {
            require_once RAIZ . '/bd/ligacao.php';      
        } catch (Throwable $e) {
            http_response_code(500);
            exit('Não foi possível abrir a base de dados (bd/serena.sqlite): ' . htmlspecialchars($e->getMessage())
                . '. Confirme que o ficheiro existe e que a pasta "bd" tem permissões de escrita.');
        }
    }
    return $bd;
}

function base_instalada(): bool
{
    try {
        $n = db()->query(
            "SELECT COUNT(*) FROM sqlite_master
             WHERE type = 'table' AND name IN ('users', 'servicos', 'marcacoes', 'mensagens')"
        )->fetchColumn();
        if ((int) $n === 4) {
            migrar_bd();
            return true;
        }
        return false;
    } catch (Throwable $e) {
        return false;
    }
}

function migrar_bd(): void
{
    static $feito = false;
    if ($feito) {
        return;
    }
    $feito = true;
    $colunas = array_column(db()->query('PRAGMA table_info(marcacoes)')->fetchAll(), 'name');
    $novas = [
        'pagamento'    => "TEXT NOT NULL DEFAULT 'local'",
        'pago'         => 'INTEGER NOT NULL DEFAULT 0',
        'valor'        => 'REAL',
        'pago_ref'     => 'TEXT',
        'cartao_final' => 'TEXT',
        'desconto_pct' => 'INTEGER NOT NULL DEFAULT 0',
    ];
    foreach ($novas as $nome => $definicao) {
        if (!in_array($nome, $colunas, true)) {
            db()->exec("ALTER TABLE marcacoes ADD COLUMN $nome $definicao");
        }
    }
    
    $colunasServicos = array_column(db()->query('PRAGMA table_info(servicos)')->fetchAll(), 'name');
    if ($colunasServicos && !in_array('imagem', $colunasServicos, true)) {
        db()->exec('ALTER TABLE servicos ADD COLUMN imagem TEXT');
    }
    
    $colunasUsers = array_column(db()->query('PRAGMA table_info(users)')->fetchAll(), 'name');
    if (!in_array('vale', $colunasUsers, true)) {
        db()->exec('ALTER TABLE users ADD COLUMN vale INTEGER NOT NULL DEFAULT 0');
    }
}

function exigir_instalacao(): void
{
    if (!base_instalada()) {
        // dentro de admin/ usa o endereço absoluto (RAIZ_URL); no resto do site, o relativo
        header('Location: ' . (defined('RAIZ_URL') ? RAIZ_URL : '') . 'setup.php');
        exit;
    }
}

function esc($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function erro_campo(array $erros, string $campo): string
{
    return isset($erros[$campo]) ? '<span class="msg-erro" role="alert">' . esc($erros[$campo]) . '</span>' : '';
}

function classe_invalido(array $erros, string $campo): string
{
    return isset($erros[$campo]) ? ' class="campo-invalido"' : '';
}

function redirecionar(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function flash(string $tipo, string $mensagem): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'msg' => $mensagem];
}

function flash_obter(): array
{
    $mensagens = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $mensagens;
}

function menu_ativo(string $pagina, string $atual): string
{
    return $pagina === $atual ? ' class="ativo"' : '';
}

function destino_seguro(?string $next): string
{
    $permitidos = ['perfil.php', 'marcacoes.php', 'index.php', 'servicos.php'];
    return in_array($next, $permitidos, true) ? $next : '';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . esc(csrf_token()) . '">';
}

function csrf_valido(): bool
{
    $enviado = $_POST['csrf'] ?? '';
    return is_string($enviado) && hash_equals(csrf_token(), $enviado);
}

function utilizador_atual(): ?array
{
    return $_SESSION['utilizador'] ?? null;
}

function eh_admin(): bool
{
    $u = utilizador_atual();
    return $u !== null && $u['role'] === 'admin';
}

function iniciar_sessao_utilizador(array $u): void
{
    session_regenerate_id(true);
    $_SESSION['utilizador'] = [
        'id'    => (int) $u['id'],
        'nome'  => $u['nome'],
        'email' => $u['email'],
        'role'  => $u['role'],
    ];
    unset($_SESSION['tentativas_login']);
}

function terminar_sessao_utilizador(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    session_start();               
    session_regenerate_id(true);
}

function exigir_login(): array
{
    $u = utilizador_atual();
    if (!$u) {
        $pagina = basename($_SERVER['SCRIPT_NAME'] ?? '');
        $next = destino_seguro($pagina);
        redirecionar('login.php' . ($next !== '' ? '?next=' . urlencode($next) : ''));
    }
    return $u;
}

function exigir_admin(): array
{
    $u = exigir_login();
    exigir_instalacao();
    $stmt = db()->prepare('SELECT role FROM users WHERE id = ?');
    $stmt->execute([$u['id']]);
    if ($stmt->fetchColumn() !== 'admin') {
        acesso_negado();
    }
    return $u;
}

function acesso_negado(): void
{
    http_response_code(403);
    $titulo = 'Acesso negado';
    $pagina = '';
    include __DIR__ . '/header.php';
    echo '<section class="seccao-container"><h1 class="titulo-seccao">Acesso negado</h1>'
        . '<p class="subtitulo-seccao">Não tem permissão para aceder a esta página.</p>'
        . '<div style="text-align:center"><a href="index.php" class="btn-cta">Voltar ao início</a></div></section>';
    include __DIR__ . '/footer.php';
    exit;
}


function nome_valido(string $v): bool
{
    $v = trim($v);
    return mb_strlen($v) >= 3 && mb_strlen($v) <= 100 && preg_match("/^[\p{L}' -]+$/u", $v) === 1;
}

function email_valido(string $v): bool
{
    return mb_strlen($v) <= 190 && filter_var(trim($v), FILTER_VALIDATE_EMAIL) !== false;
}

function telefone_valido(string $v): bool
{
    return preg_match('/^\d{9,13}$/', preg_replace('/[\s+()\-]/', '', $v)) === 1;
}

function password_valida(string $v): bool
{
    return strlen($v) >= 8 && preg_match('/[A-Za-z]/', $v) === 1 && preg_match('/\d/', $v) === 1;
}

function analisar_data(string $texto): ?DateTimeImmutable
{
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $texto);
    return ($d && $d->format('Y-m-d') === $texto) ? $d : null;
}

function idade_em_anos(DateTimeImmutable $nascimento): int
{
    return $nascimento->diff(new DateTimeImmutable('today'))->y;
}

function fmt_preco(float $p): string
{
    return number_format($p, 2, ',', ' ') . ' €';
}


function fmt_preco_curto(float $p): string
{
    return (floor($p) == $p ? number_format($p, 0, ',', ' ') : number_format($p, 2, ',', ' ')) . '€';
}

/** "quinta-feira, 17 de dezembro de 2026" */
function data_pt(DateTimeImmutable $d): string
{
    return NOMES_DIAS[(int) $d->format('w')] . ', ' . $d->format('j') . ' de '
        . NOMES_MESES[(int) $d->format('n') - 1] . ' de ' . $d->format('Y');
}


function data_curta(string $aaaammdd): string
{
    $d = analisar_data($aaaammdd);
    return $d ? $d->format('d/m/Y') : $aaaammdd;
}

function servicos_ativos(): array
{
    return db()->query('SELECT * FROM servicos WHERE ativo = 1 ORDER BY id')->fetchAll();
}

function dias_do_servico(array $s): array
{
    return array_values(array_map('intval', array_filter(explode(',', $s['dias']), 'strlen')));
}

function dias_texto(array $s): string
{
    $d = dias_do_servico($s);
    if (count($d) === 0) {
        return '';
    }
    if (count($d) === 1) {
        return ABREV_DIAS[$d[0]];
    }
    $continuo = ($d[count($d) - 1] - $d[0]) === count($d) - 1;
    return $continuo
        ? ABREV_DIAS[$d[0]] . ' a ' . ABREV_DIAS[$d[count($d) - 1]]
        : implode(', ', array_map(fn($x) => ABREV_DIAS[$x], $d));
}

function horario_texto(array $s): string
{
    return dias_texto($s) . ' (' . str_replace(':', 'h', $s['hora_inicio']) . ' - '
        . str_replace(':', 'h', $s['hora_fim']) . ')';
}

function imagem_servico(string $chave, ?string $imagem = null): string
{
    // serviço criado no painel: imagem enviada pelo administrador
    if ($imagem && is_file(UPLOADS_DIR . '/' . basename($imagem))) {
        return 'uploads/' . basename($imagem);
    }
    foreach (['png', 'jpg', 'jpeg', 'webp'] as $ext) {
        if (is_file(RAIZ . '/img/servico-' . $chave . '.' . $ext)) {
            return 'img/servico-' . $chave . '.' . $ext;
        }
    }
    $alternativas = [
        'gel'      => 'manicure.jpg',
        'laser'    => 'sala-de-tratamentos.jpg',
        'manicure' => 'manicure.jpg',
        'pedicure' => 'sala-de-espera.jpg',
        'facial'   => 'sala-de-tratamentos.jpg',
        'pestanas' => 'rececao.jpg',
    ];
    return 'img/' . ($alternativas[$chave] ?? 'rececao.jpg');
}

function chave_servico(string $nome): string
{
    $t = strtr($nome, [
        'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i',
        'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ç' => 'c',
        'Á' => 'a', 'À' => 'a', 'Â' => 'a', 'Ã' => 'a', 'É' => 'e', 'Ê' => 'e', 'Í' => 'i',
        'Ó' => 'o', 'Ô' => 'o', 'Õ' => 'o', 'Ú' => 'u', 'Ç' => 'c',
    ]);
    $t = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($t)), '-');
    return $t !== '' ? $t : 'servico';
}

function para_minutos(string $hora): int
{
    [$h, $m] = array_map('intval', explode(':', $hora));
    return $h * 60 + $m;
}

function de_minutos(int $min): string
{
    return sprintf('%02d:%02d', intdiv($min, 60), $min % 60);
}

function pascoa(int $ano): DateTimeImmutable
{
    $a = $ano % 19;
    $b = intdiv($ano, 100);
    $c = $ano % 100;
    $d = intdiv($b, 4);
    $e = $b % 4;
    $f = intdiv($b + 8, 25);
    $g = intdiv($b - $f + 1, 3);
    $h = (19 * $a + $b - $d - $g + 15) % 30;
    $i = intdiv($c, 4);
    $k = $c % 4;
    $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
    $m = intdiv($a + 11 * $h + 22 * $l, 451);
    $mes = intdiv($h + $l - 7 * $m + 114, 31);
    $dia = (($h + $l - 7 * $m + 114) % 31) + 1;
    return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $ano, $mes, $dia));
}

function eh_feriado(DateTimeImmutable $d): bool
{
    $fixos = ['01-01', '04-25', '05-01', '06-10', '08-15', '10-05', '11-01', '12-01', '12-08', '12-25'];
    if (in_array($d->format('m-d'), $fixos, true)) {
        return true;
    }
    $p = pascoa((int) $d->format('Y'));
    $moveis = [$p->modify('-2 days'), $p, $p->modify('+60 days')];
    foreach ($moveis as $m) {
        if ($m->format('Y-m-d') === $d->format('Y-m-d')) {
            return true;
        }
    }
    return false;
}

function motivo_indisponivel(array $s, DateTimeImmutable $d): string
{
    $dow = (int) $d->format('w');
    if (eh_feriado($d)) {
        return 'A clínica está encerrada em feriados.';
    }
    if ($dow === 0) {
        return 'A clínica está encerrada ao domingo.';
    }
    if (!in_array($dow, dias_do_servico($s), true)) {
        return $s['nome'] . ' só está disponível de ' . dias_texto($s) . '.';
    }
    return '';
}
function erro_data_marcacao(array $s, ?DateTimeImmutable $d): string
{
    if (!$d) {
        return 'Data inválida.';
    }
    $hoje = new DateTimeImmutable('today');
    if ($d < $hoje) {
        return 'Não é possível marcar para uma data passada.';
    }
    if ($d > $hoje->modify('+' . DIAS_ANTECEDENCIA_MAX . ' days')) {
        return 'Só aceitamos marcações até ' . DIAS_ANTECEDENCIA_MAX . ' dias de antecedência.';
    }
    return motivo_indisponivel($s, $d);
}

function horas_do_dia(array $s, DateTimeImmutable $d): array
{
    $dow = (int) $d->format('w');
    $fecho = min(para_minutos($s['hora_fim']), para_minutos(FECHO_CLINICA[$dow] ?? '00:00'));
    $agora = new DateTimeImmutable('now');
    $hoje = $d->format('Y-m-d') === $agora->format('Y-m-d');
    $minutosAgora = (int) $agora->format('G') * 60 + (int) $agora->format('i');
    $duracao = (int) $s['duracao_min'];

    $stmt = db()->prepare(
        "SELECT hora FROM marcacoes WHERE servico_id = :s AND data = :d AND estado <> 'cancelada'"
    );
    $stmt->execute([':s' => $s['id'], ':d' => $d->format('Y-m-d')]);
    $ocupadas = array_map('para_minutos', array_column($stmt->fetchAll(), 'hora'));

    $lista = [];
    for ($ini = para_minutos($s['hora_inicio']); $ini + $duracao <= $fecho; $ini += PASSO_MINUTOS) {
        $fim = $ini + $duracao;
        $motivo = '';
        if ($hoje && $ini <= $minutosAgora) {
            $motivo = 'passou';                    
        } else {
            foreach ($ocupadas as $o) {
                if ($ini < $o + $duracao && $fim > $o) {
                    $motivo = 'ocupado';            
                    break;
                }
            }
        }
        $lista[] = ['hora' => de_minutos($ini), 'livre' => $motivo === '', 'motivo' => $motivo];
    }
    return $lista;
}

function vale_disponivel(?array $u): bool
{
    if (!$u || $u['role'] === 'admin') {
        return false;
    }
    $stmt = db()->prepare('SELECT vale FROM users WHERE id = ?');
    $stmt->execute([$u['id']]);
    if ((int) $stmt->fetchColumn() !== 1) {
        return false;
    }
    $stmt = db()->prepare("SELECT COUNT(*) FROM marcacoes WHERE user_id = ? AND desconto_pct > 0 AND estado <> 'cancelada'");
    $stmt->execute([$u['id']]);
    return (int) $stmt->fetchColumn() === 0;
}

function preco_com_desconto(float $preco, int $pct): float
{
    return round($preco * (100 - $pct) / 100, 2);
}

function estado_dos_dias(array $s, int $ano, int $mes): array
{
    $hoje = new DateTimeImmutable('today');
    $limite = $hoje->modify('+' . DIAS_ANTECEDENCIA_MAX . ' days');
    $primeiro = new DateTimeImmutable(sprintf('%04d-%02d-01', $ano, $mes));
    $dias = (int) $primeiro->format('t');
    $res = [];
    for ($i = 0; $i < $dias; $i++) {
        $d = $primeiro->modify("+$i days");
        if ($d < $hoje) {
            $estado = 'passado';
        } elseif ($d > $limite) {
            $estado = 'longe';
        } elseif (motivo_indisponivel($s, $d) !== '') {
            $estado = 'fechado';
        } else {
            $livres = array_filter(horas_do_dia($s, $d), fn ($h) => $h['livre']);
            $estado = $livres ? 'livre' : 'esgotado';
        }
        $res[$d->format('Y-m-d')] = $estado;
    }
    return $res;
}

function cartao_luhn_valido(string $numero): bool
{
    $numero = preg_replace('/\D/', '', $numero);
    if (strlen($numero) < 13 || strlen($numero) > 19) {
        return false;
    }
    $soma = 0;
    $alt = false;
    for ($i = strlen($numero) - 1; $i >= 0; $i--) {
        $n = (int) $numero[$i];
        if ($alt) {
            $n *= 2;
            if ($n > 9) {
                $n -= 9;
            }
        }
        $soma += $n;
        $alt = !$alt;
    }
    return $soma % 10 === 0;
}

function validar_cartao(string $titular, string $numero, string $validade, string $cvv): array
{
    $erros = [];
    if (!nome_valido($titular)) {
        $erros['cartao_nome'] = 'Indique o nome que aparece no cartão.';
    }
    if (!cartao_luhn_valido($numero)) {
        $erros['cartao_numero'] = 'Número de cartão inválido.';
    }
    if (!preg_match('/^(0[1-9]|1[0-2])\s*\/\s*(\d{2})$/', trim($validade), $m)) {
        $erros['cartao_validade'] = 'Use o formato MM/AA.';
    } else {
        $fim = new DateTimeImmutable(sprintf('20%s-%s-01 23:59:59', $m[2], $m[1]));
        if ($fim->modify('last day of this month') < new DateTimeImmutable('now')) {
            $erros['cartao_validade'] = 'O cartão está fora de validade.';
        }
    }
    if (!preg_match('/^\d{3,4}$/', trim($cvv))) {
        $erros['cartao_cvv'] = 'CVV inválido (3 ou 4 dígitos).';
    }
    return $erros;
}

function processar_pagamento_simulado(string $numero, float $valor): array
{
    $digitos = preg_replace('/\D/', '', $numero);
    if ($digitos === '4000000000000002') {
        return [false, null, null, 'Pagamento recusado pelo banco (cartão de teste). Experimente outro cartão.'];
    }
    return [true, 'PG-' . strtoupper(bin2hex(random_bytes(4))), substr($digitos, -4), ''];
}

function guardar_imagem_ideia(array $f): array
{
    $erro = $f['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($erro === UPLOAD_ERR_NO_FILE) {
        return [true, null, ''];
    }
    if ($erro === UPLOAD_ERR_INI_SIZE || $erro === UPLOAD_ERR_FORM_SIZE) {
        return [false, null, 'A imagem não pode ter mais de 2 MB.'];
    }
    if ($erro !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        return [false, null, 'Não foi possível carregar a imagem. Tente novamente.'];
    }
    if ($f['size'] > MAX_IMAGEM_BYTES) {
        return [false, null, 'A imagem não pode ter mais de 2 MB.'];
    }

    $info = @getimagesize($f['tmp_name']);
    $permitidos = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if ($info === false) {
        return [false, null, 'O ficheiro enviado não é uma imagem válida.'];
    }
    if (!isset($permitidos[$info['mime']])) {
        return [false, null, 'Formato não suportado. Use JPG, PNG ou WebP.'];
    }

    if (!is_dir(UPLOADS_DIR) && !mkdir(UPLOADS_DIR, 0755, true)) {
        return [false, null, 'Não foi possível guardar a imagem (pasta uploads).'];
    }
    $nome = bin2hex(random_bytes(10)) . '.' . $permitidos[$info['mime']];
    if (!move_uploaded_file($f['tmp_name'], UPLOADS_DIR . '/' . $nome)) {
        return [false, null, 'Não foi possível guardar a imagem. Verifique as permissões da pasta uploads.'];
    }
    return [true, $nome, ''];
}

function apagar_imagem_ideia(?string $nome): void
{
    if ($nome && preg_match('/^[a-f0-9]{20}\.(jpg|png|webp)$/', $nome)) {
        @unlink(UPLOADS_DIR . '/' . $nome);
    }
}
