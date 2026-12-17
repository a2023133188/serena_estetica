<?php
require_once __DIR__ . '/inc/funcoes.php';
exigir_instalacao();
$sessao = exigir_login();
$pdo = db();

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$sessao['id']]);
$user = $stmt->fetch();
if (!$user) {
    terminar_sessao_utilizador();
    flash('erro', 'A sua conta já não existe.');
    redirecionar('login.php');
}

$erros = ['dados' => [], 'pass' => []];
$v = ['nome' => $user['nome'], 'telefone' => $user['telefone']];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido()) {
        flash('erro', 'A sessão expirou. Tente novamente.');
        redirecionar('perfil.php');
    }
    $acao = (string) ($_POST['acao'] ?? '');

    if ($acao === 'dados') {
        $v['nome'] = trim((string) ($_POST['nome'] ?? ''));
        $v['telefone'] = trim((string) ($_POST['telefone'] ?? ''));
        if (!nome_valido($v['nome'])) {
            $erros['dados']['nome'] = 'Indique o seu nome completo (só letras, mínimo 3 caracteres).';
        }
        if (!telefone_valido($v['telefone'])) {
            $erros['dados']['telefone'] = 'Indique um telemóvel válido (9 a 13 dígitos).';
        }
        if (!$erros['dados']) {
            $pdo->prepare('UPDATE users SET nome = ?, telefone = ? WHERE id = ?')
                ->execute([$v['nome'], $v['telefone'], $user['id']]);
            $_SESSION['utilizador']['nome'] = $v['nome'];
            flash('sucesso', 'Dados atualizados com sucesso.');
            redirecionar('perfil.php');
        }
    } elseif ($acao === 'password') {
        $atual = (string) ($_POST['atual'] ?? '');
        $nova = (string) ($_POST['nova'] ?? '');
        $nova2 = (string) ($_POST['nova2'] ?? '');
        if (!password_verify($atual, $user['password_hash'])) {
            $erros['pass']['atual'] = 'A palavra-passe atual está incorreta.';
        }
        if (!password_valida($nova)) {
            $erros['pass']['nova'] = 'A palavra-passe deve ter pelo menos 8 caracteres, com letras e números.';
        } elseif ($nova === $atual) {
            $erros['pass']['nova'] = 'A nova palavra-passe tem de ser diferente da atual.';
        }
        if ($nova2 !== $nova) {
            $erros['pass']['nova2'] = 'As palavras-passe não coincidem.';
        }
        if (!$erros['pass']) {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($nova, PASSWORD_DEFAULT), $user['id']]);
            session_regenerate_id(true);
            flash('sucesso', 'Palavra-passe alterada com sucesso.');
            redirecionar('perfil.php');
        }
    } elseif ($acao === 'cancelar') {
        $stmt = $pdo->prepare(
            "UPDATE marcacoes SET estado = 'cancelada'
              WHERE id = ? AND user_id = ? AND estado <> 'cancelada' AND data >= date('now', 'localtime')"
        );
        $stmt->execute([(int) ($_POST['id'] ?? 0), $user['id']]);
        if ($stmt->rowCount() > 0) {
            flash('sucesso', 'Marcação cancelada.');
        } else {
            flash('erro', 'Não foi possível cancelar essa marcação.');
        }
        redirecionar('perfil.php#marcacoes');
    }
}

$stmt = $pdo->prepare(
    'SELECT m.*, s.nome AS servico_nome
       FROM marcacoes m JOIN servicos s ON s.id = m.servico_id
      WHERE m.user_id = ?
      ORDER BY m.data DESC, m.hora DESC'
);
$stmt->execute([$user['id']]);
$marcacoes = $stmt->fetchAll();
$hojeStr = date('Y-m-d');

$titulo = 'O Meu Perfil';
$pagina = 'perfil';
include __DIR__ . '/inc/header.php';
?>
        <section class="seccao-container">
            <h1 class="titulo-seccao">O Meu Perfil</h1>
            <p class="subtitulo-seccao"><?= $user['role'] === 'admin' ? 'Gerencie os dados da sua conta.' : 'Gerencie os seus dados e acompanhe as suas marcações.' ?></p>

            <div class="perfil-grid">
                <!-- Resumo da conta -->
                <div class="bloco-info">
                    <h3>Os Meus Dados</h3>
                    <ul class="lista-horario">
                        <li><span>Nome</span> <strong><?= esc($user['nome']) ?></strong></li>
                        <li><span>Email</span> <strong><?= esc($user['email']) ?></strong></li>
                        <li><span>Telemóvel</span> <strong><?= esc($user['telefone']) ?></strong></li>
                        <li><span>Nascimento</span> <strong><?= esc(data_curta($user['nascimento'])) ?></strong></li>
                        <li><span>Conta criada em</span> <strong><?= esc(data_curta(substr($user['criado_em'], 0, 10))) ?></strong></li>
                        <li><span>Tipo de conta</span> <strong><?= $user['role'] === 'admin' ? 'Administração' : 'Cliente' ?></strong></li>
                    </ul>

                    <div class="acoes-perfil">
<?php if ($user['role'] === 'admin'): ?>
                        <a href="admin/painel.php" class="btn-cta">Painel de administração</a>
<?php else: ?>
                        <a href="marcacoes.php" class="btn-cta">Nova marcação</a>
<?php endif; ?>
                        <a href="logout.php" class="btn-cta btn-cta-secundario">Terminar sessão</a>
                    </div>
                </div>
                <div class="form-contacto">
                    <h2 style="font-family: var(--fonte-menu); font-size: 1.6rem; margin-bottom: 20px; color: var(--cor-bordo);">
                        Editar Dados
                    </h2>
                    <form action="perfil.php" method="post" id="form-dados" novalidate>
                        <?= csrf_campo() ?>
                        <input type="hidden" name="acao" value="dados">

                        <div class="grupo-form">
                            <label for="nome">Nome Completo *</label>
                            <input type="text" id="nome" name="nome" value="<?= esc($v['nome']) ?>"<?= classe_invalido($erros['dados'], 'nome') ?> required>
                            <?= erro_campo($erros['dados'], 'nome') ?>
                        </div>

                        <div class="grupo-form">
                            <label for="telefone">Telemóvel *</label>
                            <input type="tel" id="telefone" name="telefone" value="<?= esc($v['telefone']) ?>"<?= classe_invalido($erros['dados'], 'telefone') ?> required>
                            <?= erro_campo($erros['dados'], 'telefone') ?>
                        </div>

                        <button type="submit" class="btn-submeter">Guardar Dados</button>
                    </form>

                    <h2 style="font-family: var(--fonte-menu); font-size: 1.6rem; margin: 35px 0 20px; color: var(--cor-bordo);">
                        Alterar Palavra-passe
                    </h2>
                    <form action="perfil.php" method="post" id="form-password" novalidate>
                        <?= csrf_campo() ?>
                        <input type="hidden" name="acao" value="password">

                        <div class="grupo-form">
                            <label for="atual">Palavra-passe atual *</label>
                            <input type="password" id="atual" name="atual" autocomplete="current-password"<?= classe_invalido($erros['pass'], 'atual') ?> required>
                            <?= erro_campo($erros['pass'], 'atual') ?>
                        </div>

                        <div class="grupo-form">
                            <label for="nova">Nova palavra-passe *</label>
                            <input type="password" id="nova" name="nova" autocomplete="new-password"<?= classe_invalido($erros['pass'], 'nova') ?> required>
                            <?= erro_campo($erros['pass'], 'nova') ?>
                        </div>

                        <div class="grupo-form">
                            <label for="nova2">Confirmar nova palavra-passe *</label>
                            <input type="password" id="nova2" name="nova2" autocomplete="new-password"<?= classe_invalido($erros['pass'], 'nova2') ?> required>
                            <?= erro_campo($erros['pass'], 'nova2') ?>
                        </div>

                        <button type="submit" class="btn-submeter">Alterar Palavra-passe</button>
                    </form>
                </div>
            </div>
        </section>

<?php if ($user['role'] !== 'admin'): ?>
        <section class="seccao-container seccao-fundo-claro" id="marcacoes">
            <h2 class="titulo-seccao">As Minhas Marcações</h2>
            <p class="subtitulo-seccao">Pode cancelar marcações futuras. Para outras alterações, ligue para +351 239 802 000.</p>

<?php if (!$marcacoes): ?>
            <p class="filtro-vazio">Ainda não tem marcações.</p>
            <div style="text-align: center; margin-top: 20px;">
                <a href="marcacoes.php" class="btn-cta" style="background-color: var(--cor-bordo); color: var(--cor-creme);">FAZER MARCAÇÃO</a>
            </div>
<?php else: ?>
            <div class="tabela-wrapper">
                <table class="tabela-precos">
                    <thead>
                        <tr>
                            <th>Ref.</th>
                            <th>Serviço</th>
                            <th>Data</th>
                            <th>Hora</th>
                            <th>Pagamento</th>
                            <th>Observações</th>
                            <th>Ideia</th>
                            <th>Estado</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
<?php foreach ($marcacoes as $m): ?>
                        <tr>
                            <td><?= esc($m['referencia']) ?></td>
                            <td><?= esc($m['servico_nome']) ?></td>
                            <td><?= esc(data_curta($m['data'])) ?></td>
                            <td><?= esc($m['hora']) ?></td>
                            <td><?= esc(PAGAMENTOS[$m['pagamento'] ?? 'local'] ?? '—') ?><?= !empty($m['valor']) ? ' · ' . esc(fmt_preco((float) $m['valor'])) : '' ?><?= !empty($m['desconto_pct']) ? ' (vale −' . (int) $m['desconto_pct'] . '%)' : '' ?><br>
                                <span class="estado <?= !empty($m['pago']) ? 'estado-pago' : 'estado-por-pagar' ?>"><?= !empty($m['pago']) ? 'pago' : 'por pagar' ?></span></td>
                            <td><?= $m['observacoes'] ? esc($m['observacoes']) : '—' ?></td>
                            <td>
<?php if ($m['imagem']): ?>
                                <a href="<?= esc(UPLOADS_URL . '/' . $m['imagem']) ?>" target="_blank" rel="noopener"><img class="miniatura" src="<?= esc(UPLOADS_URL . '/' . $m['imagem']) ?>" alt="Imagem de ideia da marcação <?= esc($m['referencia']) ?>"></a>
<?php else: ?>
                                —
<?php endif; ?>
                            </td>
                            <td><span class="estado estado-<?= esc($m['estado']) ?>"><?= esc($m['estado']) ?></span></td>
                            <td>
<?php if ($m['estado'] !== 'cancelada' && $m['data'] >= $hojeStr): ?>
                                <form action="perfil.php" method="post" data-confirmar="Cancelar a marcação <?= esc($m['referencia']) ?>?<?= !empty($m['pago']) && ($m['pagamento'] ?? '') === 'online' ? ' O pagamento online será reembolsado pela clínica.' : '' ?>">
                                    <?= csrf_campo() ?>
                                    <input type="hidden" name="acao" value="cancelar">
                                    <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                    <button type="submit" class="btn-pequeno btn-perigo">Cancelar</button>
                                </form>
<?php endif; ?>
                            </td>
                        </tr>
<?php endforeach; ?>
                    </tbody>
                </table>
            </div>
<?php endif; ?>
        </section>
<?php endif; ?>
<?php include __DIR__ . '/inc/footer.php'; ?>
