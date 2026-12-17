<?php
require_once __DIR__ . '/inc/funcoes.php';
exigir_instalacao();
if (utilizador_atual()) {
    redirecionar('perfil.php');
}

const MAX_TENTATIVAS_LOGIN = 5;      
const JANELA_TENTATIVAS = 300;       

$next = destino_seguro($_GET['next'] ?? null);
$email = '';
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $t = $_SESSION['tentativas_login'] ?? ['n' => 0, 'desde' => time()];
    if (time() - $t['desde'] > JANELA_TENTATIVAS) {
        $t = ['n' => 0, 'desde' => time()];
    }

    if (!csrf_valido()) {
        $erros['geral'] = 'A sessão expirou. Atualize a página e tente novamente.';
    } elseif ($t['n'] >= MAX_TENTATIVAS_LOGIN) {
        $erros['geral'] = 'Demasiadas tentativas falhadas. Aguarde alguns minutos e tente novamente.';
    } else {
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        $hash = $user['password_hash'] ?? '$2y$10$usesomesillystringforsalt1234567890abcdefghijklmnopqrs';
        $correta = password_verify($password, $hash);

        if ($user && $correta) {
            iniciar_sessao_utilizador($user);
            flash('sucesso', 'Sessão iniciada. Olá, ' . explode(' ', $user['nome'])[0] . '!');
            redirecionar($next !== '' ? $next : 'perfil.php');
        }

        $t['n']++;
        $_SESSION['tentativas_login'] = $t;
        $erros['geral'] = 'Email ou palavra-passe incorretos.';
    }
}

$titulo = 'Login';
$pagina = 'login';
include __DIR__ . '/inc/header.php';
?>
        <section class="seccao-container">
            <h1 class="titulo-seccao">Login</h1>
            <p class="subtitulo-seccao">Entre na sua conta para gerir as suas marcações.</p>

            <div class="form-contacto form-auth" id="formulario-login">
                <h2 style="font-family: var(--fonte-menu); font-size: 1.8rem; margin-bottom: 20px; color: var(--cor-bordo);">
                    Iniciar Sessão
                </h2>
<?php if (isset($erros['geral'])): ?>
                <div class="flash flash-erro" role="alert"><?= esc($erros['geral']) ?></div>
<?php endif; ?>
                <form action="login.php<?= $next !== '' ? '?next=' . urlencode($next) : '' ?>" method="post" id="form-login" novalidate>
                    <?= csrf_campo() ?>

                    <div class="grupo-form">
                        <label for="email">Endereço de Email *</label>
                        <input type="email" id="email" name="email" placeholder="exemplo@email.com" autocomplete="email" value="<?= esc($email) ?>" required>
                    </div>

                    <div class="grupo-form">
                        <label for="password">Palavra-passe *</label>
                        <input type="password" id="password" name="password" placeholder="A sua palavra-passe" autocomplete="current-password" required>
                    </div>

                    <button type="submit" class="btn-submeter">Entrar</button>
                </form>

                <p class="nota-form">Ainda não tem conta? <a href="registo.php<?= $next !== '' ? '?next=' . urlencode($next) : '' ?>">Registe-se</a></p>
            </div>
        </section>
<?php include __DIR__ . '/inc/footer.php'; ?>
