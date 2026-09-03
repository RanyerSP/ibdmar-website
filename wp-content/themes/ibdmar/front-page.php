<?php
/**
 * Home — Figma node 74:2. Maior prioridade na hierarquia de templates do WP
 * para a página inicial, então funciona independente da configuração em
 * Leitura (posts recentes ou página estática).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

get_template_part( 'template-parts/sections/hero-home' );
get_template_part( 'template-parts/sections/noticias-home' );
get_template_part( 'template-parts/sections/podcast-home' );
get_template_part( 'template-parts/sections/videos-home' );
get_template_part( 'template-parts/sections/galerias-home' );

get_footer();
