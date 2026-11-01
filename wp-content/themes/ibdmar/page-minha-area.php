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

// Aviso depois de corrigir o telefone ou pedir a exclusão (?ibdmar_dados=...).
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- só escolhe a frase a mostrar; as ações em si conferem o nonce (inc/privacidade.php).
$ibdmar_aviso = isset( $_GET['ibdmar_dados'] ) ? ibdmar_minha_area_aviso( sanitize_key( wp_unslash( $_GET['ibdmar_dados'] ) ) ) : array();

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
			<?php if ( $ibdmar_aviso ) : ?>
				<p class="ibdmar-contact-form__status ibdmar-contact-form__status--<?php echo $ibdmar_aviso['erro'] ? 'error' : 'success'; ?>" role="status"><?php echo esc_html( $ibdmar_aviso['texto'] ); ?></p>
			<?php endif; ?>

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
				<a href="<?php echo esc_url( ibdmar_comprovante_url( $ibdmar_comprovante ) ); ?>" class="ibdmar-btn ibdmar-btn--outline">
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

			<?php
			/*
			 * Direitos do titular (LGPD Art. 18) — 2026-10-02. Antes a Minha
			 * Área só mostrava os dados; não havia como corrigir, levar nem
			 * apagar. Os handlers estão em inc/privacidade.php.
			 */
			?>
			<section class="ibdmar-minha-area__privacidade">
				<h3 class="ibdmar-minha-area__privacidade-titulo"><?php esc_html_e( 'Meus dados e privacidade', 'ibdmar' ); ?></h3>
				<p class="ibdmar-minha-area__privacidade-intro"><?php esc_html_e( 'A LGPD garante a você o direito de ver, corrigir, levar e apagar os dados que o IBDMAR guarda sobre você.', 'ibdmar' ); ?></p>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ibdmar-minha-area__privacidade-form">
					<input type="hidden" name="action" value="ibdmar_minha_area_telefone">
					<?php wp_nonce_field( 'ibdmar_minha_area_telefone', 'ibdmar_telefone_nonce' ); ?>
					<div class="ibdmar-footer__field">
						<label for="ibdmar-meu-telefone"><?php esc_html_e( 'Corrigir meu telefone', 'ibdmar' ); ?></label>
						<input type="tel" id="ibdmar-meu-telefone" name="telefone" value="<?php echo esc_attr( $ibdmar_telefone ); ?>" autocomplete="tel" inputmode="tel" maxlength="16" placeholder="(31) 99999-9999" data-ibdmar-mascara="telefone" aria-describedby="ibdmar-meu-telefone-ajuda">
						<p class="ibdmar-campo-ajuda" id="ibdmar-meu-telefone-ajuda"><?php esc_html_e( 'Só números: DDD e telefone. De fora do Brasil, comece com "+" e o código do país.', 'ibdmar' ); ?></p>
					</div>
					<button type="submit" class="ibdmar-btn ibdmar-btn--outline"><?php esc_html_e( 'Salvar telefone', 'ibdmar' ); ?></button>
				</form>

				<p class="ibdmar-minha-area__privacidade-nota"><?php esc_html_e( 'Nome, CPF e e-mail não são editáveis aqui: o e-mail é o seu login e os outros dois identificam você perante o Instituto. Para corrigi-los, fale com a equipe pelo Fale Conosco.', 'ibdmar' ); ?></p>

				<div class="ibdmar-minha-area__privacidade-acoes">
					<a href="<?php echo esc_url( ibdmar_meus_dados_url() ); ?>" class="ibdmar-btn ibdmar-btn--outline"><?php esc_html_e( 'Baixar meus dados', 'ibdmar' ); ?></a>

					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="ibdmar_minha_area_exclusao">
						<?php wp_nonce_field( 'ibdmar_minha_area_exclusao', 'ibdmar_exclusao_nonce' ); ?>
						<button type="submit" class="ibdmar-minha-area__privacidade-excluir" onclick="return confirm('<?php echo esc_js( __( 'Enviar um pedido de exclusão dos seus dados para a equipe do IBDMAR?', 'ibdmar' ) ); ?>');"><?php esc_html_e( 'Solicitar exclusão dos meus dados', 'ibdmar' ); ?></button>
					</form>
				</div>
			</section>

			<a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>" class="ibdmar-minha-area__logout"><?php esc_html_e( 'Sair da conta', 'ibdmar' ); ?></a>
		</div>
	</div>
</section>

<?php
get_footer();
