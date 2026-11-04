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

// (2026-11-03) Newsletter ganhou tela própria (page-admin-newsletter.php),
// numa página que a migração 'painel-newsletter' do pós-deploy cria. Sem ela
// publicada (site que ainda não passou pelo pós-deploy), o item continua
// abrindo a lista do wp-admin, em vez de levar a um 404.
$ibdmar_pagina_newsletter = get_page_by_path( 'administrativo/newsletter' );
$ibdmar_url_newsletter    = $ibdmar_pagina_newsletter && 'publish' === $ibdmar_pagina_newsletter->post_status
	? home_url( '/administrativo/newsletter/' )
	: admin_url( 'edit.php?post_type=assinante_newsletter' );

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
	'newsletter' => array( 'label' => __( 'Newsletter', 'ibdmar' ), 'url' => $ibdmar_url_newsletter ),
	'midia'     => array( 'label' => __( 'Mídia', 'ibdmar' ), 'url' => admin_url( 'upload.php' ) ),
	'usuarios'  => array( 'label' => __( 'Usuários', 'ibdmar' ), 'url' => admin_url( 'users.php' ) ),
	'config'    => array( 'label' => __( 'Configurações', 'ibdmar' ), 'url' => admin_url( 'options-general.php' ) ),
);
?>
<?php
// Nome da seção atual: no celular o menu fica recolhido e é esta palavra que
// diz onde a pessoa está, já que a lista de itens não está visível.
$ibdmar_secao_atual = isset( $ibdmar_admin_nav[ $ibdmar_active ] )
	? $ibdmar_admin_nav[ $ibdmar_active ]['label']
	: __( 'Painel', 'ibdmar' );
?>
<aside class="ibdmar-admin__sidebar">
	<?php
	/*
	 * <details> em vez de um botão com aria-expanded escrito à mão: o próprio
	 * elemento já é um controle de divulgação para o leitor de tela, abre com
	 * Enter/Espaço e funciona sem JavaScript nenhum.
	 *
	 * Nasce com "open" para que, sem JS, o menu continue como está hoje —
	 * aberto e utilizável. O script logo abaixo o recolhe no celular.
	 */
	?>
	<details class="ibdmar-admin__menu" id="ibdmar-admin-menu" open>
		<summary class="ibdmar-admin__menu-toggle">
			<span class="ibdmar-admin__wordmark"><?php esc_html_e( 'IBDMAR · ADMIN', 'ibdmar' ); ?></span>
			<span class="ibdmar-admin__menu-estado">
				<span class="ibdmar-admin__menu-secao"><?php echo esc_html( $ibdmar_secao_atual ); ?></span>
				<?php echo ibdmar_icon( 'chevron-down', array( 'size' => 18, 'class' => 'ibdmar-admin__menu-seta' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</span>
		</summary>

		<nav class="ibdmar-admin__nav" aria-label="<?php esc_attr_e( 'Seções do Administrativo', 'ibdmar' ); ?>">
			<?php foreach ( $ibdmar_admin_nav as $ibdmar_slug => $ibdmar_item ) : ?>
				<a class="ibdmar-admin__nav-item<?php echo $ibdmar_slug === $ibdmar_active ? ' is-active' : ''; ?>"
					href="<?php echo esc_url( $ibdmar_item['url'] ); ?>"
					<?php echo $ibdmar_slug === $ibdmar_active ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $ibdmar_item['label'] ); ?></a>
			<?php endforeach; ?>
		</nav>

	</details>

	<?php
	/*
	 * "Sair" fica FORA do <details>, como irmão dele: o navegador embrulha o
	 * conteúdo do <details> num slot interno, e de dentro dele nenhum filho
	 * consegue esticar até o rodapé da barra. Como irmão, o flex:1 do
	 * <details> empurra o "Sair" para baixo no desktop; no celular o CSS o
	 * esconde enquanto o menu está fechado.
	 */
	?>
	<?php
	/*
	 * (2026-11-01, pedido do Ranyer) Depois de sair, a pessoa vai para a
	 * Home do site, não mais para /administrativo/. Ali ela caía direto na
	 * tela de login do painel ("Acessar o painel", page-admin-login.php):
	 * quem acabou de sair quase nunca quer entrar de novo, e a tela parecia
	 * um cadastro antigo reaparecendo do nada. A Home é a mesma saída que o
	 * "Sair" do site público já usa (header.php e page-minha-area.php).
	 *
	 * pll_home_url(): Home do idioma em que a pessoa estava, quando o
	 * Polylang está ativo; sem ele, a Home normal.
	 */
	$ibdmar_admin_saida = function_exists( 'pll_home_url' ) ? pll_home_url() : home_url( '/' );
	?>
	<a class="ibdmar-admin__nav-item ibdmar-admin__nav-item--exit" href="<?php echo esc_url( wp_logout_url( $ibdmar_admin_saida ) ); ?>"><?php esc_html_e( 'Sair', 'ibdmar' ); ?></a>
	<script>
	/*
	 * Recolhe o menu no celular. Fica aqui, logo depois do <details>, e não no
	 * rodapé: assim roda enquanto a página ainda está sendo lida, antes da
	 * primeira pintura. No rodapé o menu apareceria aberto e piscaria fechado
	 * a cada carregamento de página.
	 */
	( function () {
		var menu = document.getElementById( 'ibdmar-admin-menu' );
		if ( ! menu || ! window.matchMedia ) {
			return;
		}
		var estreito = window.matchMedia( '(max-width: 767px)' );
		function ajustar() {
			menu.open = ! estreito.matches;
		}
		ajustar();
		estreito.addEventListener( 'change', ajustar );
	} )();
	</script>
</aside>
