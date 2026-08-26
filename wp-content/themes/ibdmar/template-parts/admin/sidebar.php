<?php
/**
 * Sidebar do Administrativo — Figma node 686:68, reaproveitada em todas as
 * telas (Dashboard, Notícias, e as próximas seções conforme forem
 * construídas). Itens ainda não migrados para tela própria continuam
 * apontando pro wp-admin nativo — troca item a item conforme cada seção
 * ganha sua própria tela (decisão 2026-08-19, ver ibdmar-project memory).
 *
 * Espera $args['active'] = slug da seção atual ('dashboard', 'noticias', ...).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ibdmar_active = $args['active'] ?? '';

$ibdmar_admin_nav = array(
	'dashboard' => array( 'label' => __( 'Dashboard', 'ibdmar' ), 'url' => home_url( '/administrativo/painel/' ) ),
	'noticias'  => array( 'label' => __( 'Notícias', 'ibdmar' ), 'url' => home_url( '/administrativo/noticias/' ) ),
	'publicacoes' => array( 'label' => __( 'Publicações', 'ibdmar' ), 'url' => home_url( '/administrativo/publicacoes/' ) ),
	'podcast'   => array( 'label' => __( 'Podcast Ao Mar!', 'ibdmar' ), 'url' => home_url( '/administrativo/podcast/' ) ),
	'eventos'   => array( 'label' => __( 'Eventos', 'ibdmar' ), 'url' => home_url( '/administrativo/eventos/' ) ),
	'associados' => array( 'label' => __( 'Associados', 'ibdmar' ), 'url' => home_url( '/administrativo/associados/' ) ),
	'rede'      => array( 'label' => __( 'Rede Internacional', 'ibdmar' ), 'url' => home_url( '/administrativo/rede/' ) ),
	'institucional' => array( 'label' => __( 'Institucional', 'ibdmar' ), 'url' => home_url( '/administrativo/institucional/' ) ),
	'mensagens' => array( 'label' => __( 'Mensagens de Contato', 'ibdmar' ), 'url' => home_url( '/administrativo/mensagens/' ) ),
	'newsletter' => array( 'label' => __( 'Newsletter', 'ibdmar' ), 'url' => admin_url( 'edit.php?post_type=assinante_newsletter' ) ),
	'midia'     => array( 'label' => __( 'Mídia', 'ibdmar' ), 'url' => admin_url( 'upload.php' ) ),
	'usuarios'  => array( 'label' => __( 'Usuários', 'ibdmar' ), 'url' => admin_url( 'users.php' ) ),
	'config'    => array( 'label' => __( 'Configurações', 'ibdmar' ), 'url' => admin_url( 'options-general.php' ) ),
);
?>
<aside class="ibdmar-admin__sidebar">
	<p class="ibdmar-admin__wordmark"><?php esc_html_e( 'IBDMAR · ADMIN', 'ibdmar' ); ?></p>
	<nav class="ibdmar-admin__nav">
		<?php foreach ( $ibdmar_admin_nav as $ibdmar_slug => $ibdmar_item ) : ?>
			<a class="ibdmar-admin__nav-item<?php echo $ibdmar_slug === $ibdmar_active ? ' is-active' : ''; ?>" href="<?php echo esc_url( $ibdmar_item['url'] ); ?>"><?php echo esc_html( $ibdmar_item['label'] ); ?></a>
		<?php endforeach; ?>
	</nav>
	<a class="ibdmar-admin__nav-item ibdmar-admin__nav-item--exit" href="<?php echo esc_url( wp_logout_url( home_url( '/administrativo/' ) ) ); ?>"><?php esc_html_e( 'Sair', 'ibdmar' ); ?></a>
</aside>
