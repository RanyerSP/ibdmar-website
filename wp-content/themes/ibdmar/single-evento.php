<?php
/**
 * Galeria do Evento — Figma node 129:2 "[IDM-41] Galeria do Evento":
 * fotos, documentos e colaborações temporárias de um congresso específico.
 *
 * Reconferido no Figma em 2026-08-23 (Ranyer apontou divergência visual) —
 * a "Content" desse node só tem 3 seções (Galeria de fotos, Documentos do
 * evento, Colaborações Temporárias), sem banda de local/data/inscrição e
 * sem seção de texto corrido; o breadcrumb tem 4 níveis (Início › Eventos ›
 * Congressos › Galeria, o último fixo, não o nome do evento) e o H1 combina
 * título + local + ano numa string só ("Título — Local (Ano)"). Os campos
 * local/data_inicio/data_fim/link_inscricao/texto completo continuam
 * reais no formulário administrativo (não foram removidos, só pararam de
 * ser exibidos aqui — nenhum dado foi perdido).
 *
 * (2026-11-01, pedido do Ranyer: "a tela de congresso não está apresentando
 * o conteúdo") Essa decisão de 2026-08-23 foi revista. As três seções do
 * Figma são todas condicionais, então um congresso sem fotos, sem documentos
 * e sem colaborações — o caso do XXXII CONPEDI em homolog — saía como uma
 * página vazia: o hero e, logo abaixo, o rodapé. Pior: tudo o que a equipe
 * digita no formulário (local, datas, link de inscrição e o texto completo)
 * estava gravado e não aparecia em lugar nenhum do site.
 *
 * Agora a página mostra, nesta ordem: a faixa com local/período/inscrição,
 * o texto completo do evento (post_content), e então as três seções do
 * Figma. Se não houver absolutamente nada, uma frase explica isso em vez da
 * página em branco. Local e ano continuam também no H1, como o Figma pede —
 * a faixa traz o período completo (início e fim), que o H1 não comporta.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Documentos ou colaborações de um evento, um por item: a versão no idioma
 * atual quando existe, senão a original.
 *
 * Nas versões traduzidas do evento (EN/ES/FR, criadas pela tradução
 * automática do mu-plugin) tudo continua preso ao evento ORIGINAL em
 * português: o painel só edita o original, o campo 'evento' dos itens guarda
 * o ID dele (inclusive nas traduções dos itens, que copiam o campo) e os
 * itens criados pelo painel ficam só em português. Até 2026-09-29 a busca
 * era pelo ID da página atual, no idioma atual — e a página traduzida saía
 * sem documentos e sem colaborações.
 *
 * @param string $post_type  'evento_documento' ou 'evento_colaboracao'.
 * @param int[]  $evento_ids Evento atual e o original.
 * @return WP_Post[]
 */
function ibdmar_evento_itens( $post_type, $evento_ids ) {
	$itens = get_posts(
		array(
			'post_type'      => $post_type,
			'posts_per_page' => -1,
			'lang'           => '', // todos os idiomas; a escolha é feita abaixo.
			'meta_query'     => array(
				array(
					'key'     => 'evento',
					'value'   => $evento_ids,
					'compare' => 'IN',
				),
			),
		)
	);

	if ( ! function_exists( 'pll_get_post' ) ) {
		return $itens;
	}

	$escolhidos = array();
	foreach ( $itens as $item ) {
		$id = pll_get_post( $item->ID ) ?: $item->ID;
		if ( ! isset( $escolhidos[ $id ] ) ) {
			$escolhidos[ $id ] = ( $id === $item->ID ) ? $item : get_post( $id );
		}
	}
	return array_values( array_filter( $escolhidos ) );
}

/**
 * Período do evento por extenso, a partir de 'data_inicio'/'data_fim' (ACF
 * date_picker, formato 'Ymd' — ver o grupo 'group_evento' no mu-plugin).
 *
 * Um dia só: "12 de novembro de 2025". Vários dias: "12 a 14 de novembro de
 * 2025" quando é o mesmo mês, "28 de outubro a 2 de novembro de 2025"
 * quando muda de mês. Data vazia ou fora do formato é ignorada em silêncio
 * (campo que a equipe ainda não preencheu não é erro). wp_date() usa o fuso
 * e o idioma do site, então os meses saem traduzidos.
 *
 * @param string $inicio Data de início ('Ymd').
 * @param string $fim    Data de término ('Ymd'), ou ''.
 * @return string Texto pronto, ou '' quando não há data utilizável.
 */
function ibdmar_evento_periodo( $inicio, $fim ) {
	$ibdmar_ts = function ( $ymd ) {
		$ymd = (string) $ymd;
		if ( ! preg_match( '/^\d{8}$/', $ymd ) ) {
			return 0;
		}
		// 12:00 UTC, não 00:00: o site roda em São Paulo (UTC-3), e à
		// meia-noite UTC wp_date() mostraria o dia anterior.
		return (int) strtotime( substr( $ymd, 0, 4 ) . '-' . substr( $ymd, 4, 2 ) . '-' . substr( $ymd, 6, 2 ) . ' 12:00:00 UTC' );
	};

	$ibdmar_ini = $ibdmar_ts( $inicio );
	$ibdmar_fim = $ibdmar_ts( $fim );

	// Os formatos são traduzíveis (letras do date() do PHP, com '\' antes de
	// cada letra literal): em inglês o .po troca por 'F j, Y' / 'F j', e o
	// "de" português some junto. Não usar get_option('date_format'): ele é um
	// só para o site inteiro e costuma ser numérico (d/m/Y).
	/* translators: formato de data por extenso de um evento, nas letras de date() do PHP. Ex. em pt: 12 de novembro de 2025. */
	$ibdmar_f_completa = _x( 'j \d\e F \d\e Y', 'formato de data de evento', 'ibdmar' );
	/* translators: só o dia, para o início de um período dentro do mesmo mês ("12 a 14 de novembro de 2025"). */
	$ibdmar_f_dia      = _x( 'j', 'formato de data de evento (só o dia)', 'ibdmar' );
	/* translators: dia e mês, para o início de um período que atravessa meses ("28 de outubro a 2 de novembro de 2025"). */
	$ibdmar_f_dia_mes  = _x( 'j \d\e F', 'formato de data de evento (dia e mês)', 'ibdmar' );

	if ( ! $ibdmar_ini ) {
		return $ibdmar_fim ? wp_date( $ibdmar_f_completa, $ibdmar_fim ) : '';
	}
	if ( ! $ibdmar_fim || $ibdmar_fim <= $ibdmar_ini ) {
		return wp_date( $ibdmar_f_completa, $ibdmar_ini );
	}

	$ibdmar_mesmo_mes = wp_date( 'Y-m', $ibdmar_ini ) === wp_date( 'Y-m', $ibdmar_fim );

	return sprintf(
		/* translators: 1: data de início do evento, 2: data de término. Ex.: "12 a 14 de novembro de 2025". */
		__( '%1$s a %2$s', 'ibdmar' ),
		wp_date( $ibdmar_mesmo_mes ? $ibdmar_f_dia : $ibdmar_f_dia_mes, $ibdmar_ini ),
		wp_date( $ibdmar_f_completa, $ibdmar_fim )
	);
}

get_header();

while ( have_posts() ) :
	the_post();

	// 2026-11-01: guarda de ACF, como no resto do tema — sem o plugin ativo a
	// página inteira morria com erro fatal em vez de só ficar sem os campos.
	$ibdmar_tem_acf     = function_exists( 'get_field' );
	$ibdmar_local       = $ibdmar_tem_acf ? get_field( 'local' ) : '';
	$ibdmar_data_inicio = $ibdmar_tem_acf ? get_field( 'data_inicio' ) : '';
	$ibdmar_data_fim    = $ibdmar_tem_acf ? get_field( 'data_fim' ) : '';
	$ibdmar_inscricao   = $ibdmar_tem_acf ? get_field( 'link_inscricao' ) : '';
	$ibdmar_ano         = $ibdmar_data_inicio ? substr( $ibdmar_data_inicio, 0, 4 ) : ( $ibdmar_tem_acf ? get_field( 'ano' ) : '' );
	$ibdmar_periodo     = ibdmar_evento_periodo( $ibdmar_data_inicio, $ibdmar_data_fim );

	// "Galeria de fotos" usa a mídia nativa anexada a este post (sem campo
	// ACF — "gallery" é recurso do ACF PRO, que este projeto não tem).
	// "Documentos" e "Colaborações" viraram CPTs próprios (evento_documento/
	// evento_colaboracao, ligados a este evento por um campo de
	// relacionamento) pelo mesmo motivo. Ver ibdmar-project memory.
	//
	// Nas versões traduzidas, fotos, documentos e colaborações vêm do evento
	// original em português (ver ibdmar_evento_itens() no topo do arquivo).
	$ibdmar_evento_id     = get_the_ID();
	$ibdmar_evento_origem = ( function_exists( 'pll_get_post' ) && function_exists( 'pll_default_language' ) )
		? ( pll_get_post( $ibdmar_evento_id, pll_default_language() ) ?: $ibdmar_evento_id )
		: $ibdmar_evento_id;
	$ibdmar_evento_ids    = array_values( array_unique( array( $ibdmar_evento_id, $ibdmar_evento_origem ) ) );

	// As fotos são anexadas (post_parent) ao evento em que foram enviadas — o
	// original, pelo painel. Mesma consulta de get_attached_media(), mas com
	// os dois IDs e sem filtro de idioma. (2026-10-21) Sem a capa, que também
	// é anexada ao evento e aparecia repetida na galeria — ver
	// ibdmar_evento_galeria_fotos() em inc/admin-eventos.php.
	$ibdmar_galeria = ibdmar_evento_galeria_fotos( $ibdmar_evento_ids );

	$ibdmar_docs  = ibdmar_evento_itens( 'evento_documento', $ibdmar_evento_ids );
	$ibdmar_colab = ibdmar_evento_itens( 'evento_colaboracao', $ibdmar_evento_ids );

	// H1 igual ao Figma: "Título — Local (Ano)", com degradação graciosa
	// quando local/ano ainda não foram preenchidos (sem inventar dado).
	$ibdmar_titulo_completo = get_the_title();
	if ( $ibdmar_local && $ibdmar_ano ) {
		$ibdmar_titulo_completo .= ' — ' . $ibdmar_local . ' (' . $ibdmar_ano . ')';
	} elseif ( $ibdmar_local ) {
		$ibdmar_titulo_completo .= ' — ' . $ibdmar_local;
	} elseif ( $ibdmar_ano ) {
		$ibdmar_titulo_completo .= ' (' . $ibdmar_ano . ')';
	}

	get_template_part(
		'template-parts/sections/subpage-hero',
		null,
		array(
			'title'             => $ibdmar_titulo_completo,
			'breadcrumb_current' => __( 'Galeria', 'ibdmar' ),
			'parent'            => array(
				array( 'label' => __( 'Eventos', 'ibdmar' ) ),
				array( 'label' => __( 'Congressos', 'ibdmar' ), 'url' => get_post_type_archive_link( 'evento' ) ),
			),
			'image'             => 'subpage-hero-eventos-galeria.jpg',
		)
	);
	?>

	<?php
	/*
	 * (2026-11-01) Faixa de local/período/inscrição e texto do evento — o que
	 * a equipe preenche no formulário e não aparecia em lugar nenhum. Ver o
	 * topo do arquivo.
	 */
	$ibdmar_tem_conteudo = trim( (string) get_the_content() ) !== '';
	$ibdmar_tem_faixa    = $ibdmar_local || $ibdmar_periodo || $ibdmar_inscricao;
	?>

	<?php if ( $ibdmar_tem_faixa ) : ?>
		<section class="ibdmar-page-section ibdmar-page-section--subtle ibdmar-evento-dados" aria-label="<?php esc_attr_e( 'Dados do evento', 'ibdmar' ); ?>">
			<div class="ibdmar-container">
				<div class="ibdmar-evento-dados__grid">
					<?php if ( $ibdmar_periodo ) : ?>
						<div class="ibdmar-evento-dados__item">
							<span class="ibdmar-evento-dados__rotulo"><?php esc_html_e( 'Quando', 'ibdmar' ); ?></span>
							<span class="ibdmar-evento-dados__valor"><?php echo esc_html( $ibdmar_periodo ); ?></span>
						</div>
					<?php endif; ?>
					<?php if ( $ibdmar_local ) : ?>
						<div class="ibdmar-evento-dados__item">
							<span class="ibdmar-evento-dados__rotulo"><?php esc_html_e( 'Onde', 'ibdmar' ); ?></span>
							<span class="ibdmar-evento-dados__valor"><?php echo esc_html( $ibdmar_local ); ?></span>
						</div>
					<?php endif; ?>
					<?php if ( $ibdmar_inscricao ) : ?>
						<div class="ibdmar-evento-dados__item ibdmar-evento-dados__item--acao">
							<a href="<?php echo esc_url( $ibdmar_inscricao ); ?>" class="ibdmar-btn ibdmar-btn--primary" target="_blank" rel="noopener">
								<?php esc_html_e( 'Inscrições e programação', 'ibdmar' ); ?>
							</a>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $ibdmar_tem_conteudo ) : ?>
		<section class="ibdmar-page-section">
			<div class="ibdmar-container">
				<div class="ibdmar-article__content ibdmar-evento-texto">
					<?php the_content(); ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( ! empty( $ibdmar_galeria ) ) : ?>
		<section class="ibdmar-page-section">
			<div class="ibdmar-container">
				<h2 class="ibdmar-page-section__title" style="text-align:left;"><?php esc_html_e( 'Galeria de fotos', 'ibdmar' ); ?></h2>
				<?php
				/*
				 * (2026-11-05, pedido do Ranyer) Cada foto virou um link que
				 * abre a imagem ampliada. Na grade elas ficam com ~1/5 da
				 * largura — bom para dar a ideia do conjunto, pequeno demais
				 * para ver alguma coisa, e o clique não fazia nada.
				 *
				 * É um <a> para o arquivo da imagem, não um <button>: sem
				 * JavaScript o clique abre a foto em tamanho real, que é um
				 * destino honesto. Com JavaScript, assets/js/galeria.js
				 * intercepta o clique e abre a lupa por cima da página.
				 *
				 * O nome acessível fica no link (aria-label), e a imagem de
				 * dentro vai com alt vazio: senão o leitor de tela anunciaria
				 * a mesma coisa duas vezes.
				 */
				$ibdmar_total_fotos = count( $ibdmar_galeria );
				?>
				<div class="ibdmar-photo-grid">
					<?php foreach ( array_values( $ibdmar_galeria ) as $ibdmar_i => $ibdmar_foto ) : ?>
						<?php
						$ibdmar_foto_cheia   = wp_get_attachment_image_src( $ibdmar_foto->ID, 'full' );
						$ibdmar_foto_url     = $ibdmar_foto_cheia ? $ibdmar_foto_cheia[0] : wp_get_attachment_url( $ibdmar_foto->ID );
						$ibdmar_foto_alt     = trim( (string) get_post_meta( $ibdmar_foto->ID, '_wp_attachment_image_alt', true ) );
						$ibdmar_foto_legenda = trim( (string) wp_get_attachment_caption( $ibdmar_foto->ID ) );
						$ibdmar_foto_nome    = $ibdmar_foto_alt ? $ibdmar_foto_alt : $ibdmar_foto_legenda;
						$ibdmar_foto_rotulo  = $ibdmar_foto_nome
							/* translators: %s: texto alternativo ou legenda da foto. */
							? sprintf( __( 'Ampliar a foto: %s', 'ibdmar' ), $ibdmar_foto_nome )
							: sprintf(
								/* translators: 1: posição da foto na galeria, 2: total de fotos. */
								__( 'Ampliar a foto %1$d de %2$d', 'ibdmar' ),
								$ibdmar_i + 1,
								$ibdmar_total_fotos
							);
						?>
						<a class="ibdmar-photo-grid__link"
							href="<?php echo esc_url( $ibdmar_foto_url ); ?>"
							data-ibdmar-galeria
							data-legenda="<?php echo esc_attr( $ibdmar_foto_legenda ); ?>"
							data-nome="<?php echo esc_attr( $ibdmar_foto_nome ); ?>"
							aria-label="<?php echo esc_attr( $ibdmar_foto_rotulo ); ?>">
							<?php echo ibdmar_moldura( $ibdmar_foto->ID, array( 'class' => 'ibdmar-photo-grid__img', 'sizes' => '(min-width: 1280px) 266px, (min-width: 768px) 33vw, 50vw', 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( ! empty( $ibdmar_docs ) ) : ?>
		<section class="ibdmar-page-section">
			<div class="ibdmar-container">
				<h2 class="ibdmar-page-section__title" style="text-align:left;"><?php esc_html_e( 'Documentos do evento', 'ibdmar' ); ?></h2>
				<div class="ibdmar-doc-list">
					<?php foreach ( $ibdmar_docs as $ibdmar_doc ) : ?>
						<?php $ibdmar_doc_arquivo = get_field( 'arquivo', $ibdmar_doc->ID ); ?>
						<?php if ( empty( $ibdmar_doc_arquivo ) ) { continue; } ?>
						<a href="<?php echo esc_url( $ibdmar_doc_arquivo['url'] ); ?>" class="ibdmar-doc-row" target="_blank" rel="noopener">
							<?php echo ibdmar_icon( 'file', array( 'size' => 22 ) ); ?>
							<div class="ibdmar-doc-row__body">
								<p class="ibdmar-doc-row__title"><?php echo esc_html( get_the_title( $ibdmar_doc ) ); ?></p>
								<p class="ibdmar-doc-row__meta">
									PDF · <?php echo esc_html( size_format( $ibdmar_doc_arquivo['filesize'] ) ); ?>
								</p>
							</div>
							<?php echo ibdmar_icon( 'download', array( 'size' => 18 ) ); ?>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( ! empty( $ibdmar_colab ) ) : ?>
		<section class="ibdmar-page-section">
			<div class="ibdmar-container">
				<div class="ibdmar-evento-colab">
					<h2 class="ibdmar-page-section__title" style="text-align:left;"><?php esc_html_e( 'Colaborações Temporárias', 'ibdmar' ); ?></h2>
					<p class="ibdmar-evento-colab__lead"><?php esc_html_e( 'Parceiros e apoiadores deste congresso.', 'ibdmar' ); ?></p>
					<div class="ibdmar-evento-colab-grid">
						<?php foreach ( $ibdmar_colab as $ibdmar_c ) : ?>
							<div class="ibdmar-evento-colab-card">
								<?php if ( has_post_thumbnail( $ibdmar_c->ID ) ) : ?>
									<?php echo get_the_post_thumbnail( $ibdmar_c->ID, 'medium', array( 'class' => 'ibdmar-evento-colab-card__logo' ) ); ?>
								<?php else : ?>
									<span class="ibdmar-evento-colab-card__logo" aria-hidden="true"></span>
								<?php endif; ?>
								<span class="ibdmar-evento-colab-card__name"><?php echo esc_html( get_the_title( $ibdmar_c ) ); ?></span>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php
	/*
	 * (2026-11-01) Nada preenchido em lugar nenhum: antes a página terminava
	 * aqui, e o rodapé encostava no hero — foi o que o Ranyer viu na tela do
	 * XXXII CONPEDI. Uma frase é melhor que o vazio: diz que a página existe
	 * e que o conteúdo ainda vem. Para quem pode editar, diz também onde
	 * preencher (o link some para o visitante comum).
	 */
	?>
	<?php if ( ! $ibdmar_tem_faixa && ! $ibdmar_tem_conteudo && empty( $ibdmar_galeria ) && empty( $ibdmar_docs ) && empty( $ibdmar_colab ) ) : ?>
		<section class="ibdmar-page-section">
			<div class="ibdmar-container">
				<p class="ibdmar-evento-vazio"><?php esc_html_e( 'As informações deste congresso ainda estão sendo preparadas. Em breve esta página traz a programação, as fotos e os documentos do evento.', 'ibdmar' ); ?></p>
				<?php if ( function_exists( 'ibdmar_pode_usar_painel' ) && ibdmar_pode_usar_painel() ) : ?>
					<p class="ibdmar-evento-vazio">
						<a href="<?php echo esc_url( home_url( '/administrativo/eventos/formulario/?post_id=' . $ibdmar_evento_origem ) ); ?>">
							<?php esc_html_e( 'Preencher os dados deste evento no painel', 'ibdmar' ); ?>
						</a>
					</p>
				<?php endif; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php
endwhile;

get_footer();
