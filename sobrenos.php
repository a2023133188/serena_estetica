<?php
require_once __DIR__ . '/inc/funcoes.php';

$titulo = 'Sobre Nós';
$pagina = 'sobre';
include __DIR__ . '/inc/header.php';
?>
        <section class="seccao-container">
            <h1 class="titulo-seccao">SOBRE NÓS</h1>
            <p class="subtitulo-seccao">Conheça a Serena Estética, o espaço em Coimbra onde a beleza e o bem-estar se encontram.</p>

            <div class="sobre-historia">
                <div class="sobre-texto">
                    <h2>A Nossa História</h2>
                    <p>A Serena Estética nasceu da vontade de criar, no coração de Coimbra, um espaço onde cada pessoa se sente acolhida e cuidada. Um lugar para fazer uma pausa na rotina e sair com a sensação de bem-estar que merece.</p>
                    <p>Acreditamos que a beleza é natural e que o nosso papel é realçá-la, com cuidados personalizados, produtos de qualidade e tecnologia segura. Cada ritual é pensado ao detalhe, para que se sinta bem de princípio a fim.</p>
                    <p>O nosso símbolo, as tulipas desenhadas num único traço, representa exatamente isso: simplicidade, delicadeza e serenidade.</p>
                </div>
                <img src="img/rececao.jpg" alt="Receção da Serena Estética" class="sobre-imagem">
            </div>
        </section>

        <section class="seccao-container seccao-fundo-alternativo seccao-pad-normal">
            <h2 class="titulo-seccao">Missão, Visão e Valores</h2>
            <p class="subtitulo-seccao">O que nos move todos os dias.</p>

            <div class="grelha-3-colunas">
                <article class="cartao">
                    <h3>Missão</h3>
                    <p>Proporcionar tratamentos de estética seguros e personalizados, num ambiente tranquilo, que valorizem a beleza natural de cada cliente.</p>
                </article>
                <article class="cartao">
                    <h3>Visão</h3>
                    <p>Ser a clínica de estética de referência em Coimbra, reconhecida pela qualidade do serviço, pela confiança e pelo cuidado com as pessoas.</p>
                </article>
                <article class="cartao">
                    <h3>Valores</h3>
                    <p>Respeito, rigor, higiene, transparência nos preços e formação contínua da equipa. É assim que construímos relações duradouras.</p>
                </article>
            </div>
        </section>

        <section class="seccao-container seccao-fundo-claro">
            <h2 class="titulo-seccao">O Nosso Espaço</h2>
            <p class="subtitulo-seccao">Cada sala foi desenhada para que a sua visita seja uma experiência de relaxamento.</p>

            <div class="galeria-espaco">
                <figure>
                    <img src="img/rececao.jpg" alt="Receção da Serena Estética">
                    <figcaption>Receção</figcaption>
                </figure>
                <figure>
                    <img src="img/sala-de-espera.jpg" alt="Sala de espera da Serena Estética">
                    <figcaption>Sala de Espera</figcaption>
                </figure>
                <figure>
                    <img src="img/sala-de-tratamentos.jpg" alt="Sala de tratamentos da Serena Estética">
                    <figcaption>Sala de Tratamentos</figcaption>
                </figure>
            </div>
        </section>

        <section class="seccao-container">
            <h2 class="titulo-seccao">A Nossa Equipa</h2>
            <p class="subtitulo-seccao">Pessoas que fazem da estética uma forma de cuidar, com rigor, dedicação e carinho.</p>

            <div class="grelha-3-colunas">
                <article class="cartao">
                    <h3>Profissionais Qualificadas</h3>
                    <p>Uma equipa com formação certificada, atenta à pele, às mãos, ao olhar e a cada pormenor.</p>
                </article>
                <article class="cartao">
                    <h3>Formação Contínua</h3>
                    <p>Estamos sempre a aprender novas técnicas e a testar novos produtos para lhe oferecer o melhor.</p>
                </article>
                <article class="cartao">
                    <h3>Atendimento Personalizado</h3>
                    <p>Ouvimos o que procura e adaptamos cada visita ao seu estilo, ao seu ritmo e às suas necessidades.</p>
                </article>
            </div>
        </section>

        <section class="seccao-container seccao-teaser">
            <a href="servicos.php" class="teaser-servicos" aria-label="Descobrir os tratamentos da Serena Estética">
                <img src="img/colagem-servicos.jpg" alt="" aria-hidden="true" class="teaser-imagem" loading="lazy">
                <span class="teaser-conteudo">
                    <span class="teaser-etiqueta">Seis rituais &middot; Um só lugar</span>
                    <span class="teaser-titulo">Há muito por descobrir...</span>
                    <span class="teaser-texto">Cada tratamento foi criado para um momento só seu. Descubra qual é o seu ritual Serena.</span>
                    <span class="btn-cta teaser-botao">Descobrir Tratamentos</span>
                </span>
            </a>
        </section>
<?php include __DIR__ . '/inc/footer.php'; ?>
