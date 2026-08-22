<?php
/**
 * Template Name: Página Legal
 *
 * Padrão de subpágina (hero + conteúdo) pra páginas de texto institucional
 * simples — Política de Privacidade e Termos de Uso (Ranyer, 2026-08-22).
 * O Figma não desenhou uma tela própria pra essas 2 páginas (só os links no
 * rodapé/banner de cookies), então aqui é o mesmo padrão visual das outras
 * subpáginas (hero + `.ibdmar-page-section`), sem uma foto de fundo
 * específica — usa o fallback padrão de `subpage-hero.php`.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

get_template_part(
	'template-parts/sections/subpage-hero',
	null,
	array( 'title' => get_the_title() )
);
?>

<section class="ibdmar-page-section">
	<div class="ibdmar-container">
		<div class="ibdmar-legal-content ibdmar-article__content">
			<?php the_content(); ?>
		</div>
	</div>
</section>

<?php
get_footer();
