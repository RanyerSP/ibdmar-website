<?php
/**
 * Footer do tema.
 * Shell mínimo por enquanto — o footer fiel ao Figma (newsletter, marca,
 * redes sociais, barra LGPD) entra no Sprint 3.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
</main>

<footer class="ibdmar-footer ibdmar-container" role="contentinfo">
	<p>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?> — <?php esc_html_e( 'Todos os direitos reservados.', 'ibdmar' ); ?></p>
</footer>

<?php wp_footer(); ?>
</body>
</html>
