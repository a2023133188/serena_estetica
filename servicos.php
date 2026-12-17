<?php
require_once __DIR__ . '/inc/funcoes.php';
exigir_instalacao();

$servicos = servicos_ativos();
$titulo = 'Serviços e Preços';
$pagina = 'servicos';
include __DIR__ . '/inc/header.php';
?>
        <section class="seccao-container">
            <h1 class="titulo-seccao">OS NOSSOS SERVIÇOS</h1>
            <p class="subtitulo-seccao">Cuidados pensados em si.</p>

            <div class="servicos-grelha">
<?php foreach ($servicos as $s): ?>
                <!-- <?= esc($s['nome']) ?> -->
                <article class="servico-bloco">
                    <img src="<?= esc(imagem_servico($s['chave'], $s['imagem'] ?? null)) ?>" alt="<?= esc($s['nome']) ?> Serena Estética">
                    <div class="servico-bloco-info">
                        <h3><?= esc($s['nome']) ?></h3>
                        <p><?= esc($s['descricao_curta']) ?></p>
                        <div class="badges-meta">
                            <span class="badge"><?= esc($s['duracao_texto']) ?></span>
                            <span class="badge"><?= esc(horario_texto($s)) ?></span>
                        </div>
                        <p class="preco-destaque">Desde <?= esc(fmt_preco((float) $s['preco'])) ?></p>
                    </div>
                </article>
<?php endforeach; ?>
            </div>
        </section>
        <section class="seccao-container seccao-fundo-claro seccao-tabela-colagem">
            <h2 class="titulo-seccao">Tabela Geral de Preços e Horários</h2>
            <p class="subtitulo-seccao">Resumo completo dos <?= count($servicos) ?> tratamentos disponíveis na nossa clínica.</p>

            <div class="ferramentas-tabela">
                <div class="filtro-tabela">
                    <label for="filtro-servico">Pesquisar serviço:</label>
                    <input type="search" id="filtro-servico" placeholder="Ex.: laser, unhas, facial...">
                </div>
                <div class="filtro-tabela">
                    <label for="ordenar-servico">Ordenar por:</label>
                    <select id="ordenar-servico">
                        <option value="">Ordem padrão</option>
                        <option value="nome-asc">Nome (A a Z)</option>
                        <option value="nome-desc">Nome (Z a A)</option>
                        <option value="preco-asc">Preço (do menor para o maior)</option>
                        <option value="preco-desc">Preço (do maior para o menor)</option>
                    </select>
                </div>
            </div>
            <p id="filtro-vazio" class="filtro-vazio" hidden>Nenhum serviço encontrado.</p>

            <div class="tabela-wrapper">
                <table class="tabela-precos">
                    <thead>
                        <tr>
                            <th>Serviço / Tratamento</th>
                            <th>Duração Média</th>
                            <th>Horário Disponível</th>
                            <th>Preço Base</th>
                        </tr>
                    </thead>
                    <tbody>
<?php foreach ($servicos as $i => $s): ?>
                        <tr data-nome="<?= esc($s['nome']) ?>" data-preco="<?= esc($s['preco']) ?>" data-ordem="<?= $i ?>">
                            <td><?= esc($s['nome']) ?></td>
                            <td><?= esc($s['duracao_texto']) ?></td>
                            <td><?= esc(horario_texto($s)) ?></td>
                            <td><strong>Desde <?= esc(fmt_preco((float) $s['preco'])) ?></strong></td>
                        </tr>
<?php endforeach; ?>
                    </tbody>
                </table>
            </div>

<?php if (!eh_admin()): ?>
            <div style="text-align: center; margin-top: 40px;">
                <a href="marcacoes.php" class="btn-cta" style="background-color: var(--cor-bordo); color: var(--cor-creme);">FAZER MARCAÇÃO</a>
            </div>
<?php endif; ?>
        </section>
<?php include __DIR__ . '/inc/footer.php'; ?>
