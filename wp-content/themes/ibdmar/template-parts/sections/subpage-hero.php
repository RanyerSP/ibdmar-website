<?php
/**
 * "Subpage Hero" — componente reutilizado em todas as páginas internas
 * (Instituto, Estatuto, Memoriais, Notícias, Eventos, Rede, Associados,
 * Publicações, Login).
 * Espera $args['title'] e opcionalmente $args['parent'] para o breadcrumb
 * "Início › Pai › Título" — aceita um único nível (array('label'=>..,
 * 'url'=>..), uso original) ou vários níveis (array de arrays na ordem de
 * exibição, ex.: breadcrumb de 4 níveis "Início › Eventos › Congressos ›
 * Galeria" da Galeria do Evento, Figma node 129:2). Opcionalmente também
 * $args['breadcrumb_current'] quando o rótulo do breadcrumb precisa ser
 * diferente do $args['title'] exibido no H1 (mesmo caso: breadcrumb termina
 * em "Galeria", mas o H1 mostra "Título — Local (Ano)"). $args['image']
 * (nome do arquivo em assets/images/) troca a foto de fundo padrão — cada
 * página do Figma tem sua própria foto de hero (node próprio de cada
 * página), não uma única foto compartilhada.
 *
 * Fotos de fundo extraídas via rawImages do Figma, sem texto embutido —
 * mesma técnica corrigida no Hero da Home (ver memória do projeto sobre
 * o bug do "texto duplicado").
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ibdmar_title  = $args['title'] ?? '';
$ibdmar_parent = $args['parent'] ?? null;
$ibdmar_image  = $args['image'] ?? 'subpage-hero.jpg';

$ibdmar_breadcrumb_current = $args['breadcrumb_current'] ?? $ibdmar_title;

$ibdmar_parent_levels = array();
if ( $ibdmar_parent ) {
	// Um único nível chega como array associativo ('label'/'url' nas
	// próprias chaves); vários níveis chegam como array indexado desses
	// mesmos arrays, na ordem de exibição.
	$ibdmar_parent_levels = isset( $ibdmar_parent['label'] ) ? array( $ibdmar_parent ) : $ibdmar_parent;
}
?>
<section class="ibdmar-subpage-hero" style="--ibdmar-hero-bg: url('<?php echo esc_url( IBDMAR_THEME_URI . '/assets/images/' . $ibdmar_image ); ?>');">
	<div class="ibdmar-container ibdmar-subpage-hero__inner">
		<nav class="ibdmar-breadcrumb" aria-label="<?php esc_attr_e( 'Trilha de navegação', 'ibdmar' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Início', 'ibdmar' ); ?></a>
			<span aria-hidden="true">›</span>
			<?php foreach ( $ibdmar_parent_levels as $ibdmar_level ) : ?>
				<?php if ( ! empty( $ibdmar_level['url'] ) ) : ?>
					<a href="<?php echo esc_url( $ibdmar_level['url'] ); ?>"><?php echo esc_html( $ibdmar_level['label'] ); ?></a>
				<?php else : ?>
					<span><?php echo esc_html( $ibdmar_level['label'] ); ?></span>
				<?php endif; ?>
				<span aria-hidden="true">›</span>
			<?php endforeach; ?>
			<span class="ibdmar-breadcrumb__current"><?php echo esc_html( $ibdmar_breadcrumb_current ); ?></span>
		</nav>
		<h1 class="ibdmar-subpage-hero__title"><?php echo esc_html( $ibdmar_title ); ?></h1>
	</div>
</section>
