<?php
/**
 * Caixa "Newsletter" da tela de edição de uma notícia publicada (2026-10-29).
 *
 * Mostra quantos inscritos confirmados recebem (e em que idioma), o estado do
 * envio desta notícia e a última newsletter que saiu, e tem os botões
 * "Enviar teste para mim", "Enviar aos inscritos" e, depois de enviada, o
 * link "Enviar de novo". O envio é sempre do grupo de traduções, a partir da
 * notícia original em português: a tela de qualquer idioma mostra o mesmo
 * estado. A lógica fica em inc/newsletter-envio.php.
 *
 * Os botões ficam em formulários próprios, fora do formulário da notícia, e
 * sem a classe .ibdmar-admin__form: o rascunho local e o aviso de "sair sem
 * salvar" (assets/js/admin-form-guard.js) são do formulário da notícia, e o
 * aviso continua valendo — o e-mail sai com a versão SALVA da notícia.
 *
 * @param array $args {
 *   @type int $post_id Notícia aberta na tela (qualquer idioma).
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ibdmar_nl_post_id  = (int) ( $args['post_id'] ?? 0 );
$ibdmar_nl_original = ibdmar_newsletter_original( $ibdmar_nl_post_id );
$ibdmar_nl_pronta   = 'publish' === get_post_status( $ibdmar_nl_original );
// (2026-10-29, revisão) Com senha não sai (inc/newsletter-envio.php,
// ibdmar_newsletter_impedimento()).
$ibdmar_nl_protegida = $ibdmar_nl_pronta && 'protegida' === ibdmar_newsletter_impedimento( $ibdmar_nl_original );
$ibdmar_nl_estado   = ibdmar_newsletter_envio_estado( $ibdmar_nl_original );
$ibdmar_nl_situacao = $ibdmar_nl_estado['estado'] ?? '';
$ibdmar_nl_ids      = ibdmar_newsletter_inscritos_ids();
$ibdmar_nl_total    = count( $ibdmar_nl_ids );
$ibdmar_nl_idiomas  = ibdmar_newsletter_inscritos_por_idioma( $ibdmar_nl_ids );
$ibdmar_nl_ultima   = ibdmar_newsletter_ultima();
$ibdmar_nl_formato  = 'd/m/Y H:i';

// Envio em andamento sem lote agendado (a agenda do WP-Cron se perdeu, por
// exemplo, em duas gravações ao mesmo tempo): abrir a tela põe o próximo de
// volta.
$ibdmar_nl_proximo = 0;
if ( 'andamento' === $ibdmar_nl_situacao ) {
	$ibdmar_nl_proximo = (int) wp_next_scheduled( IBDMAR_NEWSLETTER_GANCHO, array( $ibdmar_nl_original ) );
	$ibdmar_nl_liberado = ibdmar_newsletter_liberado( $ibdmar_nl_estado );
	if ( ! $ibdmar_nl_proximo ) {
		ibdmar_newsletter_envio_agendar( $ibdmar_nl_original, $ibdmar_nl_liberado );
		$ibdmar_nl_proximo = (int) wp_next_scheduled( IBDMAR_NEWSLETTER_GANCHO, array( $ibdmar_nl_original ) );
	}
	// Um evento agendado antes da hora (o "já" do início do envio) só manda
	// o lote depois do intervalo: a hora prevista é a mais tarde das duas.
	$ibdmar_nl_proximo = $ibdmar_nl_proximo ? max( $ibdmar_nl_proximo, $ibdmar_nl_liberado ) : 0;
}

// Idiomas sem tradução publicada: quem lê neles recebe a original.
$ibdmar_nl_sem_traducao = array();
foreach ( array_keys( $ibdmar_nl_idiomas ) as $ibdmar_nl_idioma ) {
	if ( $ibdmar_nl_idioma !== ibdmar_newsletter_idioma_padrao() && ibdmar_newsletter_versao( $ibdmar_nl_original, $ibdmar_nl_idioma ) === $ibdmar_nl_original ) {
		$ibdmar_nl_sem_traducao[] = strtoupper( $ibdmar_nl_idioma );
	}
}

// Texto do confirm(): o número de inscritos e, se já saiu newsletter hoje
// (no fuso do site), o aviso com o título dela.
// (2026-10-29, revisão) O texto vai num atributo data-* (esc_attr) e o
// onclick só o lê: com esc_js() dentro do onclick, uma entidade como &#10;
// no título virava uma quebra de linha de verdade quando o navegador lia o
// atributo, e o JavaScript do confirm() quebrava (o botão enviava sem
// perguntar). O título vai sem entidades e sem caracteres de controle.
$ibdmar_nl_aviso_hoje = '';
if ( ibdmar_newsletter_saiu_hoje() ) {
	$ibdmar_nl_titulo_ultima = html_entity_decode( wp_strip_all_tags( get_the_title( (int) $ibdmar_nl_ultima['noticia'] ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$ibdmar_nl_titulo_ultima = trim( (string) preg_replace( '/[\x00-\x1F\x7F]+/u', ' ', $ibdmar_nl_titulo_ultima ) );
	/* translators: %s: título da notícia da última newsletter */
	$ibdmar_nl_aviso_hoje = sprintf( __( 'Já saiu uma newsletter hoje (%s). Enviar mesmo assim?', 'ibdmar' ), $ibdmar_nl_titulo_ultima ) . "\n\n";
}
/* translators: %d: número de inscritos confirmados */
$ibdmar_nl_confirmar = $ibdmar_nl_aviso_hoje . sprintf( _n( 'Enviar esta notícia por e-mail para %d inscrito confirmado?', 'Enviar esta notícia por e-mail para %d inscritos confirmados?', $ibdmar_nl_total, 'ibdmar' ), $ibdmar_nl_total );
/* translators: %d: número de inscritos confirmados */
$ibdmar_nl_confirmar_de_novo = $ibdmar_nl_aviso_hoje . sprintf( __( 'ATENÇÃO: enviar de novo para TODOS os %d inscritos confirmados? Quem já recebeu vai receber outra vez. Use só se o primeiro envio saiu com erro grave.', 'ibdmar' ), $ibdmar_nl_total );
$ibdmar_nl_falhas_ids        = array_values( array_unique( array_map( 'intval', (array) ( $ibdmar_nl_estado['falhas_ids'] ?? array() ) ) ) );
$ibdmar_nl_fila              = count( (array) ( $ibdmar_nl_estado['fila'] ?? array() ) );
/* translators: %d: número de inscrições cujo e-mail falhou */
$ibdmar_nl_confirmar_falhas = sprintf( __( 'Tentar de novo o e-mail para as %d inscrições que falharam? Só elas recebem.', 'ibdmar' ), count( $ibdmar_nl_falhas_ids ) );
/* translators: %d: inscrições que ainda faltavam */
$ibdmar_nl_confirmar_continuar = sprintf( __( 'Continuar o envio para as %d inscrições que faltavam? Quem já recebeu não recebe de novo.', 'ibdmar' ), $ibdmar_nl_fila );

// Aviso do último botão usado (ver ibdmar_newsletter_painel_voltar()).
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- só escolhe a mensagem.
$ibdmar_nl_status = isset( $_GET['ibdmar_nl'] ) ? sanitize_key( wp_unslash( $_GET['ibdmar_nl'] ) ) : '';
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$ibdmar_nl_idioma_teste = isset( $_GET['ibdmar_nl_idioma'] ) ? strtoupper( sanitize_key( wp_unslash( $_GET['ibdmar_nl_idioma'] ) ) ) : '';
$ibdmar_nl_email        = wp_get_current_user()->user_email;
$ibdmar_nl_avisos       = array(
	/* translators: 1: e-mail de quem está logado, 2: idioma (PT, EN...) */
	'teste-ok'      => array( 'success', sprintf( __( 'E-mail de teste enviado para %1$s (%2$s).', 'ibdmar' ), $ibdmar_nl_email, $ibdmar_nl_idioma_teste ) ),
	'teste-falhou'  => array( 'error', __( 'O e-mail de teste não saiu: o servidor de e-mail recusou ou não respondeu. Tente de novo em alguns minutos.', 'ibdmar' ) ),
	'iniciado'      => array( 'success', __( 'Envio iniciado. Os e-mails saem em lotes; acompanhe abaixo (recarregue a página para atualizar).', 'ibdmar' ) ),
	'reenviado'     => array( 'warning', __( 'Reenvio iniciado para todos os inscritos confirmados.', 'ibdmar' ) ),
	'ja-enviada'    => array( 'error', __( 'Esta notícia já foi enviada (ou está sendo enviada). Nada foi feito.', 'ibdmar' ) ),
	'sem-inscritos' => array( 'error', __( 'Não há inscritos confirmados. Nada foi enviado.', 'ibdmar' ) ),
	'ocupado'       => array( 'error', __( 'O envio desta notícia está sendo processado neste instante. Recarregue a página em alguns segundos.', 'ibdmar' ) ),
	'nao-publicada' => array( 'error', __( 'Só notícia publicada (e com a versão em português publicada) pode ser enviada.', 'ibdmar' ) ),
	'expirado'      => array( 'error', __( 'Sua sessão expirou e nada foi enviado. Tente de novo.', 'ibdmar' ) ),
	'protegida'     => array( 'error', __( 'Notícia fora do ar ou protegida por senha não é enviada (o resumo iria aberto no e-mail). Nada foi feito.', 'ibdmar' ) ),
	'retentando'    => array( 'warning', __( 'As inscrições que falharam voltaram para a fila; os e-mails saem no ritmo normal dos lotes.', 'ibdmar' ) ),
	'sem-falhas'    => array( 'error', __( 'Não há falhas para tentar de novo neste envio. Nada foi feito.', 'ibdmar' ) ),
	'continuado'    => array( 'success', __( 'Envio retomado de onde parou.', 'ibdmar' ) ),
	'nada-a-continuar' => array( 'error', __( 'Não há envio interrompido para continuar. Nada foi feito.', 'ibdmar' ) ),
);
$ibdmar_nl_por = array();
foreach ( $ibdmar_nl_idiomas as $ibdmar_nl_idioma => $ibdmar_nl_n ) {
	$ibdmar_nl_por[] = strtoupper( $ibdmar_nl_idioma ) . ' ' . (int) $ibdmar_nl_n;
}
?>
<section class="ibdmar-admin__section ibdmar-admin__newsletter" id="ibdmar-newsletter" aria-labelledby="ibdmar-newsletter-titulo">
	<h2 id="ibdmar-newsletter-titulo"><?php esc_html_e( 'Newsletter', 'ibdmar' ); ?></h2>

	<?php if ( isset( $ibdmar_nl_avisos[ $ibdmar_nl_status ] ) ) : ?>
		<div class="ibdmar-admin__notice ibdmar-admin__notice--<?php echo esc_attr( $ibdmar_nl_avisos[ $ibdmar_nl_status ][0] ); ?>" role="status"><?php echo esc_html( $ibdmar_nl_avisos[ $ibdmar_nl_status ][1] ); ?></div>
	<?php endif; ?>

	<dl class="ibdmar-admin__newsletter-dados">
		<div>
			<dt><?php esc_html_e( 'Inscritos confirmados', 'ibdmar' ); ?></dt>
			<dd><strong><?php echo (int) $ibdmar_nl_total; ?></strong><?php echo $ibdmar_nl_por ? ' <span class="ibdmar-admin__newsletter-idiomas">(' . esc_html( implode( ' · ', $ibdmar_nl_por ) ) . ')</span>' : ''; ?></dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'Esta notícia', 'ibdmar' ); ?></dt>
			<dd>
				<?php
				if ( 'andamento' === $ibdmar_nl_situacao ) {
					printf(
						/* translators: 1: e-mails enviados, 2: total, 3: falhas */
						esc_html__( 'Envio em andamento: %1$d de %2$d (falhas: %3$d).', 'ibdmar' ),
						(int) $ibdmar_nl_estado['enviados'],
						(int) $ibdmar_nl_estado['total'],
						(int) $ibdmar_nl_estado['falhas']
					);
					if ( (int) ( $ibdmar_nl_estado['pausa_ate'] ?? 0 ) > time() ) {
						echo ' ';
						/* translators: %s: hora em que a pausa acaba */
						printf( esc_html__( 'Em pausa até %s por falhas seguidas (servidor de e-mail fora do ar ou limite da caixa).', 'ibdmar' ), esc_html( wp_date( 'H:i', (int) $ibdmar_nl_estado['pausa_ate'] ) ) );
					} elseif ( $ibdmar_nl_proximo ) {
						echo ' ';
						/* translators: %s: hora prevista do próximo lote */
						printf( esc_html__( 'Próximo lote previsto para %s.', 'ibdmar' ), esc_html( wp_date( 'H:i', $ibdmar_nl_proximo ) ) );
					}
				} elseif ( 'cancelado' === $ibdmar_nl_situacao ) {
					printf(
						/* translators: 1: data e hora, 2: e-mails enviados, 3: falhas, 4: inscrições que faltavam */
						'protegida' === ( $ibdmar_nl_estado['motivo'] ?? '' ) ? esc_html__( 'Envio interrompido em %1$s, porque a notícia ganhou senha: chegou a %2$d inscritos (falhas: %3$d); faltavam %4$d.', 'ibdmar' ) : esc_html__( 'Envio interrompido em %1$s, porque a notícia deixou de estar publicada: chegou a %2$d inscritos (falhas: %3$d); faltavam %4$d.', 'ibdmar' ),
						esc_html( wp_date( $ibdmar_nl_formato, (int) $ibdmar_nl_estado['concluido_em'] ) ),
						(int) $ibdmar_nl_estado['enviados'],
						(int) $ibdmar_nl_estado['falhas'],
						(int) $ibdmar_nl_fila
					);
				} elseif ( 'concluido' === $ibdmar_nl_situacao ) {
					printf(
						/* translators: 1: data e hora, 2: e-mails enviados, 3: falhas */
						esc_html__( 'Enviada em %1$s para %2$d inscritos (falhas: %3$d).', 'ibdmar' ),
						esc_html( wp_date( $ibdmar_nl_formato, (int) $ibdmar_nl_estado['concluido_em'] ) ),
						(int) $ibdmar_nl_estado['enviados'],
						(int) $ibdmar_nl_estado['falhas']
					);
				} else {
					esc_html_e( 'Ainda não foi enviada aos inscritos.', 'ibdmar' );
				}
				if ( ! empty( $ibdmar_nl_estado['pulados'] ) ) {
					echo ' ';
					/* translators: %d: inscritos pulados */
					printf( esc_html__( '%d pulados (descadastrados ou fora da lista desde o início do envio).', 'ibdmar' ), (int) $ibdmar_nl_estado['pulados'] );
				}
				if ( (int) ( $ibdmar_nl_estado['rodada'] ?? 1 ) > 1 ) {
					echo ' ';
					/* translators: %d: número do envio (2 = enviada de novo uma vez) */
					printf( esc_html__( '(envio nº %d)', 'ibdmar' ), (int) $ibdmar_nl_estado['rodada'] );
				}
				if ( ! empty( $ibdmar_nl_estado['iniciado_em'] ) ) {
					$ibdmar_nl_quem = get_userdata( (int) $ibdmar_nl_estado['por'] );
					echo ' <span class="ibdmar-admin__newsletter-quem">';
					/* translators: 1: data e hora do início, 2: nome de quem enviou */
					printf( esc_html__( 'Iniciado em %1$s por %2$s.', 'ibdmar' ), esc_html( wp_date( $ibdmar_nl_formato, (int) $ibdmar_nl_estado['iniciado_em'] ) ), esc_html( $ibdmar_nl_quem ? $ibdmar_nl_quem->display_name : '—' ) );
					echo '</span>';
				}
				?>
			</dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'Última newsletter', 'ibdmar' ); ?></dt>
			<dd>
				<?php
				if ( $ibdmar_nl_ultima ) {
					printf(
						'%s, <a href="%s">%s</a>',
						esc_html( wp_date( $ibdmar_nl_formato, (int) $ibdmar_nl_ultima['em'] ) ),
						esc_url( home_url( '/administrativo/noticias/formulario/?post_id=' . (int) $ibdmar_nl_ultima['noticia'] ) ),
						esc_html( get_the_title( (int) $ibdmar_nl_ultima['noticia'] ) )
					);
				} else {
					esc_html_e( 'nenhuma enviada ainda.', 'ibdmar' );
				}
				?>
			</dd>
		</div>
	</dl>

	<?php if ( ! $ibdmar_nl_pronta ) : ?>
		<p class="ibdmar-admin__field-hint"><?php esc_html_e( 'A versão em português desta notícia não está publicada. Publique-a para poder enviar.', 'ibdmar' ); ?></p>
	<?php elseif ( $ibdmar_nl_protegida ) : ?>
		<p class="ibdmar-admin__field-hint"><?php esc_html_e( 'Esta notícia está protegida por senha e não pode ser enviada: o resumo e o começo do texto iriam abertos no e-mail. Tire a senha para enviar.', 'ibdmar' ); ?></p>
	<?php else : ?>
		<p class="ibdmar-admin__field-hint">
			<?php esc_html_e( 'Cada inscrito recebe a versão no idioma em que se inscreveu. O e-mail usa a versão salva da notícia: salve as alterações antes de enviar.', 'ibdmar' ); ?>
			<?php if ( $ibdmar_nl_sem_traducao ) : ?>
				<?php
				/* translators: %s: idiomas sem tradução publicada (EN, ES...) */
				printf( esc_html__( 'Sem tradução publicada em %s: quem lê nesse idioma recebe a versão em português.', 'ibdmar' ), esc_html( implode( ', ', $ibdmar_nl_sem_traducao ) ) );
				?>
			<?php endif; ?>
		</p>

		<div class="ibdmar-admin__newsletter-acoes">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ibdmar-admin__newsletter-teste">
				<input type="hidden" name="action" value="ibdmar_newsletter_teste">
				<input type="hidden" name="post_id" value="<?php echo esc_attr( $ibdmar_nl_post_id ); ?>">
				<?php wp_nonce_field( 'ibdmar_newsletter_teste_' . $ibdmar_nl_post_id, 'ibdmar_newsletter_nonce' ); ?>
				<label for="ibdmar-newsletter-idioma" class="screen-reader-text"><?php esc_html_e( 'Idioma do teste', 'ibdmar' ); ?></label>
				<select id="ibdmar-newsletter-idioma" name="idioma" class="ibdmar-admin__select">
					<?php foreach ( array_keys( $ibdmar_nl_idiomas ) as $ibdmar_nl_idioma ) : ?>
						<option value="<?php echo esc_attr( $ibdmar_nl_idioma ); ?>" <?php selected( $ibdmar_nl_idioma, ibdmar_newsletter_idioma_padrao() ); ?>><?php echo esc_html( strtoupper( $ibdmar_nl_idioma ) ); ?></option>
					<?php endforeach; ?>
				</select>
				<button type="submit" class="ibdmar-admin__btn ibdmar-admin__btn--ghost"><?php esc_html_e( 'Enviar teste para mim', 'ibdmar' ); ?></button>
			</form>

			<?php if ( '' === $ibdmar_nl_situacao ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="ibdmar_newsletter_enviar">
					<input type="hidden" name="post_id" value="<?php echo esc_attr( $ibdmar_nl_post_id ); ?>">
					<?php wp_nonce_field( 'ibdmar_newsletter_enviar_' . $ibdmar_nl_post_id, 'ibdmar_newsletter_nonce' ); ?>
					<button type="submit" class="ibdmar-admin__btn ibdmar-admin__btn--primary" <?php disabled( 0, $ibdmar_nl_total ); ?> data-ibdmar-confirmar="<?php echo esc_attr( $ibdmar_nl_confirmar ); ?>" onclick="return confirm(this.dataset.ibdmarConfirmar);"><?php echo $ibdmar_nl_total ? esc_html__( 'Enviar aos inscritos', 'ibdmar' ) : esc_html__( 'Nenhum inscrito confirmado', 'ibdmar' ); ?></button>
				</form>
			<?php elseif ( 'cancelado' === $ibdmar_nl_situacao && $ibdmar_nl_fila ) : ?>
				<?php // (2026-10-29, revisão) Retoma, com a fila que ficou, o envio que parou porque a notícia saiu do ar. ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="ibdmar_newsletter_continuar">
					<input type="hidden" name="post_id" value="<?php echo esc_attr( $ibdmar_nl_post_id ); ?>">
					<?php wp_nonce_field( 'ibdmar_newsletter_continuar_' . $ibdmar_nl_post_id, 'ibdmar_newsletter_nonce' ); ?>
					<button type="submit" class="ibdmar-admin__btn ibdmar-admin__btn--primary" data-ibdmar-confirmar="<?php echo esc_attr( $ibdmar_nl_confirmar_continuar ); ?>" onclick="return confirm(this.dataset.ibdmarConfirmar);">
						<?php
						/* translators: %d: inscrições que faltavam */
						printf( esc_html__( 'Continuar envio (faltam %d)', 'ibdmar' ), (int) $ibdmar_nl_fila );
						?>
					</button>
				</form>
			<?php else : ?>
				<button type="button" class="ibdmar-admin__btn ibdmar-admin__btn--primary" disabled><?php echo 'andamento' === $ibdmar_nl_situacao ? esc_html__( 'Envio em andamento', 'ibdmar' ) : esc_html__( 'Já enviada aos inscritos', 'ibdmar' ); ?></button>
			<?php endif; ?>
		</div>
		<p class="ibdmar-admin__field-hint">
			<?php
			/* translators: %s: e-mail de quem está logado */
			printf( esc_html__( 'O teste vai para %s, com "[TESTE]" no assunto; o link de descadastro dele não vale (não há inscrição por trás).', 'ibdmar' ), esc_html( $ibdmar_nl_email ) );
			?>
		</p>

		<?php if ( 'concluido' === $ibdmar_nl_situacao && $ibdmar_nl_falhas_ids ) : ?>
			<?php // (2026-10-29, revisão) Só quem teve o e-mail recusado; vai para o error_log. ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ibdmar-admin__newsletter-de-novo">
				<input type="hidden" name="action" value="ibdmar_newsletter_falhas">
				<input type="hidden" name="post_id" value="<?php echo esc_attr( $ibdmar_nl_post_id ); ?>">
				<?php wp_nonce_field( 'ibdmar_newsletter_falhas_' . $ibdmar_nl_post_id, 'ibdmar_newsletter_nonce' ); ?>
				<button type="submit" class="ibdmar-admin__newsletter-link ibdmar-admin__newsletter-link--falhas" data-ibdmar-confirmar="<?php echo esc_attr( $ibdmar_nl_confirmar_falhas ); ?>" onclick="return confirm(this.dataset.ibdmarConfirmar);">
					<?php
					/* translators: %d: número de inscrições cujo e-mail falhou */
					printf( esc_html( _n( 'Tentar de novo a %d falha', 'Tentar de novo as %d falhas', count( $ibdmar_nl_falhas_ids ), 'ibdmar' ) ), (int) count( $ibdmar_nl_falhas_ids ) );
					?>
				</button>
			</form>
		<?php endif; ?>

		<?php if ( 'concluido' === $ibdmar_nl_situacao || 'cancelado' === $ibdmar_nl_situacao ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ibdmar-admin__newsletter-de-novo">
				<input type="hidden" name="action" value="ibdmar_newsletter_reenviar">
				<input type="hidden" name="post_id" value="<?php echo esc_attr( $ibdmar_nl_post_id ); ?>">
				<?php wp_nonce_field( 'ibdmar_newsletter_reenviar_' . $ibdmar_nl_post_id, 'ibdmar_newsletter_nonce' ); ?>
				<button type="submit" class="ibdmar-admin__newsletter-link" <?php disabled( 0, $ibdmar_nl_total ); ?> data-ibdmar-confirmar="<?php echo esc_attr( $ibdmar_nl_confirmar_de_novo ); ?>" onclick="return confirm(this.dataset.ibdmarConfirmar);"><?php esc_html_e( 'Enviar de novo', 'ibdmar' ); ?></button>
			</form>
		<?php endif; ?>
	<?php endif; ?>
</section>
