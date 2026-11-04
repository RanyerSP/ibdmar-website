<?php
/**
 * Template Name: Administrativo — Newsletter
 *
 * Tela de consulta da newsletter IBDMAR à Proa (2026-11-03): os números da
 * lista, as inscrições (nome, e-mail, idioma e situação) e os envios de
 * notícia aos inscritos. Até aqui o item Newsletter do menu abria a lista do
 * wp-admin, que a equipe estranhava; ela continua valendo, com um link no
 * fim desta tela, para o que esta não faz.
 *
 * Só leitura, de propósito:
 *   - inscrição, confirmação e descadastro são da própria pessoa (rodapé do
 *     site e links dos e-mails, seção "ASSINATURA DE NEWSLETTER" do
 *     mu-plugin), que é o que vale como prova do consentimento;
 *   - o envio fica na caixa Newsletter da tela da notícia publicada
 *     (template-parts/admin/newsletter-envio.php, inc/newsletter-envio.php).
 *
 * A situação de cada inscrição vem de ibdmar_newsletter_situacao() (mu-plugin),
 * a mesma da coluna "Confirmação" do wp-admin; os números de confirmados, de
 * ibdmar_newsletter_inscritos_ids() (um por endereço, como no envio).
 *
 * A página /administrativo/newsletter/ é criada pela migração
 * 'painel-newsletter' do pós-deploy (inc/pos-deploy.php).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! ibdmar_pode_usar_painel() ) {
	wp_safe_redirect( home_url( '/administrativo/' ) );
	exit;
}

$ibdmar_current_user = wp_get_current_user();
$ibdmar_formato      = 'd/m/Y H:i';

// Filtros. 'busca', não 's' (ver page-admin-mensagens.php).
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- só filtram a lista.
$ibdmar_busca    = isset( $_GET['busca'] ) ? sanitize_text_field( wp_unslash( $_GET['busca'] ) ) : '';
$ibdmar_situacao = isset( $_GET['situacao'] ) ? sanitize_key( wp_unslash( $_GET['situacao'] ) ) : '';
// phpcs:enable WordPress.Security.NonceVerification.Recommended
$ibdmar_filtros = array(
	''               => __( 'Todas', 'ibdmar' ),
	'confirmadas'    => __( 'Recebem a newsletter', 'ibdmar' ),
	'pendentes'      => __( 'Aguardando confirmação', 'ibdmar' ),
	'descadastradas' => __( 'Descadastradas', 'ibdmar' ),
);
if ( ! isset( $ibdmar_filtros[ $ibdmar_situacao ] ) ) {
	$ibdmar_situacao = '';
}

/*
 * Todas as inscrições fora da lixeira ('any' deixa a lixeira de fora), da
 * mais nova para a mais antiga. A lista tem centenas de nomes, não milhares:
 * busca e filtro rodam aqui no PHP, sobre a mesma situação que a coluna do
 * wp-admin mostra.
 */
$ibdmar_inscricoes = get_posts(
	array(
		'post_type'      => 'assinante_newsletter',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'orderby'        => 'date',
		'order'          => 'DESC',
		'no_found_rows'  => true,
		'lang'           => '',
	)
);
update_meta_cache( 'post', wp_list_pluck( $ibdmar_inscricoes, 'ID' ) );

// Rótulo e cor (classes de .ibdmar-admin__pill) de cada situação.
$ibdmar_rotulos = array(
	'confirmada'    => array( 'ativa', __( 'Confirmada', 'ibdmar' ) ),
	'sem-registro'  => array( 'em-analise', __( 'Sem registro', 'ibdmar' ) ),
	'pendente'      => array( 'pendente', __( 'Aguardando confirmação', 'ibdmar' ) ),
	'descadastrada' => array( 'inativa', __( 'Descadastrada', 'ibdmar' ) ),
	'rascunho'      => array( 'draft', __( 'Rascunho', 'ibdmar' ) ),
);

$ibdmar_linhas     = array();
$ibdmar_pendentes  = 0;
$ibdmar_descad     = 0;
$ibdmar_tem_antiga = false;
foreach ( $ibdmar_inscricoes as $ibdmar_i ) {
	$ibdmar_sit = ibdmar_newsletter_situacao( $ibdmar_i->ID );
	$ibdmar_rec = in_array( $ibdmar_sit['chave'], array( 'confirmada', 'sem-registro' ), true );
	$ibdmar_pen = 'pendente' === $ibdmar_sit['chave'] || $ibdmar_sit['pedido'];
	$ibdmar_des = 'descadastrada' === $ibdmar_sit['chave'];

	$ibdmar_pendentes += $ibdmar_pen ? 1 : 0;
	$ibdmar_descad    += $ibdmar_des ? 1 : 0;

	if ( ( 'confirmadas' === $ibdmar_situacao && ! $ibdmar_rec )
		|| ( 'pendentes' === $ibdmar_situacao && ! $ibdmar_pen )
		|| ( 'descadastradas' === $ibdmar_situacao && ! $ibdmar_des ) ) {
		continue;
	}

	$ibdmar_email = ibdmar_newsletter_email( $ibdmar_i );
	$ibdmar_nome  = trim( (string) get_post_meta( $ibdmar_i->ID, 'nome', true ) );
	if ( '' !== $ibdmar_busca ) {
		$ibdmar_onde = $ibdmar_email . ' ' . $ibdmar_nome;
		$ibdmar_achou = function_exists( 'mb_stripos' ) ? mb_stripos( $ibdmar_onde, $ibdmar_busca ) : stripos( $ibdmar_onde, $ibdmar_busca );
		if ( false === $ibdmar_achou ) {
			continue;
		}
	}

	// Quem pediu e ainda não confirmou: o idioma do pedido. Os outros: o
	// idioma em que recebem (desconhecido, nas inscrições antigas: o padrão).
	$ibdmar_idioma = $ibdmar_pen ? ibdmar_newsletter_idioma_pedido( $ibdmar_i->ID ) : '';
	if ( ! in_array( $ibdmar_idioma, ibdmar_newsletter_idiomas(), true ) ) {
		$ibdmar_idioma = ibdmar_newsletter_idioma_inscrito( $ibdmar_i->ID );
	}

	$ibdmar_tem_antiga = $ibdmar_tem_antiga || 'sem-registro' === $ibdmar_sit['chave'];
	$ibdmar_linhas[]   = array(
		'nome'     => $ibdmar_nome,
		'email'    => $ibdmar_email,
		'idioma'   => strtoupper( $ibdmar_idioma ),
		'situacao' => $ibdmar_sit,
		'desde'    => $ibdmar_i->post_date,
	);
}

// Confirmados como no envio: um por endereço, por idioma.
$ibdmar_confirmados = ibdmar_newsletter_inscritos_ids();
$ibdmar_por_idioma  = array();
foreach ( ibdmar_newsletter_inscritos_por_idioma( $ibdmar_confirmados ) as $ibdmar_lang => $ibdmar_n ) {
	$ibdmar_por_idioma[] = strtoupper( $ibdmar_lang ) . ' ' . (int) $ibdmar_n;
}
$ibdmar_ultima = ibdmar_newsletter_ultima();

/*
 * Envios: um por rodada ("Enviar de novo" abre outra rodada da mesma
 * notícia, e a anterior fica resumida em 'historico'), do mais recente para
 * o mais antigo.
 */
$ibdmar_rodadas = array();
foreach ( ibdmar_newsletter_envios() as $ibdmar_noticia => $ibdmar_estado ) {
	$ibdmar_anteriores = array_values( (array) ( $ibdmar_estado['historico'] ?? array() ) );
	foreach ( $ibdmar_anteriores as $ibdmar_n => $ibdmar_anterior ) {
		$ibdmar_rodadas[] = array_merge( (array) $ibdmar_anterior, array( 'noticia' => $ibdmar_noticia, 'rodada' => $ibdmar_n + 1, 'faltam' => 0, 'motivo' => '' ) );
	}
	$ibdmar_rodadas[] = array_merge(
		$ibdmar_estado,
		array(
			'noticia' => $ibdmar_noticia,
			'rodada'  => count( $ibdmar_anteriores ) + 1,
			'faltam'  => count( (array) ( $ibdmar_estado['fila'] ?? array() ) ),
		)
	);
}
usort(
	$ibdmar_rodadas,
	function ( $a, $b ) {
		return (int) ( $b['iniciado_em'] ?? 0 ) - (int) ( $a['iniciado_em'] ?? 0 );
	}
);
$ibdmar_estados = array(
	'andamento' => array( 'pendente', __( 'Em andamento', 'ibdmar' ) ),
	'concluido' => array( 'ativa', __( 'Concluído', 'ibdmar' ) ),
	'cancelado' => array( 'inativa', __( 'Interrompido', 'ibdmar' ) ),
);

get_header( 'blank' );
?>
<div class="ibdmar-admin">
	<?php get_template_part( 'template-parts/admin/sidebar', null, array( 'active' => 'newsletter' ) ); ?>

	<main class="ibdmar-admin__main">
		<header class="ibdmar-admin__topbar">
			<h1><?php esc_html_e( 'Newsletter', 'ibdmar' ); ?></h1>
			<p class="ibdmar-admin__user"><?php echo esc_html( $ibdmar_current_user->display_name ); ?></p>
		</header>

		<div class="ibdmar-admin__cards">
			<div class="ibdmar-admin__card">
				<p class="ibdmar-admin__card-label"><?php esc_html_e( 'Inscritos confirmados', 'ibdmar' ); ?></p>
				<p class="ibdmar-admin__card-numero"><?php echo (int) count( $ibdmar_confirmados ); ?></p>
				<p class="ibdmar-admin__card-desc"><?php echo esc_html( implode( ' · ', $ibdmar_por_idioma ) ); ?></p>
			</div>
			<div class="ibdmar-admin__card">
				<p class="ibdmar-admin__card-label"><?php esc_html_e( 'Aguardando confirmação', 'ibdmar' ); ?></p>
				<p class="ibdmar-admin__card-numero"><?php echo (int) $ibdmar_pendentes; ?></p>
				<p class="ibdmar-admin__card-desc"><?php esc_html_e( 'Pediram pelo site e ainda não clicaram no link do e-mail. Não recebem.', 'ibdmar' ); ?></p>
			</div>
			<div class="ibdmar-admin__card">
				<p class="ibdmar-admin__card-label"><?php esc_html_e( 'Descadastrados', 'ibdmar' ); ?></p>
				<p class="ibdmar-admin__card-numero"><?php echo (int) $ibdmar_descad; ?></p>
				<p class="ibdmar-admin__card-desc"><?php esc_html_e( 'Cancelaram pelo link do e-mail. Não recebem.', 'ibdmar' ); ?></p>
			</div>
			<div class="ibdmar-admin__card">
				<p class="ibdmar-admin__card-label"><?php esc_html_e( 'Última newsletter', 'ibdmar' ); ?></p>
				<?php if ( $ibdmar_ultima ) : ?>
					<p class="ibdmar-admin__card-numero"><?php echo esc_html( wp_date( 'd/m/Y', (int) $ibdmar_ultima['em'] ) ); ?></p>
					<p class="ibdmar-admin__card-desc"><a href="<?php echo esc_url( home_url( '/administrativo/noticias/formulario/?post_id=' . (int) $ibdmar_ultima['noticia'] ) . '#ibdmar-newsletter' ); ?>"><?php echo esc_html( get_the_title( (int) $ibdmar_ultima['noticia'] ) ); ?></a></p>
				<?php else : ?>
					<p class="ibdmar-admin__card-numero">—</p>
					<p class="ibdmar-admin__card-desc"><?php esc_html_e( 'Nenhuma enviada ainda.', 'ibdmar' ); ?></p>
				<?php endif; ?>
			</div>
		</div>

		<section class="ibdmar-admin__section" aria-labelledby="ibdmar-nl-inscricoes">
			<h2 id="ibdmar-nl-inscricoes"><?php esc_html_e( 'Inscrições', 'ibdmar' ); ?></h2>

			<form class="ibdmar-admin__toolbar" method="get" action="<?php echo esc_url( home_url( '/administrativo/newsletter/' ) ); ?>">
				<input type="search" name="busca" class="ibdmar-admin__search" placeholder="<?php esc_attr_e( 'Buscar por nome ou e-mail…', 'ibdmar' ); ?>" aria-label="<?php esc_attr_e( 'Buscar por nome ou e-mail', 'ibdmar' ); ?>" value="<?php echo esc_attr( $ibdmar_busca ); ?>">
				<select name="situacao" class="ibdmar-admin__select" aria-label="<?php esc_attr_e( 'Situação', 'ibdmar' ); ?>" onchange="this.form.submit()">
					<?php foreach ( $ibdmar_filtros as $ibdmar_valor => $ibdmar_rotulo ) : ?>
						<option value="<?php echo esc_attr( $ibdmar_valor ); ?>" <?php selected( $ibdmar_situacao, $ibdmar_valor ); ?>><?php echo esc_html( $ibdmar_rotulo ); ?></option>
					<?php endforeach; ?>
				</select>
				<button type="submit" class="ibdmar-admin__btn ibdmar-admin__btn--ghost"><?php esc_html_e( 'Filtrar', 'ibdmar' ); ?></button>
			</form>

			<?php if ( $ibdmar_linhas ) : ?>
				<div class="ibdmar-admin__table-wrap">
					<table class="ibdmar-admin__table" role="table">
						<thead role="rowgroup">
							<tr role="row">
								<th role="columnheader"><?php esc_html_e( 'Nome', 'ibdmar' ); ?></th>
								<th role="columnheader"><?php esc_html_e( 'E-mail', 'ibdmar' ); ?></th>
								<th role="columnheader"><?php esc_html_e( 'Idioma', 'ibdmar' ); ?></th>
								<th role="columnheader"><?php esc_html_e( 'Situação', 'ibdmar' ); ?></th>
								<th role="columnheader"><?php esc_html_e( 'Desde', 'ibdmar' ); ?></th>
							</tr>
						</thead>
						<tbody role="rowgroup">
							<?php foreach ( $ibdmar_linhas as $ibdmar_l ) : ?>
								<?php
								$ibdmar_sit    = $ibdmar_l['situacao'];
								$ibdmar_rotulo = $ibdmar_rotulos[ $ibdmar_sit['chave'] ] ?? array( 'draft', $ibdmar_sit['chave'] );
								// Detalhe: a hora do que aconteceu, e o pedido novo de quem se
								// descadastrou e pediu de novo.
								$ibdmar_detalhe = array();
								if ( 'sem-registro' === $ibdmar_sit['chave'] ) {
									$ibdmar_detalhe[] = __( 'inscrição antiga; recebe a newsletter', 'ibdmar' );
								} elseif ( 'pendente' === $ibdmar_sit['chave'] && $ibdmar_sit['em'] ) {
									/* translators: %s: data e hora do e-mail de confirmação */
									$ibdmar_detalhe[] = sprintf( __( 'link enviado em %s', 'ibdmar' ), wp_date( $ibdmar_formato, (int) $ibdmar_sit['em'] ) );
								} elseif ( $ibdmar_sit['em'] ) {
									/* translators: %s: data e hora da confirmação ou do descadastro */
									$ibdmar_detalhe[] = sprintf( __( 'em %s', 'ibdmar' ), wp_date( $ibdmar_formato, (int) $ibdmar_sit['em'] ) );
								}
								if ( $ibdmar_sit['pedido'] ) {
									/* translators: %s: data e hora do e-mail de confirmação do pedido novo */
									$ibdmar_detalhe[] = sprintf( __( 'pediu de novo; aguardando confirmação (link enviado em %s)', 'ibdmar' ), wp_date( $ibdmar_formato, (int) $ibdmar_sit['pedido_em'] ) );
								}
								?>
								<tr role="row">
									<td data-label="<?php esc_attr_e( 'Nome', 'ibdmar' ); ?>" class="ibdmar-admin__cell-nome"><?php echo esc_html( '' !== $ibdmar_l['nome'] ? $ibdmar_l['nome'] : '—' ); ?></td>
									<td data-label="<?php esc_attr_e( 'E-mail', 'ibdmar' ); ?>" class="ibdmar-admin__cell-email"><?php echo esc_html( $ibdmar_l['email'] ); ?></td>
									<td data-label="<?php esc_attr_e( 'Idioma', 'ibdmar' ); ?>"><span class="ibdmar-admin__lang"><?php echo esc_html( $ibdmar_l['idioma'] ); ?></span></td>
									<td data-label="<?php esc_attr_e( 'Situação', 'ibdmar' ); ?>">
										<span class="ibdmar-admin__pill ibdmar-admin__pill--<?php echo esc_attr( $ibdmar_rotulo[0] ); ?>"><?php echo esc_html( $ibdmar_rotulo[1] ); ?></span>
										<?php if ( $ibdmar_detalhe ) : ?>
											<span class="ibdmar-admin__situacao-detalhe"><?php echo esc_html( implode( ' · ', $ibdmar_detalhe ) ); ?></span>
										<?php endif; ?>
									</td>
									<td data-label="<?php esc_attr_e( 'Desde', 'ibdmar' ); ?>"><?php echo esc_html( mysql2date( 'd/m/Y', $ibdmar_l['desde'] ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<?php if ( $ibdmar_tem_antiga ) : ?>
					<p class="ibdmar-admin__field-hint"><?php esc_html_e( '"Sem registro": inscrição feita antes de 21/10/2026, quando o site ainda não pedia a confirmação por e-mail. Recebe a newsletter como as confirmadas, mas não tem a prova do consentimento.', 'ibdmar' ); ?></p>
				<?php endif; ?>
			<?php else : ?>
				<p class="ibdmar-admin__empty"><?php echo esc_html( '' !== $ibdmar_busca || '' !== $ibdmar_situacao ? __( 'Nenhuma inscrição com esse filtro.', 'ibdmar' ) : __( 'Ninguém se inscreveu ainda.', 'ibdmar' ) ); ?></p>
			<?php endif; ?>
		</section>

		<section class="ibdmar-admin__section" aria-labelledby="ibdmar-nl-envios">
			<h2 id="ibdmar-nl-envios"><?php esc_html_e( 'Envios', 'ibdmar' ); ?></h2>
			<p class="ibdmar-admin__field-hint"><?php esc_html_e( 'Para mandar uma notícia aos inscritos, abra a notícia publicada em Notícias: a caixa Newsletter fica no fim da tela.', 'ibdmar' ); ?></p>

			<?php if ( $ibdmar_rodadas ) : ?>
				<div class="ibdmar-admin__table-wrap">
					<table class="ibdmar-admin__table" role="table">
						<thead role="rowgroup">
							<tr role="row">
								<th role="columnheader"><?php esc_html_e( 'Notícia', 'ibdmar' ); ?></th>
								<th role="columnheader"><?php esc_html_e( 'Início', 'ibdmar' ); ?></th>
								<th role="columnheader"><?php esc_html_e( 'Enviado por', 'ibdmar' ); ?></th>
								<th role="columnheader"><?php esc_html_e( 'Situação', 'ibdmar' ); ?></th>
								<th role="columnheader"><?php esc_html_e( 'Resultado', 'ibdmar' ); ?></th>
							</tr>
						</thead>
						<tbody role="rowgroup">
							<?php foreach ( $ibdmar_rodadas as $ibdmar_r ) : ?>
								<?php
								$ibdmar_quem   = get_userdata( (int) ( $ibdmar_r['por'] ?? 0 ) );
								$ibdmar_est    = $ibdmar_estados[ $ibdmar_r['estado'] ?? '' ] ?? array( 'draft', (string) ( $ibdmar_r['estado'] ?? '—' ) );
								$ibdmar_result = array(
									/* translators: 1: e-mails enviados, 2: total da lista do envio */
									sprintf( __( '%1$d de %2$d enviados', 'ibdmar' ), (int) ( $ibdmar_r['enviados'] ?? 0 ), (int) ( $ibdmar_r['total'] ?? 0 ) ),
									/* translators: %d: e-mails que falharam */
									sprintf( _n( '%d falha', '%d falhas', (int) ( $ibdmar_r['falhas'] ?? 0 ), 'ibdmar' ), (int) ( $ibdmar_r['falhas'] ?? 0 ) ),
								);
								if ( ! empty( $ibdmar_r['pulados'] ) ) {
									/* translators: %d: inscritos pulados (descadastrados durante o envio) */
									$ibdmar_result[] = sprintf( _n( '%d pulado', '%d pulados', (int) $ibdmar_r['pulados'], 'ibdmar' ), (int) $ibdmar_r['pulados'] );
								}
								if ( ! empty( $ibdmar_r['faltam'] ) ) {
									/* translators: %d: inscritos que ainda faltam receber */
									$ibdmar_result[] = sprintf( __( 'faltam %d', 'ibdmar' ), (int) $ibdmar_r['faltam'] );
								}
								?>
								<tr role="row">
									<td data-label="<?php esc_attr_e( 'Notícia', 'ibdmar' ); ?>" class="ibdmar-admin__cell-nome">
										<a href="<?php echo esc_url( home_url( '/administrativo/noticias/formulario/?post_id=' . (int) $ibdmar_r['noticia'] ) . '#ibdmar-newsletter' ); ?>"><?php echo esc_html( get_the_title( (int) $ibdmar_r['noticia'] ) ); ?></a>
										<?php if ( (int) $ibdmar_r['rodada'] > 1 ) : ?>
											<span class="ibdmar-admin__situacao-detalhe">
												<?php
												/* translators: %d: número do envio da mesma notícia (2 = enviada de novo) */
												echo esc_html( sprintf( __( 'envio nº %d', 'ibdmar' ), (int) $ibdmar_r['rodada'] ) );
												?>
											</span>
										<?php endif; ?>
									</td>
									<td data-label="<?php esc_attr_e( 'Início', 'ibdmar' ); ?>"><?php echo esc_html( empty( $ibdmar_r['iniciado_em'] ) ? '—' : wp_date( $ibdmar_formato, (int) $ibdmar_r['iniciado_em'] ) ); ?></td>
									<td data-label="<?php esc_attr_e( 'Enviado por', 'ibdmar' ); ?>"><?php echo esc_html( $ibdmar_quem ? $ibdmar_quem->display_name : '—' ); ?></td>
									<td data-label="<?php esc_attr_e( 'Situação', 'ibdmar' ); ?>">
										<span class="ibdmar-admin__pill ibdmar-admin__pill--<?php echo esc_attr( $ibdmar_est[0] ); ?>"><?php echo esc_html( $ibdmar_est[1] ); ?></span>
										<?php if ( 'cancelado' === ( $ibdmar_r['estado'] ?? '' ) && ! empty( $ibdmar_r['motivo'] ) ) : ?>
											<span class="ibdmar-admin__situacao-detalhe"><?php echo esc_html( 'protegida' === $ibdmar_r['motivo'] ? __( 'a notícia ganhou senha', 'ibdmar' ) : __( 'a notícia saiu do ar', 'ibdmar' ) ); ?></span>
										<?php elseif ( ! empty( $ibdmar_r['concluido_em'] ) ) : ?>
											<span class="ibdmar-admin__situacao-detalhe">
												<?php
												/* translators: %s: data e hora do fim do envio */
												echo esc_html( sprintf( __( 'fim em %s', 'ibdmar' ), wp_date( $ibdmar_formato, (int) $ibdmar_r['concluido_em'] ) ) );
												?>
											</span>
										<?php endif; ?>
									</td>
									<td data-label="<?php esc_attr_e( 'Resultado', 'ibdmar' ); ?>"><?php echo esc_html( implode( ' · ', $ibdmar_result ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php else : ?>
				<p class="ibdmar-admin__empty"><?php esc_html_e( 'Nenhuma notícia foi enviada aos inscritos ainda.', 'ibdmar' ); ?></p>
			<?php endif; ?>
		</section>

		<p class="ibdmar-admin__field-hint">
			<?php esc_html_e( 'Esta tela é só de consulta. Para corrigir ou apagar uma inscrição (por exemplo, a pedido do titular, pela LGPD), use a lista no WordPress:', 'ibdmar' ); ?>
			<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=assinante_newsletter' ) ); ?>"><?php esc_html_e( 'abrir a lista de inscrições no wp-admin', 'ibdmar' ); ?></a>.
		</p>
	</main>
</div>
<?php
get_footer( 'blank' );
