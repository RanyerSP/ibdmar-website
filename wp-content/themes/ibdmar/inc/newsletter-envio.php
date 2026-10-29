<?php
/**
 * Newsletter: envio de uma notícia aos inscritos (2026-10-29).
 *
 * O QUE FAZ
 *
 * A caixa "Newsletter" da tela de edição de uma notícia publicada, no painel
 * (page-admin-noticia-form.php → template-parts/admin/newsletter-envio.php),
 * manda a notícia por e-mail para quem confirmou a inscrição na IBDMAR à Proa
 * (CPT 'assinante_newsletter' com status 'publish', ver a seção
 * "ASSINATURA DE NEWSLETTER" do mu-plugin). Cada inscrito recebe a versão no
 * idioma em que se inscreveu (meta 'idioma'), quando essa tradução existe e
 * está publicada; senão, a original em português.
 *
 * COMO FUNCIONA
 *
 *  1. "Enviar aos inscritos" tira uma fotografia da lista: os IDs dos
 *     inscritos confirmados naquele instante vão para uma fila, na meta
 *     IBDMAR_NEWSLETTER_META da notícia ORIGINAL (a portuguesa — o envio é
 *     do grupo de traduções, e a tela de qualquer idioma mostra o mesmo
 *     estado). Quem se inscrever depois não entra; quem se descadastrar ou
 *     deixar de estar confirmado depois é pulado na hora do e-mail dele.
 *  2. A fila sai em lotes de IBDMAR_NEWSLETTER_LOTE e-mails, um lote a cada
 *     IBDMAR_NEWSLETTER_INTERVALO segundos, pelo WP-Cron
 *     (wp_schedule_single_event). A caixa de e-mail da Hostinger que envia
 *     tudo do site tem limite de mensagens (ver o README): mandar a lista
 *     inteira de uma vez estouraria o limite e levaria junto os e-mails de
 *     confirmação e de senha do resto do dia.
 *  3. O primeiro lote sai no próprio pedido do botão, depois de a resposta
 *     ir embora (mesmo esquema de ibdmar_newsletter_enviar_fila(), no
 *     mu-plugin), e o evento do WP-Cron é agendado para já, com
 *     spawn_cron(): se o site consegue chamar o próprio wp-cron.php, o lote
 *     sai por lá; se não, sai pelo pedido. Os dois nunca mandam o mesmo
 *     lote: uma trava por notícia (ibdmar_newsletter_trava()) deixa só um
 *     processo mexer na fila, e o intervalo entre lotes é contado a partir
 *     do último lote, seja quem for que o mandou.
 *  4. Cada e-mail: o inscrito sai da fila e a fila é gravada ANTES do envio
 *     (se o processo morrer no meio, aquele um conta como falha, e ninguém
 *     recebe duas vezes); o resultado é gravado logo depois. wp_mail() que
 *     devolve false conta como falha, vai para o error_log e não é tentado
 *     de novo. Três falhas seguidas (servidor de e-mail fora, limite da
 *     caixa estourado) encerram o lote e adiam o seguinte por
 *     IBDMAR_NEWSLETTER_PAUSA, em vez de queimar a lista inteira como falha
 *     em poucos minutos.
 *  5. "Enviar de novo" (link pequeno, só depois de concluído) refaz a fila
 *     com TODOS os confirmados: quem já recebeu recebe outra vez. É para
 *     erro grave no primeiro envio; o envio anterior fica em 'historico' e o
 *     reenvio vai para o error_log.
 *
 * WP-CLI (para quando o WP-Cron do servidor está lento ou desligado):
 *
 *   wp ibdmar newsletter processar [--noticia=<id>] [--sem-intervalo] [--lotes=<n>]
 *   wp ibdmar newsletter status [--noticia=<id>]
 *
 * O e-mail é HTML com CSS inline (largura máxima de 600 px) e uma versão em
 * texto puro, com os cabeçalhos List-Unsubscribe e List-Unsubscribe-Post
 * (RFC 8058) apontando para o link de descadastro de cada inscrito
 * (ibdmar_newsletter_descadastro_url(), no mu-plugin).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * Ritmo do envio. Cada constante só é criada se ainda não existir: um
 * define() no wp-config.php do servidor manda (ex.: plano da Hostinger com
 * limite diferente). Com os padrões, 20 e-mails por minuto.
 */
if ( ! defined( 'IBDMAR_NEWSLETTER_LOTE' ) ) {
	define( 'IBDMAR_NEWSLETTER_LOTE', 20 );
}
if ( ! defined( 'IBDMAR_NEWSLETTER_INTERVALO' ) ) {
	define( 'IBDMAR_NEWSLETTER_INTERVALO', 60 );
}
if ( ! defined( 'IBDMAR_NEWSLETTER_PAUSA' ) ) {
	define( 'IBDMAR_NEWSLETTER_PAUSA', 15 * MINUTE_IN_SECONDS );
}

/** Falhas seguidas que encerram um lote (ver o item 4 do cabeçalho). */
const IBDMAR_NEWSLETTER_FALHAS_SEGUIDAS = 3;

/** Estado do envio, na notícia original (protegida pelo "_": o Polylang não a copia para as traduções). */
const IBDMAR_NEWSLETTER_META = '_ibdmar_newsletter_envio';

/** Última newsletter que saiu, de qualquer notícia: array( 'noticia' => id, 'em' => timestamp, 'por' => user id ). */
const IBDMAR_NEWSLETTER_OPCAO_ULTIMA = 'ibdmar_newsletter_ultima';

/** Evento do WP-Cron que manda um lote; argumento: o ID da notícia original. */
const IBDMAR_NEWSLETTER_GANCHO = 'ibdmar_newsletter_processar';

/** Marca, no e-mail montado, o lugar do link de descadastro de cada inscrito. */
const IBDMAR_NEWSLETTER_MARCADOR = '%%IBDMAR_DESCADASTRO%%';

/* =========================================================================
 * 1. QUEM RECEBE O QUÊ
 * ========================================================================= */

/**
 * Notícia original do grupo de traduções: a versão no idioma padrão (pt), ou
 * a própria notícia se não houver versão em português.
 *
 * @param int $post_id Notícia em qualquer idioma.
 * @return int
 */
function ibdmar_newsletter_original( $post_id ) {
	$post_id = (int) $post_id;
	if ( function_exists( 'pll_get_post' ) && function_exists( 'pll_default_language' ) ) {
		$ibdmar_pt = pll_get_post( $post_id, pll_default_language() );
		if ( $ibdmar_pt ) {
			return (int) $ibdmar_pt;
		}
	}

	return $post_id;
}

/** Idiomas do site (slugs do Polylang); sem Polylang, só 'pt'. */
function ibdmar_newsletter_idiomas() {
	return function_exists( 'pll_languages_list' ) ? (array) pll_languages_list( array( 'fields' => 'slug' ) ) : array( 'pt' );
}

/** Idioma padrão do site. */
function ibdmar_newsletter_idioma_padrao() {
	return function_exists( 'pll_default_language' ) ? (string) pll_default_language() : 'pt';
}

/**
 * Idioma de um inscrito (meta 'idioma'), entre os do site. Desconhecido ou
 * vazio (inscrições antigas): o padrão.
 *
 * @param int $inscrito_id Post 'assinante_newsletter'.
 * @return string
 */
function ibdmar_newsletter_idioma_inscrito( $inscrito_id ) {
	$ibdmar_idioma = (string) get_post_meta( $inscrito_id, 'idioma', true );

	return in_array( $ibdmar_idioma, ibdmar_newsletter_idiomas(), true ) ? $ibdmar_idioma : ibdmar_newsletter_idioma_padrao();
}

/**
 * Inscritos confirmados agora, por ordem de ID, um por endereço: se um
 * e-mail aparecer em duas inscrições confirmadas (dado antigo, de antes do
 * reaproveitamento do post no mu-plugin), recebe uma vez só.
 *
 * @return int[]
 */
function ibdmar_newsletter_inscritos_ids() {
	$ibdmar_ids = array_map(
		'intval',
		get_posts(
			array(
				'post_type'      => 'assinante_newsletter',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'orderby'        => 'ID',
				'order'          => 'ASC',
				'no_found_rows'  => true,
				'lang'           => '',
			)
		)
	);
	update_meta_cache( 'post', $ibdmar_ids );

	$ibdmar_vistos = array();
	foreach ( $ibdmar_ids as $ibdmar_i => $ibdmar_id ) {
		$ibdmar_email = ibdmar_newsletter_email( $ibdmar_id );
		if ( '' === $ibdmar_email || isset( $ibdmar_vistos[ $ibdmar_email ] ) ) {
			unset( $ibdmar_ids[ $ibdmar_i ] );
			continue;
		}
		$ibdmar_vistos[ $ibdmar_email ] = true;
	}

	return array_values( $ibdmar_ids );
}

/**
 * Inscritos confirmados por idioma (slug => quantidade), na ordem dos
 * idiomas do site.
 *
 * @param int[]|null $ids Já calculados por ibdmar_newsletter_inscritos_ids().
 * @return array
 */
function ibdmar_newsletter_inscritos_por_idioma( $ids = null ) {
	$ids             = null === $ids ? ibdmar_newsletter_inscritos_ids() : $ids;
	$ibdmar_contagem = array_fill_keys( ibdmar_newsletter_idiomas(), 0 );
	foreach ( $ids as $ibdmar_id ) {
		$ibdmar_idioma                     = ibdmar_newsletter_idioma_inscrito( $ibdmar_id );
		$ibdmar_contagem[ $ibdmar_idioma ] = ( $ibdmar_contagem[ $ibdmar_idioma ] ?? 0 ) + 1;
	}

	return $ibdmar_contagem;
}

/**
 * Versão da notícia que vai para quem lê em $idioma: a tradução, se existe e
 * está publicada; senão, a original.
 *
 * @param int    $original_id Notícia original.
 * @param string $idioma      Slug do idioma.
 * @return int
 */
function ibdmar_newsletter_versao( $original_id, $idioma ) {
	if ( function_exists( 'pll_get_post' ) ) {
		$ibdmar_traducao = pll_get_post( $original_id, $idioma );
		if ( $ibdmar_traducao && 'publish' === get_post_status( $ibdmar_traducao ) ) {
			return (int) $ibdmar_traducao;
		}
	}

	return (int) $original_id;
}

/* =========================================================================
 * 2. O E-MAIL
 * ========================================================================= */

/**
 * Monta o e-mail de uma versão da notícia, no idioma do inscrito: assunto,
 * HTML e texto puro, com IBDMAR_NEWSLETTER_MARCADOR no lugar do link de
 * descadastro (o resto é igual para todos do mesmo idioma, então o lote
 * monta uma vez por idioma).
 *
 * O idioma dos textos fixos (botão, rodapé) é o do inscrito, mesmo quando a
 * notícia vai na original por falta de tradução: o rodapé diz por que a
 * pessoa recebe e como sair, e ela tem de entender. Como na confirmação da
 * inscrição (ibdmar_newsletter_enviar_confirmacao(), no mu-plugin), troca o
 * idioma e carrega o .mo do tema só para montar a mensagem: no WP-Cron, no
 * WP-CLI e no admin-post.php o tema não carregou traduções
 * (ibdmar_load_textdomain() roda no gancho 'wp').
 *
 * @param int    $versao_id Versão da notícia (ibdmar_newsletter_versao()).
 * @param string $idioma    Idioma do inscrito.
 * @param bool   $teste     E-mail de teste: "[TESTE]" no assunto.
 * @return array array( 'assunto' => ..., 'html' => ..., 'texto' => ... )
 */
function ibdmar_newsletter_montar( $versao_id, $idioma, $teste = false ) {
	$ibdmar_locale   = function_exists( 'ibdmar_newsletter_locale' ) ? ibdmar_newsletter_locale( $idioma ) : '';
	$ibdmar_tinha_mo = is_textdomain_loaded( 'ibdmar' );
	$ibdmar_trocou   = $ibdmar_locale && function_exists( 'switch_to_locale' ) && switch_to_locale( $ibdmar_locale );
	unload_textdomain( 'ibdmar' );
	if ( $ibdmar_locale ) {
		load_textdomain( 'ibdmar', get_template_directory() . '/languages/' . $ibdmar_locale . '.mo' );
	}

	$ibdmar_post   = get_post( $versao_id );
	$ibdmar_titulo = trim( html_entity_decode( wp_strip_all_tags( $ibdmar_post->post_title ), ENT_QUOTES, 'UTF-8' ) );
	$ibdmar_link   = add_query_arg(
		array(
			'utm_source' => 'newsletter',
			'utm_medium' => 'email',
		),
		get_permalink( $ibdmar_post )
	);
	/* translators: formato de data do PHP para a data da notícia na newsletter (ex.: d/m/Y). */
	$ibdmar_data = wp_date( __( 'd/m/Y', 'ibdmar' ), get_post_timestamp( $ibdmar_post ) );

	// Resumo: o campo 'resumo' (ACF) da versão; sem ele, as primeiras ~60
	// palavras do texto, sem HTML nem shortcode.
	$ibdmar_resumo = function_exists( 'get_field' ) ? (string) get_field( 'resumo', $ibdmar_post->ID ) : '';
	$ibdmar_resumo = trim( html_entity_decode( wp_strip_all_tags( $ibdmar_resumo ), ENT_QUOTES, 'UTF-8' ) );
	if ( '' === $ibdmar_resumo ) {
		$ibdmar_texto  = excerpt_remove_blocks( strip_shortcodes( (string) $ibdmar_post->post_content ) );
		$ibdmar_resumo = wp_trim_words( html_entity_decode( wp_strip_all_tags( $ibdmar_texto ), ENT_QUOTES, 'UTF-8' ), 60, '…' );
	}

	// Imagem destacada da versão, ou a da original (tradução antiga sem a
	// imagem), no tamanho 'large'.
	$ibdmar_imagem    = array();
	$ibdmar_imagem_id = get_post_thumbnail_id( $ibdmar_post ) ?: get_post_thumbnail_id( ibdmar_newsletter_original( $ibdmar_post->ID ) );
	$ibdmar_src       = $ibdmar_imagem_id ? wp_get_attachment_image_src( $ibdmar_imagem_id, 'large' ) : false;
	if ( $ibdmar_src ) {
		$ibdmar_alt    = trim( (string) get_post_meta( $ibdmar_imagem_id, '_wp_attachment_image_alt', true ) );
		$ibdmar_imagem = array(
			'url'    => $ibdmar_src[0],
			'altura' => ! empty( $ibdmar_src[1] ) ? (int) round( 600 * $ibdmar_src[2] / $ibdmar_src[1] ) : 0,
			'alt'    => '' !== $ibdmar_alt ? $ibdmar_alt : $ibdmar_titulo,
		);
	}

	$ibdmar_lang_email  = str_replace( '_', '-', $ibdmar_locale ? $ibdmar_locale : 'pt_BR' );
	$ibdmar_lang_versao = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $ibdmar_post->ID ) : '';
	$ibdmar_instituto   = __( 'Instituto Brasileiro de Direito do Mar', 'ibdmar' );
	$ibdmar_endereco    = function_exists( 'ibdmar_endereco' ) ? ibdmar_endereco( $idioma ) : '';
	// Logo próprio do e-mail (2026-10-29): 440px, o dobro dos 220 em que
	// aparece (nítido em tela retina), ~35 KB. O logo-ibdmar.png original
	// tem 2623px e quase 500 KB, que cada leitor baixaria ao abrir.
	$ibdmar_logo        = get_template_directory_uri() . '/assets/images/logo-email.png';
	$ibdmar_inicio      = function_exists( 'ibdmar_newsletter_inicio' ) ? ibdmar_newsletter_inicio( $idioma ) : home_url( '/' );
	$ibdmar_subtitulo   = __( 'Newsletter do Instituto Brasileiro de Direito do Mar', 'ibdmar' );
	$ibdmar_botao       = __( 'Leia a notícia completa', 'ibdmar' );
	$ibdmar_por_que     = __( 'Você recebe este e-mail porque se inscreveu na newsletter do IBDMAR.', 'ibdmar' );
	$ibdmar_sair        = __( 'Cancelar inscrição', 'ibdmar' );

	$ibdmar_assunto = $ibdmar_titulo . ' — IBDMAR';
	if ( $teste ) {
		$ibdmar_assunto = '[TESTE] ' . $ibdmar_assunto;
	}

	// Fontes do site (tokens.css) com Arial de reserva: quase nenhum leitor de
	// e-mail carrega fonte da web. Cores: --color-brand-primary (#10283d),
	// --color-secondary (#145e6e), --color-accent-teal (#3ab2b2, o "à Proa"
	// da marca), textos e fundos claros dos tokens.
	// Sem aspas no nome com espaço (CSS válido): dentro de style="..." elas
	// virariam &#039;.
	$ibdmar_fonte_titulo = 'Montserrat, Arial, Helvetica, sans-serif';
	$ibdmar_fonte_corpo  = 'Open Sans, Arial, Helvetica, sans-serif';

	ob_start();
	?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( $ibdmar_lang_email ); ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="x-apple-disable-message-reformatting">
<title><?php echo esc_html( $ibdmar_titulo ); ?></title>
<style>
	@media (max-width: 480px) {
		.ibdmar-nl-pad { padding-left: 16px !important; padding-right: 16px !important; }
		.ibdmar-nl-titulo { font-size: 21px !important; }
	}
</style>
</head>
<body style="margin:0;padding:0;background-color:#f4f7f9;-webkit-text-size-adjust:100%;">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:#f4f7f9;"><?php echo esc_html( wp_html_excerpt( $ibdmar_resumo, 140, '…' ) ); ?></div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f4f7f9;">
	<tr>
		<td align="center" style="padding:24px 8px;">
			<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;background-color:#ffffff;">
				<tr>
					<td class="ibdmar-nl-pad" style="padding:20px 24px;">
						<a href="<?php echo esc_url( $ibdmar_inicio ); ?>"><img src="<?php echo esc_url( $ibdmar_logo ); ?>" width="220" height="38" alt="IBDMAR | BILOS" style="display:block;width:220px;max-width:100%;height:auto;border:0;"></a>
					</td>
				</tr>
				<tr>
					<td class="ibdmar-nl-pad" style="padding:14px 24px;background-color:#10283d;font-family:<?php echo esc_attr( $ibdmar_fonte_titulo ); ?>;">
						<p style="margin:0;font-size:20px;line-height:1.3;font-weight:700;color:#ffffff;">IBDMAR <span style="color:#3ab2b2;">à Proa</span></p>
						<p style="margin:2px 0 0;font-size:13px;line-height:1.4;color:#c7d9ff;font-family:<?php echo esc_attr( $ibdmar_fonte_corpo ); ?>;"><?php echo esc_html( $ibdmar_subtitulo ); ?></p>
					</td>
				</tr>
				<tr>
					<td class="ibdmar-nl-pad" style="padding:24px 24px 16px;"<?php echo $ibdmar_lang_versao ? ' lang="' . esc_attr( $ibdmar_lang_versao ) . '"' : ''; ?>>
						<p style="margin:0 0 8px;font-family:<?php echo esc_attr( $ibdmar_fonte_corpo ); ?>;font-size:13px;line-height:1.4;color:#687185;"><?php echo esc_html( $ibdmar_data ); ?></p>
						<h1 class="ibdmar-nl-titulo" style="margin:0;font-family:<?php echo esc_attr( $ibdmar_fonte_titulo ); ?>;font-size:24px;line-height:1.3;font-weight:700;color:#10283d;"><a href="<?php echo esc_url( $ibdmar_link ); ?>" style="color:#10283d;text-decoration:none;"><?php echo esc_html( $ibdmar_titulo ); ?></a></h1>
					</td>
				</tr>
				<?php if ( $ibdmar_imagem ) : ?>
				<tr>
					<td style="padding:0;">
						<a href="<?php echo esc_url( $ibdmar_link ); ?>"><img src="<?php echo esc_url( $ibdmar_imagem['url'] ); ?>" width="600"<?php echo $ibdmar_imagem['altura'] ? ' height="' . (int) $ibdmar_imagem['altura'] . '"' : ''; ?> alt="<?php echo esc_attr( $ibdmar_imagem['alt'] ); ?>" style="display:block;width:100%;max-width:600px;height:auto;border:0;"></a>
					</td>
				</tr>
				<?php endif; ?>
				<tr>
					<td class="ibdmar-nl-pad" style="padding:20px 24px 28px;"<?php echo $ibdmar_lang_versao ? ' lang="' . esc_attr( $ibdmar_lang_versao ) . '"' : ''; ?>>
						<p style="margin:0 0 24px;font-family:<?php echo esc_attr( $ibdmar_fonte_corpo ); ?>;font-size:16px;line-height:1.6;color:#2b2f37;"><?php echo nl2br( esc_html( $ibdmar_resumo ) ); ?></p>
						<table role="presentation" cellpadding="0" cellspacing="0" border="0">
							<tr>
								<td style="border-radius:6px;background-color:#145e6e;">
									<a href="<?php echo esc_url( $ibdmar_link ); ?>" style="display:inline-block;padding:12px 24px;font-family:<?php echo esc_attr( $ibdmar_fonte_corpo ); ?>;font-size:16px;line-height:1.3;font-weight:600;color:#ffffff;text-decoration:none;border-radius:6px;"><?php echo esc_html( $ibdmar_botao ); ?></a>
								</td>
							</tr>
						</table>
					</td>
				</tr>
				<tr>
					<td class="ibdmar-nl-pad" style="padding:20px 24px;background-color:#f4f7f9;border-top:1px solid #d9dee5;font-family:<?php echo esc_attr( $ibdmar_fonte_corpo ); ?>;font-size:13px;line-height:1.5;color:#4c5f74;">
						<p style="margin:0 0 8px;"><?php echo esc_html( $ibdmar_por_que ); ?> <a href="<?php echo IBDMAR_NEWSLETTER_MARCADOR; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- marcador trocado pelo link já escapado em ibdmar_newsletter_mandar(). ?>" style="color:#145e6e;text-decoration:underline;"><?php echo esc_html( $ibdmar_sair ); ?></a></p>
						<p style="margin:0;"><?php echo esc_html( $ibdmar_instituto ); ?> (IBDMar | BILOS)<?php echo $ibdmar_endereco ? '<br>' . esc_html( $ibdmar_endereco ) : ''; ?></p>
					</td>
				</tr>
			</table>
		</td>
	</tr>
</table>
</body>
</html>
	<?php
	$ibdmar_html = (string) ob_get_clean();

	$ibdmar_linhas = array(
		'IBDMAR à Proa',
		$ibdmar_subtitulo,
		'',
		$ibdmar_titulo,
		$ibdmar_data,
		'',
		$ibdmar_resumo,
		'',
		$ibdmar_botao . ': ' . esc_url_raw( $ibdmar_link ),
		'',
		'--',
		$ibdmar_por_que,
		$ibdmar_sair . ': ' . IBDMAR_NEWSLETTER_MARCADOR,
		$ibdmar_instituto . ' (IBDMar | BILOS)',
	);
	if ( $ibdmar_endereco ) {
		$ibdmar_linhas[] = $ibdmar_endereco;
	}

	unload_textdomain( 'ibdmar' );
	if ( $ibdmar_trocou ) {
		restore_previous_locale();
	}
	if ( $ibdmar_tinha_mo ) {
		load_theme_textdomain( 'ibdmar', get_template_directory() . '/languages' );
	}

	return array(
		'assunto' => $ibdmar_assunto,
		'html'    => $ibdmar_html,
		'texto'   => implode( "\n", $ibdmar_linhas ) . "\n",
	);
}

/**
 * Manda um e-mail montado por ibdmar_newsletter_montar() para um endereço,
 * com o link de descadastro dele. HTML como corpo e o texto puro como
 * AltBody do PHPMailer (o wp_mail() não tem parâmetro para isso), por um
 * phpmailer_init de uma vez só, tirado logo depois: o PHPMailer do WordPress
 * é um só para o pedido inteiro, e o wp_mail() zera o AltBody a cada envio.
 *
 * @param string $para        Destinatário.
 * @param array  $partes      De ibdmar_newsletter_montar().
 * @param string $descadastro Link de descadastro deste destinatário.
 * @param string $erro        Recebe a mensagem de erro do wp_mail, se falhar.
 * @return bool
 */
function ibdmar_newsletter_mandar( $para, $partes, $descadastro, &$erro = '' ) {
	$ibdmar_html  = str_replace( IBDMAR_NEWSLETTER_MARCADOR, esc_url( $descadastro ), $partes['html'] );
	$ibdmar_texto = str_replace( IBDMAR_NEWSLETTER_MARCADOR, esc_url_raw( $descadastro ), $partes['texto'] );
	$ibdmar_caixa = defined( 'IBDMAR_EMAIL_CONTATO' ) ? IBDMAR_EMAIL_CONTATO : 'contato@ibdmar.org';

	$ibdmar_cabecalhos = array(
		'Content-Type: text/html; charset=UTF-8',
		// Descadastro em um clique (RFC 8058): o Gmail, o Yahoo e a Apple
		// mostram "Cancelar inscrição" ao lado do remetente e mandam um POST
		// para o primeiro endereço; o mailto é para quem não faz isso.
		'List-Unsubscribe: <' . esc_url_raw( $descadastro ) . '>, <mailto:' . $ibdmar_caixa . '?subject=descadastrar>',
		'List-Unsubscribe-Post: List-Unsubscribe=One-Click',
	);

	$ibdmar_alt = function ( $phpmailer ) use ( $ibdmar_texto ) {
		$phpmailer->AltBody = $ibdmar_texto;
	};
	$ibdmar_falha = function ( $wp_error ) use ( &$erro ) {
		$erro = $wp_error instanceof WP_Error ? $wp_error->get_error_message() : '';
	};
	add_action( 'phpmailer_init', $ibdmar_alt );
	add_action( 'wp_mail_failed', $ibdmar_falha );
	$ibdmar_ok = (bool) wp_mail( $para, $partes['assunto'], $ibdmar_html, $ibdmar_cabecalhos );
	remove_action( 'phpmailer_init', $ibdmar_alt );
	remove_action( 'wp_mail_failed', $ibdmar_falha );

	return $ibdmar_ok;
}

/* =========================================================================
 * 3. A FILA
 * ========================================================================= */

/**
 * Estado do envio de uma notícia (vazio se nunca foi enviada), lido do banco
 * e não do cache do pedido: no WP-CLI um processo só manda vários lotes, e
 * outro processo pode ter mexido na fila entre um e outro.
 *
 * Chaves: estado ('andamento', 'concluido' ou 'cancelado'), iniciado_em,
 * por (usuário), total, enviados, falhas, pulados, fila (IDs que faltam),
 * falhas_ids, atual (inscrito cujo e-mail estava saindo), ultimo_lote_em,
 * pausa_ate, concluido_em, rodada (1 no primeiro envio, 2 no "Enviar de
 * novo"...) e historico (os envios anteriores, resumidos).
 *
 * @param int $original_id Notícia original.
 * @return array
 */
function ibdmar_newsletter_envio_estado( $original_id ) {
	wp_cache_delete( (int) $original_id, 'post_meta' );
	$ibdmar_estado = get_post_meta( (int) $original_id, IBDMAR_NEWSLETTER_META, true );

	return is_array( $ibdmar_estado ) ? $ibdmar_estado : array();
}

/**
 * Grava o estado, mas só se a trava ainda é deste processo. Se outro
 * processo tomou a trava (este ficou parado mais que o prazo dela, ver
 * ibdmar_newsletter_trava()), a fila dele é a que vale: gravar a deste por
 * cima traria de volta inscritos que o outro já atendeu.
 *
 * @param int    $original_id Notícia original.
 * @param array  $estado      Estado.
 * @param string $trava       Valor devolvido por ibdmar_newsletter_trava().
 * @return bool false se a trava não é mais deste processo (nada gravado).
 */
function ibdmar_newsletter_envio_gravar( $original_id, $estado, $trava ) {
	if ( ! ibdmar_newsletter_trava_minha( $original_id, $trava ) ) {
		return false;
	}
	update_post_meta( (int) $original_id, IBDMAR_NEWSLETTER_META, wp_slash( $estado ) );

	return true;
}

/**
 * Trava de uma notícia: só um processo por vez mexe na fila dela.
 *
 * Uma linha em wp_options criada com INSERT IGNORE, o mesmo jeito do
 * WP_Upgrader::create_lock() do WordPress: o banco aceita uma linha só com
 * aquele nome, então dois processos ao mesmo tempo não ganham os dois. O
 * add_option() não serve, porque grava com ON DUPLICATE KEY UPDATE e o
 * segundo processo "consegue" também, e um transient também não, porque
 * get_transient() + set_transient() são dois passos. O valor é a hora e um
 * código do processo; a trava que ficou para trás (processo morto no meio
 * do lote) vale até ibdmar_newsletter_trava_validade(), e quem chega depois
 * disso a toma, trocando o valor só se ele ainda for o antigo (UPDATE ...
 * WHERE option_value = antigo, para dois processos não a tomarem juntos).
 *
 * @param int $original_id Notícia original.
 * @return string|false O valor da trava (para soltar e conferir depois), ou false se outro processo a tem.
 */
function ibdmar_newsletter_trava( $original_id ) {
	global $wpdb;

	$ibdmar_nome  = 'ibdmar_newsletter_trava_' . (int) $original_id;
	$ibdmar_valor = time() . '|' . wp_generate_password( 12, false );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- trava atômica, ver o comentário da função.
	$ibdmar_criou = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO `$wpdb->options` (`option_name`, `option_value`, `autoload`) VALUES (%s, %s, 'off')", $ibdmar_nome, $ibdmar_valor ) );
	if ( 1 === (int) $ibdmar_criou ) {
		return $ibdmar_valor;
	}

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$ibdmar_atual = $wpdb->get_var( $wpdb->prepare( "SELECT `option_value` FROM `$wpdb->options` WHERE `option_name` = %s", $ibdmar_nome ) );
	if ( null === $ibdmar_atual || time() - (int) strtok( $ibdmar_atual, '|' ) < ibdmar_newsletter_trava_validade() ) {
		return false;
	}

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$ibdmar_tomou = $wpdb->query( $wpdb->prepare( "UPDATE `$wpdb->options` SET `option_value` = %s WHERE `option_name` = %s AND `option_value` = %s", $ibdmar_valor, $ibdmar_nome, $ibdmar_atual ) );
	if ( 1 !== (int) $ibdmar_tomou ) {
		return false;
	}
	error_log( "IBDMar: newsletter da notícia {$original_id}: trava antiga tomada (o processo anterior parou no meio de um lote)." ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log

	return $ibdmar_valor;
}

/**
 * Prazo da trava: o pior caso de um lote (cada e-mail espera até 15 s pelo
 * servidor, ver o phpmailer_init do mu-plugin), com folga, e nunca menos de
 * 15 minutos.
 */
function ibdmar_newsletter_trava_validade() {
	return max( 15 * MINUTE_IN_SECONDS, (int) IBDMAR_NEWSLETTER_LOTE * 30 );
}

/** A trava ainda é deste processo? */
function ibdmar_newsletter_trava_minha( $original_id, $trava ) {
	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return $trava === $wpdb->get_var( $wpdb->prepare( "SELECT `option_value` FROM `$wpdb->options` WHERE `option_name` = %s", 'ibdmar_newsletter_trava_' . (int) $original_id ) );
}

/** Solta a trava, se ainda for deste processo. */
function ibdmar_newsletter_soltar( $original_id, $trava ) {
	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->query( $wpdb->prepare( "DELETE FROM `$wpdb->options` WHERE `option_name` = %s AND `option_value` = %s", 'ibdmar_newsletter_trava_' . (int) $original_id, $trava ) );
}

/**
 * Agenda o próximo lote no WP-Cron, se ainda não houver um agendado.
 *
 * @param int $original_id Notícia original.
 * @param int $quando      Timestamp; no passado ou 0 = já.
 */
function ibdmar_newsletter_envio_agendar( $original_id, $quando = 0 ) {
	$ibdmar_args = array( (int) $original_id );
	if ( wp_next_scheduled( IBDMAR_NEWSLETTER_GANCHO, $ibdmar_args ) ) {
		return;
	}
	wp_schedule_single_event( max( time(), (int) $quando ), IBDMAR_NEWSLETTER_GANCHO, $ibdmar_args );
}

add_action( IBDMAR_NEWSLETTER_GANCHO, 'ibdmar_newsletter_envio_processar' );

/**
 * Manda um lote da fila de uma notícia. É o que o evento do WP-Cron chama, e
 * também o primeiro lote no pedido do botão e o WP-CLI.
 *
 * @param int  $original_id         Notícia original.
 * @param bool $respeitar_intervalo false só no `wp ibdmar newsletter processar --sem-intervalo`.
 * @return string 'concluido', 'andamento' (falta fila; próximo lote agendado),
 *                'cedo' (o último lote foi há menos de IBDMAR_NEWSLETTER_INTERVALO;
 *                reagendado), 'ocupado' (outro processo está com a fila) ou
 *                'nada' (não há envio em andamento).
 */
function ibdmar_newsletter_envio_processar( $original_id, $respeitar_intervalo = true ) {
	$original_id = (int) $original_id;
	$ibdmar_trava = ibdmar_newsletter_trava( $original_id );
	if ( ! $ibdmar_trava ) {
		// Quem tem a trava agenda o próximo lote quando acabar; este
		// agendamento só garante que a fila siga se aquele processo morrer.
		ibdmar_newsletter_envio_agendar( $original_id, time() + (int) IBDMAR_NEWSLETTER_INTERVALO );
		return 'ocupado';
	}

	$ibdmar_estado = ibdmar_newsletter_envio_estado( $original_id );
	if ( 'andamento' !== ( $ibdmar_estado['estado'] ?? '' ) ) {
		ibdmar_newsletter_soltar( $original_id, $ibdmar_trava );
		wp_clear_scheduled_hook( IBDMAR_NEWSLETTER_GANCHO, array( $original_id ) );
		return 'nada';
	}

	// A notícia saiu do ar no meio do envio: para aqui, e o painel mostra
	// quantos chegaram a receber. "Enviar de novo" recomeça, se for o caso.
	if ( 'publish' !== get_post_status( $original_id ) || 'noticia' !== get_post_type( $original_id ) ) {
		$ibdmar_estado['estado']       = 'cancelado';
		$ibdmar_estado['concluido_em'] = time();
		ibdmar_newsletter_envio_gravar( $original_id, $ibdmar_estado, $ibdmar_trava );
		ibdmar_newsletter_soltar( $original_id, $ibdmar_trava );
		wp_clear_scheduled_hook( IBDMAR_NEWSLETTER_GANCHO, array( $original_id ) );
		error_log( "IBDMar: newsletter da notícia {$original_id} interrompida: a notícia não está mais publicada ({$ibdmar_estado['enviados']} de {$ibdmar_estado['total']} enviados)." ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		return 'nada';
	}

	// O processo anterior morreu entre marcar o inscrito e gravar o
	// resultado: não dá para saber se o e-mail saiu. Conta como falha, e ele
	// não é tentado de novo (ninguém recebe duas vezes).
	if ( ! empty( $ibdmar_estado['atual'] ) ) {
		$ibdmar_estado['falhas']        = (int) ( $ibdmar_estado['falhas'] ?? 0 ) + 1;
		$ibdmar_estado['falhas_ids'][] = (int) $ibdmar_estado['atual'];
		error_log( "IBDMar: newsletter da notícia {$original_id}: o envio para a inscrição {$ibdmar_estado['atual']} foi interrompido; contado como falha." ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		$ibdmar_estado['atual'] = 0;
		ibdmar_newsletter_envio_gravar( $original_id, $ibdmar_estado, $ibdmar_trava );
	}

	$ibdmar_liberado = max( (int) ( $ibdmar_estado['ultimo_lote_em'] ?? 0 ) + (int) IBDMAR_NEWSLETTER_INTERVALO, (int) ( $ibdmar_estado['pausa_ate'] ?? 0 ) );
	if ( $respeitar_intervalo && time() < $ibdmar_liberado - 2 ) {
		ibdmar_newsletter_soltar( $original_id, $ibdmar_trava );
		ibdmar_newsletter_envio_agendar( $original_id, $ibdmar_liberado );
		return 'cedo';
	}

	// Um lote pode passar dos 30 s de limite comuns em hospedagem (cada
	// e-mail espera até 15 s pelo servidor). No WP-CLI não há limite, e não é
	// aqui que ele vai ganhar um.
	if ( function_exists( 'set_time_limit' ) && ! ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		set_time_limit( ibdmar_newsletter_trava_validade() );
	}

	$ibdmar_estado['ultimo_lote_em'] = time();
	$ibdmar_estado['pausa_ate']      = 0;
	$ibdmar_montados                 = array();
	$ibdmar_seguidas                 = 0;
	$ibdmar_lote                     = max( 1, (int) IBDMAR_NEWSLETTER_LOTE );

	for ( $ibdmar_i = 0; $ibdmar_i < $ibdmar_lote && ! empty( $ibdmar_estado['fila'] ); $ibdmar_i++ ) {
		$ibdmar_id = (int) array_shift( $ibdmar_estado['fila'] );

		// Do banco, não do cache: o status pode ter mudado desde a fotografia
		// da lista (descadastro, exclusão de dados, equipe).
		clean_post_cache( $ibdmar_id );
		$ibdmar_inscrito = get_post( $ibdmar_id );
		if ( ! $ibdmar_inscrito || 'assinante_newsletter' !== $ibdmar_inscrito->post_type || 'publish' !== $ibdmar_inscrito->post_status ) {
			$ibdmar_estado['pulados'] = (int) ( $ibdmar_estado['pulados'] ?? 0 ) + 1;
			if ( ! ibdmar_newsletter_envio_gravar( $original_id, $ibdmar_estado, $ibdmar_trava ) ) {
				return 'ocupado';
			}
			continue;
		}

		$ibdmar_idioma = ibdmar_newsletter_idioma_inscrito( $ibdmar_id );
		$ibdmar_versao = ibdmar_newsletter_versao( $original_id, $ibdmar_idioma );
		$ibdmar_chave  = $ibdmar_versao . ':' . $ibdmar_idioma;
		if ( ! isset( $ibdmar_montados[ $ibdmar_chave ] ) ) {
			$ibdmar_montados[ $ibdmar_chave ] = ibdmar_newsletter_montar( $ibdmar_versao, $ibdmar_idioma );
		}

		// Fora da fila e gravado ANTES de mandar (ver o item 4 do cabeçalho).
		$ibdmar_estado['atual'] = $ibdmar_id;
		if ( ! ibdmar_newsletter_envio_gravar( $original_id, $ibdmar_estado, $ibdmar_trava ) ) {
			return 'ocupado';
		}

		$ibdmar_erro = '';
		$ibdmar_ok   = ibdmar_newsletter_mandar( ibdmar_newsletter_email( $ibdmar_inscrito ), $ibdmar_montados[ $ibdmar_chave ], ibdmar_newsletter_descadastro_url( $ibdmar_id ), $ibdmar_erro );

		$ibdmar_estado['atual'] = 0;
		if ( $ibdmar_ok ) {
			$ibdmar_estado['enviados'] = (int) ( $ibdmar_estado['enviados'] ?? 0 ) + 1;
			$ibdmar_seguidas           = 0;
		} else {
			$ibdmar_estado['falhas']        = (int) ( $ibdmar_estado['falhas'] ?? 0 ) + 1;
			$ibdmar_estado['falhas_ids'][] = $ibdmar_id;
			++$ibdmar_seguidas;
			error_log( "IBDMar: newsletter da notícia {$original_id}: falha ao enviar para a inscrição {$ibdmar_id}" . ( $ibdmar_erro ? " ({$ibdmar_erro})" : '' ) . '.' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
		if ( ! ibdmar_newsletter_envio_gravar( $original_id, $ibdmar_estado, $ibdmar_trava ) ) {
			return 'ocupado';
		}

		if ( $ibdmar_seguidas >= IBDMAR_NEWSLETTER_FALHAS_SEGUIDAS && ! empty( $ibdmar_estado['fila'] ) ) {
			$ibdmar_estado['pausa_ate'] = time() + (int) IBDMAR_NEWSLETTER_PAUSA;
			error_log( "IBDMar: newsletter da notícia {$original_id}: {$ibdmar_seguidas} falhas seguidas; o próximo lote fica para daqui a " . (int) ( IBDMAR_NEWSLETTER_PAUSA / MINUTE_IN_SECONDS ) . ' min.' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			break;
		}
	}

	if ( empty( $ibdmar_estado['fila'] ) ) {
		$ibdmar_estado['estado']       = 'concluido';
		$ibdmar_estado['concluido_em'] = time();
		$ibdmar_resultado              = 'concluido';
		error_log( "IBDMar: newsletter da notícia {$original_id} concluída: {$ibdmar_estado['enviados']} enviados, {$ibdmar_estado['falhas']} falhas, " . (int) ( $ibdmar_estado['pulados'] ?? 0 ) . ' pulados.' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
	} else {
		$ibdmar_resultado = 'andamento';
	}

	if ( ! ibdmar_newsletter_envio_gravar( $original_id, $ibdmar_estado, $ibdmar_trava ) ) {
		return 'ocupado';
	}
	if ( 'concluido' === $ibdmar_resultado ) {
		wp_clear_scheduled_hook( IBDMAR_NEWSLETTER_GANCHO, array( $original_id ) );
	} else {
		ibdmar_newsletter_envio_agendar( $original_id, max( $ibdmar_estado['ultimo_lote_em'] + (int) IBDMAR_NEWSLETTER_INTERVALO, (int) $ibdmar_estado['pausa_ate'] ) );
	}
	ibdmar_newsletter_soltar( $original_id, $ibdmar_trava );

	return $ibdmar_resultado;
}

/**
 * Começa (ou recomeça, com $reenviar) o envio de uma notícia: fotografa a
 * lista de confirmados, grava a fila e põe o primeiro lote para sair (ver o
 * item 3 do cabeçalho).
 *
 * @param int  $original_id Notícia original, publicada.
 * @param int  $user_id     Quem mandou.
 * @param bool $reenviar    "Enviar de novo": recomeça um envio já terminado.
 * @return string 'iniciado', 'ja-enviada', 'sem-inscritos' ou 'ocupado'.
 */
function ibdmar_newsletter_envio_iniciar( $original_id, $user_id, $reenviar = false ) {
	$original_id  = (int) $original_id;
	$ibdmar_trava = ibdmar_newsletter_trava( $original_id );
	if ( ! $ibdmar_trava ) {
		return 'ocupado';
	}

	$ibdmar_anterior = ibdmar_newsletter_envio_estado( $original_id );
	$ibdmar_situacao = $ibdmar_anterior['estado'] ?? '';
	// Dois cliques (ou duas pessoas) no botão: o segundo encontra o envio já
	// gravado e não começa outro. Reenviar só depois de terminado.
	if ( 'andamento' === $ibdmar_situacao || ( '' !== $ibdmar_situacao && ! $reenviar ) ) {
		ibdmar_newsletter_soltar( $original_id, $ibdmar_trava );
		return 'ja-enviada';
	}

	$ibdmar_ids = ibdmar_newsletter_inscritos_ids();
	if ( ! $ibdmar_ids ) {
		ibdmar_newsletter_soltar( $original_id, $ibdmar_trava );
		return 'sem-inscritos';
	}

	$ibdmar_historico = (array) ( $ibdmar_anterior['historico'] ?? array() );
	if ( $ibdmar_anterior ) {
		$ibdmar_historico[] = array_intersect_key( $ibdmar_anterior, array_flip( array( 'estado', 'iniciado_em', 'por', 'total', 'enviados', 'falhas', 'pulados', 'concluido_em' ) ) );
		error_log( // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			sprintf(
				'IBDMar: newsletter da notícia %d REENVIADA a todos os %d confirmados pelo usuário %d (envio anterior: %s, %d enviados, %d falhas).',
				$original_id,
				count( $ibdmar_ids ),
				(int) $user_id,
				wp_date( 'd/m/Y H:i', (int) ( $ibdmar_anterior['iniciado_em'] ?? 0 ) ),
				(int) ( $ibdmar_anterior['enviados'] ?? 0 ),
				(int) ( $ibdmar_anterior['falhas'] ?? 0 )
			)
		);
	} else {
		error_log( sprintf( 'IBDMar: newsletter da notícia %d iniciada pelo usuário %d para %d confirmados.', $original_id, (int) $user_id, count( $ibdmar_ids ) ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
	}

	$ibdmar_estado = array(
		'estado'         => 'andamento',
		'iniciado_em'    => time(),
		'por'            => (int) $user_id,
		'total'          => count( $ibdmar_ids ),
		'enviados'       => 0,
		'falhas'         => 0,
		'pulados'        => 0,
		'fila'           => $ibdmar_ids,
		'falhas_ids'     => array(),
		'atual'          => 0,
		'ultimo_lote_em' => 0,
		'pausa_ate'      => 0,
		'concluido_em'   => 0,
		'rodada'         => count( $ibdmar_historico ) + 1,
		'historico'      => $ibdmar_historico,
	);
	ibdmar_newsletter_envio_gravar( $original_id, $ibdmar_estado, $ibdmar_trava );
	update_option(
		IBDMAR_NEWSLETTER_OPCAO_ULTIMA,
		array(
			'noticia' => $original_id,
			'em'      => $ibdmar_estado['iniciado_em'],
			'por'     => (int) $user_id,
		),
		false
	);
	ibdmar_newsletter_soltar( $original_id, $ibdmar_trava );

	// Evento para já e o WP-Cron chamado agora: se o site alcança o próprio
	// wp-cron.php, o primeiro lote começa por lá enquanto este pedido
	// responde. E sai também por este pedido, no fim (abaixo), para quando o
	// servidor não deixa o site chamar a si mesmo. A trava e o intervalo
	// entre lotes garantem que só um dos dois manda.
	ibdmar_newsletter_envio_agendar( $original_id );
	spawn_cron();
	$GLOBALS['ibdmar_newsletter_envio_agora'][ $original_id ] = true;

	return 'iniciado';
}

/**
 * Primeiro lote no fim do pedido do botão, depois de entregar a resposta
 * (mesmo esquema de ibdmar_newsletter_enviar_fila(), no mu-plugin):
 * litespeed_finish_request() (Hostinger) ou fastcgi_finish_request() fecham
 * a conexão com o navegador e o PHP segue mandando sem ninguém esperando.
 * Sem nenhuma das duas, a resposta espera o lote.
 */
add_action( 'shutdown', 'ibdmar_newsletter_envio_agora', 1000 );
function ibdmar_newsletter_envio_agora() {
	$ibdmar_noticias = array_keys( $GLOBALS['ibdmar_newsletter_envio_agora'] ?? array() );
	$GLOBALS['ibdmar_newsletter_envio_agora'] = array();
	if ( ! $ibdmar_noticias ) {
		return;
	}

	ignore_user_abort( true );
	if ( function_exists( 'litespeed_finish_request' ) ) {
		litespeed_finish_request();
	} elseif ( function_exists( 'fastcgi_finish_request' ) ) {
		fastcgi_finish_request();
	}

	foreach ( $ibdmar_noticias as $ibdmar_id ) {
		ibdmar_newsletter_envio_processar( $ibdmar_id );
	}
}

/** Última newsletter que saiu (de qualquer notícia), ou array() se nenhuma. */
function ibdmar_newsletter_ultima() {
	$ibdmar_ultima = get_option( IBDMAR_NEWSLETTER_OPCAO_ULTIMA );

	return is_array( $ibdmar_ultima ) && ! empty( $ibdmar_ultima['em'] ) ? $ibdmar_ultima : array();
}

/** A última newsletter saiu hoje, no fuso do site? */
function ibdmar_newsletter_saiu_hoje() {
	$ibdmar_ultima = ibdmar_newsletter_ultima();

	return $ibdmar_ultima && wp_date( 'Y-m-d', (int) $ibdmar_ultima['em'] ) === wp_date( 'Y-m-d' );
}

/* =========================================================================
 * 4. PAINEL (caixa "Newsletter" em template-parts/admin/newsletter-envio.php)
 * ========================================================================= */

/**
 * Confere permissão, nonce e notícia dos três botões da caixa. Devolve o ID
 * da notícia aberta na tela e o da original, ou redireciona com o aviso.
 *
 * @param string $acao Nome da ação (o nonce é "<acao>_<post_id>").
 * @return array array( post_id, original_id )
 */
function ibdmar_newsletter_painel_conferir( $acao ) {
	if ( ! ibdmar_pode_usar_painel() ) {
		wp_die( esc_html__( 'Sem permissão.', 'ibdmar' ) );
	}

	$ibdmar_post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
	if ( ! isset( $_POST['ibdmar_newsletter_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ibdmar_newsletter_nonce'] ) ), $acao . '_' . $ibdmar_post_id ) ) {
		ibdmar_newsletter_painel_voltar( $ibdmar_post_id, 'expirado' );
	}

	$ibdmar_original = ibdmar_newsletter_original( $ibdmar_post_id );
	if ( 'noticia' !== get_post_type( $ibdmar_post_id ) || 'publish' !== get_post_status( $ibdmar_post_id ) || 'publish' !== get_post_status( $ibdmar_original ) ) {
		ibdmar_newsletter_painel_voltar( $ibdmar_post_id, 'nao-publicada' );
	}

	return array( $ibdmar_post_id, $ibdmar_original );
}

/**
 * Volta para a tela da notícia, na caixa Newsletter, com o aviso $status.
 *
 * @param int    $post_id Notícia aberta na tela.
 * @param string $status  Aviso (ver template-parts/admin/newsletter-envio.php).
 * @param array  $extra   Outros parâmetros da URL.
 */
function ibdmar_newsletter_painel_voltar( $post_id, $status, $extra = array() ) {
	$ibdmar_url = add_query_arg( array_merge( array( 'post_id' => (int) $post_id, 'ibdmar_nl' => $status ), $extra ), home_url( '/administrativo/noticias/formulario/' ) );
	wp_safe_redirect( $ibdmar_url . '#ibdmar-newsletter' );
	exit;
}

/** "Enviar teste para mim": a notícia no idioma escolhido, para o e-mail de quem está logado. */
add_action( 'admin_post_ibdmar_newsletter_teste', 'ibdmar_newsletter_teste_handler' );
function ibdmar_newsletter_teste_handler() {
	list( $ibdmar_post_id, $ibdmar_original ) = ibdmar_newsletter_painel_conferir( 'ibdmar_newsletter_teste' );

	$ibdmar_idioma = isset( $_POST['idioma'] ) ? sanitize_key( wp_unslash( $_POST['idioma'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- conferido em ibdmar_newsletter_painel_conferir().
	if ( ! in_array( $ibdmar_idioma, ibdmar_newsletter_idiomas(), true ) ) {
		$ibdmar_idioma = ibdmar_newsletter_idioma_padrao();
	}

	// Não há inscrição por trás do teste: o link de descadastro dele leva à
	// página de "link não válido", no idioma escolhido.
	$ibdmar_descadastro = add_query_arg(
		array(
			'ibdmar_descadastrar' => 0,
			't'                   => 'teste',
		),
		function_exists( 'ibdmar_newsletter_inicio' ) ? ibdmar_newsletter_inicio( $ibdmar_idioma ) : home_url( '/' )
	);
	$ibdmar_partes = ibdmar_newsletter_montar( ibdmar_newsletter_versao( $ibdmar_original, $ibdmar_idioma ), $ibdmar_idioma, true );
	$ibdmar_erro   = '';
	$ibdmar_ok     = ibdmar_newsletter_mandar( wp_get_current_user()->user_email, $ibdmar_partes, $ibdmar_descadastro, $ibdmar_erro );
	if ( ! $ibdmar_ok ) {
		error_log( "IBDMar: newsletter da notícia {$ibdmar_original}: falha no e-mail de teste ({$ibdmar_erro})." ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
	}

	ibdmar_newsletter_painel_voltar( $ibdmar_post_id, $ibdmar_ok ? 'teste-ok' : 'teste-falhou', array( 'ibdmar_nl_idioma' => $ibdmar_idioma ) );
}

/** "Enviar aos inscritos". */
add_action( 'admin_post_ibdmar_newsletter_enviar', 'ibdmar_newsletter_enviar_handler' );
function ibdmar_newsletter_enviar_handler() {
	list( $ibdmar_post_id, $ibdmar_original ) = ibdmar_newsletter_painel_conferir( 'ibdmar_newsletter_enviar' );
	$ibdmar_resultado                         = ibdmar_newsletter_envio_iniciar( $ibdmar_original, get_current_user_id() );
	ibdmar_newsletter_painel_voltar( $ibdmar_post_id, $ibdmar_resultado );
}

/** "Enviar de novo": todos os confirmados outra vez (raro; vai para o error_log). */
add_action( 'admin_post_ibdmar_newsletter_reenviar', 'ibdmar_newsletter_reenviar_handler' );
function ibdmar_newsletter_reenviar_handler() {
	list( $ibdmar_post_id, $ibdmar_original ) = ibdmar_newsletter_painel_conferir( 'ibdmar_newsletter_reenviar' );
	$ibdmar_resultado                         = ibdmar_newsletter_envio_iniciar( $ibdmar_original, get_current_user_id(), true );
	ibdmar_newsletter_painel_voltar( $ibdmar_post_id, 'iniciado' === $ibdmar_resultado ? 'reenviado' : $ibdmar_resultado );
}

/* =========================================================================
 * 5. WP-CLI
 *
 * Moram aqui, e não no mu-plugin com os outros `wp ibdmar`, porque dependem
 * das funções deste arquivo (mesmo motivo dos de inc/comprovante.php).
 * ========================================================================= */

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'ibdmar newsletter processar',
		'ibdmar_cli_newsletter_processar',
		array(
			'shortdesc' => 'Manda agora os lotes pendentes da newsletter (para quando o WP-Cron está lento ou desligado).',
			'synopsis'  => array(
				array(
					'type'        => 'assoc',
					'name'        => 'noticia',
					'optional'    => true,
					'description' => 'Só o envio desta notícia (ID em qualquer idioma). Sem isto, todos os envios em andamento.',
				),
				array(
					'type'        => 'flag',
					'name'        => 'sem-intervalo',
					'optional'    => true,
					'description' => 'Um lote atrás do outro, sem esperar IBDMAR_NEWSLETTER_INTERVALO. Cuidado com o limite da caixa de e-mail.',
				),
				array(
					'type'        => 'assoc',
					'name'        => 'lotes',
					'optional'    => true,
					'description' => 'Para depois de N lotes (por notícia). Sem isto, vai até a fila acabar.',
				),
			),
		)
	);

	WP_CLI::add_command(
		'ibdmar newsletter status',
		'ibdmar_cli_newsletter_status',
		array(
			'shortdesc' => 'Mostra os inscritos confirmados, a última newsletter e o estado de cada envio.',
			'synopsis'  => array(
				array(
					'type'        => 'assoc',
					'name'        => 'noticia',
					'optional'    => true,
					'description' => 'Detalhes do envio desta notícia (ID em qualquer idioma), com as inscrições que falharam.',
				),
			),
		)
	);
}

/** Notícias (originais) que têm envio gravado, do mais recente para o mais antigo. */
function ibdmar_newsletter_envios() {
	$ibdmar_ids = get_posts(
		array(
			'post_type'      => 'noticia',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'lang'           => '',
			'meta_key'       => IBDMAR_NEWSLETTER_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- só no WP-CLI.
		)
	);
	$ibdmar_envios = array();
	foreach ( $ibdmar_ids as $ibdmar_id ) {
		$ibdmar_estado = ibdmar_newsletter_envio_estado( $ibdmar_id );
		if ( $ibdmar_estado ) {
			$ibdmar_envios[ (int) $ibdmar_id ] = $ibdmar_estado;
		}
	}
	uasort(
		$ibdmar_envios,
		function ( $a, $b ) {
			return (int) ( $b['iniciado_em'] ?? 0 ) - (int) ( $a['iniciado_em'] ?? 0 );
		}
	);

	return $ibdmar_envios;
}

/** Uma linha de resumo de um envio, para o WP-CLI. */
function ibdmar_cli_newsletter_linha( $original_id, $estado ) {
	return sprintf(
		'%d "%s": %s — %d de %d enviados, %d falhas, %d pulados, faltam %d (início %s%s)',
		$original_id,
		get_the_title( $original_id ),
		$estado['estado'] ?? '?',
		(int) ( $estado['enviados'] ?? 0 ),
		(int) ( $estado['total'] ?? 0 ),
		(int) ( $estado['falhas'] ?? 0 ),
		(int) ( $estado['pulados'] ?? 0 ),
		count( (array) ( $estado['fila'] ?? array() ) ),
		wp_date( 'd/m/Y H:i', (int) ( $estado['iniciado_em'] ?? 0 ) ),
		empty( $estado['concluido_em'] ) ? '' : ', fim ' . wp_date( 'd/m/Y H:i', (int) $estado['concluido_em'] )
	);
}

/**
 * @param array $args       Posicionais (nenhum).
 * @param array $assoc_args Opções.
 */
function ibdmar_cli_newsletter_processar( $args, $assoc_args ) {
	$ibdmar_sem_intervalo = (bool) WP_CLI\Utils\get_flag_value( $assoc_args, 'sem-intervalo', false );
	$ibdmar_max_lotes     = isset( $assoc_args['lotes'] ) ? max( 1, (int) $assoc_args['lotes'] ) : 0;

	if ( isset( $assoc_args['noticia'] ) ) {
		$ibdmar_noticias = array( ibdmar_newsletter_original( absint( $assoc_args['noticia'] ) ) );
	} else {
		$ibdmar_noticias = array_keys(
			array_filter(
				ibdmar_newsletter_envios(),
				function ( $estado ) {
					return 'andamento' === ( $estado['estado'] ?? '' );
				}
			)
		);
	}
	if ( ! $ibdmar_noticias ) {
		WP_CLI::success( 'Nenhum envio em andamento.' );
		return;
	}

	foreach ( $ibdmar_noticias as $ibdmar_id ) {
		$ibdmar_lotes = 0;
		while ( true ) {
			$ibdmar_resultado = ibdmar_newsletter_envio_processar( $ibdmar_id, ! $ibdmar_sem_intervalo );
			$ibdmar_estado    = ibdmar_newsletter_envio_estado( $ibdmar_id );

			if ( 'cedo' === $ibdmar_resultado ) {
				$ibdmar_liberado = max( (int) ( $ibdmar_estado['ultimo_lote_em'] ?? 0 ) + (int) IBDMAR_NEWSLETTER_INTERVALO, (int) ( $ibdmar_estado['pausa_ate'] ?? 0 ) );
				$ibdmar_espera   = max( 1, $ibdmar_liberado - time() );
				WP_CLI::log( "Notícia {$ibdmar_id}: esperando {$ibdmar_espera} s até o próximo lote (IBDMAR_NEWSLETTER_INTERVALO; --sem-intervalo não espera)." );
				sleep( $ibdmar_espera );
				continue;
			}
			if ( 'ocupado' === $ibdmar_resultado ) {
				WP_CLI::warning( "Notícia {$ibdmar_id}: outro processo está mandando esta fila agora (WP-Cron ou outro WP-CLI). Nada feito." );
				break;
			}
			if ( 'nada' === $ibdmar_resultado ) {
				WP_CLI::log( $ibdmar_estado ? ibdmar_cli_newsletter_linha( $ibdmar_id, $ibdmar_estado ) : "Notícia {$ibdmar_id}: nunca foi enviada." );
				break;
			}

			++$ibdmar_lotes;
			WP_CLI::log( 'Lote ' . $ibdmar_lotes . ': ' . ibdmar_cli_newsletter_linha( $ibdmar_id, $ibdmar_estado ) );
			if ( 'concluido' === $ibdmar_resultado || ( $ibdmar_max_lotes && $ibdmar_lotes >= $ibdmar_max_lotes ) ) {
				break;
			}
		}
	}

	WP_CLI::success( 'Pronto.' );
}

/**
 * @param array $args       Posicionais (nenhum).
 * @param array $assoc_args Opções.
 */
function ibdmar_cli_newsletter_status( $args, $assoc_args ) {
	$ibdmar_ids = ibdmar_newsletter_inscritos_ids();
	$ibdmar_por = array();
	foreach ( ibdmar_newsletter_inscritos_por_idioma( $ibdmar_ids ) as $ibdmar_idioma => $ibdmar_n ) {
		$ibdmar_por[] = strtoupper( $ibdmar_idioma ) . ' ' . $ibdmar_n;
	}
	WP_CLI::log( sprintf( 'Inscritos confirmados: %d (%s)', count( $ibdmar_ids ), implode( ', ', $ibdmar_por ) ) );
	WP_CLI::log( sprintf( 'Lote: %d e-mails a cada %d s (pausa de %d min depois de %d falhas seguidas).', (int) IBDMAR_NEWSLETTER_LOTE, (int) IBDMAR_NEWSLETTER_INTERVALO, (int) ( IBDMAR_NEWSLETTER_PAUSA / MINUTE_IN_SECONDS ), IBDMAR_NEWSLETTER_FALHAS_SEGUIDAS ) );

	$ibdmar_ultima = ibdmar_newsletter_ultima();
	WP_CLI::log(
		$ibdmar_ultima
			? sprintf( 'Última newsletter: %s, %s (notícia %d)', wp_date( 'd/m/Y H:i', (int) $ibdmar_ultima['em'] ), get_the_title( (int) $ibdmar_ultima['noticia'] ), (int) $ibdmar_ultima['noticia'] )
			: 'Nenhuma newsletter enviada ainda.'
	);

	if ( isset( $assoc_args['noticia'] ) ) {
		$ibdmar_id     = ibdmar_newsletter_original( absint( $assoc_args['noticia'] ) );
		$ibdmar_estado = ibdmar_newsletter_envio_estado( $ibdmar_id );
		if ( ! $ibdmar_estado ) {
			WP_CLI::log( "Notícia {$ibdmar_id}: nunca foi enviada." );
			return;
		}
		WP_CLI::log( ibdmar_cli_newsletter_linha( $ibdmar_id, $ibdmar_estado ) );
		WP_CLI::log( sprintf( 'Rodada %d, por usuário %d.', (int) ( $ibdmar_estado['rodada'] ?? 1 ), (int) ( $ibdmar_estado['por'] ?? 0 ) ) );
		$ibdmar_proximo = wp_next_scheduled( IBDMAR_NEWSLETTER_GANCHO, array( $ibdmar_id ) );
		if ( $ibdmar_proximo ) {
			WP_CLI::log( 'Próximo lote agendado: ' . wp_date( 'd/m/Y H:i:s', $ibdmar_proximo ) );
		}
		if ( ! empty( $ibdmar_estado['falhas_ids'] ) ) {
			WP_CLI::log( 'Inscrições que falharam: ' . implode( ', ', array_map( 'intval', $ibdmar_estado['falhas_ids'] ) ) );
		}
		foreach ( (array) ( $ibdmar_estado['historico'] ?? array() ) as $ibdmar_i => $ibdmar_antes ) {
			WP_CLI::log( sprintf( 'Envio anterior %d: %s, %d enviados, %d falhas.', $ibdmar_i + 1, wp_date( 'd/m/Y H:i', (int) ( $ibdmar_antes['iniciado_em'] ?? 0 ) ), (int) ( $ibdmar_antes['enviados'] ?? 0 ), (int) ( $ibdmar_antes['falhas'] ?? 0 ) ) );
		}
		return;
	}

	$ibdmar_envios = ibdmar_newsletter_envios();
	if ( ! $ibdmar_envios ) {
		WP_CLI::log( 'Nenhum envio registrado.' );
		return;
	}
	foreach ( $ibdmar_envios as $ibdmar_id => $ibdmar_estado ) {
		WP_CLI::log( ibdmar_cli_newsletter_linha( $ibdmar_id, $ibdmar_estado ) );
	}
}
