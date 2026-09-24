<?php
/**
 * Template Name: Minha Área
 *
 * Área real do associado logado — Figma node 148:2 (grupo Associados).
 * Campos reais do node: nome, "Anuidade válida até MM/AAAA", "Associado
 * desde AAAA · Nº 00000", selo de status (4 estados), botão "Baixar
 * comprovante", grade E-mail/CPF/Telefone/Categoria. Pedido do Ranyer
 * 2026-08-22 — usa o chrome público normal (header/footer), não o shell do
 * Administrativo: é pra "continuar no site", não entrar num painel à parte.
 *
 * Mapeamento de status e schema do 'associado' documentados em
 * inc/associado.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! is_user_logged_in() ) {
	wp_safe_redirect( ibdmar_nav_translated_url( 'entrar', '/entrar/' ) );
	exit;
}

$ibdmar_user      = wp_get_current_user();
$ibdmar_associado = ibdmar_get_associado_post( $ibdmar_user->ID );

if ( ! $ibdmar_associado ) {
	wp_safe_redirect( ibdmar_nav_translated_url( 'cadastro', '/cadastro/' ) );
	exit;
}

$ibdmar_badge      = ibdmar_associado_status_badge( $ibdmar_associado );
$ibdmar_cpf        = get_field( 'cpf', $ibdmar_associado->ID );
$ibdmar_telefone   = get_field( 'telefone', $ibdmar_associado->ID );
$ibdmar_categoria  = get_field( 'categoria_associado', $ibdmar_associado->ID, true );
$ibdmar_numero     = get_field( 'numero_associado', $ibdmar_associado->ID );
$ibdmar_desde      = get_field( 'associado_desde', $ibdmar_associado->ID );
$ibdmar_anuidade   = get_field( 'anuidade_validade', $ibdmar_associado->ID );
$ibdmar_comprovante = get_field( 'comprovante', $ibdmar_associado->ID );

get_header();

get_template_part(
	'template-parts/sections/subpage-hero',
	null,
	array(
		'title'  => __( 'Minha Área', 'ibdmar' ),
		'parent' => array(
			'label' => __( 'Associados', 'ibdmar' ),
			'url'   => ibdmar_nav_translated_url( 'associados', '/associados/' ),
		),
	)
);
?>

<section class="ibdmar-page-section">
	<div class="ibdmar-container">
		<div class="ibdmar-minha-area">
			<div class="ibdmar-minha-area__top">
				<div>
					<h2 class="ibdmar-minha-area__nome"><?php echo esc_html( get_the_title( $ibdmar_associado ) ); ?></h2>
					<p class="ibdmar-minha-area__meta">
						<?php if ( $ibdmar_desde ) : ?>
							<?php printf( esc_html__( 'Associado desde %s', 'ibdmar' ), esc_html( date_i18n( 'Y', strtotime( $ibdmar_desde ) ) ) ); ?>
							<?php echo $ibdmar_numero ? ' · Nº ' . esc_html( $ibdmar_numero ) : ''; ?>
						<?php elseif ( $ibdmar_numero ) : ?>
							<?php printf( esc_html__( 'Nº %s', 'ibdmar' ), esc_html( $ibdmar_numero ) ); ?>
						<?php endif; ?>
					</p>
					<?php if ( $ibdmar_anuidade ) : ?>
						<p class="ibdmar-minha-area__meta">
							<?php printf( esc_html__( 'Anuidade válida até %s', 'ibdmar' ), esc_html( date_i18n( 'm/Y', strtotime( $ibdmar_anuidade ) ) ) ); ?>
						</p>
					<?php endif; ?>
				</div>
				<span class="ibdmar-status-badge ibdmar-status-badge--<?php echo esc_attr( $ibdmar_badge['class'] ); ?>"><?php echo esc_html( $ibdmar_badge['label'] ); ?></span>
			</div>

			<?php if ( $ibdmar_comprovante ) : ?>
				<a href="<?php echo esc_url( $ibdmar_comprovante['url'] ); ?>" class="ibdmar-btn ibdmar-btn--outline" target="_blank" rel="noopener">
					<?php esc_html_e( 'Baixar comprovante', 'ibdmar' ); ?>
				</a>
			<?php endif; ?>

			<div class="ibdmar-minha-area__grid">
				<div>
					<p class="ibdmar-minha-area__label"><?php esc_html_e( 'E-mail', 'ibdmar' ); ?></p>
					<p class="ibdmar-minha-area__value"><?php echo esc_html( $ibdmar_user->user_email ); ?></p>
				</div>
				<div>
					<p class="ibdmar-minha-area__label"><?php esc_html_e( 'CPF', 'ibdmar' ); ?></p>
					<p class="ibdmar-minha-area__value"><?php echo $ibdmar_cpf ? esc_html( ibdmar_formatar_cpf( $ibdmar_cpf ) ) : '—'; ?></p>
				</div>
				<div>
					<p class="ibdmar-minha-area__label"><?php esc_html_e( 'Telefone', 'ibdmar' ); ?></p>
					<p class="ibdmar-minha-area__value"><?php echo $ibdmar_telefone ? esc_html( $ibdmar_telefone ) : '—'; ?></p>
				</div>
				<div>
					<p class="ibdmar-minha-area__label"><?php esc_html_e( 'Categoria', 'ibdmar' ); ?></p>
					<p class="ibdmar-minha-area__value"><?php echo $ibdmar_categoria ? esc_html( $ibdmar_categoria ) : esc_html__( 'A definir pela equipe', 'ibdmar' ); ?></p>
				</div>
			</div>

			<a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>" class="ibdmar-minha-area__logout"><?php esc_html_e( 'Sair da conta', 'ibdmar' ); ?></a>
		</div>
	</div>
</section>

<?php
get_footer();
