<?php
/**
 * Footer do tema — fiel ao Figma node 288:717 "Footer/Global": newsletter
 * "IBDMar à Proa" + bloco de marca (redes sociais, e-mail, endereço) + barra
 * inferior (copyright, LGPD).
 *
 * Sem colunas de sitemap: o componente "Footer/Global" usado no desktop
 * (Home, node 74:2) não tem essa seção — colunas de links por área só
 * aparecem no frame responsivo de tablet (node 160:230), tratado como
 * redesenho próprio do Sprint 7, não uma variação deste mesmo componente.
 * Pelo mesmo motivo, o local de menu 'footer' registrado no Sprint 1 fica
 * sem uso por enquanto.
 *
 * Newsletter: envia pro endpoint real POST /ibdmar/v1/newsletter do backend
 * (mu-plugin do Marcelo) via assets/js/newsletter.js — ver ibdmar-project
 * memory (integração 2026-08-12). O endpoint só aceita email+lang; o campo
 * "Nome completo" fica na UI (fiel ao Figma) mas não é enviado, o backend
 * não tem onde guardá-lo ainda.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
	</main>

	<footer class="ibdmar-footer" role="contentinfo">

		<div class="ibdmar-footer__main">
			<div class="ibdmar-container ibdmar-footer__main-inner">

				<div class="ibdmar-footer__newsletter">
					<div class="ibdmar-footer__newsletter-heading">
						<?php
						/**
						 * 2026-09-05: substituído pelo ícone oficial de marca mandado pela
						 * Letícia (Canva, design "Banner para newsletter") — recortado em
						 * círculo com transparência real nos cantos. O anterior (54×70,
						 * não quadrado) era outro ícone (avião de papel), não o leão-marinho
						 * que já é a marca real da newsletter há um tempo.
						 *
						 * 2026-09-24: aponta pra icon-proa-120.png (120×120px, 3× os
						 * 40px exibidos — nítido em tela retina) em vez do original de
						 * 353×353px/110 KB, que era baixado em toda página pra aparecer
						 * pequeno. icon-proa.png fica no repo como arquivo-fonte.
						 */
						?>
						<img
							class="ibdmar-footer__newsletter-icon"
							src="<?php echo esc_url( IBDMAR_THEME_URI . '/assets/images/icon-proa-120.png' ); ?>"
							alt="" width="120" height="120" loading="lazy" decoding="async"
						>
						<div>
							<p class="ibdmar-footer__newsletter-title">
								IBDMAR <span class="ibdmar-footer__accent"><?php esc_html_e( 'à Proa', 'ibdmar' ); ?></span>
							</p>
							<p class="ibdmar-footer__muted">
								<?php esc_html_e( 'Newsletter do Instituto Brasileiro de Direito do Mar', 'ibdmar' ); ?>
							</p>
						</div>
					</div>

					<form class="ibdmar-footer__form" id="ibdmar-newsletter-form" method="post" action="#">
						<div class="ibdmar-footer__field">
							<label for="ibdmar-newsletter-nome"><?php esc_html_e( 'Nome completo', 'ibdmar' ); ?></label>
							<input
								type="text" id="ibdmar-newsletter-nome" name="nome" autocomplete="name"
								placeholder="<?php esc_attr_e( 'Nome completo', 'ibdmar' ); ?>" required
							>
						</div>
						<div class="ibdmar-footer__field">
							<label for="ibdmar-newsletter-email"><?php esc_html_e( 'E-mail', 'ibdmar' ); ?></label>
							<input
								type="email" id="ibdmar-newsletter-email" name="email" autocomplete="email"
								placeholder="<?php esc_attr_e( 'E-mail', 'ibdmar' ); ?>" required
							>
						</div>
						<label class="ibdmar-footer__consent">
							<input type="checkbox" name="privacidade" required>
							<?php esc_html_e( 'Li e aceito a Política de Privacidade', 'ibdmar' ); ?>
						</label>
						<button type="submit" class="ibdmar-btn ibdmar-btn--secondary">
							<?php esc_html_e( 'Assinar', 'ibdmar' ); ?>
						</button>
						<p class="ibdmar-footer__form-message" aria-live="polite"></p>
					</form>
				</div>

				<div class="ibdmar-footer__brand">
					<div class="ibdmar-footer__brand-lockup">
						<img
							src="<?php echo esc_url( IBDMAR_THEME_URI . '/assets/images/logo-chip.png' ); ?>"
							alt="" width="46" height="46" loading="lazy" decoding="async"
						>
						<p class="ibdmar-footer__brand-name">IBDMAR | BILOS</p>
					</div>

					<p class="ibdmar-footer__muted">
						<?php esc_html_e( 'Instituto Brasileiro de Direito do Mar — associação técnico-científica fundada em 2015.', 'ibdmar' ); ?>
					</p>

					<ul class="ibdmar-social">
						<?php
						$ibdmar_social_links = array(
							'instagram' => array( 'label' => 'Instagram', 'url' => IBDMAR_INSTAGRAM_URL ),
							'facebook'  => array( 'label' => 'Facebook', 'url' => IBDMAR_FACEBOOK_URL ),
							'youtube'   => array( 'label' => 'YouTube', 'url' => IBDMAR_YOUTUBE_CHANNEL_URL ),
							'linkedin'  => array( 'label' => 'LinkedIn', 'url' => IBDMAR_LINKEDIN_URL ),
							'spotify'   => array( 'label' => 'Spotify', 'url' => IBDMAR_SPOTIFY_PODCAST_URL ),
						);
						foreach ( $ibdmar_social_links as $ibdmar_icon_name => $ibdmar_social ) :
							?>
							<li>
								<a href="<?php echo esc_url( $ibdmar_social['url'] ); ?>" class="ibdmar-social__link" aria-label="<?php echo esc_attr( $ibdmar_social['label'] ); ?>" target="_blank" rel="noopener">
									<?php echo ibdmar_icon( $ibdmar_icon_name, array( 'size' => 20 ) ); ?>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>

					<p class="ibdmar-footer__contact-line">
						<?php echo ibdmar_icon( 'email', array( 'size' => 16 ) ); ?>
						<a href="mailto:contato@ibdmar.org.br">contato@ibdmar.org.br</a>
					</p>
					<?php // Endereço: mesmo campo da página Instituto (inc/endereco.php). ?>
					<p class="ibdmar-footer__contact-line">
						<?php echo ibdmar_icon( 'map-pin', array( 'size' => 16 ) ); ?>
						<span class="ibdmar-footer__muted">
							<?php echo esc_html( ibdmar_endereco() ); ?><br>
							<a href="<?php echo esc_url( ibdmar_mapa_link_url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Abrir no Google Maps', 'ibdmar' ); ?></a>
						</span>
					</p>

					<?php
					// Mapa: o <iframe> do Google só é criado depois do aceite de
					// cookies ou do clique em "Ver mapa" (assets/js/mapa.js, LGPD).
					?>
					<div class="ibdmar-footer__map" data-ibdmar-mapa
						data-src="<?php echo esc_url( ibdmar_mapa_embed_url() ); ?>"
						data-title="<?php esc_attr_e( 'Mapa com a localização do IBDMAR', 'ibdmar' ); ?>">
						<button type="button" class="ibdmar-footer__map-btn">
							<?php echo ibdmar_icon( 'map-pin', array( 'size' => 22 ) ); ?>
							<span class="ibdmar-footer__map-label"><?php esc_html_e( 'Ver mapa', 'ibdmar' ); ?></span>
							<span class="ibdmar-footer__map-note"><?php esc_html_e( 'Carrega o Google Maps', 'ibdmar' ); ?></span>
						</button>
					</div>
				</div>

			</div>
		</div>

		<div class="ibdmar-footer__bottom">
			<div class="ibdmar-container ibdmar-footer__bottom-inner">
				<p class="ibdmar-footer__copy">
					&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> IBDMAR | BILOS — <?php esc_html_e( 'Todos os direitos reservados.', 'ibdmar' ); ?>
				</p>
				<nav class="ibdmar-footer__lgpd" aria-label="<?php esc_attr_e( 'Links legais', 'ibdmar' ); ?>">
					<a href="<?php echo esc_url( home_url( '/politica-de-privacidade/' ) ); ?>"><?php esc_html_e( 'Política de Privacidade', 'ibdmar' ); ?></a>
					<a href="<?php echo esc_url( home_url( '/termos-de-uso/' ) ); ?>"><?php esc_html_e( 'Termos de Uso', 'ibdmar' ); ?></a>
					<a href="#" id="ibdmar-cookie-preferences-link"><?php esc_html_e( 'Preferências de cookies (LGPD)', 'ibdmar' ); ?></a>
				</nav>
			</div>
		</div>

	</footer>

	<?php
	/**
	 * Banner de cookies (LGPD) — Figma node 45:2 "[IDM-49] LGPD Cookie Banner",
	 * texto/botões fiéis ao Figma. Fixo no rodapé da viewport, some depois que
	 * o visitante decide (cookie de 1 ano) — inc/cookie-consent.php +
	 * assets/js/cookie-consent.js.
	 */
	?>
	<div id="ibdmar-cookie-banner" class="ibdmar-cookie-banner" hidden>
		<div class="ibdmar-cookie-banner__inner">
			<p class="ibdmar-cookie-banner__text">
				<?php esc_html_e( 'Usamos cookies para melhorar sua experiência. Ao continuar, você concorda com nossa Política de Privacidade (LGPD).', 'ibdmar' ); ?>
			</p>
			<div class="ibdmar-cookie-banner__actions">
				<button type="button" id="ibdmar-cookie-preferences" class="ibdmar-btn ibdmar-btn--outline"><?php esc_html_e( 'Preferências', 'ibdmar' ); ?></button>
				<button type="button" id="ibdmar-cookie-accept" class="ibdmar-btn ibdmar-btn--primary"><?php esc_html_e( 'Aceitar', 'ibdmar' ); ?></button>
			</div>
		</div>
	</div>

<?php wp_footer(); ?>
</body>
</html>
