<?php
require_once __DIR__ . '/inc/funcoes.php';
exigir_instalacao();
if (utilizador_atual()) {
    redirecionar('perfil.php');
}

$next = destino_seguro($_GET['next'] ?? null);
$v = ['nome' => '', 'email' => '', 'telefone' => '', 'nascimento' => '', 'termos' => false, 'newsletter' => false];
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $erros['geral'] = 'Os dados enviados são demasiado grandes.';
    } elseif (!csrf_valido()) {
        $erros['geral'] = 'A sessão expirou. Atualize a página e tente novamente.';
    } else {
        foreach (['nome', 'email', 'telefone', 'nascimento'] as $campo) {
            $v[$campo] = trim((string) ($_POST[$campo] ?? ''));
        }
        $v['termos'] = isset($_POST['termos']);
        $v['newsletter'] = isset($_POST['newsletter']);
        $password = (string) ($_POST['password'] ?? '');
        $password2 = (string) ($_POST['password2'] ?? '');

        if (!nome_valido($v['nome'])) {
            $erros['nome'] = 'Indique o seu nome completo (só letras, mínimo 3 caracteres).';
        }
        if (!email_valido($v['email'])) {
            $erros['email'] = 'Indique um email válido (ex.: nome@email.com).';
        }
        if (!telefone_valido($v['telefone'])) {
            $erros['telefone'] = 'Indique um telemóvel válido (9 a 13 dígitos).';
        }

        $nasc = analisar_data($v['nascimento']);
        if (!$nasc) {
            $erros['nascimento'] = 'Indique uma data de nascimento válida.';
        } elseif ($nasc > new DateTimeImmutable('today') || idade_em_anos($nasc) > 120) {
            $erros['nascimento'] = 'Data de nascimento inválida.';
        } elseif (idade_em_anos($nasc) < 16) {
            $erros['nascimento'] = 'É necessário ter pelo menos 16 anos para criar conta.';
        }

        if (!password_valida($password)) {
            $erros['password'] = 'A palavra-passe deve ter pelo menos 8 caracteres, com letras e números.';
        }
        if ($password2 !== $password) {
            $erros['password2'] = 'As palavras-passe não coincidem.';
        }
        if (!$v['termos']) {
            $erros['termos'] = 'Tem de aceitar os termos para continuar.';
        }

        if (!$erros) {
            $existe = db()->prepare('SELECT 1 FROM users WHERE email = ?');
            $existe->execute([$v['email']]);
            if ($existe->fetchColumn()) {
                $erros['email'] = 'Este email já está registado. Experimente fazer login.';
            }
        }

        if (!$erros) {
            try {
                $stmt = db()->prepare(
                    'INSERT INTO users (nome, email, telefone, nascimento, password_hash, newsletter, vale)
                     VALUES (?, ?, ?, ?, ?, ?, 1)'
                );
                $stmt->execute([
                    $v['nome'], $v['email'], $v['telefone'], $v['nascimento'],
                    password_hash($password, PASSWORD_DEFAULT), $v['newsletter'] ? 1 : 0,
                ]);
                // Depois do registo, a sessão fica iniciada (o botão Registo dá lugar a "Terminar sessão")
                iniciar_sessao_utilizador([
                    'id' => (int) db()->lastInsertId(), 'nome' => $v['nome'],
                    'email' => $v['email'], 'role' => 'cliente',
                ]);
                flash('sucesso', 'Conta criada com sucesso! Olá, ' . explode(' ', $v['nome'])[0] . '. Ganhou um vale de ' . VALE_DESCONTO_PCT . '% para a sua primeira marcação.');
                redirecionar($next !== '' ? $next : 'perfil.php');
            } catch (PDOException $e) {
                $erros['email'] = 'Este email já está registado. Experimente fazer login.';
            }
        }
    }
}

$titulo = 'Registo';
$pagina = 'registo';
include __DIR__ . '/inc/header.php';
?>
        <section class="seccao-container">
            <h1 class="titulo-seccao">Registo de Cliente</h1>
            <p class="subtitulo-seccao">Crie a sua conta para marcar tratamentos mais depressa e acompanhar as suas marcações.</p>

            <div class="form-contacto form-registo" id="formulario-registo">
                <h2 style="font-family: var(--fonte-menu); font-size: 1.8rem; margin-bottom: 20px; color: var(--cor-bordo);">
                    Criar Conta
                </h2>
<?php if (isset($erros['geral'])): ?>
                <div class="flash flash-erro" role="alert"><?= esc($erros['geral']) ?></div>
<?php endif; ?>
                <form action="registo.php<?= $next !== '' ? '?next=' . urlencode($next) : '' ?>" method="post" id="form-registo" novalidate>
                    <?= csrf_campo() ?>

                    <div class="grupo-form">
                        <label for="nome">Nome Completo *</label>
                        <input type="text" id="nome" name="nome" placeholder="Insira o seu nome" autocomplete="name" value="<?= esc($v['nome']) ?>"<?= classe_invalido($erros, 'nome') ?> required>
                        <?= erro_campo($erros, 'nome') ?>
                    </div>

                    <div class="grupo-form">
                        <label for="email">Endereço de Email *</label>
                        <input type="email" id="email" name="email" placeholder="exemplo@email.com" autocomplete="email" value="<?= esc($v['email']) ?>"<?= classe_invalido($erros, 'email') ?> required>
                        <?= erro_campo($erros, 'email') ?>
                    </div>

                    <div class="linha-2">
                        <div class="grupo-form">
                            <label for="telefone">Telemóvel *</label>
                            <input type="tel" id="telefone" name="telefone" placeholder="+351 900 000 000" autocomplete="tel" value="<?= esc($v['telefone']) ?>"<?= classe_invalido($erros, 'telefone') ?> required>
                            <?= erro_campo($erros, 'telefone') ?>
                        </div>
                        <div class="grupo-form">
                            <label for="nascimento">Data de Nascimento *</label>
                            <input type="date" id="nascimento" name="nascimento" max="<?= date('Y-m-d') ?>" value="<?= esc($v['nascimento']) ?>"<?= classe_invalido($erros, 'nascimento') ?> required>
                            <?= erro_campo($erros, 'nascimento') ?>
                        </div>
                    </div>

                    <div class="grupo-form">
                        <label for="password">Palavra-passe *</label>
                        <input type="password" id="password" name="password" placeholder="Mínimo 8 caracteres, com letras e números" autocomplete="new-password"<?= classe_invalido($erros, 'password') ?> required>
                        <?= erro_campo($erros, 'password') ?>
                    </div>

                    <div class="grupo-form">
                        <label for="password2">Confirmar Palavra-passe *</label>
                        <input type="password" id="password2" name="password2" placeholder="Repita a palavra-passe" autocomplete="new-password"<?= classe_invalido($erros, 'password2') ?> required>
                        <?= erro_campo($erros, 'password2') ?>
                    </div>

                    <div class="grupo-form grupo-check">
                        <label for="termos">
                            <input type="checkbox" id="termos" name="termos"<?= $v['termos'] ? ' checked' : '' ?><?= isset($erros['termos']) ? ' class="campo-invalido"' : '' ?> required>
                            <span>Li e aceito a <a href="privacidade.php" target="_blank" rel="noopener">Política de Privacidade</a>. *</span>
                        </label>
                        <?= erro_campo($erros, 'termos') ?>
                    </div>

                    <div class="grupo-form grupo-check">
                        <label for="newsletter">
                            <input type="checkbox" id="newsletter" name="newsletter"<?= $v['newsletter'] ? ' checked' : '' ?>>
                            <span>Quero receber novidades e promoções por email.</span>
                        </label>
                    </div>

                    <button type="submit" class="btn-submeter">Criar Conta</button>
                </form>

                <p class="nota-form">Já tem conta? <a href="login.php<?= $next !== '' ? '?next=' . urlencode($next) : '' ?>">Faça login</a></p>
            </div>
        </section>
<?php include __DIR__ . '/inc/footer.php'; ?>
