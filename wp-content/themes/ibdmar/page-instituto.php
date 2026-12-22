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
// 2026-10-21: endereço pela mesma função do rodapé (inc/endereco.php) —
// lia o campo cru desta página e, vazio, mostrava "A confirmar." enquanto o
// rodapé, logo abaixo, já mostrava o endereço (cai pro PT e pro padrão).
$ibdmar_endereco    = ibdmar_endereco();

// "Pilares" (Áreas de Atuação) e Diretoria vêm de CPTs reais do backend
// (mu-plugin do Marcelo); Conselho Fiscal e Apoios Permanentes são CPTs do
// tema (sem equivalente no backend ainda) — todos ordenados pelo campo
// 'ordem' de cada post, mesmo padrão em todo o site desde que repeaters
// deixaram de ser usados (sem ACF PRO, ver ibdmar-project memory).
$ibdmar_pilares = ibdmar_ordenar_por_ordem(
	get_posts(
		array(
			'post_type'      => 'area_atuacao',
			'posts_per_page' => -1,
		)
	)
);

$ibdmar_diretoria = ibdmar_ordenar_por_ordem(
	get_posts(
		array(
			'post_type'      => 'diretoria',
			'posts_per_page' => -1,
		)
	)
);

$ibdmar_conselho = ibdmar_ordenar_por_ordem(
	get_posts(
		array(
			'post_type'      => 'conselho_fiscal',
			'posts_per_page' => -1,
		)
	)
);

$ibdmar_apoios = ibdmar_ordenar_por_ordem(
	get_posts(
		array(
			'post_type'      => 'apoio_permanente',
			'posts_per_page' => -1,
		)
	)
);

get_template_part(
	'template-parts/sections/subpage-hero',
	null,
	array( 'title' => __( 'Instituto', 'ibdmar' ) )
);
?>

<section id="quem-somos" class="ibdmar-page-section">
	<div class="ibdmar-container">
		<h2 class="ibdmar-page-section__title"><?php esc_html_e( 'Quem Somos', 'ibdmar' ); ?></h2>
		<div class="ibdmar-page-section__body">
			<?php echo $ibdmar_quem_somos ? wp_kses_post( $ibdmar_quem_somos ) : '<p>' . esc_html__( 'Conteúdo em edição.', 'ibdmar' ) . '</p>'; ?>
		</div>
	</div>
</section>

<section id="historia-missao" class="ibdmar-page-section ibdmar-page-section--subtle">
	<div class="ibdmar-container">
		<h2 class="ibdmar-page-section__title"><?php esc_html_e( 'Nossa História', 'ibdmar' ); ?></h2>
		<div class="ibdmar-page-section__body">
			<?php echo $ibdmar_historia ? wp_kses_post( $ibdmar_historia ) : '<p>' . esc_html__( 'Conteúdo em edição.', 'ibdmar' ) . '</p>'; ?>
		</div>
	</div>
</section>

<section id="missao" class="ibdmar-page-section">
	<div class="ibdmar-container">
		<h2 class="ibdmar-page-section__title"><?php esc_html_e( 'Nossa Missão', 'ibdmar' ); ?></h2>
		<div class="ibdmar-page-section__body">
			<?php echo $ibdmar_missao ? wp_kses_post( $ibdmar_missao ) : '<p>' . esc_html__( 'Conteúdo em edição.', 'ibdmar' ) . '</p>'; ?>
		</div>

		<?php if ( ! empty( $ibdmar_pilares ) ) : ?>
			<div class="ibdmar-pilares-grid">
				<?php foreach ( $ibdmar_pilares as $ibdmar_pilar ) : ?>
					<?php $ibdmar_pilar_icone = function_exists( 'get_field' ) ? get_field( 'icone', $ibdmar_pilar->ID ) : ''; ?>
					<div class="ibdmar-pilar-card">
						<?php if ( $ibdmar_pilar_icone ) : ?>
							<?php echo ibdmar_icon( $ibdmar_pilar_icone, array( 'size' => 26, 'class' => 'ibdmar-pilar-card__icon' ) ); ?>
						<?php endif; ?>
						<h3 class="ibdmar-pilar-card__title"><?php echo esc_html( get_the_title( $ibdmar_pilar ) ); ?></h3>
						<p class="ibdmar-pilar-card__desc"><?php echo esc_html( wp_strip_all_tags( apply_filters( 'the_content', $ibdmar_pilar->post_content ) ) ); ?></p>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</section>

<?php
// Conselho Fiscal mora dentro da seção da Diretoria. Até 2026-10-21 a seção
// inteira dependia de haver Diretoria: sem nenhuma listada, o Conselho
// salvo no painel não aparecia no site.
if ( ! empty( $ibdmar_diretoria ) || ! empty( $ibdmar_conselho ) ) :
	?>
<section id="diretoria" class="ibdmar-page-section ibdmar-page-section--subtle">
	<div class="ibdmar-container">
		<?php if ( ! empty( $ibdmar_diretoria ) ) : ?>
		<h2 class="ibdmar-page-section__title"><?php esc_html_e( 'Diretoria Executiva', 'ibdmar' ); ?></h2>
		<div class="ibdmar-people-grid">
			<?php foreach ( $ibdmar_diretoria as $ibdmar_membro ) : ?>
				<div class="ibdmar-people-card">
					<?php if ( has_post_thumbnail( $ibdmar_membro->ID ) ) : ?>
						<?php echo ibdmar_moldura( get_post_thumbnail_id( $ibdmar_membro->ID ), array( 'class' => 'ibdmar-people-card__photo', 'sizes' => '(min-width: 1280px) 342px, (min-width: 768px) 50vw, calc(100vw - 32px)', 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php else : ?>
						<span class="ibdmar-people-card__photo" aria-hidden="true"></span>
					<?php endif; ?>
					<div class="ibdmar-people-card__body">
						<p class="ibdmar-people-card__name"><?php echo esc_html( get_the_title( $ibdmar_membro ) ); ?></p>
						<?php $ibdmar_cargo = function_exists( 'get_field' ) ? get_field( 'cargo', $ibdmar_membro->ID ) : ''; ?>
							<?php if ( $ibdmar_cargo ) : ?>
								<p class="ibdmar-people-card__role"><?php echo esc_html( $ibdmar_cargo ); ?></p>
							<?php endif; ?>
							<?php $ibdmar_lattes = function_exists( 'get_field' ) ? get_field( 'link_lattes', $ibdmar_membro->ID ) : ''; ?>
							<?php if ( $ibdmar_lattes ) : ?>
								<a href="<?php echo esc_url( $ibdmar_lattes ); ?>" class="ibdmar-people-card__lattes" target="_blank" rel="noopener">
									<?php esc_html_e( 'Currículo Lattes ↗', 'ibdmar' ); ?>
								</a>
							<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>

		<?php if ( ! empty( $ibdmar_conselho ) ) : ?>
			<div id="conselho-fiscal" class="ibdmar-institucional-subsection">
				<h2 class="ibdmar-page-section__title"><?php esc_html_e( 'Conselho Fiscal', 'ibdmar' ); ?></h2>
				<div class="ibdmar-people-grid">
					<?php foreach ( $ibdmar_conselho as $ibdmar_conselheiro ) : ?>
						<?php $ibdmar_cf_tipo = function_exists( 'get_field' ) ? get_field( 'tipo', $ibdmar_conselheiro->ID ) : ''; ?>
						<div class="ibdmar-people-card">
							<?php if ( has_post_thumbnail( $ibdmar_conselheiro->ID ) ) : ?>
								<?php echo ibdmar_moldura( get_post_thumbnail_id( $ibdmar_conselheiro->ID ), array( 'class' => 'ibdmar-people-card__photo', 'sizes' => '(min-width: 1280px) 342px, (min-width: 768px) 50vw, calc(100vw - 32px)', 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<?php else : ?>
								<span class="ibdmar-people-card__photo" aria-hidden="true"></span>
							<?php endif; ?>
							<div class="ibdmar-people-card__body">
								<p class="ibdmar-people-card__name"><?php echo esc_html( get_the_title( $ibdmar_conselheiro ) ); ?></p>
								<p class="ibdmar-people-card__role">
									<?php echo 'suplente' === $ibdmar_cf_tipo ? esc_html__( 'Suplente', 'ibdmar' ) : esc_html__( 'Titular', 'ibdmar' ); ?>
								</p>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endif; ?>
	</div>
</section>
<?php endif; ?>

<section id="fale-conosco" class="ibdmar-page-section">
	<div class="ibdmar-container">
		<h2 class="ibdmar-page-section__title"><?php esc_html_e( 'Fale Conosco', 'ibdmar' ); ?></h2>
		<div class="ibdmar-contact-grid">
			<form class="ibdmar-contact-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<p class="ibdmar-contact-form__title"><?php esc_html_e( 'Envie uma mensagem', 'ibdmar' ); ?></p>
				<?php if ( isset( $_GET['contato'] ) && 'sucesso' === $_GET['contato'] ) : ?>
					<p class="ibdmar-contact-form__status ibdmar-contact-form__status--success"><?php esc_html_e( 'Mensagem enviada com sucesso. Em breve entraremos em contato.', 'ibdmar' ); ?></p>
				<?php elseif ( isset( $_GET['contato'] ) && 'erro' === $_GET['contato'] ) : ?>
					<p class="ibdmar-contact-form__status ibdmar-contact-form__status--error" role="alert"><?php esc_html_e( 'Não foi possível enviar sua mensagem. Confira os campos e tente novamente.', 'ibdmar' ); ?></p>
				<?php endif; ?>
				<input type="hidden" name="action" value="ibdmar_contato">
				<?php wp_nonce_field( 'ibdmar_contato', 'ibdmar_contato_nonce' ); ?>
				<?php ibdmar_campo_armadilha(); ?>
				<div class="ibdmar-footer__field">
					<label for="ibdmar-contato-nome"><?php esc_html_e( 'Nome completo', 'ibdmar' ); ?></label>
					<input type="text" id="ibdmar-contato-nome" name="nome" autocomplete="name" placeholder="<?php esc_attr_e( 'Nome completo', 'ibdmar' ); ?>" required>
				</div>
				<div class="ibdmar-footer__field">
					<label for="ibdmar-contato-email"><?php esc_html_e( 'E-mail', 'ibdmar' ); ?></label>
					<input type="email" id="ibdmar-contato-email" name="email" autocomplete="email" placeholder="<?php esc_attr_e( 'E-mail', 'ibdmar' ); ?>" required>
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
						<p><?php echo esc_html( $ibdmar_endereco ); ?></p>
					</div>
				</div>
				<div class="ibdmar-contact-info__card">
					<?php echo ibdmar_icon( 'email', array( 'size' => 20 ) ); ?>
					<div>
						<strong><?php esc_html_e( 'E-mail', 'ibdmar' ); ?></strong>
						<?php
						// Sempre o e-mail que recebe o Fale Conosco, como no rodapé. Até
						// 2026-10-06 um campo do ACF da página tinha prioridade, e nas 4
						// páginas Instituto ele guardava contato@ibdmar.org.br.
						?>
						<p><?php echo esc_html( ibdmar_email_instituto() ); ?></p>
					</div>
				</div>
				<?php echo ibdmar_mapa_html( 'ibdmar-contact-info__map' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ver inc/endereco.php ?>
			</div>
		</div>
	</div>
</section>

<?php if ( ! empty( $ibdmar_apoios ) ) : ?>
<section id="apoios-permanentes" class="ibdmar-page-section ibdmar-page-section--subtle">
	<div class="ibdmar-container">
		<h2 class="ibdmar-page-section__title"><?php esc_html_e( 'Apoios Permanentes', 'ibdmar' ); ?></h2>
		<p class="ibdmar-page-section__lead"><?php esc_html_e( 'Instituições que sustentam continuamente as atividades do IBDMAR.', 'ibdmar' ); ?></p>
		<div class="ibdmar-support-grid">
			<?php foreach ( $ibdmar_apoios as $ibdmar_apoio ) : ?>
				<div class="ibdmar-support-card">
					<?php if ( has_post_thumbnail( $ibdmar_apoio->ID ) ) : ?>
						<?php echo get_the_post_thumbnail( $ibdmar_apoio->ID, 'medium', array( 'class' => 'ibdmar-support-card__logo' ) ); ?>
					<?php else : ?>
						<span class="ibdmar-support-card__logo" aria-hidden="true"></span>
					<?php endif; ?>
					<span class="ibdmar-support-card__name"><?php echo esc_html( get_the_title( $ibdmar_apoio ) ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<section class="ibdmar-page-cta">
	<div class="ibdmar-container">
		<p class="ibdmar-page-cta__eyebrow"><?php esc_html_e( 'Parcerias', 'ibdmar' ); ?></p>
		<h2 class="ibdmar-page-cta__title"><?php esc_html_e( 'Conheça nossos Parceiros', 'ibdmar' ); ?></h2>
		<p class="ibdmar-page-cta__desc"><?php esc_html_e( 'Veja as instituições, empresas e organizações que colaboram com o IBDMAR na produção e difusão do Direito do Mar.', 'ibdmar' ); ?></p>
		<a href="<?php echo esc_url( ibdmar_nav_translated_url( 'parceiros', '/parceiros/' ) ); ?>" class="ibdmar-btn">
			<?php esc_html_e( 'Ver parceiros', 'ibdmar' ); ?>
			<?php echo ibdmar_icon( 'arrow-right', array( 'size' => 16 ) ); ?>
		</a>
	</div>
</section>

<section class="ibdmar-page-cta">
	<div class="ibdmar-container">
		<p class="ibdmar-page-cta__eyebrow"><?php esc_html_e( 'Documentos Oficiais', 'ibdmar' ); ?></p>
		<h2 class="ibdmar-page-cta__title"><?php esc_html_e( 'Estatuto, Portarias e Comunicados', 'ibdmar' ); ?></h2>
		<p class="ibdmar-page-cta__desc"><?php esc_html_e( 'Acesse o estatuto do IBDMAR e todas as portarias e comunicados oficiais em uma página dedicada.', 'ibdmar' ); ?></p>
		<a href="<?php echo esc_url( ibdmar_nav_translated_url( 'estatuto', '/estatuto/' ) ); ?>" class="ibdmar-btn">
			<?php esc_html_e( 'Acessar página', 'ibdmar' ); ?>
			<?php echo ibdmar_icon( 'arrow-right', array( 'size' => 16 ) ); ?>
		</a>
	</div>
</section>

<?php
get_footer();
