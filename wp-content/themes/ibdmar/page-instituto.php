<?php
/**
 * Template Name: Instituto
 *
 * Página "Instituto" — Figma node 263:3 "Instituto · Unificada" (seções
 * Quem Somos, História e Missão, Diretoria e Conselho Fiscal, Fale Conosco,
 * Apoios Permanentes, CTA para Estatuto). Conteúdo editável via ACF
 * (inc/acf-fields.php, grupo preso a este template).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$ibdmar_quem_somos = function_exists( 'get_field' ) ? get_field( 'quem_somos_texto' ) : '';
$ibdmar_historia    = function_exists( 'get_field' ) ? get_field( 'historia_texto' ) : '';
$ibdmar_missao      = function_exists( 'get_field' ) ? get_field( 'missao_texto' ) : '';
$ibdmar_pilares     = function_exists( 'get_field' ) ? get_field( 'pilares' ) : array();
$ibdmar_diretoria   = function_exists( 'get_field' ) ? get_field( 'diretoria' ) : array();
$ibdmar_conselho    = function_exists( 'get_field' ) ? get_field( 'conselho_fiscal' ) : array();
$ibdmar_endereco    = function_exists( 'get_field' ) ? get_field( 'contato_endereco' ) : '';
$ibdmar_email       = function_exists( 'get_field' ) ? get_field( 'contato_email' ) : '';
$ibdmar_apoios      = function_exists( 'get_field' ) ? get_field( 'apoios' ) : array();

get_template_part(
	'template-parts/sections/subpage-hero',
	null,
	array( 'title' => __( 'Instituto', 'ibdmar' ) )
);
?>

<section id="quem-somos" class="ibdmar-page-section">
	<div class="ibdmar-container">
		<h2 class="ibdmar-page-section__title"><?php esc_html_e( 'Quem Somos', 'ibdmar' ); ?></h2>
		<div class="ibdmar-page-section__lead">
			<?php echo $ibdmar_quem_somos ? wp_kses_post( $ibdmar_quem_somos ) : '<p>' . esc_html__( 'Conteúdo em edição.', 'ibdmar' ) . '</p>'; ?>
		</div>
	</div>
</section>

<section id="historia-missao" class="ibdmar-page-section ibdmar-page-section--subtle">
	<div class="ibdmar-container">
		<h2 class="ibdmar-page-section__title"><?php esc_html_e( 'Nossa História', 'ibdmar' ); ?></h2>
		<div class="ibdmar-page-section__lead">
			<?php echo $ibdmar_historia ? wp_kses_post( $ibdmar_historia ) : '<p>' . esc_html__( 'Conteúdo em edição.', 'ibdmar' ) . '</p>'; ?>
		</div>
	</div>
</section>

<section class="ibdmar-page-section">
	<div class="ibdmar-container">
		<h2 class="ibdmar-page-section__title"><?php esc_html_e( 'Nossa Missão', 'ibdmar' ); ?></h2>
		<div class="ibdmar-page-section__lead">
			<?php echo $ibdmar_missao ? wp_kses_post( $ibdmar_missao ) : '<p>' . esc_html__( 'Conteúdo em edição.', 'ibdmar' ) . '</p>'; ?>
		</div>

		<?php if ( ! empty( $ibdmar_pilares ) ) : ?>
			<div class="ibdmar-pilares-grid">
				<?php foreach ( $ibdmar_pilares as $ibdmar_pilar ) : ?>
					<div class="ibdmar-pilar-card">
						<h3 class="ibdmar-pilar-card__title"><?php echo esc_html( $ibdmar_pilar['titulo'] ); ?></h3>
						<p class="ibdmar-pilar-card__desc"><?php echo esc_html( $ibdmar_pilar['descricao'] ); ?></p>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</section>

<?php if ( ! empty( $ibdmar_diretoria ) ) : ?>
<section id="diretoria" class="ibdmar-page-section ibdmar-page-section--subtle">
	<div class="ibdmar-container">
		<h2 class="ibdmar-page-section__title"><?php esc_html_e( 'Diretoria', 'ibdmar' ); ?></h2>
		<div class="ibdmar-people-grid">
			<?php foreach ( $ibdmar_diretoria as $ibdmar_membro ) : ?>
				<div class="ibdmar-people-card">
					<?php if ( ! empty( $ibdmar_membro['foto'] ) ) : ?>
						<?php echo wp_get_attachment_image( $ibdmar_membro['foto'], 'medium', false, array( 'class' => 'ibdmar-people-card__photo' ) ); ?>
					<?php else : ?>
						<span class="ibdmar-people-card__photo" aria-hidden="true"></span>
					<?php endif; ?>
					<div class="ibdmar-people-card__body">
						<p class="ibdmar-people-card__name"><?php echo esc_html( $ibdmar_membro['nome'] ); ?></p>
						<p class="ibdmar-people-card__role"><?php echo esc_html( $ibdmar_membro['cargo'] ); ?></p>
					</div>
				</div>
			<?php endforeach; ?>
		</div>

		<?php if ( ! empty( $ibdmar_conselho ) ) : ?>
			<h2 class="ibdmar-page-section__title" style="margin-top: var(--sp-48);"><?php esc_html_e( 'Conselho Fiscal', 'ibdmar' ); ?></h2>
			<div class="ibdmar-council-list">
				<?php foreach ( $ibdmar_conselho as $ibdmar_conselheiro ) : ?>
					<div class="ibdmar-council-row">
						<span class="ibdmar-council-row__name"><?php echo esc_html( $ibdmar_conselheiro['nome'] ); ?></span>
						<span class="ibdmar-council-row__type">
							<?php echo 'suplente' === $ibdmar_conselheiro['tipo'] ? esc_html__( 'Suplente', 'ibdmar' ) : esc_html__( 'Titular', 'ibdmar' ); ?>
						</span>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
<?php endif; ?>

<section id="fale-conosco" class="ibdmar-page-section">
	<div class="ibdmar-container">
		<h2 class="ibdmar-page-section__title"><?php esc_html_e( 'Fale Conosco', 'ibdmar' ); ?></h2>
		<div class="ibdmar-contact-grid">
			<form class="ibdmar-contact-form" method="post" action="#">
				<p class="ibdmar-contact-form__title"><?php esc_html_e( 'Envie uma mensagem', 'ibdmar' ); ?></p>
				<div class="ibdmar-footer__field">
					<label for="ibdmar-contato-nome"><?php esc_html_e( 'Nome completo', 'ibdmar' ); ?></label>
					<input type="text" id="ibdmar-contato-nome" name="nome" placeholder="<?php esc_attr_e( 'Nome completo', 'ibdmar' ); ?>" required>
				</div>
				<div class="ibdmar-footer__field">
					<label for="ibdmar-contato-email"><?php esc_html_e( 'E-mail', 'ibdmar' ); ?></label>
					<input type="email" id="ibdmar-contato-email" name="email" placeholder="<?php esc_attr_e( 'E-mail', 'ibdmar' ); ?>" required>
				</div>
				<div class="ibdmar-footer__field">
					<label for="ibdmar-contato-assunto"><?php esc_html_e( 'Assunto', 'ibdmar' ); ?></label>
					<input type="text" id="ibdmar-contato-assunto" name="assunto" placeholder="<?php esc_attr_e( 'Assunto', 'ibdmar' ); ?>" required>
				</div>
				<div class="ibdmar-footer__field">
					<label for="ibdmar-contato-mensagem"><?php esc_html_e( 'Mensagem', 'ibdmar' ); ?></label>
					<textarea id="ibdmar-contato-mensagem" name="mensagem" placeholder="<?php esc_attr_e( 'Mensagem', 'ibdmar' ); ?>" required></textarea>
				</div>
				<button type="submit" class="ibdmar-btn ibdmar-btn--secondary"><?php esc_html_e( 'Enviar mensagem', 'ibdmar' ); ?></button>
			</form>

			<div class="ibdmar-contact-info">
				<div class="ibdmar-contact-info__card">
					<?php echo ibdmar_icon( 'map-pin', array( 'size' => 20 ) ); ?>
					<div>
						<strong><?php esc_html_e( 'Endereço', 'ibdmar' ); ?></strong>
						<p><?php echo esc_html( $ibdmar_endereco ? $ibdmar_endereco : __( 'A confirmar.', 'ibdmar' ) ); ?></p>
					</div>
				</div>
				<div class="ibdmar-contact-info__card">
					<?php echo ibdmar_icon( 'email', array( 'size' => 20 ) ); ?>
					<div>
						<strong><?php esc_html_e( 'E-mail', 'ibdmar' ); ?></strong>
						<p><?php echo esc_html( $ibdmar_email ? $ibdmar_email : 'contato@ibdmar.org.br' ); ?></p>
					</div>
				</div>
				<div class="ibdmar-contact-info__map">
					<?php esc_html_e( '🗺 Mapa (localização) — pendente', 'ibdmar' ); ?>
				</div>
			</div>
		</div>
	</div>
</section>

<?php if ( ! empty( $ibdmar_apoios ) ) : ?>
<section class="ibdmar-page-section ibdmar-page-section--subtle">
	<div class="ibdmar-container">
		<h2 class="ibdmar-page-section__title"><?php esc_html_e( 'Apoios Permanentes', 'ibdmar' ); ?></h2>
		<p class="ibdmar-page-section__lead"><?php esc_html_e( 'Instituições que sustentam continuamente as atividades do IBDMar.', 'ibdmar' ); ?></p>
		<div class="ibdmar-support-grid">
			<?php foreach ( $ibdmar_apoios as $ibdmar_apoio ) : ?>
				<div class="ibdmar-support-card">
					<?php if ( ! empty( $ibdmar_apoio['logo'] ) ) : ?>
						<?php echo wp_get_attachment_image( $ibdmar_apoio['logo'], 'medium', false, array( 'class' => 'ibdmar-support-card__logo' ) ); ?>
					<?php else : ?>
						<span class="ibdmar-support-card__logo" aria-hidden="true"></span>
					<?php endif; ?>
					<span class="ibdmar-support-card__name"><?php echo esc_html( $ibdmar_apoio['nome'] ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<section class="ibdmar-page-cta">
	<div class="ibdmar-container">
		<p class="ibdmar-page-cta__eyebrow"><?php esc_html_e( 'Documentos Oficiais', 'ibdmar' ); ?></p>
		<h2 class="ibdmar-page-cta__title"><?php esc_html_e( 'Estatuto, Portarias e Comunicados', 'ibdmar' ); ?></h2>
		<p class="ibdmar-page-cta__desc"><?php esc_html_e( 'Acesse o estatuto do IBDMar e todas as portarias e comunicados oficiais em uma página dedicada.', 'ibdmar' ); ?></p>
		<a href="<?php echo esc_url( ibdmar_nav_translated_url( 'estatuto', '/estatuto/' ) ); ?>" class="ibdmar-btn">
			<?php esc_html_e( 'Acessar página', 'ibdmar' ); ?>
			<?php echo ibdmar_icon( 'arrow-right', array( 'size' => 16 ) ); ?>
		</a>
	</div>
</section>

<?php
get_footer();
