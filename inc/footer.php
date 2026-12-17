    </main>

    <!-- RODAPÉ -->
    <footer class="footer-principal">
        <p><strong>Serena Estética</strong> — R. Manuel Lopes Porto, 3045-241 Coimbra | Tel: +351 239 802 000</p>
        <p>Horário: Segunda a Sexta das 09h00 às 20h00 | Sábado das 09h00 às 18h00</p>
        <p style="margin-top: 8px;">&copy; <?= date('Y') ?> Serena Estética. Todos os direitos reservados. | <a href="privacidade.php" class="link-rodape">Política de Privacidade</a></p>
    </footer>

    <!-- BARRA INFERIOR MOBILE -->
    <ul class="nav-mobile-bottom<?= utilizador_atual() ? ' mais-itens' : '' ?>">
        <li><a href="sobrenos.php">Sobre Nós</a></li>
        <li><a href="servicos.php">Serviços</a></li>
<?php if (!eh_admin()): ?>
        <li><a href="marcacoes.php">Marcações</a></li>
<?php endif; ?>
        <li><a href="contactos.php">Contactos</a></li>
<?php if (utilizador_atual()): ?>
        <li><a href="perfil.php">Perfil</a></li>
<?php endif; ?>
    </ul>

    <script src="js/script.js" defer></script>
</body>
</html>
