<?php
require_once __DIR__ . '/inc/funcoes.php';
function pasta_gravavel(string $pasta): bool
{
    if (!is_dir($pasta)) {
        return false;
    }
    $teste = $pasta . DIRECTORY_SEPARATOR . '.teste-escrita-' . bin2hex(random_bytes(4));
    if (@file_put_contents($teste, 'ok') === false) {
        return false;
    }
    @unlink($teste);
    return true;
}

$extensaoOk = extension_loaded('pdo_sqlite');
$verificacoes = [
    'Extensão PHP pdo_sqlite ativa'            => $extensaoOk,
    'Ficheiros bd/esquema.sql e bd/dados.sql encontrados' => is_file(ESQUEMA_FICHEIRO) && is_file(DADOS_FICHEIRO),
    'Pasta bd com permissões de escrita' => pasta_gravavel(dirname(DB_FICHEIRO)),
    'Pasta uploads com permissões de escrita'  => (is_dir(UPLOADS_DIR) || @mkdir(UPLOADS_DIR, 0755)) && pasta_gravavel(UPLOADS_DIR),
];
$tudoOk = !in_array(false, $verificacoes, true);

$instalada = $extensaoOk && base_instalada();
$temAdmin = false;
if ($instalada) {
    $temAdmin = (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn() > 0;
}

$v = ['nome' => '', 'email' => ''];
$erros = [];

if ($tudoOk && !$temAdmin && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido()) {
        $erros['geral'] = 'A sessão expirou. Atualize a página e tente novamente.';
    } else {
        $v['nome'] = trim((string) ($_POST['nome'] ?? ''));
        $v['email'] = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $password2 = (string) ($_POST['password2'] ?? '');

        if (!nome_valido($v['nome'])) {
            $erros['nome'] = 'Indique um nome válido (só letras, mínimo 3 caracteres).';
        }
        if (!email_valido($v['email'])) {
            $erros['email'] = 'Indique um email válido.';
        }
        if (!password_valida($password)) {
            $erros['password'] = 'A palavra-passe deve ter pelo menos 8 caracteres, com letras e números.';
        }
        if ($password !== $password2) {
            $erros['password2'] = 'As palavras-passe não coincidem.';
        }

        if (!$erros) {
            try {
                db()->exec(file_get_contents(ESQUEMA_FICHEIRO) . "\n" . file_get_contents(DADOS_FICHEIRO));   

                $existe = db()->prepare('SELECT id FROM users WHERE email = ?');
                $existe->execute([$v['email']]);
                $id = $existe->fetchColumn();

                if ($id) {
                    $stmt = db()->prepare("UPDATE users SET role = 'admin', password_hash = ? WHERE id = ?");
                    $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
                } else {
                    $stmt = db()->prepare(
                        "INSERT INTO users (nome, email, telefone, nascimento, password_hash, role)
                         VALUES (?, ?, '000000000', '1990-01-01', ?, 'admin')"
                    );
                    $stmt->execute([$v['nome'], $v['email'], password_hash($password, PASSWORD_DEFAULT)]);
                }

                if (!is_dir(UPLOADS_DIR)) {
                    @mkdir(UPLOADS_DIR, 0755, true);
                }
                flash('sucesso', 'Instalação concluída! Já pode iniciar sessão com a conta de administração.');
                redirecionar('login.php');
            } catch (Throwable $e) {
                $erros['geral'] = 'Erro durante a instalação: ' . $e->getMessage();
            }
        }
    }
}

$titulo = 'Instalação';
$pagina = 'setup';
include __DIR__ . '/inc/header.php';
?>
        <section class="seccao-container">
            <h1 class="titulo-seccao">Instalação do Site</h1>
            <p class="subtitulo-seccao">Cria a base de dados e a conta de administração. Só é preciso fazer isto uma vez.</p>

            <div class="form-contacto form-registo">
                <h2 style="font-family: var(--fonte-menu); font-size: 1.6rem; margin-bottom: 15px; color: var(--cor-bordo);">
                    Verificações
                </h2>
                <ul class="lista-verificacoes">
<?php foreach ($verificacoes as $texto => $ok): ?>
                    <li class="<?= $ok ? 'ok' : 'falha' ?>"><?= $ok ? '✔' : '✘' ?> <?= esc($texto) ?></li>
<?php endforeach; ?>
                </ul>

<?php if (!$tudoOk): ?>
                <div class="flash flash-erro" role="alert">Corrija os pontos assinalados com ✘ antes de continuar.</div>

<?php elseif ($temAdmin): ?>
                <div class="flash flash-sucesso" role="status">
                    A instalação já está concluída. Por segurança, <strong>apague o ficheiro setup.php</strong> do servidor.
                </div>
                <p class="nota-form"><a href="login.php">Ir para o login</a> · <a href="index.php">Voltar ao início</a></p>

<?php else: ?>
                <h2 style="font-family: var(--fonte-menu); font-size: 1.6rem; margin: 25px 0 15px; color: var(--cor-bordo);">
                    Conta de administração
                </h2>
<?php if (isset($erros['geral'])): ?>
                <div class="flash flash-erro" role="alert"><?= esc($erros['geral']) ?></div>
<?php endif; ?>
                <form action="setup.php" method="post" id="form-setup" novalidate>
                    <?= csrf_campo() ?>

                    <div class="grupo-form">
                        <label for="nome">Nome *</label>
                        <input type="text" id="nome" name="nome" value="<?= esc($v['nome']) ?>"<?= classe_invalido($erros, 'nome') ?> required>
                        <?= erro_campo($erros, 'nome') ?>
                    </div>

                    <div class="grupo-form">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" value="<?= esc($v['email']) ?>"<?= classe_invalido($erros, 'email') ?> required>
                        <?= erro_campo($erros, 'email') ?>
                    </div>

                    <div class="grupo-form">
                        <label for="password">Palavra-passe *</label>
                        <input type="password" id="password" name="password" autocomplete="new-password"<?= classe_invalido($erros, 'password') ?> required>
                        <?= erro_campo($erros, 'password') ?>
                    </div>

                    <div class="grupo-form">
                        <label for="password2">Confirmar palavra-passe *</label>
                        <input type="password" id="password2" name="password2" autocomplete="new-password"<?= classe_invalido($erros, 'password2') ?> required>
                        <?= erro_campo($erros, 'password2') ?>
                    </div>

                    <button type="submit" class="btn-submeter">Instalar</button>
                </form>
<?php endif; ?>
            </div>
        </section>
<?php include __DIR__ . '/inc/footer.php'; ?>
