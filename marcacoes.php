<?php
require_once __DIR__ . '/inc/funcoes.php';
exigir_instalacao();

$u = utilizador_atual();
if (eh_admin()) {                       // a conta de administração não faz marcações
    if (($_GET['acao'] ?? '') === 'horas') {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        exit(json_encode(['ok' => false, 'erro' => 'A conta de administração não faz marcações.'], JSON_UNESCAPED_UNICODE));
    }
    flash('info', 'A conta de administração não faz marcações. Use o painel de administração.');
    redirecionar('perfil.php');
}
$servicos = servicos_ativos();
$servicosPorId = [];
foreach ($servicos as $s) {
    $servicosPorId[(int) $s['id']] = $s;
}

$acaoAjax = (string) ($_GET['acao'] ?? '');
if ($acaoAjax === 'horas' || $acaoAjax === 'mes') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $responder = function (array $dados): void {
        echo json_encode($dados, JSON_UNESCAPED_UNICODE);
        exit;
    };

    $s = $servicosPorId[(int) ($_GET['servico'] ?? 0)] ?? null;
    if (!$s) {
        $responder(['ok' => false, 'erro' => 'Serviço inválido.']);
    }

    if ($acaoAjax === 'mes') {
        $mesTxt = (string) ($_GET['mes'] ?? '');
        $m = [];
        if (!preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $mesTxt, $m)) {
            $responder(['ok' => false, 'erro' => 'Mês inválido.']);
        }
        $primeiroMes = new DateTimeImmutable($mesTxt . '-01');
        $hojeMes = new DateTimeImmutable('first day of this month today');
        if ($primeiroMes < $hojeMes || $primeiroMes > $hojeMes->modify('+6 months')) {
            $responder(['ok' => false, 'erro' => 'Mês fora do intervalo.']);
        }
        $responder(['ok' => true, 'dias' => estado_dos_dias($s, (int) $m[1], (int) $m[2])]);
    }

    $d = analisar_data((string) ($_GET['data'] ?? ''));
    $erro = erro_data_marcacao($s, $d);
    if ($erro !== '') {
        $responder(['ok' => false, 'erro' => $erro]);
    }
    $horas = horas_do_dia($s, $d);
    $livres = count(array_filter($horas, fn ($h) => $h['livre']));
    $responder(['ok' => true, 'horas' => $horas, 'livres' => $livres, 'dataTexto' => data_pt($d)]);
}

$hoje = new DateTimeImmutable('today');
$v = [
    'servico'     => isset($servicosPorId[(int) ($_GET['servico'] ?? 0)]) ? (string) (int) $_GET['servico'] : '',
    'data'        => '',
    'hora'        => '',
    'nome'        => $u['nome'] ?? '',
    'email'       => $u['email'] ?? '',
    'telefone'    => '',
    'observacoes' => '',
    'pagamento'   => 'local',
    'cartao_nome' => '',
];
if ($u) {
    $stmt = db()->prepare('SELECT telefone FROM users WHERE id = ?');
    $stmt->execute([$u['id']]);
    $v['telefone'] = (string) $stmt->fetchColumn();
}
$erros = [];
$descontoPct = vale_disponivel($u) ? VALE_DESCONTO_PCT : 0;   

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $erros['geral'] = 'Os dados enviados excedem o limite do servidor. Se anexou uma imagem, use uma com menos de 2 MB.';
    } elseif (!csrf_valido()) {
        $erros['geral'] = 'A sessão expirou. Atualize a página e tente novamente.';
    } else {
        foreach (['servico', 'data', 'hora', 'nome', 'email', 'telefone', 'observacoes', 'pagamento', 'cartao_nome'] as $campo) {
            $v[$campo] = trim((string) ($_POST[$campo] ?? ''));
        }
        $cartaoNumero   = (string) ($_POST['cartao_numero'] ?? '');
        $cartaoValidade = (string) ($_POST['cartao_validade'] ?? '');
        $cartaoCvv      = (string) ($_POST['cartao_cvv'] ?? '');

        $servico = $servicosPorId[(int) $v['servico']] ?? null;
        $dataObj = analisar_data($v['data']);

        if (!$servico) {
            $erros['servico'] = 'Selecione o serviço.';
        }

        if ($v['data'] === '') {
            $erros['data'] = 'Escolha a data.';
        } elseif (!$dataObj) {
            $erros['data'] = 'Data inválida.';
        } elseif ($servico) {
            $e = erro_data_marcacao($servico, $dataObj);
            if ($e !== '') {
                $erros['data'] = $e;
            }
        }

        if ($v['hora'] === '') {
            $erros['hora'] = 'Escolha a hora.';
        } elseif ($servico && $dataObj && !isset($erros['data'])) {
            $livres = array_column(array_filter(horas_do_dia($servico, $dataObj), fn($h) => $h['livre']), 'hora');
            if (!in_array($v['hora'], $livres, true)) {
                $erros['hora'] = 'Esta hora não está disponível. Escolha outra.';
            }
        }

        if (!nome_valido($v['nome'])) {
            $erros['nome'] = 'Indique o seu nome completo (só letras, mínimo 3 caracteres).';
        }
        if (!email_valido($v['email'])) {
            $erros['email'] = 'Indique um email válido (ex.: nome@email.com).';
        }
        if (!telefone_valido($v['telefone'])) {
            $erros['telefone'] = 'Indique um contacto telefónico válido (9 a 13 dígitos).';
        }
        if (mb_strlen($v['observacoes']) > 300) {
            $erros['observacoes'] = 'As observações não podem ter mais de 300 caracteres.';
        }

        if (!isset(PAGAMENTOS[$v['pagamento']])) {
            $erros['pagamento'] = 'Escolha a forma de pagamento.';
        } elseif ($v['pagamento'] === 'online') {
            $erros += validar_cartao($v['cartao_nome'], $cartaoNumero, $cartaoValidade, $cartaoCvv);
        }
        $imagemNome = null;
        if (!$erros) {
            [$ok, $imagemNome, $msgImagem] = guardar_imagem_ideia($_FILES['imagem'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
            if (!$ok) {
                $erros['imagem'] = $msgImagem;
            }
        }

        if (!$erros) {
            $pdo = db();
            try {
                $pdo->exec('BEGIN IMMEDIATE');
                $livres = array_column(array_filter(horas_do_dia($servico, $dataObj), fn($h) => $h['livre']), 'hora');

                if (!in_array($v['hora'], $livres, true)) {
                    $pdo->exec('ROLLBACK');
                    apagar_imagem_ideia($imagemNome);
                    $erros['hora'] = 'Entretanto esta hora foi reservada por outra pessoa. Escolha outra.';
                } else {
                    $online = $v['pagamento'] === 'online';
                    $descontoPct = vale_disponivel($u) ? VALE_DESCONTO_PCT : 0;      
                    $valor = preco_com_desconto((float) $servico['preco'], $descontoPct);
                    $pagoRef = null;
                    $final4 = null;
                    if ($online) {
                        [$aprovado, $pagoRef, $final4, $msgPagamento] = processar_pagamento_simulado($cartaoNumero, $valor);
                        if (!$aprovado) {
                            $pdo->exec('ROLLBACK');
                            apagar_imagem_ideia($imagemNome);
                            $erros['cartao_numero'] = $msgPagamento;
                        }
                    }
                    if (!$erros) {
                        $referencia = 'SE-' . strtoupper(bin2hex(random_bytes(3)));
                        $stmt = $pdo->prepare(
                            'INSERT INTO marcacoes
                                (referencia, user_id, servico_id, nome, email, telefone, data, hora, observacoes, imagem,
                                 estado, pagamento, pago, valor, pago_ref, cartao_final, desconto_pct)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                        );
                        $stmt->execute([
                            $referencia, $u['id'] ?? null, $servico['id'], $v['nome'], $v['email'], $v['telefone'],
                            $v['data'], $v['hora'], $v['observacoes'] !== '' ? $v['observacoes'] : null, $imagemNome,
                            $online ? 'confirmada' : 'pendente', $v['pagamento'], $online ? 1 : 0, $valor, $pagoRef, $final4, $descontoPct,
                        ]);
                        $pdo->exec('COMMIT');

                        $resumo = $servico['nome'] . ' · ' . data_pt($dataObj) . ' às ' . $v['hora'] . '. Referência: ' . $referencia . '. '
                            . ($descontoPct > 0 ? 'Vale de ' . $descontoPct . '% aplicado. ' : '');
                        if ($online) {
                            flash('sucesso', 'Marcação confirmada, ' . explode(' ', $v['nome'])[0] . '! ' . $resumo
                                . 'Pagamento online de ' . fmt_preco($valor) . ' recebido (cartão terminado em ' . $final4 . ', ref. ' . $pagoRef . ').');
                        } else {
                            flash('sucesso', 'Marcação registada, ' . explode(' ', $v['nome'])[0] . '! ' . $resumo
                                . 'Pagamento em dinheiro no momento do atendimento (' . fmt_preco($valor) . '). Entraremos em contacto para confirmar.');
                        }
                        redirecionar('marcacoes.php');
                    }
                }
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->exec('ROLLBACK');
                }
                apagar_imagem_ideia($imagemNome);
                $erros['geral'] = 'Não foi possível registar a marcação. Tente novamente.';
            }
        }
    }
}

$servicoAtual = $servicosPorId[(int) $v['servico']] ?? null;
$dataAtual = analisar_data($v['data']);
$minhas = [];
if ($u) {
    $stmt = db()->prepare(
        "SELECT m.*, s.nome AS servico_nome
           FROM marcacoes m JOIN servicos s ON s.id = m.servico_id
          WHERE m.user_id = ? AND m.estado <> 'cancelada' AND m.data >= date('now', 'localtime')
          ORDER BY m.data, m.hora LIMIT 5"
    );
    $stmt->execute([$u['id']]);
    $minhas = $stmt->fetchAll();
}

$titulo = 'Marcações';
$pagina = 'marcacoes';
include __DIR__ . '/inc/header.php';
?>
        <section class="seccao-container seccao-larga">
            <h1 class="titulo-seccao">Marcações</h1>
            <p class="subtitulo-seccao">Escolha o tratamento, clique no dia no calendário e depois na hora que preferir. Os horários são de 30 em 30 minutos e cada marcação reserva o tempo todo do tratamento.</p>

            <div class="marcacoes-grid">
                <div class="form-contacto" id="formulario-marcacao">
                    <h2 style="font-family: var(--fonte-menu); font-size: 1.8rem; margin-bottom: 20px; color: var(--cor-bordo);">
                        Reserve o Seu Momento
                    </h2>
<?php if (isset($erros['geral'])): ?>
                    <div class="flash flash-erro" role="alert"><?= esc($erros['geral']) ?></div>
<?php endif; ?>
<?php if (!$u): ?>
                    <aside class="vale" aria-label="Vale de desconto">
                        <div class="vale-percentagem"><strong><?= VALE_DESCONTO_PCT ?>%</strong><span>desconto</span></div>
                        <div class="vale-texto">
                            <h3>Vale de boas-vindas</h3>
                            <p>Crie a sua conta e ganhe <strong><?= VALE_DESCONTO_PCT ?>% de desconto</strong> na sua primeira marcação. É aplicado automaticamente.</p>
                            <div class="vale-botoes">
                                <a href="registo.php?next=marcacoes.php" class="btn-pequeno">Criar conta</a>
                            </div>
                        </div>
                    </aside>
<?php elseif ($descontoPct > 0): ?>
                    <aside class="vale vale-ativo" aria-label="Vale de desconto">
                        <div class="vale-percentagem"><strong><?= (int) $descontoPct ?>%</strong><span>desconto</span></div>
                        <div class="vale-texto">
                            <h3>Tem um vale de <?= (int) $descontoPct ?>%!</h3>
                            <p>O desconto é aplicado automaticamente nesta marcação (vale de boas-vindas da sua conta nova).</p>
                        </div>
                    </aside>
<?php endif; ?>
                    <form action="marcacoes.php" method="post" id="form-marcacao" enctype="multipart/form-data" novalidate data-desconto="<?= (int) $descontoPct ?>">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="data" id="data" value="<?= esc($v['data']) ?>">
                        <input type="hidden" name="hora" id="hora" value="<?= esc($v['hora']) ?>">
                        <div class="passo">
                            <h3 class="passo-titulo"><span>1</span> Escolha o serviço</h3>
                            <div class="grupo-form">
                                <label for="servico" class="so-leitores">Serviço *</label>
                                <select id="servico" name="servico"<?= classe_invalido($erros, 'servico') ?> required>
                                    <option value="">Selecione um serviço...</option>
<?php foreach ($servicos as $s): ?>
                                    <option value="<?= (int) $s['id'] ?>"
                                            data-nome="<?= esc($s['nome']) ?>"
                                            data-duracao="<?= esc($s['duracao_texto']) ?>"
                                            data-preco="<?= esc(fmt_preco((float) $s['preco'])) ?>"
                                            data-preco-num="<?= esc((string) (float) $s['preco']) ?>"
                                            data-horario="<?= esc(horario_texto($s)) ?>"<?= (string) $s['id'] === $v['servico'] ? ' selected' : '' ?>>
                                        <?= esc($s['nome']) ?> — desde <?= esc(fmt_preco_curto((float) $s['preco'])) ?>
                                    </option>
<?php endforeach; ?>
                                </select>
                                <p class="info-servico" id="info-servico"<?= $servicoAtual ? '' : ' hidden' ?>><?php if ($servicoAtual): ?>Duração: <?= esc($servicoAtual['duracao_texto']) ?> · Disponível: <?= esc(horario_texto($servicoAtual)) ?><?php endif; ?></p>
                                <?= erro_campo($erros, 'servico') ?>
                            </div>
                        </div>
                        <div class="passo">
                            <h3 class="passo-titulo"><span>2</span> Escolha o dia e a hora</h3>
                            <div class="agenda" id="agenda"
                                 data-hoje="<?= esc($hoje->format('Y-m-d')) ?>"
                                 data-limite="<?= esc($hoje->modify('+' . DIAS_ANTECEDENCIA_MAX . ' days')->format('Y-m-d')) ?>"
                                 data-data="<?= esc($v['data']) ?>"
                                 data-hora="<?= esc($v['hora']) ?>">
                                <div class="calendario" id="calendario" aria-label="Calendário de marcações"></div>
                                <div class="horarios" id="horarios" aria-live="polite">
                                    <p class="horarios-vazio">Escolha o serviço e depois o dia no calendário.</p>
                                </div>
                            </div>
                            <ul class="legenda-agenda" aria-label="Legenda">
                                <li><i class="leg leg-livre"></i> Livre</li>
                                <li><i class="leg leg-esgotado"></i> Esgotado / indisponível</li>
                            </ul>
                            <noscript><p class="msg-erro">É necessário ativar o JavaScript para escolher o dia e a hora.</p></noscript>
                            <?= erro_campo($erros, 'data') ?>
                            <?= erro_campo($erros, 'hora') ?>
                        </div>
                        <div class="passo">
                            <h3 class="passo-titulo"><span>3</span> Os seus dados</h3>
                            <div class="grupo-form">
                                <label for="nome">Nome Completo *</label>
                                <input type="text" id="nome" name="nome" placeholder="Insira o seu nome" autocomplete="name" value="<?= esc($v['nome']) ?>"<?= classe_invalido($erros, 'nome') ?> required>
                                <?= erro_campo($erros, 'nome') ?>
                            </div>

                            <div class="linha-2">
                                <div class="grupo-form">
                                    <label for="email">Endereço de Email *</label>
                                    <input type="email" id="email" name="email" placeholder="exemplo@email.com" autocomplete="email" value="<?= esc($v['email']) ?>"<?= classe_invalido($erros, 'email') ?> required>
                                    <?= erro_campo($erros, 'email') ?>
                                </div>
                                <div class="grupo-form">
                                    <label for="telefone">Contacto Telefónico *</label>
                                    <input type="tel" id="telefone" name="telefone" placeholder="+351 900 000 000" autocomplete="tel" value="<?= esc($v['telefone']) ?>"<?= classe_invalido($erros, 'telefone') ?> required>
                                    <?= erro_campo($erros, 'telefone') ?>
                                </div>
                            </div>

                            <div class="grupo-form">
                                <label for="observacoes">Observações (opcional)</label>
                                <textarea id="observacoes" name="observacoes" rows="3" maxlength="300" placeholder="Alergias, preferências, cor de verniz..."<?= classe_invalido($erros, 'observacoes') ?>><?= esc($v['observacoes']) ?></textarea>
                                <?= erro_campo($erros, 'observacoes') ?>
                            </div>

                            <div class="grupo-form">
                                <label for="imagem">Imagem de ideia (opcional)</label>
                                <input type="file" id="imagem" name="imagem" accept="image/png,image/jpeg,image/webp"<?= classe_invalido($erros, 'imagem') ?>>
                                <small class="dica-campo">Mostre-nos o que tem em mente. JPG, PNG ou WebP, até 2 MB.</small>
                                <div class="previa-imagem" id="previa-imagem" hidden>
                                    <img src="" alt="Pré-visualização da imagem escolhida">
                                    <button type="button" class="btn-link" id="remover-imagem">Remover imagem</button>
                                </div>
                                <?= erro_campo($erros, 'imagem') ?>
                            </div>
                        </div>
                        <div class="passo">
                            <h3 class="passo-titulo"><span>4</span> Forma de pagamento</h3>
                            <div class="opcoes-pagamento" role="radiogroup" aria-label="Forma de pagamento">
                                <label class="opcao-pagamento">
                                    <input type="radio" name="pagamento" value="local"<?= $v['pagamento'] !== 'online' ? ' checked' : '' ?>>
                                    <span><strong>Dinheiro, no local</strong>
                                        <small>Paga em dinheiro no momento do atendimento. A marcação fica pendente até ser confirmada pela clínica.</small></span>
                                </label>
                                <label class="opcao-pagamento">
                                    <input type="radio" name="pagamento" value="online"<?= $v['pagamento'] === 'online' ? ' checked' : '' ?>>
                                    <span><strong>Online, agora</strong>
                                        <small>Pagamento com cartão no ato da marcação. A marcação fica logo confirmada.</small></span>
                                </label>
                            </div>
                            <?= erro_campo($erros, 'pagamento') ?>

                            <div class="pagamento-online" id="pagamento-online"<?= $v['pagamento'] === 'online' ? '' : ' hidden' ?>>
                                <p class="aviso-simulacao"><strong>Pagamento de demonstração (projeto escolar).</strong>
                                    Não é cobrado dinheiro real nem são guardados dados do cartão. Não introduza dados reais:
                                    use o cartão de teste <strong>4242 4242 4242 4242</strong>, qualquer validade futura e CVV <strong>123</strong>.</p>
                                <p class="total-pagar">Valor a pagar agora: <strong id="total-pagar"><?= $servicoAtual ? esc(fmt_preco((float) $servicoAtual['preco'])) : '—' ?></strong> <small>(preço base)</small></p>

                                <div class="grupo-form">
                                    <label for="cartao_nome">Nome no cartão *</label>
                                    <input type="text" id="cartao_nome" name="cartao_nome" autocomplete="cc-name" value="<?= esc($v['cartao_nome']) ?>"<?= classe_invalido($erros, 'cartao_nome') ?>>
                                    <?= erro_campo($erros, 'cartao_nome') ?>
                                </div>
                                <div class="grupo-form">
                                    <label for="cartao_numero">Número do cartão *</label>
                                    <input type="text" id="cartao_numero" name="cartao_numero" inputmode="numeric" autocomplete="cc-number" placeholder="4242 4242 4242 4242" maxlength="23"<?= classe_invalido($erros, 'cartao_numero') ?>>
                                    <?= erro_campo($erros, 'cartao_numero') ?>
                                </div>
                                <div class="linha-2">
                                    <div class="grupo-form">
                                        <label for="cartao_validade">Validade (MM/AA) *</label>
                                        <input type="text" id="cartao_validade" name="cartao_validade" inputmode="numeric" autocomplete="cc-exp" placeholder="MM/AA" maxlength="5"<?= classe_invalido($erros, 'cartao_validade') ?>>
                                        <?= erro_campo($erros, 'cartao_validade') ?>
                                    </div>
                                    <div class="grupo-form">
                                        <label for="cartao_cvv">CVV *</label>
                                        <input type="password" id="cartao_cvv" name="cartao_cvv" inputmode="numeric" autocomplete="cc-csc" placeholder="123" maxlength="4"<?= classe_invalido($erros, 'cartao_cvv') ?>>
                                        <?= erro_campo($erros, 'cartao_cvv') ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <p class="nota-form">Ao confirmar, aceita a nossa <a href="privacidade.php" target="_blank" rel="noopener">Política de Privacidade</a>.</p>
                        <button type="submit" class="btn-submeter" id="btn-marcar">Confirmar Marcação</button>
                    </form>
                </div>
                <div class="bloco-info">
                    <h3>Resumo do Pedido</h3>
                    <ul class="lista-horario" id="resumo">
                        <li><span>Serviço</span> <strong id="res-servico"><?= $servicoAtual ? esc($servicoAtual['nome']) : '—' ?></strong></li>
                        <li><span>Data</span> <strong id="res-data"><?= $dataAtual ? esc($dataAtual->format('d/m/Y')) : '—' ?></strong></li>
                        <li><span>Hora</span> <strong id="res-hora"><?= $v['hora'] !== '' ? esc($v['hora']) : '—' ?></strong></li>
                        <li><span>Duração</span> <strong id="res-duracao"><?= $servicoAtual ? esc($servicoAtual['duracao_texto']) : '—' ?></strong></li>
                        <li><span>Preço base</span> <strong id="res-preco"><?= $servicoAtual ? esc(fmt_preco((float) $servicoAtual['preco'])) : '—' ?></strong></li>
                        <li id="linha-desconto"<?= $descontoPct > 0 ? '' : ' hidden' ?>><span>Vale <?= (int) $descontoPct ?>%</span> <strong id="res-desconto">—</strong></li>
                        <li id="linha-total"<?= $descontoPct > 0 ? '' : ' hidden' ?>><span>Total a pagar</span> <strong id="res-total">—</strong></li>
                        <li><span>Pagamento</span> <strong id="res-pagamento"><?= esc(PAGAMENTOS[$v['pagamento']] ?? PAGAMENTOS['local']) ?></strong></li>
                    </ul>

                    <h3>Horário de Funcionamento</h3>
                    <ul class="lista-horario">
                        <li><span>Segunda a Sexta-feira</span> <strong>09:00 – 20:00</strong></li>
                        <li><span>Sábados</span> <strong>09:00 – 18:00</strong></li>
                        <li><span>Domingos e Feriados</span> <strong>Encerrado</strong></li>
                    </ul>

                    <h3>As Minhas Marcações</h3>
<?php if ($u): ?>
<?php if ($minhas): ?>
                    <ul class="lista-marcacoes">
<?php foreach ($minhas as $m): ?>
                        <li>
                            <div>
                                <strong><?= esc($m['servico_nome']) ?></strong>
                                <span><?= esc(data_curta($m['data'])) ?> às <?= esc($m['hora']) ?> · Ref. <?= esc($m['referencia']) ?></span>
                            </div>
                            <span class="estado estado-<?= esc($m['estado']) ?>"><?= esc($m['estado']) ?></span>
                        </li>
<?php endforeach; ?>
                    </ul>
                    <p class="nota-info"><a href="perfil.php">Ver e gerir todas no meu perfil</a></p>
<?php else: ?>
                    <p class="nota-info">Ainda não tem marcações futuras.</p>
<?php endif; ?>
<?php else: ?>
                    <p class="nota-info"><a href="login.php?next=marcacoes.php">Inicie sessão</a> ou <a href="registo.php?next=marcacoes.php">registe-se</a> para acompanhar e gerir as suas marcações.</p>
<?php endif; ?>
                    <p class="nota-info">Para alterações de última hora, ligue para +351 239 802 000.</p>
                </div>
            </div>
        </section>
<?php include __DIR__ . '/inc/footer.php'; ?>
