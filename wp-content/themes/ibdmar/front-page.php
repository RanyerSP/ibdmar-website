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

/**
 * (2026-10-21) Newsletter com confirmação em duas etapas (double opt-in): o
 * link do e-mail de confirmação (endpoint /ibdmar/v1/newsletter, mu-plugin)
 * volta para a Home com ?ibdmar_newsletter=confirmada, =invalida ou
 * =expirada. Sem este aviso a pessoa clicava no link e caía na Home sem
 * saber se tinha dado certo. Fica no topo do conteúdo, logo abaixo do
 * cabeçalho; role="status" para leitor de tela. Valor desconhecido não
 * mostra nada. newsletter.js tira o parâmetro da barra de endereço, para o
 * aviso não voltar ao recarregar ou compartilhar a página.
 */
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- só escolhe qual aviso mostrar.
$ibdmar_newsletter_status = isset( $_GET['ibdmar_newsletter'] ) ? sanitize_key( wp_unslash( $_GET['ibdmar_newsletter'] ) ) : '';
$ibdmar_newsletter_avisos = array(
	'confirmada' => array( 'sucesso', __( 'Inscrição confirmada! Você vai receber as novidades do IBDMAR por e-mail.', 'ibdmar' ) ),
	'invalida'   => array( 'erro', __( 'Este link de confirmação não vale mais. Inscreva-se de novo no rodapé do site.', 'ibdmar' ) ),
	'expirada'   => array( 'erro', __( 'Este link de confirmação não vale mais. Inscreva-se de novo no rodapé do site.', 'ibdmar' ) ),
);
if ( isset( $ibdmar_newsletter_avisos[ $ibdmar_newsletter_status ] ) ) :
	list( $ibdmar_aviso_tipo, $ibdmar_aviso_texto ) = $ibdmar_newsletter_avisos[ $ibdmar_newsletter_status ];
	?>
	<div class="ibdmar-container">
		<p class="ibdmar-newsletter-aviso ibdmar-newsletter-aviso--<?php echo esc_attr( $ibdmar_aviso_tipo ); ?>" role="status">
			<?php echo esc_html( $ibdmar_aviso_texto ); ?>
		</p>
	</div>
	<?php
endif;

get_template_part( 'template-parts/sections/hero-home' );
get_template_part( 'template-parts/sections/noticias-home' );
get_template_part( 'template-parts/sections/podcast-home' );
get_template_part( 'template-parts/sections/videos-home' );

get_footer();
