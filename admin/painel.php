<?php
require __DIR__ . '/inc/so-admin.php';
$admin = $utilizadorAdmin;   // vem da sessão do site (inc/so-admin.php)
$pdo = db();

$secoes = [
    'marcacoes'    => 'Marcações',
    'mensagens'    => 'Mensagens',
    'utilizadores' => 'Utilizadores',
    'servicos'     => 'Serviços',
];
$sec = (string) ($_GET['sec'] ?? $_POST['sec'] ?? 'marcacoes');
if (!isset($secoes[$sec])) {
    $sec = 'marcacoes';
}

$estadosValidos = ['pendente', 'confirmada', 'cancelada'];
$filtroEstado = (string) ($_GET['estado'] ?? $_POST['filtro'] ?? 'todas');
if ($filtroEstado !== 'todas' && !in_array($filtroEstado, $estadosValidos, true)) {
    $filtroEstado = 'todas';
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $destino = 'painel.php?sec=' . urlencode($sec) . ($sec === 'marcacoes' && $filtroEstado !== 'todas' ? '&estado=' . urlencode($filtroEstado) : '');

    if (empty($_POST) && !empty($_SERVER['CONTENT_LENGTH'])) {
        flash('erro', 'O ficheiro enviado é demasiado grande. Use uma imagem com menos de 2 MB.');
        redirecionar($destino);
    }
    if (!csrf_valido()) {
        flash('erro', 'A sessão expirou. Tente novamente.');
        redirecionar($destino);
    }
    $acao = (string) ($_POST['acao'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);

    switch ($acao) {
        case 'marcacao_estado':
            $estado = (string) ($_POST['estado'] ?? '');
            if (in_array($estado, $estadosValidos, true)) {
                $pdo->prepare('UPDATE marcacoes SET estado = ? WHERE id = ?')->execute([$estado, $id]);
                flash('sucesso', 'Marcação marcada como "' . $estado . '".');
            }
            break;

        case 'marcacao_pago':
            // pagamento em dinheiro recebido no local (ou desfazer)
            $pago = (int) ($_POST['pago'] ?? 1) === 1 ? 1 : 0;
            $pdo->prepare("UPDATE marcacoes SET pago = ? WHERE id = ? AND pagamento = 'local'")->execute([$pago, $id]);
            flash('sucesso', $pago ? 'Pagamento em dinheiro registado.' : 'Pagamento marcado como por pagar.');
            break;

        case 'pagos_guardar':
            // guarda de uma só vez as caixas de confirmação do pagamento (só dinheiro no local, marcações não canceladas)
            $visiveis = array_map('intval', (array) ($_POST['visiveis'] ?? []));
            $marcados = array_map('intval', array_keys((array) ($_POST['pago'] ?? [])));
            $alteradas = 0;
            $upd = $pdo->prepare("UPDATE marcacoes SET pago = ? WHERE id = ? AND pagamento = 'local' AND estado <> 'cancelada' AND pago <> ?");
            foreach ($visiveis as $mid) {
                $novo = in_array($mid, $marcados, true) ? 1 : 0;
                $upd->execute([$novo, $mid, $novo]);
                $alteradas += $upd->rowCount();
            }
            flash('sucesso', $alteradas > 0
                ? ($alteradas === 1 ? 'Alteração guardada.' : $alteradas . ' alterações guardadas.')
                : 'Não havia alterações para guardar.');
            break;

        case 'marcacao_apagar':
            $stmt = $pdo->prepare('SELECT imagem FROM marcacoes WHERE id = ?');
            $stmt->execute([$id]);
            $imagem = $stmt->fetchColumn();
            $pdo->prepare('DELETE FROM marcacoes WHERE id = ?')->execute([$id]);
            apagar_imagem_ideia($imagem ?: null);
            flash('sucesso', 'Marcação apagada.');
            break;

        case 'mensagem_lida':
            $lida = (int) ($_POST['lida'] ?? 1) === 1 ? 1 : 0;
            $pdo->prepare('UPDATE mensagens SET lida = ? WHERE id = ?')->execute([$lida, $id]);
            break;

        case 'mensagem_apagar':
            $pdo->prepare('DELETE FROM mensagens WHERE id = ?')->execute([$id]);
            flash('sucesso', 'Mensagem apagada.');
            break;

        case 'utilizador_role':
            $role = (string) ($_POST['role'] ?? '');
            if ($id === $admin['id']) {
                flash('erro', 'Não pode alterar o seu próprio tipo de conta.');
            } elseif (in_array($role, ['cliente', 'admin'], true)) {
                $pdo->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$role, $id]);
                flash('sucesso', 'Tipo de conta atualizado.');
            }
            break;

        case 'utilizador_apagar':
            if ($id === $admin['id']) {
                flash('erro', 'Não pode apagar a sua própria conta.');
            } else {
                $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
                flash('sucesso', 'Utilizador apagado. As suas marcações foram mantidas.');
            }
            break;

        case 'servico_criar':
            $nome = trim((string) ($_POST['nome'] ?? ''));
            $duracao = trim((string) ($_POST['duracao'] ?? ''));
            $preco = str_replace(',', '.', trim((string) ($_POST['preco'] ?? '')));
            $descCurta = trim((string) ($_POST['descricao'] ?? ''));
            $_SESSION['servico_form'] = ['nome' => $nome, 'duracao' => $duracao, 'preco' => $_POST['preco'] ?? '', 'descricao' => $descCurta];
            $semFicheiro = ($_FILES['imagem']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE;

            $nomeEmUso = $pdo->prepare('SELECT COUNT(*) FROM servicos WHERE lower(nome) = lower(?)');
            $nomeEmUso->execute([$nome]);

            if ($nome === '' || mb_strlen($nome) > 60) {
                flash('erro', 'Indique o nome do serviço (máximo 60 caracteres).');
            } elseif ((int) $nomeEmUso->fetchColumn() > 0) {
                flash('erro', 'Já existe um serviço com esse nome.');
            } elseif (!ctype_digit($duracao) || (int) $duracao < 5 || (int) $duracao > 480) {
                flash('erro', 'Indique a duração em minutos (entre 5 e 480).');
            } elseif (!is_numeric($preco) || (float) $preco <= 0 || (float) $preco > 1000) {
                flash('erro', 'Indique um preço válido (entre 0,01 e 1000).');
            } elseif ($semFicheiro) {
                flash('erro', 'Escolha uma imagem para o serviço.');
            } elseif (mb_strlen($descCurta) > 200) {
                flash('erro', 'A descrição pode ter no máximo 200 caracteres.');
            } else {
                [$okImg, $ficheiro, $msgImg] = guardar_imagem_ideia($_FILES['imagem']);
                if (!$okImg) {
                    flash('erro', $msgImg);
                    break;
                }
                // chave única, usada internamente
                $chave = chave_servico($nome);
                $existe = $pdo->prepare('SELECT COUNT(*) FROM servicos WHERE chave = ?');
                $base = $chave;
                for ($i = 2; ; $i++) {
                    $existe->execute([$chave]);
                    if ((int) $existe->fetchColumn() === 0) {
                        break;
                    }
                    $chave = $base . '-' . $i;
                }
                $min = (int) $duracao;
                $texto = $min >= 60 && $min % 60 === 0 ? ($min / 60) . ' h' : $min . ' min';
                $pdo->prepare(
                    "INSERT INTO servicos (chave, nome, descricao_curta, descricao, duracao_min, duracao_texto, preco, dias, hora_inicio, hora_fim, ativo, imagem)
                     VALUES (?, ?, ?, ?, ?, ?, ?, '1,2,3,4,5,6', '09:00', '19:00', 1, ?)"
                )->execute([
                    $chave, $nome,
                    $descCurta !== '' ? $descCurta : 'Consulte-nos para saber mais sobre este tratamento.',
                    $descCurta !== '' ? $descCurta : 'Consulte-nos para saber mais sobre este tratamento.',
                    $min, $texto, round((float) $preco, 2), $ficheiro,
                ]);
                unset($_SESSION['servico_form']);
                flash('sucesso', 'Serviço «' . $nome . '» adicionado. Já aparece na página de serviços e nas marcações.');
            }
            break;

        case 'servico_atualizar':
            $preco = str_replace(',', '.', trim((string) ($_POST['preco'] ?? '')));
            if (!is_numeric($preco) || (float) $preco <= 0 || (float) $preco > 1000) {
                flash('erro', 'Indique um preço válido (entre 0,01 e 1000).');
            } else {
                $pdo->prepare('UPDATE servicos SET preco = ?, ativo = ? WHERE id = ?')
                    ->execute([round((float) $preco, 2), isset($_POST['ativo']) ? 1 : 0, $id]);
                flash('sucesso', 'Serviço atualizado.');
            }
            break;
    }
    redirecionar($destino);
}

$hojeStr = date('Y-m-d');
$cont = [];
$consultas = [
    'pendentes' => ["SELECT COUNT(*) FROM marcacoes WHERE estado = 'pendente' AND data >= ?", [$hojeStr]],
    'hoje'      => ["SELECT COUNT(*) FROM marcacoes WHERE data = ? AND estado <> 'cancelada'", [$hojeStr]],
    'clientes'  => ["SELECT COUNT(*) FROM users WHERE role = 'cliente'", []],
    'mensagens' => ['SELECT COUNT(*) FROM mensagens WHERE lida = 0', []],
];
foreach ($consultas as $chave => [$sql, $params]) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $cont[$chave] = (int) $stmt->fetchColumn();
}

/** Formulário com um único botão (para as ações nas tabelas) */
$formAcao = function (string $acao, array $campos, string $texto, string $classe = 'btn-pequeno', string $confirmar = '') use ($sec, $filtroEstado): string {
    $h = '<form action="painel.php" method="post" class="form-inline"'
        . ($confirmar !== '' ? ' data-confirmar="' . esc($confirmar) . '"' : '') . '>'
        . csrf_campo()
        . '<input type="hidden" name="acao" value="' . esc($acao) . '">'
        . '<input type="hidden" name="sec" value="' . esc($sec) . '">'
        . '<input type="hidden" name="filtro" value="' . esc($filtroEstado) . '">';
    foreach ($campos as $nome => $valor) {
        $h .= '<input type="hidden" name="' . esc($nome) . '" value="' . esc($valor) . '">';
    }
    return $h . '<button type="submit" class="' . esc($classe) . '">' . esc($texto) . '</button></form>';
};

$marcacoes = $listaMensagens = $utilizadores = $servicos = [];
if ($sec === 'marcacoes') {
    $sql = 'SELECT m.*, s.nome AS servico_nome FROM marcacoes m JOIN servicos s ON s.id = m.servico_id'
        . ($filtroEstado !== 'todas' ? ' WHERE m.estado = :e' : '')
        . " ORDER BY (m.data < date('now', 'localtime')), m.data, m.hora LIMIT 300";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($filtroEstado !== 'todas' ? [':e' => $filtroEstado] : []);
    $marcacoes = $stmt->fetchAll();
} elseif ($sec === 'mensagens') {
    $listaMensagens = $pdo->query('SELECT * FROM mensagens ORDER BY lida, criado_em DESC LIMIT 200')->fetchAll();
} elseif ($sec === 'utilizadores') {
    $utilizadores = $pdo->query(
        'SELECT u.*, (SELECT COUNT(*) FROM marcacoes m WHERE m.user_id = u.id) AS n_marcacoes
           FROM users u ORDER BY u.role, u.nome'
    )->fetchAll();
} else {
    $servicos = $pdo->query('SELECT * FROM servicos ORDER BY id')->fetchAll();
}

$tituloAdmin = 'Painel';
require __DIR__ . '/inc/cabecalho.php';
?>
        <section class="seccao-container seccao-larga seccao-fundo-claro">
            <h1 class="titulo-seccao">Painel de Administração</h1>
            <p class="subtitulo-seccao">Olá, <?= esc(explode(' ', $admin['nome'])[0]) ?>. Aqui gere as marcações, as mensagens, os utilizadores e os serviços.</p>

            <div class="grelha-3-colunas resumo-admin">
                <article class="cartao"><span class="numero-grande"><?= $cont['pendentes'] ?></span><p>Marcações pendentes</p></article>
                <article class="cartao"><span class="numero-grande"><?= $cont['hoje'] ?></span><p>Marcações para hoje</p></article>
                <article class="cartao"><span class="numero-grande"><?= $cont['clientes'] ?></span><p>Clientes registados</p></article>
                <article class="cartao"><span class="numero-grande"><?= $cont['mensagens'] ?></span><p>Mensagens por ler</p></article>
            </div>

            <nav class="abas" aria-label="Secções da administração">
<?php foreach ($secoes as $chave => $nome): ?>
                <a href="painel.php?sec=<?= esc($chave) ?>"<?= $chave === $sec ? ' class="ativa" aria-current="page"' : '' ?>><?= esc($nome) ?></a>
<?php endforeach; ?>
            </nav>

<?php if ($sec === 'marcacoes'): ?>
            <form action="painel.php" method="get" class="filtro-admin">
                <input type="hidden" name="sec" value="marcacoes">
                <label for="estado">Estado:</label>
                <select id="estado" name="estado" onchange="this.form.submit()">
                    <option value="todas"<?= $filtroEstado === 'todas' ? ' selected' : '' ?>>Todas</option>
<?php foreach ($estadosValidos as $e): ?>
                    <option value="<?= esc($e) ?>"<?= $filtroEstado === $e ? ' selected' : '' ?>><?= esc(ucfirst($e)) ?></option>
<?php endforeach; ?>
                </select>
                <noscript><button type="submit" class="btn-pequeno">Filtrar</button></noscript>
            </form>

<?php if (!$marcacoes): ?>
            <p class="filtro-vazio">Não há marcações para mostrar.</p>
<?php else: ?>
            <form action="painel.php" method="post" id="form-pagos" class="barra-guardar">
                <?= csrf_campo() ?>
                <input type="hidden" name="acao" value="pagos_guardar">
                <input type="hidden" name="sec" value="<?= esc($sec) ?>">
                <input type="hidden" name="filtro" value="<?= esc($filtroEstado) ?>">
                <button type="submit" class="btn-cta" id="btn-guardar-pagos" disabled>Confirmar alterações</button>
                <span class="barra-guardar-info" id="info-pagos" aria-live="polite">Clique nas caixas da coluna Confirmação e depois em «Confirmar alterações».</span>
            </form>
            <div class="tabela-wrapper">
                <table class="tabela-admin">
                    <thead>
                        <tr><th>Ref.</th><th>Cliente</th><th>Serviço</th><th>Data</th><th>Hora</th><th>Pagamento</th><th>Confirmação</th><th>Observações</th><th>Ideia</th><th>Estado</th><th>Ações</th></tr>
                    </thead>
                    <tbody>
<?php foreach ($marcacoes as $m): ?>
                        <tr>
                            <td><?= esc($m['referencia']) ?></td>
                            <td><strong><?= esc($m['nome']) ?></strong><br><?= esc($m['email']) ?><br><?= esc($m['telefone']) ?><?= $m['user_id'] ? '' : ' <em>(sem conta)</em>' ?></td>
                            <td><?= esc($m['servico_nome']) ?></td>
                            <td><?= esc(data_curta($m['data'])) ?></td>
                            <td><?= esc($m['hora']) ?></td>
                            <td><?= esc(PAGAMENTOS[$m['pagamento']] ?? '—') ?><br>
                                <?= $m['valor'] !== null ? esc(fmt_preco((float) $m['valor'])) : '' ?><?= $m['desconto_pct'] ? ' <small>(vale −' . (int) $m['desconto_pct'] . '%)</small>' : '' ?>
<?php if ($m['pago_ref']): ?>
                                <br><small><?= esc($m['pago_ref']) ?> · •••• <?= esc($m['cartao_final']) ?></small>
<?php endif; ?></td>
                            <td class="celula-confirmacao">
<?php if ($m['estado'] === 'cancelada'): ?>
                                —
<?php elseif ($m['pagamento'] === 'local'): ?>
                                <!-- Caixa clicável: só fica gravada ao carregar em «Confirmar alterações» (form-pagos) -->
                                <label class="caixa-pago<?= $m['pago'] ? ' marcada' : '' ?>">
                                    <input type="hidden" form="form-pagos" name="visiveis[]" value="<?= (int) $m['id'] ?>">
                                    <input type="checkbox" form="form-pagos" name="pago[<?= (int) $m['id'] ?>]" value="1" data-original="<?= $m['pago'] ? 1 : 0 ?>"<?= $m['pago'] ? ' checked' : '' ?>>
                                    <span class="caixa" aria-hidden="true"></span>
                                    <span class="caixa-texto"><?= $m['pago'] ? 'Pago' : 'Por pagar' ?></span>
                                </label>
<?php else: ?>
                                <span class="caixa-pago marcada fixa" title="Pago online no ato da marcação">
                                    <span class="caixa" aria-hidden="true"></span>
                                    <span class="caixa-texto">Pago online</span>
                                </span>
<?php endif; ?></td>
                            <td class="celula-texto"><?= $m['observacoes'] ? esc($m['observacoes']) : '—' ?></td>
                            <td>
<?php if ($m['imagem']): ?>
                                <a href="<?= esc(RAIZ_URL . 'uploads/' . $m['imagem']) ?>" target="_blank" rel="noopener"><img class="miniatura" src="<?= esc(RAIZ_URL . 'uploads/' . $m['imagem']) ?>" alt="Imagem de ideia da marcação <?= esc($m['referencia']) ?>"></a>
<?php else: ?>
                                —
<?php endif; ?>
                            </td>
                            <td><span class="estado estado-<?= esc($m['estado']) ?>"><?= esc($m['estado']) ?></span></td>
                            <td class="acoes-linha">
<?php if ($m['estado'] !== 'confirmada'): ?>
                                <?= $formAcao('marcacao_estado', ['id' => $m['id'], 'estado' => 'confirmada'], 'Confirmar') ?>
<?php endif; ?>
<?php if ($m['estado'] !== 'cancelada'): ?>
                                <?= $formAcao('marcacao_estado', ['id' => $m['id'], 'estado' => 'cancelada'], 'Cancelar', 'btn-pequeno btn-neutro') ?>
<?php endif; ?>
                                <?= $formAcao('marcacao_apagar', ['id' => $m['id']], 'Apagar', 'btn-pequeno btn-perigo', 'Apagar definitivamente a marcação ' . $m['referencia'] . '?') ?>
                            </td>
                        </tr>
<?php endforeach; ?>
                    </tbody>
                </table>
            </div>
<?php endif; ?>

<?php elseif ($sec === 'mensagens'): ?>
<?php if (!$listaMensagens): ?>
            <p class="filtro-vazio">Ainda não há mensagens.</p>
<?php endif; ?>
<?php foreach ($listaMensagens as $m): ?>
            <article class="cartao-msg<?= $m['lida'] ? '' : ' nao-lida' ?>">
                <header>
                    <strong><?= esc($m['nome']) ?></strong>
                    <span><?= esc($m['email']) ?><?= $m['telefone'] ? ' · ' . esc($m['telefone']) : '' ?></span>
                    <span><?= esc($m['criado_em']) ?></span>
                </header>
                <p class="assunto-msg"><?= esc($m['assunto']) ?></p>
                <p><?= nl2br(esc($m['mensagem'])) ?></p>
                <div class="acoes-linha">
                    <?= $formAcao('mensagem_lida', ['id' => $m['id'], 'lida' => $m['lida'] ? 0 : 1], $m['lida'] ? 'Marcar como por ler' : 'Marcar como lida') ?>
                    <?= $formAcao('mensagem_apagar', ['id' => $m['id']], 'Apagar', 'btn-pequeno btn-perigo', 'Apagar esta mensagem?') ?>
                </div>
            </article>
<?php endforeach; ?>

<?php elseif ($sec === 'utilizadores'): ?>
            <div class="tabela-wrapper">
                <table class="tabela-admin">
                    <thead>
                        <tr><th>Nome</th><th>Email</th><th>Telemóvel</th><th>Tipo</th><th>Marcações</th><th>Criada em</th><th>Ações</th></tr>
                    </thead>
                    <tbody>
<?php foreach ($utilizadores as $x): ?>
                        <tr>
                            <td><strong><?= esc($x['nome']) ?></strong></td>
                            <td><?= esc($x['email']) ?></td>
                            <td><?= esc($x['telefone']) ?></td>
                            <td><span class="estado <?= $x['role'] === 'admin' ? 'estado-confirmada' : 'estado-pendente' ?>"><?= $x['role'] === 'admin' ? 'admin' : 'cliente' ?></span></td>
                            <td><?= (int) $x['n_marcacoes'] ?></td>
                            <td><?= esc(data_curta(substr($x['criado_em'], 0, 10))) ?></td>
                            <td class="acoes-linha">
<?php if ((int) $x['id'] === $admin['id']): ?>
                                <em>(a sua conta)</em>
<?php else: ?>
                                <?= $formAcao('utilizador_role', ['id' => $x['id'], 'role' => $x['role'] === 'admin' ? 'cliente' : 'admin'], $x['role'] === 'admin' ? 'Tornar cliente' : 'Tornar admin', 'btn-pequeno btn-neutro', 'Alterar o tipo de conta de ' . $x['nome'] . '?') ?>
                                <?= $formAcao('utilizador_apagar', ['id' => $x['id']], 'Apagar', 'btn-pequeno btn-perigo', 'Apagar a conta de ' . $x['nome'] . '?') ?>
<?php endif; ?>
                            </td>
                        </tr>
<?php endforeach; ?>
                    </tbody>
                </table>
            </div>

<?php else: ?>
<?php $sf = $_SESSION['servico_form'] ?? ['nome' => '', 'duracao' => '', 'preco' => '', 'descricao' => '']; unset($_SESSION['servico_form']); ?>
            <details class="novo-servico"<?= $sf['nome'] !== '' || $sf['duracao'] !== '' || $sf['preco'] !== '' ? ' open' : '' ?>>
                <summary class="btn-cta">+ Adicionar serviço</summary>
                <form action="painel.php?sec=servicos" method="post" enctype="multipart/form-data" class="form-novo-servico">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="acao" value="servico_criar">
                    <input type="hidden" name="sec" value="servicos">
                    <div class="grupo-form">
                        <label for="ns-nome">Nome do serviço *</label>
                        <input type="text" id="ns-nome" name="nome" maxlength="60" value="<?= esc($sf['nome']) ?>" required>
                    </div>
                    <div class="grupo-form">
                        <label for="ns-duracao">Duração (minutos) *</label>
                        <input type="number" id="ns-duracao" name="duracao" min="5" max="480" step="5" value="<?= esc($sf['duracao']) ?>" required>
                    </div>
                    <div class="grupo-form">
                        <label for="ns-preco">Preço (€) *</label>
                        <input type="text" id="ns-preco" name="preco" inputmode="decimal" value="<?= esc($sf['preco']) ?>" required>
                    </div>
                    <div class="grupo-form">
                        <label for="ns-imagem">Imagem do serviço * (JPG, PNG ou WebP, até 2 MB)</label>
                        <input type="file" id="ns-imagem" name="imagem" accept="image/png,image/jpeg,image/webp" required>
                    </div>
                    <div class="grupo-form ns-largo">
                        <label for="ns-descricao">Descrição curta (opcional)</label>
                        <input type="text" id="ns-descricao" name="descricao" maxlength="200" value="<?= esc($sf['descricao']) ?>">
                    </div>
                    <p class="nota-form ns-largo">Os novos serviços ficam com o horário de segunda a sábado, das 09h00 às 19h00.</p>
                    <button type="submit" class="btn-cta btn-submeter">Guardar serviço</button>
                </form>
            </details>

            <div class="tabela-wrapper">
                <table class="tabela-admin">
                    <thead>
                        <tr><th>Serviço</th><th>Duração</th><th>Horário</th><th>Preço base e estado</th></tr>
                    </thead>
                    <tbody>
<?php foreach ($servicos as $s): ?>
                        <tr>
                            <td><strong><?= esc($s['nome']) ?></strong></td>
                            <td><?= esc($s['duracao_texto']) ?></td>
                            <td><?= esc(horario_texto($s)) ?></td>
                            <td>
                                <form action="painel.php" method="post" class="form-servico">
                                    <?= csrf_campo() ?>
                                    <input type="hidden" name="acao" value="servico_atualizar">
                                    <input type="hidden" name="sec" value="servicos">
                                    <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                    <label>Preço (€) <input type="text" name="preco" value="<?= esc(number_format((float) $s['preco'], 2, ',', '')) ?>" size="6" inputmode="decimal"></label>
                                    <label class="check-inline"><input type="checkbox" name="ativo"<?= $s['ativo'] ? ' checked' : '' ?>> Visível no site</label>
                                    <button type="submit" class="btn-pequeno">Guardar</button>
                                </form>
                            </td>
                        </tr>
<?php endforeach; ?>
                    </tbody>
                </table>
            </div>
<?php endif; ?>
        </section>
<?php require __DIR__ . '/inc/rodape.php'; ?>
