<?php
require_once __DIR__ . '/inc/funcoes.php';
exigir_instalacao();

$assuntos = [
    'facial'   => 'Tratamentos Faciais',
    'corporal' => 'Massagens e Corpo',
    'laser'    => 'Depilação a Laser',
    'unhas'    => 'Manicure / Pedicure',
    'marcacao' => 'Pedido de Marcação',
    'outro'    => 'Outras Questões / Horários',
];

$u = utilizador_atual();
$v = [
    'nome'     => $u['nome'] ?? '',
    'email'    => $u['email'] ?? '',
    'telefone' => '',
    'assunto'  => (string) ($_GET['assunto'] ?? ''),
    'mensagem' => '',
];
if (!isset($assuntos[$v['assunto']])) {
    $v['assunto'] = '';
}
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $erros['geral'] = 'Os dados enviados são demasiado grandes.';
    } elseif (!csrf_valido()) {
        $erros['geral'] = 'A sessão expirou. Atualize a página e tente novamente.';
    } elseif (trim((string) ($_POST['website'] ?? '')) !== '') {
        flash('sucesso', 'Obrigada! O seu pedido foi enviado com sucesso.');
        redirecionar('contactos.php');
    } else {
        foreach (['nome', 'email', 'telefone', 'assunto', 'mensagem'] as $campo) {
            $v[$campo] = trim((string) ($_POST[$campo] ?? ''));
        }

        if (!nome_valido($v['nome'])) {
            $erros['nome'] = 'Indique o seu nome completo (só letras, mínimo 3 caracteres).';
        }
        if (!email_valido($v['email'])) {
            $erros['email'] = 'Indique um email válido (ex.: nome@email.com).';
        }
        if ($v['telefone'] !== '' && !telefone_valido($v['telefone'])) {
            $erros['telefone'] = 'Indique um número de telefone válido (9 a 13 dígitos).';
        }
        if (!isset($assuntos[$v['assunto']])) {
            $erros['assunto'] = 'Selecione o serviço ou assunto.';
        }
        if (mb_strlen($v['mensagem']) < 10) {
            $erros['mensagem'] = 'A mensagem deve ter pelo menos 10 caracteres.';
        } elseif (mb_strlen($v['mensagem']) > 500) {
            $erros['mensagem'] = 'A mensagem não pode ter mais de 500 caracteres.';
        }

        if (!$erros) {
            $stmt = db()->prepare(
                'INSERT INTO mensagens (nome, email, telefone, assunto, mensagem) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$v['nome'], $v['email'], $v['telefone'], $assuntos[$v['assunto']], $v['mensagem']]);
            flash('sucesso', 'Obrigada, ' . explode(' ', $v['nome'])[0] . '! O seu pedido foi enviado com sucesso. Responderemos o mais brevemente possível.');
            redirecionar('contactos.php');
        }
    }
}

$titulo = 'Contactos';
$pagina = 'contactos';
include __DIR__ . '/inc/header.php';
?>
        <section class="seccao-container">
            <h1 class="titulo-seccao">CONTACTOS E LOCALIZAÇÃO</h1>
            <p class="subtitulo-seccao">Estamos à sua disposição para esclarecer qualquer dúvida sobre os nossos tratamentos ou horários.</p>

            <div class="contactos-grid">
                <div class="bloco-info">
                    <h3>A Nossa Morada</h3>
                    <p>R. Manuel Lopes Porto<br>3045-241 Coimbra</p>

                    <h3>Contactos Diretos</h3>
                    <p><strong>Telefone:</strong> +351 239 802 000</p>
                    <p><strong>Email:</strong> geral@serenaestetica.pt</p>

                    <h3>Horário de Funcionamento</h3>
                    <ul class="lista-horario">
                        <li><span>Segunda a Sexta-feira</span> <strong>09:00 – 20:00</strong></li>
                        <li><span>Sábados</span> <strong>09:00 – 18:00</strong></li>
                        <li><span>Domingos e Feriados</span> <strong>Encerrado</strong></li>
                    </ul>
                </div>
                <div class="form-contacto" id="formulario">
                    <h2 style="font-family: var(--fonte-menu); font-size: 1.8rem; margin-bottom: 20px; color: var(--cor-bordo);">
                        Esclarecimento de Dúvidas
                    </h2>
<?php if (isset($erros['geral'])): ?>
                    <div class="flash flash-erro" role="alert"><?= esc($erros['geral']) ?></div>
<?php endif; ?>
                    <form action="contactos.php" method="post" id="form-contacto" novalidate>
                        <?= csrf_campo() ?>
                        <div class="campo-escondido" aria-hidden="true">
                            <label for="website">Não preencha este campo</label>
                            <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                        </div>

                        <div class="grupo-form">
                            <label for="nome">Nome Completo *</label>
                            <input type="text" id="nome" name="nome" placeholder="Insira o seu nome" value="<?= esc($v['nome']) ?>"<?= classe_invalido($erros, 'nome') ?> required>
                            <?= erro_campo($erros, 'nome') ?>
                        </div>

                        <div class="grupo-form">
                            <label for="email">Endereço de Email *</label>
                            <input type="email" id="email" name="email" placeholder="exemplo@email.com" value="<?= esc($v['email']) ?>"<?= classe_invalido($erros, 'email') ?> required>
                            <?= erro_campo($erros, 'email') ?>
                        </div>

                        <div class="grupo-form">
                            <label for="telefone">Contacto Telefónico</label>
                            <input type="tel" id="telefone" name="telefone" placeholder="+351 900 000 000" value="<?= esc($v['telefone']) ?>"<?= classe_invalido($erros, 'telefone') ?>>
                            <?= erro_campo($erros, 'telefone') ?>
                        </div>

                        <div class="grupo-form">
                            <label for="assunto">Serviço / Assunto da Dúvida *</label>
                            <select id="assunto" name="assunto"<?= classe_invalido($erros, 'assunto') ?> required>
                                <option value="">Selecione uma opção...</option>
<?php foreach ($assuntos as $chave => $texto): ?>
                                <option value="<?= esc($chave) ?>"<?= $v['assunto'] === $chave ? ' selected' : '' ?>><?= esc($texto) ?></option>
<?php endforeach; ?>
                            </select>
                            <?= erro_campo($erros, 'assunto') ?>
                        </div>

                        <div class="grupo-form">
                            <label for="mensagem">A Sua Mensagem *</label>
                            <textarea id="mensagem" name="mensagem" rows="4" maxlength="500" placeholder="Escreva aqui a sua dúvida..."<?= classe_invalido($erros, 'mensagem') ?> required><?= esc($v['mensagem']) ?></textarea>
                            <?= erro_campo($erros, 'mensagem') ?>
                        </div>

                        <p class="nota-form">Ao enviar, aceita a nossa <a href="privacidade.php" target="_blank" rel="noopener">Política de Privacidade</a>.</p>
                        <button type="submit" class="btn-submeter">Enviar Pedido de Esclarecimento</button>
                    </form>
                </div>
            </div>
        </section>
<?php include __DIR__ . '/inc/footer.php'; ?>
