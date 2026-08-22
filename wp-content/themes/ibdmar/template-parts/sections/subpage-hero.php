<?php
/**
 * "Subpage Hero" — componente reutilizado em todas as páginas internas
 * (Instituto, Estatuto, Memoriais, Notícias, Eventos, Rede, Associados,
 * Publicações, Login).
 * Espera $args['title'] e opcionalmente $args['parent'] => array('label'=>..,'url'=>..)
 * para o breadcrumb "Início › Pai › Título", e opcionalmente $args['image']
 * (nome do arquivo em assets/images/) pra usar uma foto diferente da
 * padrão — cada página do Figma tem sua própria foto de hero (node
 * próprio de cada page), não uma única foto compartilhada.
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
?>
<section class="ibdmar-subpage-hero" style="background-image: url('<?php echo esc_url( IBDMAR_THEME_URI . '/assets/images/' . $ibdmar_image ); ?>');">
	<div class="ibdmar-container ibdmar-subpage-hero__inner">
		<nav class="ibdmar-breadcrumb" aria-label="<?php esc_attr_e( 'Trilha de navegação', 'ibdmar' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Início', 'ibdmar' ); ?></a>
			<span aria-hidden="true">›</span>
			<?php if ( $ibdmar_parent ) : ?>
				<?php if ( ! empty( $ibdmar_parent['url'] ) ) : ?>
					<a href="<?php echo esc_url( $ibdmar_parent['url'] ); ?>"><?php echo esc_html( $ibdmar_parent['label'] ); ?></a>
				<?php else : ?>
					<span><?php echo esc_html( $ibdmar_parent['label'] ); ?></span>
				<?php endif; ?>
				<span aria-hidden="true">›</span>
			<?php endif; ?>
			<span class="ibdmar-breadcrumb__current"><?php echo esc_html( $ibdmar_title ); ?></span>
		</nav>
		<h1 class="ibdmar-subpage-hero__title"><?php echo esc_html( $ibdmar_title ); ?></h1>
	</div>
</section>
