<?php
require_once __DIR__ . '/inc/funcoes.php';
exigir_instalacao();

$servicos = servicos_ativos();
$titulo = 'Início';
$pagina = 'inicio';
include __DIR__ . '/inc/header.php';
?>
        <section class="hero-mosaico">
            <video class="hero-video" autoplay muted loop playsinline preload="auto" poster="img/fundo-hero-poster.jpg" aria-hidden="true">
                <source src="img/fundo-hero.mp4" type="video/mp4">
            </video>

            <img src="img/rececao.jpg" alt="Receção Serena Estética" class="hero-img img-esq-topo">
            <img src="img/sala-de-espera.jpg" alt="Sala de Espera Serena Estética" class="hero-img img-esq-baixo">

            <div class="hero-titulo-central">
                <h1>SEJA BEM-VINDO À SUA<br>CLÍNICA DE ESTÉTICA!</h1>
                <p>Na Serena Estética cuidamos da sua beleza natural num ambiente de total tranquilidade, requinte e bem-estar.</p>
                <a href="servicos.php" class="btn-cta">Descobrir Tratamentos</a>
            </div>

            <img src="img/sala-de-tratamentos.jpg" alt="Sala de Tratamentos Serena Estética" class="hero-img img-dir-topo">
            <img src="img/manicure.jpg" alt="Zona de Estética e Unhas" class="hero-img img-dir-baixo">
        </section>
        <section class="seccao-container seccao-fundo-alternativo">
            <h2 class="titulo-seccao">Porquê escolher a Serena Estética?</h2>
            <p class="subtitulo-seccao">Combinamos ciência dermatológica avançada com rituais de relaxamento exclusivos.</p>

            <div class="grelha-3-colunas">
                <article class="cartao">
                    <h3>Equipa Especializada</h3>
                    <p>Profissionais qualificados e em formação contínua para garantir resultados seguros e personalizados.</p>
                </article>
                <article class="cartao">
                    <h3>Tecnologia Avançada</h3>
                    <p>Equipamentos estéticos de última geração para tratamentos faciais, corporais e depilação definitiva.</p>
                </article>
                <article class="cartao">
                    <h3>Ambiente Exclusivo</h3>
                    <p>Um espaço pensado ao detalhe para que cada visita seja uma pausa revigorante na sua rotina.</p>
                </article>
            </div>
        </section>
        <section class="seccao-explorar seccao-tabela-colagem" aria-label="Os nossos serviços">
            <div class="explorar-painel">
                <h2 class="titulo-seccao">OS NOSSOS SERVIÇOS</h2>
                <p class="subtitulo-seccao">Cuidados pensados para si.</p>
                <a href="servicos.php" class="btn-cta btn-explorar">Explorar Serviços</a>
            </div>
        </section>
<?php include __DIR__ . '/inc/footer.php'; ?>
