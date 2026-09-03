<?php
/**
 * Header do tema — fiel ao Figma node 284:3 "Header / Global":
 * Band1 Utility (nome do instituto, seletor de idioma, botão Associado) +
 * Band2 Logo (logo, nav principal com dropdowns, toggle mobile).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="screen-reader-text" href="#ibdmar-content"><?php esc_html_e( 'Pular para o conteúdo', 'ibdmar' ); ?></a>

<header class="ibdmar-header" role="banner">

	<div class="ibdmar-header__utility">
		<div class="ibdmar-container ibdmar-header__utility-inner">
			<p class="ibdmar-header__tag">
				<?php esc_html_e( 'IBDMAR | BILOS · Brazilian Institute for the Law of the Sea', 'ibdmar' ); ?>
			</p>

			<div class="ibdmar-header__utility-right">
				<?php if ( function_exists( 'pll_the_languages' ) ) : ?>
					<nav class="ibdmar-lang-switcher" aria-label="<?php esc_attr_e( 'Seletor de idioma', 'ibdmar' ); ?>">
						<?php
						$ibdmar_languages = pll_the_languages(
							array(
								'raw'           => 1,
								'hide_if_empty' => false, // mostra os 4 idiomas mesmo antes de haver conteúdo traduzido
							)
						);
						if ( $ibdmar_languages ) :
							foreach ( $ibdmar_languages as $ibdmar_lang ) :
								$ibdmar_lang_class = 'ibdmar-lang-switcher__link';
								if ( ! empty( $ibdmar_lang['current_lang'] ) ) {
									$ibdmar_lang_class .= ' is-active';
								}
								?>
								<a
									href="<?php echo esc_url( $ibdmar_lang['url'] ); ?>"
									class="<?php echo esc_attr( $ibdmar_lang_class ); ?>"
									<?php echo ! empty( $ibdmar_lang['current_lang'] ) ? 'aria-current="true"' : ''; ?>
								><?php echo esc_html( $ibdmar_lang['name'] ); ?></a>
							<?php endforeach; ?>
						<?php endif; ?>
					</nav>
				<?php endif; ?>

				<a href="<?php echo esc_url( ibdmar_nav_translated_url( 'entrar', '/entrar/' ) ); ?>" class="ibdmar-btn ibdmar-btn--primary ibdmar-header__associado">
					<?php esc_html_e( 'Associado', 'ibdmar' ); ?>
				</a>
			</div>
		</div>
	</div>

	<div class="ibdmar-header__logo-band">
		<div class="ibdmar-container ibdmar-header__logo-inner">
			<a class="ibdmar-header__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<?php
				/**
				 * Até 2026-09-02, logo-ibdmar.png era um recorte de 278×102px de um
				 * screenshot da tela (Sprint 2) — desfocava porque o CSS exibe a
				 * 130px de altura no desktop, já maior que o arquivo, e mais ainda
				 * em telas Retina/HiDPI. Reexportado direto do Figma (fileKey
				 * sI2XI9rIPZIHU8XyJrcQRg, node 61:2) como imagem original de
				 * 1489×551px — a logo em si é raster no Figma (não existe versão
				 * vetorial), mas essa é a maior resolução disponível na fonte, dá
				 * bastante margem pra exibir maior sem desfocar. Continua opaca
				 * (fundo branco, sem transparência) — mesma limitação de antes se
				 * um dia for reusada sobre fundo escuro.
				 */
				?>
				<img
					src="<?php echo esc_url( IBDMAR_THEME_URI . '/assets/images/logo-ibdmar.png' ); ?>"
					alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"
					width="1489" height="551"
				>
			</a>

			<button
				type="button"
				class="ibdmar-header__toggle"
				aria-expanded="false"
				aria-controls="ibdmar-primary-menu"
			>
				<span class="screen-reader-text"><?php esc_html_e( 'Abrir menu', 'ibdmar' ); ?></span>
				<?php echo ibdmar_icon( 'menu', array( 'class' => 'ibdmar-header__toggle-icon-open', 'size' => 24 ) ); ?>
				<?php echo ibdmar_icon( 'close', array( 'class' => 'ibdmar-header__toggle-icon-close', 'size' => 24 ) ); ?>
			</button>

			<nav class="ibdmar-nav" aria-label="<?php esc_attr_e( 'Menu principal', 'ibdmar' ); ?>">
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'items_wrap'     => '<ul id="ibdmar-primary-menu" class="ibdmar-nav__list">%3$s</ul>',
						'walker'         => new IBDMAR_Nav_Walker(),
						'fallback_cb'    => 'ibdmar_nav_fallback',
					)
				);
				?>

				<div class="ibdmar-nav__mobile-extra">
					<a href="<?php echo esc_url( ibdmar_nav_translated_url( 'associados', '/associados/' ) ); ?>" class="ibdmar-nav__mobile-cta">
						<?php esc_html_e( 'Associe-se', 'ibdmar' ); ?>
					</a>

					<?php if ( function_exists( 'pll_the_languages' ) ) : ?>
						<nav class="ibdmar-lang-switcher ibdmar-nav__mobile-langs" aria-label="<?php esc_attr_e( 'Seletor de idioma', 'ibdmar' ); ?>">
							<?php
							$ibdmar_mobile_languages = pll_the_languages(
								array(
									'raw'           => 1,
									'hide_if_empty' => false,
								)
							);
							if ( $ibdmar_mobile_languages ) :
								foreach ( $ibdmar_mobile_languages as $ibdmar_mobile_lang ) :
									$ibdmar_mobile_lang_class = 'ibdmar-lang-switcher__link';
									if ( ! empty( $ibdmar_mobile_lang['current_lang'] ) ) {
										$ibdmar_mobile_lang_class .= ' is-active';
									}
									?>
									<a
										href="<?php echo esc_url( $ibdmar_mobile_lang['url'] ); ?>"
										class="<?php echo esc_attr( $ibdmar_mobile_lang_class ); ?>"
										<?php echo ! empty( $ibdmar_mobile_lang['current_lang'] ) ? 'aria-current="true"' : ''; ?>
									><?php echo esc_html( $ibdmar_mobile_lang['name'] ); ?></a>
								<?php endforeach; ?>
							<?php endif; ?>
						</nav>
					<?php endif; ?>
				</div>
			</nav>
		</div>
	</div>

</header>

<main id="ibdmar-content" role="main">
