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
	<?php
	/**
	 * 2026-09-09 (pedido do Ranyer): o <head> não tinha meta description,
	 * meta author nem Open Graph — nada disso, e o site não usa nenhum
	 * plugin de SEO (Yoast/RankMath) que supriria isso sozinho. Sem essas
	 * tags o Google mostra um trecho aleatório da página como descrição, e
	 * links colados no WhatsApp/LinkedIn saem sem prévia decente.
	 * "author" = o instituto (dono do conteúdo), não quem programou o site
	 * — isso é convenção: a tag descreve autoria editorial, crédito de
	 * desenvolvimento (se quiserem) vai no rodapé, não aqui.
	 * Descrição: usa o excerpt real da página/post quando existe (só
	 * excerpt manual, has_excerpt() não conta o auto-gerado), senão cai
	 * pro texto padrão do instituto.
	 */
	$ibdmar_meta_description = __( 'O IBDMAR (BILOS) produz pesquisa e promove diálogo institucional sobre o Direito do Mar, unindo soberania, sustentabilidade e cooperação internacional.', 'ibdmar' );
	/**
	 * 2026-10-21: só o excerpt manual contava, e o CPT 'noticia' nem tem
	 * suporte a excerpt (o resumo dele é o campo ACF 'resumo') — toda
	 * notícia saía com a descrição genérica do instituto. Agora, nas páginas
	 * de um conteúdo só: excerpt manual → ACF 'resumo' → começo do próprio
	 * texto (cortado em ~30 palavras logo abaixo). A descrição genérica fica
	 * só pra quando nada disso existe. Lê pelo ID do objeto consultado (não
	 * pelo loop, que ainda não começou aqui no <head>).
	 */
	$ibdmar_meta_post = is_singular() ? get_queried_object() : null;
	if ( $ibdmar_meta_post instanceof WP_Post ) {
		$ibdmar_meta_candidata = '';
		if ( has_excerpt( $ibdmar_meta_post ) ) {
			$ibdmar_meta_candidata = get_the_excerpt( $ibdmar_meta_post );
		} elseif ( function_exists( 'get_field' ) && get_field( 'resumo', $ibdmar_meta_post->ID ) ) {
			$ibdmar_meta_candidata = (string) get_field( 'resumo', $ibdmar_meta_post->ID );
		} else {
			$ibdmar_meta_candidata = strip_shortcodes( $ibdmar_meta_post->post_content );
		}
		$ibdmar_meta_candidata = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $ibdmar_meta_candidata ) ) );
		if ( '' !== $ibdmar_meta_candidata ) {
			$ibdmar_meta_description = $ibdmar_meta_candidata;
		}
	}
	/**
	 * 2026-12-22: páginas montadas pelo modelo (editor vazio), eventos e o
	 * arquivo de eventos: texto de abertura de cada uma, em vez da descrição
	 * genérica (ibdmar_meta_descricao_modelo(), inc/setup.php).
	 */
	if ( ! isset( $ibdmar_meta_candidata ) || '' === $ibdmar_meta_candidata ) {
		$ibdmar_meta_modelo = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( ibdmar_meta_descricao_modelo( $ibdmar_meta_post instanceof WP_Post ? $ibdmar_meta_post : null ) ) ) );
		if ( '' !== $ibdmar_meta_modelo ) {
			$ibdmar_meta_description = $ibdmar_meta_modelo;
		}
	}
	$ibdmar_meta_description = wp_trim_words( $ibdmar_meta_description, 30, '…' );

	/**
	 * 2026-10-21: og:url era home_url( add_query_arg( null, null ) ), que
	 * repetia a URL pedida com query string e tudo (?utm_..., ?fbclid=...) —
	 * cada compartilhamento virava um endereço "diferente" pras redes. Em
	 * conteúdo único usa a URL canônica do WP (a mesma do <link
	 * rel="canonical">); no resto, o caminho atual sem query string.
	 */
	$ibdmar_meta_url = '';
	if ( $ibdmar_meta_post instanceof WP_Post ) {
		$ibdmar_meta_url = wp_get_canonical_url( $ibdmar_meta_post );
	}
	if ( ! $ibdmar_meta_url ) {
		$ibdmar_meta_path = wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/', PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- só o caminho, escapado por esc_url() na saída.
		// Esquema + domínio do site e o caminho pedido como veio (REQUEST_URI
		// já traz subpasta e prefixo de idioma do Polylang, se houver) — não
		// passa por home_url( $caminho ), que repetiria esses prefixos.
		$ibdmar_meta_home = wp_parse_url( home_url( '/' ) );
		$ibdmar_meta_url  = ( isset( $ibdmar_meta_home['scheme'] ) ? $ibdmar_meta_home['scheme'] : 'https' ) . '://'
			. ( isset( $ibdmar_meta_home['host'] ) ? $ibdmar_meta_home['host'] : '' )
			. ( isset( $ibdmar_meta_home['port'] ) ? ':' . $ibdmar_meta_home['port'] : '' )
			. ( $ibdmar_meta_path ? $ibdmar_meta_path : '/' );
	}

	/**
	 * 2026-10-21: notícia (e post nativo) é "article" pro Open Graph, com a
	 * data de publicação — o LinkedIn/Facebook mostram a data na prévia.
	 */
	$ibdmar_meta_is_article = $ibdmar_meta_post instanceof WP_Post && is_singular( array( 'noticia', 'post' ) );

	/**
	 * 2026-10-21: imagem de prévia = imagem destacada do conteúdo, quando
	 * existe ('large', não 'full': as redes reduzem a ~1200px de qualquer
	 * jeito e o original pode ter vários MB). Sem imagem destacada, segue
	 * og-default.jpg (ver bloco abaixo).
	 */
	$ibdmar_meta_image = array( IBDMAR_THEME_URI . '/assets/images/og-default.jpg', 1200, 630 );
	if ( $ibdmar_meta_post instanceof WP_Post && has_post_thumbnail( $ibdmar_meta_post ) ) {
		$ibdmar_meta_thumb = wp_get_attachment_image_src( get_post_thumbnail_id( $ibdmar_meta_post ), 'large' );
		if ( $ibdmar_meta_thumb && ! empty( $ibdmar_meta_thumb[0] ) ) {
			$ibdmar_meta_image = array( $ibdmar_meta_thumb[0], (int) $ibdmar_meta_thumb[1], (int) $ibdmar_meta_thumb[2] );
		}
	}
	?>
	<meta name="description" content="<?php echo esc_attr( $ibdmar_meta_description ); ?>">
	<meta name="author" content="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
	<meta property="og:type" content="<?php echo $ibdmar_meta_is_article ? 'article' : 'website'; ?>">
	<?php if ( $ibdmar_meta_is_article ) : ?>
		<meta property="article:published_time" content="<?php echo esc_attr( get_post_time( 'c', true, $ibdmar_meta_post ) ); ?>">
		<meta property="article:modified_time" content="<?php echo esc_attr( get_post_modified_time( 'c', true, $ibdmar_meta_post ) ); ?>">
	<?php endif; ?>
	<meta property="og:site_name" content="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
	<meta property="og:title" content="<?php echo esc_attr( wp_get_document_title() ); ?>">
	<meta property="og:description" content="<?php echo esc_attr( $ibdmar_meta_description ); ?>">
	<meta property="og:url" content="<?php echo esc_url( $ibdmar_meta_url ); ?>">
	<?php
	/**
	 * 2026-09-29: a prévia de link passa a usar og-default.jpg (1200x630),
	 * não a logo solta. WhatsApp, LinkedIn e X recortam a imagem de prévia
	 * em ~1,91:1; a logo é 5,73:1, então vinha ou espremida numa tarja fina
	 * ou cortada nas pontas ("IBDMAR | BIL…"). og-default.jpg é a mesma
	 * logo centralizada sobre fundo branco já NA proporção que os cards
	 * usam — nada é cortado. 40 KB contra 488 KB da logo.
	 * og:image:width/height deixam o card montar o espaço antes de baixar a
	 * imagem (sem isso a prévia "pula" no WhatsApp).
	 * 2026-10-21: og-default.jpg virou o padrão — conteúdo com imagem
	 * destacada usa a dele ($ibdmar_meta_image, calculado acima).
	 */
	?>
	<meta property="og:image" content="<?php echo esc_url( $ibdmar_meta_image[0] ); ?>">
	<?php if ( $ibdmar_meta_image[1] && $ibdmar_meta_image[2] ) : ?>
		<meta property="og:image:width" content="<?php echo (int) $ibdmar_meta_image[1]; ?>">
		<meta property="og:image:height" content="<?php echo (int) $ibdmar_meta_image[2]; ?>">
	<?php endif; ?>
	<?php
	/**
	 * 2026-09-09: Twitter/X Card — sem isso, colar o link no X cai no
	 * fallback de Open Graph (funciona, mas o card "summary_large_image"
	 * garante a prévia com imagem grande em vez de miniatura pequena).
	 * Reaproveita os mesmos textos/imagem já calculados acima pro OG.
	 */
	?>
	<meta name="twitter:card" content="summary_large_image">
	<meta name="twitter:title" content="<?php echo esc_attr( wp_get_document_title() ); ?>">
	<meta name="twitter:description" content="<?php echo esc_attr( $ibdmar_meta_description ); ?>">
	<meta name="twitter:image" content="<?php echo esc_url( $ibdmar_meta_image[0] ); ?>">
	<?php
	/**
	 * 2026-09-09: theme-color — pinta a barra de endereço do navegador
	 * mobile (Android/Chrome) com a cor da marca em vez do cinza padrão.
	 * Valor hardcoded (meta tag não lê var() de CSS) — precisa ser
	 * atualizado à mão se --color-brand-primary mudar em tokens.css.
	 */
	?>
	<meta name="theme-color" content="#10283d">
	<?php
	/**
	 * 2026-09-09 (pedido do Ranyer): favicon da aba do navegador — antes
	 * disso não existia nenhum, o WordPress caía no ícone padrão dele
	 * ("W" genérico, visto em todo print tirado até aqui). logo-ibdmar-icon.png
	 * (não usado diretamente aqui, mas mantido em assets/images/ como fonte)
	 * é um recorte da logo oficial mantendo só o emblema circular (as
	 * "ondas"), sem o texto "IBDMAR | BILOS" — a versão completa não cabe
	 * legível no tamanho minúsculo de uma aba.
	 * Primeira versão usava esse recorte com fundo transparente direto — o
	 * Ranyer reportou que ficava "todo azul, quase não aparece" (a aba do
	 * Chrome no tema escuro é escura, e o traço da logo também é azul-
	 * marinho escuro, sem contraste nenhum). Corrigido gerando um master
	 * 512×512 com fundo BRANCO sólido (emblema composto por cima via
	 * alpha_composite, ~6% de padding) e reamostrando pra baixo com Lanczos
	 * pros tamanhos que navegadores/dispositivos realmente pedem — evita a
	 * imagem borrada de deixar o navegador redimensionar um PNG grande na
	 * hora. Em 16px o traço fino da logo perde nitidez (limite físico de
	 * qualquer arte com linhas finas nesse tamanho, sem o vetor original pra
	 * engrossar o traço não dá pra melhorar mais que isso), mas em 32px pra
	 * cima já fica bem reconhecível — e o fundo branco resolve o problema
	 * real que era a falta de contraste.
	 * Link direto no tema em vez de "Identidade do Site" do wp-admin (Site
	 * Icon) de propósito — mesma lógica do Título/Slogan: fica versionado
	 * no código, sobe pelo pipeline git+rsync já aprovado, sem precisar
	 * subir mídia pelo wp-admin em produção nem gravar attachment ID no
	 * banco.
	 */
	?>
	<link rel="icon" href="<?php echo esc_url( IBDMAR_THEME_URI . '/assets/images/favicon-32x32.png' ); ?>" sizes="32x32" type="image/png">
	<link rel="icon" href="<?php echo esc_url( IBDMAR_THEME_URI . '/assets/images/favicon-16x16.png' ); ?>" sizes="16x16" type="image/png">
	<link rel="icon" href="<?php echo esc_url( IBDMAR_THEME_URI . '/assets/images/favicon-48x48.png' ); ?>" sizes="48x48" type="image/png">
	<link rel="icon" href="<?php echo esc_url( IBDMAR_THEME_URI . '/assets/images/favicon-512.png' ); ?>" sizes="512x512" type="image/png">
	<link rel="apple-touch-icon" href="<?php echo esc_url( IBDMAR_THEME_URI . '/assets/images/apple-touch-icon.png' ); ?>">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<?php
	/**
	 * 2026-09-09: dados estruturados (JSON-LD, Organization) — ajuda o
	 * Google a montar um card de instituição nos resultados de busca
	 * (nome, logo, redes sociais como "sameAs"). Reaproveita as constantes
	 * de redes sociais já centralizadas em functions.php (definidas
	 * 2026-08-22) em vez de repetir as URLs aqui. Filtra null/vazio de
	 * array_filter porque nem toda constante é uma rede social genuína pro
	 * schema.org (IBDMAR_LACJLOS_URL é um periódico parceiro, não perfil
	 * social do instituto — não entra no sameAs).
	 */
	$ibdmar_organization_same_as = array_filter(
		array(
			defined( 'IBDMAR_INSTAGRAM_URL' ) ? IBDMAR_INSTAGRAM_URL : null,
			defined( 'IBDMAR_FACEBOOK_URL' ) ? IBDMAR_FACEBOOK_URL : null,
			defined( 'IBDMAR_LINKEDIN_URL' ) ? IBDMAR_LINKEDIN_URL : null,
			defined( 'IBDMAR_YOUTUBE_CHANNEL_URL' ) ? IBDMAR_YOUTUBE_CHANNEL_URL : null,
		)
	);
	$ibdmar_organization_schema = array(
		'@context'   => 'https://schema.org',
		'@type'      => 'Organization',
		'name'       => get_bloginfo( 'name' ),
		'alternateName' => get_bloginfo( 'description' ),
		'url'        => home_url( '/' ),
		'logo'       => IBDMAR_THEME_URI . '/assets/images/logo-ibdmar.png',
		'sameAs'     => array_values( $ibdmar_organization_same_as ),
	);
	?>
	<script type="application/ld+json"><?php echo wp_json_encode( $ibdmar_organization_schema ); ?></script>
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="screen-reader-text" href="#ibdmar-content"><?php esc_html_e( 'Pular para o conteúdo', 'ibdmar' ); ?></a>

<?php
/**
 * Banner de cookies (LGPD) — Figma node 45:2 "[IDM-49] LGPD Cookie Banner".
 * Fixo no rodapé da viewport (assets/css/cookie-consent.css), some depois que
 * o visitante decide (cookie de 1 ano) — assets/js/cookie-consent.js.
 *
 * 2026-12-22 (revisão do site):
 * - Fica no começo do <body>, logo depois do "Pular para o conteúdo", e não
 *   mais no fim do rodapé: o visual não muda (é fixo), mas os dois botões
 *   passam a ser os primeiros da tabulação, em vez de virem depois de ~60
 *   links da página.
 * - O texto dizia "Ao continuar, você concorda", o contrário do que o site
 *   faz: nada de terceiros carrega antes do clique em "Aceitar". Agora diz o
 *   que acontece e tem link para a política.
 * - O botão "Preferências" não abria preferência nenhuma, só gravava a
 *   recusa; passou a se chamar "Somente essenciais".
 */
?>
<div id="ibdmar-cookie-banner" class="ibdmar-cookie-banner" role="region" aria-label="<?php esc_attr_e( 'Aviso de cookies', 'ibdmar' ); ?>" hidden>
	<div class="ibdmar-cookie-banner__inner">
		<p class="ibdmar-cookie-banner__text">
			<?php
			printf(
				/* translators: %s: link to the privacy policy */
				esc_html__( 'Usamos cookies essenciais para o site funcionar. Serviços de terceiros, como mapas, só são carregados se você aceitar. Saiba mais na %s.', 'ibdmar' ),
				'<a href="' . esc_url( ibdmar_nav_translated_url( 'politica-de-privacidade', '/politica-de-privacidade/' ) ) . '">' . esc_html__( 'Política de Privacidade', 'ibdmar' ) . '</a>'
			);
			?>
		</p>
		<div class="ibdmar-cookie-banner__actions">
			<button type="button" id="ibdmar-cookie-preferences" class="ibdmar-btn ibdmar-btn--outline"><?php esc_html_e( 'Somente essenciais', 'ibdmar' ); ?></button>
			<button type="button" id="ibdmar-cookie-accept" class="ibdmar-btn ibdmar-btn--primary"><?php esc_html_e( 'Aceitar', 'ibdmar' ); ?></button>
		</div>
	</div>
</div>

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
									<?php
									// Nome de cada idioma escrito no próprio idioma ("English",
									// "Français"): lang e hreflang dizem isso ao leitor de tela e
									// ao navegador (WCAG 3.1.2; 2026-12-22). O locale do Polylang
									// pode vir com "_" (pt_BR); em HTML é com "-".
									$ibdmar_lang_tag = str_replace( '_', '-', (string) ( $ibdmar_lang['locale'] ?? $ibdmar_lang['slug'] ?? '' ) );
									if ( '' !== $ibdmar_lang_tag ) {
										printf( 'lang="%1$s" hreflang="%1$s"', esc_attr( $ibdmar_lang_tag ) );
									}
									?>
								><?php echo esc_html( $ibdmar_lang['name'] ); ?></a>
							<?php endforeach; ?>
						<?php endif; ?>
					</nav>
				<?php endif; ?>

				<?php
				/**
				 * 2026-09-05 (pedido do Ranyer): botão passa a refletir sessão ativa —
				 * antes ia sempre pra /entrar/, mesmo já logado. Sem node Figma pra
				 * esse estado (mesma situação da Minha Área, criada 2026-08-22 sem
				 * referência direta). Reaproveita a mesma árvore de decisão de
				 * ibdmar_post_login_redirect_url() (inc/associado.php) — staff vai
				 * pro painel, associado com cadastro vai pra Minha Área, logado sem
				 * cadastro (raro) vai terminar o Cadastro; só desconectado continua
				 * vendo "Associado" → /entrar/.
				 * "Primeiro nome": o cadastro (page-cadastro.php) só grava
				 * 'display_name' (nome completo), não há campo first_name separado —
				 * por isso extrai a 1ª palavra do nome completo em vez de usar
				 * $user->first_name (que fica sempre vazio nesse sistema).
				 *
				 * 2026-09-05, mesmo dia: pedido do Ranyer pra mostrar "mais
				 * informações" — vira dropdown (só quando logado) com nome
				 * completo + selo de status (mesmo componente já usado em
				 * Minha Área, ibdmar_associado_status_badge()) + atalho + Sair,
				 * sem precisar sair da Home pra isso. Visual 100% reaproveitado
				 * do submenu do nav (.ibdmar-nav__submenu) — mesma sombra/borda/
				 * transição, só reposicionado à direita. Só existe em desktop
				 * (>=1280px, ver @media abaixo) — abaixo disso o botão inteiro já
				 * fica escondido (decisão anterior, Figma não previa aqui).
				 */
				$ibdmar_header_user_id = get_current_user_id();
				if ( $ibdmar_header_user_id ) {
					$ibdmar_header_user        = wp_get_current_user();
					$ibdmar_header_nome_partes = explode( ' ', trim( $ibdmar_header_user->display_name ) );
					$ibdmar_header_label       = $ibdmar_header_nome_partes[0];
					// 2026-10-21: conta sem nome de exibição (display_name vazio)
					// deixava o botão sem texto nenhum. Cai num rótulo genérico —
					// não no login, que é meia credencial e não deve ir pra tela.
					$ibdmar_header_sem_nome = ( '' === $ibdmar_header_label );
					if ( $ibdmar_header_sem_nome ) {
						$ibdmar_header_label = __( 'Minha conta', 'ibdmar' );
					}
					$ibdmar_header_badge       = null;

					if ( ibdmar_pode_usar_painel( $ibdmar_header_user_id ) ) {
						$ibdmar_header_url        = home_url( '/administrativo/painel/' );
						$ibdmar_header_menu_label = __( 'Painel Administrativo', 'ibdmar' );
						$ibdmar_header_tag        = __( 'Equipe', 'ibdmar' );
					} else {
						$ibdmar_header_associado = ibdmar_get_associado_post( $ibdmar_header_user_id );
						if ( $ibdmar_header_associado ) {
							$ibdmar_header_url        = ibdmar_nav_translated_url( 'minha-area', '/minha-area/' );
							$ibdmar_header_menu_label = __( 'Minha Área', 'ibdmar' );
							$ibdmar_header_tag        = null;
							$ibdmar_header_badge      = ibdmar_associado_status_badge( $ibdmar_header_associado );
						} else {
							$ibdmar_header_url        = ibdmar_nav_translated_url( 'cadastro', '/cadastro/' );
							$ibdmar_header_menu_label = __( 'Completar Cadastro', 'ibdmar' );
							$ibdmar_header_tag        = null;
						}
					}
					?>
					<div class="ibdmar-header__associado-wrap">
						<a href="<?php echo esc_url( $ibdmar_header_url ); ?>" class="ibdmar-btn ibdmar-btn--primary ibdmar-header__associado">
							<?php echo esc_html( $ibdmar_header_label ); ?>
						</a>
						<div class="ibdmar-header__associado-menu">
							<p class="ibdmar-header__associado-menu-nome"><?php echo esc_html( '' !== trim( $ibdmar_header_user->display_name ) ? $ibdmar_header_user->display_name : $ibdmar_header_label ); ?></p>
							<?php if ( $ibdmar_header_tag ) : ?>
								<span class="ibdmar-header__associado-menu-tag"><?php echo esc_html( $ibdmar_header_tag ); ?></span>
							<?php elseif ( $ibdmar_header_badge && $ibdmar_header_badge['label'] ) : ?>
								<span class="ibdmar-status-badge ibdmar-status-badge--<?php echo esc_attr( $ibdmar_header_badge['class'] ); ?>"><?php echo esc_html( $ibdmar_header_badge['label'] ); ?></span>
							<?php endif; ?>
							<a href="<?php echo esc_url( $ibdmar_header_url ); ?>" class="ibdmar-header__associado-menu-link"><?php echo esc_html( $ibdmar_header_menu_label ); ?></a>
							<a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>" class="ibdmar-header__associado-menu-link ibdmar-header__associado-menu-link--logout"><?php esc_html_e( 'Sair', 'ibdmar' ); ?></a>
						</div>
					</div>
					<?php
				} else {
					?>
					<a href="<?php echo esc_url( ibdmar_nav_translated_url( 'entrar', '/entrar/' ) ); ?>" class="ibdmar-btn ibdmar-btn--primary ibdmar-header__associado">
						<?php esc_html_e( 'Associado', 'ibdmar' ); ?>
					</a>
					<?php
				}
				?>
			</div>
		</div>
	</div>

	<div class="ibdmar-header__logo-band">
		<div class="ibdmar-container ibdmar-header__logo-inner">
			<a class="ibdmar-header__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<?php
				/**
				 * 2026-09-05: substituído pelo arquivo oficial de marca mandado pela
				 * Letícia (Canva, design "logo PT/EN"), recortado sem espaço extra
				 * (2623×458, PNG com transparência real). Aspecto bem mais largo/
				 * achatado (5,73:1) que o arquivo anterior (1489×551, 2,70:1) — o
				 * antigo vinha de um recorte solto de screenshot que sobrava espaço
				 * em branco acima/abaixo da logo, não é o formato real da marca.
				 * Por isso a altura em CSS (.ibdmar-header__logo img) foi reduzida
				 * junto, senão a logo ficaria larga demais e apertaria o menu.
				 */
				?>
				<?php
				/**
				 * 2026-09-29 (performance): <picture> com uma versão WebP de
				 * 1719x300 na frente do PNG. A logo aparece em TODA página do
				 * site e era o maior arquivo de cada uma depois do hero:
				 * 488 KB de PNG, num arquivo de 2623px de largura, pra ser
				 * exibida a 100px de altura (~573px de largura, ver
				 * .ibdmar-header__logo img em header.css). 1719px é justamente
				 * 3x esses 573px — o teto em que um display Retina ainda ganha
				 * nitidez; acima disso são bytes que ninguém enxerga.
				 * O WebP tem 113 KB: -375 KB por página.
				 *
				 * O <source> é só uma OFERTA: navegador sem WebP (Safari < 14)
				 * ignora e usa o <img> com o PNG original, que continua no
				 * repositório — é ele também a fonte pra gerar og-default.jpg
				 * e os favicons.
				 *
				 * width/height ficam no <img> (não no <source>) e são os do
				 * WebP: é o par que o navegador usa pra reservar o espaço da
				 * logo antes de baixá-la, evitando o "pulo" do layout (CLS).
				 * Como as duas versões têm a mesma proporção, o par vale
				 * para as duas.
				 */
				?>
				<picture>
					<source
						srcset="<?php echo esc_url( IBDMAR_THEME_URI . '/assets/images/logo-ibdmar.webp' ); ?>"
						type="image/webp"
					>
					<img
						src="<?php echo esc_url( IBDMAR_THEME_URI . '/assets/images/logo-ibdmar.png' ); ?>"
						alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"
						width="1719" height="300"
						decoding="async"
					>
				</picture>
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
					<?php
					/**
					 * 2026-09-23 (melhoria mobile): o botão "Associado" da barra
					 * utilitária (que leva à Minha Área/Painel e tem o "Sair") fica
					 * escondido abaixo de 1280px — então no celular um associado
					 * logado continuava vendo "Associe-se", sem atalho pra Minha
					 * Área e sem como sair da conta. Agora o rodapé do menu mobile
					 * segue a mesma sessão do botão do desktop, reaproveitando as
					 * variáveis ($ibdmar_header_*) já calculadas lá em cima:
					 * - deslogado: só "Associe-se" (o "Entrar" já está no submenu
					 *   Associados → Login; um 2º link aqui ficava redundante);
					 * - logado: saudação + atalho (Minha Área / Painel / Completar
					 *   Cadastro, conforme o perfil) + "Sair".
					 */
					if ( $ibdmar_header_user_id ) :
						?>
						<?php // 2026-10-21: sem nome de exibição, "Olá, Minha conta" não faz sentido — pula a saudação. ?>
						<?php if ( ! $ibdmar_header_sem_nome ) : ?>
							<p class="ibdmar-nav__mobile-greeting">
								<?php
								/* translators: %s: primeiro nome do usuário logado */
								printf( esc_html__( 'Olá, %s', 'ibdmar' ), esc_html( $ibdmar_header_label ) );
								?>
							</p>
						<?php endif; ?>
						<a href="<?php echo esc_url( $ibdmar_header_url ); ?>" class="ibdmar-nav__mobile-cta">
							<?php echo esc_html( $ibdmar_header_menu_label ); ?>
						</a>
						<a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>" class="ibdmar-nav__mobile-secondary">
							<?php esc_html_e( 'Sair', 'ibdmar' ); ?>
						</a>
					<?php else : ?>
						<a href="<?php echo esc_url( ibdmar_nav_translated_url( 'associados', '/associados/' ) ); ?>" class="ibdmar-nav__mobile-cta">
							<?php esc_html_e( 'Associe-se', 'ibdmar' ); ?>
						</a>
					<?php endif; ?>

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
										<?php
										// lang/hreflang: ver o seletor do topo, acima.
										$ibdmar_mobile_lang_tag = str_replace( '_', '-', (string) ( $ibdmar_mobile_lang['locale'] ?? $ibdmar_mobile_lang['slug'] ?? '' ) );
										if ( '' !== $ibdmar_mobile_lang_tag ) {
											printf( 'lang="%1$s" hreflang="%1$s"', esc_attr( $ibdmar_mobile_lang_tag ) );
										}
										?>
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
