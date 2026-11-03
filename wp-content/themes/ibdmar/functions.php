<?php
/**
 * Bootstrap do tema IBDMAR.
 * Não colocar lógica aqui — apenas os requires dos arquivos em /inc.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'IBDMAR_THEME_DIR', get_template_directory() );
define( 'IBDMAR_THEME_URI', get_template_directory_uri() );

// Links reais de redes/canais externos confirmados por Ranyer 2026-08-22 —
// centralizados aqui pra não duplicar a URL em cada template que precisa dela.
define( 'IBDMAR_YOUTUBE_CHANNEL_URL', 'https://www.youtube.com/channel/UCT1TBBxmddOdKN0WpikGuWA' );
define( 'IBDMAR_SPOTIFY_PODCAST_URL', 'https://open.spotify.com/show/10ZxGNHUg2kFBPOddchnj7' );
define( 'IBDMAR_LACJLOS_URL', 'https://periodicos.domhelder.edu.br/index.php/lacjlos/index' );
define( 'IBDMAR_INSTAGRAM_URL', 'https://www.instagram.com/ibdmar_bilos/' );
define( 'IBDMAR_FACEBOOK_URL', 'https://www.facebook.com/ibdmar/?locale=pt_BR' );
define( 'IBDMAR_LINKEDIN_URL', 'https://www.linkedin.com/company/ibdmar---instituto-brasileiro-de-direito-do-mar/?originalSubdomain=br' );

require IBDMAR_THEME_DIR . '/inc/youtube.php';
require IBDMAR_THEME_DIR . '/inc/associado.php';
require IBDMAR_THEME_DIR . '/inc/auth-security.php';
require IBDMAR_THEME_DIR . '/inc/consentimento.php';
require IBDMAR_THEME_DIR . '/inc/privacidade.php';
require IBDMAR_THEME_DIR . '/inc/protecao-site.php';
require IBDMAR_THEME_DIR . '/inc/polylang-integration.php';
require IBDMAR_THEME_DIR . '/inc/setup.php';
require IBDMAR_THEME_DIR . '/inc/enqueue.php';
require IBDMAR_THEME_DIR . '/inc/icons.php';
require IBDMAR_THEME_DIR . '/inc/moldura.php';
require IBDMAR_THEME_DIR . '/inc/imagens-conteudo.php';
require IBDMAR_THEME_DIR . '/inc/endereco.php';
require IBDMAR_THEME_DIR . '/inc/class-ibdmar-nav-walker.php';
require IBDMAR_THEME_DIR . '/inc/nav-fallback.php';
require IBDMAR_THEME_DIR . '/inc/post-types.php';
require IBDMAR_THEME_DIR . '/inc/acf-fields.php';
require IBDMAR_THEME_DIR . '/inc/contact-form.php';
require IBDMAR_THEME_DIR . '/inc/translation-audit.php';
require IBDMAR_THEME_DIR . '/inc/admin-formularios.php';
// (2026-11-01) Uma linha por publicação nas listas do painel, em vez de uma
// por idioma, e o filtro de idioma da barra. Ver inc/admin-traducoes.php.
require IBDMAR_THEME_DIR . '/inc/admin-traducoes.php';
require IBDMAR_THEME_DIR . '/inc/admin-uploads.php';
require IBDMAR_THEME_DIR . '/inc/comprovante.php';
require IBDMAR_THEME_DIR . '/inc/admin-noticias.php';
// (2026-10-29) "Enviar aos inscritos": a notícia por e-mail para a newsletter,
// em lotes pelo WP-Cron, e os comandos `wp ibdmar newsletter ...`.
require IBDMAR_THEME_DIR . '/inc/newsletter-envio.php';
require IBDMAR_THEME_DIR . '/inc/admin-publicacoes.php';
require IBDMAR_THEME_DIR . '/inc/admin-podcast.php';
require IBDMAR_THEME_DIR . '/inc/admin-eventos.php';
require IBDMAR_THEME_DIR . '/inc/admin-rede.php';
require IBDMAR_THEME_DIR . '/inc/admin-associados.php';
require IBDMAR_THEME_DIR . '/inc/admin-mensagens.php';
require IBDMAR_THEME_DIR . '/inc/admin-institucional.php';
// (2026-10-27) Migrações de uma vez só que o deploy roda sozinho
// (`wp ibdmar pos-deploy --executar`); fora do WP-CLI as funções ficam declaradas,
// mas o comando não é registrado e nenhum gancho é posto.
require IBDMAR_THEME_DIR . '/inc/pos-deploy.php';
