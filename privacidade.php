<?php
require_once __DIR__ . '/inc/funcoes.php';

$titulo = 'Política de Privacidade';
$pagina = 'privacidade';
include __DIR__ . '/inc/header.php';
?>
        <section class="seccao-container">
            <h1 class="titulo-seccao">Política de Privacidade</h1>
            <p class="subtitulo-seccao">Como a Serena Estética trata os seus dados pessoais.</p>

            <article class="texto-legal">
                <p class="texto-legal-data">Última atualização: dezembro de 2026</p>

                <h2>1. Quem é o responsável</h2>
                <p>A <strong>Serena Estética</strong>, R. Manuel Lopes Porto, 3045-241 Coimbra, é a responsável pelo tratamento dos dados pessoais recolhidos neste website, de acordo com o Regulamento Geral sobre a Proteção de Dados (RGPD). Pode contactar-nos através do email <strong>admin.serenaestetica@gmail.com</strong>, do telefone <strong>+351 239 802 000</strong> ou da página de <a href="contactos.php">Contactos</a>.</p>

                <h2>2. Que dados recolhemos</h2>
                <ul>
                    <li><strong>Conta de cliente:</strong> nome, email, telemóvel, data de nascimento e palavra-passe. A palavra-passe é guardada de forma cifrada (hash) e nunca em texto simples.</li>
                    <li><strong>Marcações:</strong> nome, email, telemóvel, serviço, data e hora, observações e, se a enviar, uma imagem de ideia. Do pagamento guardamos apenas o método, o valor, uma referência e os 4 últimos dígitos do cartão; nunca guardamos o número completo nem o código de segurança (CVV).</li>
                    <li><strong>Formulário de contactos:</strong> nome, email, telefone (opcional), assunto e mensagem.</li>
                </ul>

                <h2>3. Para que usamos os dados</h2>
                <ul>
                    <li>Criar e gerir a sua conta e as suas marcações (execução do serviço que nos pede).</li>
                    <li>Responder aos seus pedidos de contacto.</li>
                    <li>Enviar novidades e promoções, <strong>apenas</strong> se tiver dado o seu consentimento ao criar a conta.</li>
                    <li>Garantir a segurança do website e prevenir abusos.</li>
                </ul>

                <h2>4. Com quem partilhamos</h2>
                <p>Não vendemos nem cedemos os seus dados a terceiros. Só os partilhamos se a lei o exigir.</p>

                <h2>5. Durante quanto tempo guardamos</h2>
                <p>Guardamos os dados durante o tempo necessário para as finalidades acima e para cumprir obrigações legais. Pode pedir a eliminação da sua conta e dos seus dados a qualquer momento.</p>

                <h2>6. Cookies</h2>
                <p>Este website usa apenas um cookie de sessão, estritamente necessário para o funcionamento (manter a sessão iniciada e proteger os formulários). Não usamos cookies de publicidade nem de análise.</p>

                <h2>7. Segurança</h2>
                <p>Protegemos os dados com palavras-passe cifradas, proteção contra pedidos forjados nos formulários, limite de tentativas de início de sessão e validação das imagens enviadas.</p>

                <h2>8. Os seus direitos</h2>
                <p>Tem direito a aceder aos seus dados, retificá-los, apagá-los, limitar ou opor-se ao seu tratamento, pedir a portabilidade e retirar o consentimento a qualquer momento. Pode alterar os seus dados na página <strong>Perfil</strong> ou contactar-nos para exercer qualquer destes direitos. Se considerar que os seus direitos não foram respeitados, pode apresentar reclamação à Comissão Nacional de Proteção de Dados (<a href="https://www.cnpd.pt" target="_blank" rel="noopener">www.cnpd.pt</a>).</p>

                <h2>9. Alterações a esta política</h2>
                <p>Podemos atualizar esta política. A data da última atualização está sempre indicada no topo desta página.</p>

                <p class="texto-legal-nota"><strong>Nota:</strong> Este website foi desenvolvido no âmbito de um projeto académico. O pagamento online é uma simulação e não são tratados dados reais de cartão.</p>
            </article>
        </section>
<?php include __DIR__ . '/inc/footer.php'; ?>
