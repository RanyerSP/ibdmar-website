<?php
/**
 * Template Name: Administrativo — Dashboard
 *
 * Dashboard Administrativo — Figma node 688:68, canvas "🔐 Administrativo"
 * (node 686:68). Mesma reabertura de escopo de page-admin-login.php.
 *
 * O Figma mostra números de exemplo ("12 publicadas", "Marcelo Pena" como
 * usuário logado, uma lista de rascunhos fictícia) — nada disso é real, é
 * mockup. Esta tela usa dado real do WordPress em todo lugar:
 *   - Cards de resumo: contagem real de posts publicados por CPT, linkando
 *     pras telas administrativas próprias já construídas (não mais wp-admin
 *     genérico — atualizado em 2026-08-23 conforme cada seção ganhou tela).
 *   - "Mensagens sem resposta": real, via o CPT 'mensagem_contato'
 *     (inc/contact-form.php) alimentado pelo formulário Fale Conosco real.
 *   - "Rascunhos Pendentes": query real de post_status=draft.
 *   - "Associados pendentes": query real de post_status=pending — corrigido
 *     em 2026-08-23 (antes usava 'draft' como aproximação, porque não havia
 *     fluxo de aprovação real ainda; agora /cadastro/ já cria o post com
 *     post_status=pending de verdade, ver inc/associado.php).
 *   - O alerta "link quebrado" do Figma foi omitido de propósito — não há
 *     como checar isso sem um crawler real, não ia inventar um número.
 *   - Sidebar linka pras telas administrativas próprias quando existem, ou
 *     wp-admin genérico pro que ainda não tem tela — "Parceiros" do Figma
 *     não tem CPT real correspondente, por isso não tem item aqui.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! ibdmar_pode_usar_painel() ) {
	wp_safe_redirect( home_url( '/administrativo/' ) );
	exit;
}

$ibdmar_current_user = wp_get_current_user();

function ibdmar_admin_count( $post_type, $status = 'publish' ) {
	$counts = wp_count_posts( $post_type );
	return isset( $counts->$status ) ? (int) $counts->$status : 0;
}

// (2026-10-21) "Associados ativos" contava todo associado publicado,
// inclusive os inadimplentes — que inc/associado.php mostra como
// "Pendente", não "Ativa". Agora conta só publish + adimplente.
$ibdmar_associados_ativos = ( new WP_Query(
	array(
		'post_type'      => 'associado',
		'post_status'    => 'publish',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'lang'           => '',
		'meta_query'     => array(
			array(
				'key'   => 'status_pagamento',
				'value' => 'adimplente',
			),
		),
	)
) )->found_posts;

$ibdmar_cards = array(
	array(
		'label' => __( 'Notícias', 'ibdmar' ),
		'desc'  => sprintf( _n( '%d publicada', '%d publicadas', ibdmar_admin_count( 'noticia' ), 'ibdmar' ), ibdmar_admin_count( 'noticia' ) ),
		'link'  => home_url( '/administrativo/noticias/' ),
	),
	array(
		'label' => __( 'Publicações', 'ibdmar' ),
		'desc'  => sprintf(
			/* translators: 1: número de livros, 2: número de episódios de podcast */
			__( '%1$d livros · %2$d podcasts', 'ibdmar' ),
			ibdmar_admin_count_tax( 'livro' ),
			ibdmar_admin_count_tax( 'podcast' )
		),
		'link'  => home_url( '/administrativo/publicacoes/' ),
	),
	array(
		'label' => __( 'Eventos', 'ibdmar' ),
		'desc'  => sprintf( _n( '%d evento cadastrado', '%d eventos cadastrados', ibdmar_admin_count( 'evento' ), 'ibdmar' ), ibdmar_admin_count( 'evento' ) ),
		'link'  => home_url( '/administrativo/eventos/' ),
	),
	array(
		'label' => __( 'Associados', 'ibdmar' ),
		'desc'  => sprintf( _n( '%d associado ativo', '%d associados ativos', $ibdmar_associados_ativos, 'ibdmar' ), $ibdmar_associados_ativos ),
		'link'  => home_url( '/administrativo/associados/' ),
	),
	array(
		'label' => __( 'Rede Internacional', 'ibdmar' ),
		'desc'  => sprintf( _n( '%d instituição parceira', '%d instituições parceiras', ibdmar_admin_count( 'membro_rede' ), 'ibdmar' ), ibdmar_admin_count( 'membro_rede' ) ),
		'link'  => home_url( '/administrativo/rede/' ),
	),
);

function ibdmar_admin_count_tax( $slug ) {
	$q = new WP_Query(
		array(
			'post_type'      => 'publicacao',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'tax_query'      => array( array( 'taxonomy' => 'tipo_publicacao', 'field' => 'slug', 'terms' => $slug ) ),
		)
	);
	return $q->found_posts;
}

// Alertas reais.
$ibdmar_alertas = array();

$ibdmar_msgs_pendentes = new WP_Query(
	array(
		'post_type'      => 'mensagem_contato',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'date_query'     => array( array( 'before' => '48 hours ago' ) ),
		'meta_query'     => array(
			array(
				'key'     => 'respondida',
				'value'   => '1',
				'compare' => '!=',
			),
		),
	)
);
if ( $ibdmar_msgs_pendentes->found_posts > 0 ) {
	$ibdmar_alertas[] = array(
		'texto' => sprintf( _n( '%d mensagem de contato sem resposta há mais de 48h', '%d mensagens de contato sem resposta há mais de 48h', $ibdmar_msgs_pendentes->found_posts, 'ibdmar' ), $ibdmar_msgs_pendentes->found_posts ),
		'link'  => home_url( '/administrativo/mensagens/?situacao=pendente' ),
		'link_label' => __( 'Ver mensagens', 'ibdmar' ),
	);
}

$ibdmar_assoc_pendente = ibdmar_admin_count( 'associado', 'pending' );
if ( $ibdmar_assoc_pendente > 0 ) {
	$ibdmar_alertas[] = array(
		'texto' => sprintf( _n( '%d associado em análise, aguardando aprovação', '%d associados em análise, aguardando aprovação', $ibdmar_assoc_pendente, 'ibdmar' ), $ibdmar_assoc_pendente ),
		'link'  => home_url( '/administrativo/associados/?situacao=em-analise' ),
		'link_label' => __( 'Ver associados', 'ibdmar' ),
	);
}

// Rascunhos pendentes (conteúdo editorial real, não cadastro de associado).
$ibdmar_rascunhos = get_posts(
	array(
		'post_type'      => array( 'noticia', 'publicacao', 'evento' ),
		'post_status'    => 'draft',
		'posts_per_page' => 5,
		'orderby'        => 'modified',
		'order'          => 'DESC',
	)
);

$ibdmar_tipo_labels = array(
	'noticia'    => __( 'Notícia', 'ibdmar' ),
	'publicacao' => __( 'Publicação', 'ibdmar' ),
	'evento'     => __( 'Evento', 'ibdmar' ),
);

/**
 * "Continuar editando" abre o formulário do próprio painel, como as listas
 * fazem. Até 2026-09-29 só Notícia ia para o painel; Evento, Livro e Podcast
 * caíam no wp-admin, embora já tivessem formulário próprio. Publicação de
 * outro tipo (Revista) continua indo para o wp-admin: o formulário de Livros
 * grava o tipo como "Livro" ao salvar e trocaria o tipo dela.
 */
function ibdmar_admin_link_rascunho( $post ) {
	if ( 'noticia' === $post->post_type ) {
		return home_url( '/administrativo/noticias/formulario/?post_id=' . $post->ID );
	}
	if ( 'evento' === $post->post_type ) {
		return home_url( '/administrativo/eventos/formulario/?post_id=' . $post->ID );
	}
	if ( 'publicacao' === $post->post_type && has_term( 'podcast', 'tipo_publicacao', $post ) ) {
		return home_url( '/administrativo/podcast/formulario/?post_id=' . $post->ID );
	}
	if ( 'publicacao' === $post->post_type && has_term( 'livro', 'tipo_publicacao', $post ) ) {
		return home_url( '/administrativo/publicacoes/formulario/?post_id=' . $post->ID );
	}
	return get_edit_post_link( $post->ID, 'url' );
}

get_header( 'blank' );
?>
<div class="ibdmar-admin">
	<?php get_template_part( 'template-parts/admin/sidebar', null, array( 'active' => 'dashboard' ) ); ?>

	<main class="ibdmar-admin__main">
		<header class="ibdmar-admin__topbar">
			<h1><?php esc_html_e( 'Dashboard', 'ibdmar' ); ?></h1>
			<p class="ibdmar-admin__user"><?php echo esc_html( $ibdmar_current_user->display_name ); ?></p>
		</header>

		<div class="ibdmar-admin__cards">
			<?php foreach ( $ibdmar_cards as $ibdmar_card ) : ?>
				<div class="ibdmar-admin__card">
					<p class="ibdmar-admin__card-label"><?php echo esc_html( $ibdmar_card['label'] ); ?></p>
					<p class="ibdmar-admin__card-desc"><?php echo esc_html( $ibdmar_card['desc'] ); ?></p>
					<a class="ibdmar-admin__card-link" href="<?php echo esc_url( $ibdmar_card['link'] ); ?>"><?php esc_html_e( 'Gerenciar', 'ibdmar' ); ?> →</a>
				</div>
			<?php endforeach; ?>
		</div>

		<?php if ( ! empty( $ibdmar_alertas ) ) : ?>
			<section class="ibdmar-admin__section">
				<h2><?php esc_html_e( 'Alertas', 'ibdmar' ); ?></h2>
				<?php foreach ( $ibdmar_alertas as $ibdmar_alerta ) : ?>
					<div class="ibdmar-admin__alert">
						<span aria-hidden="true">⚠</span>
						<span><?php echo esc_html( $ibdmar_alerta['texto'] ); ?></span>
						<a href="<?php echo esc_url( $ibdmar_alerta['link'] ); ?>"><?php echo esc_html( $ibdmar_alerta['link_label'] ); ?> →</a>
					</div>
				<?php endforeach; ?>
			</section>
		<?php endif; ?>

		<section class="ibdmar-admin__section">
			<h2><?php esc_html_e( 'Rascunhos Pendentes', 'ibdmar' ); ?></h2>
			<?php if ( $ibdmar_rascunhos ) : ?>
				<div class="ibdmar-admin__rascunhos">
					<?php foreach ( $ibdmar_rascunhos as $ibdmar_r ) : ?>
						<div class="ibdmar-admin__rascunho-row">
							<span class="ibdmar-admin__badge"><?php echo esc_html( $ibdmar_tipo_labels[ $ibdmar_r->post_type ] ?? $ibdmar_r->post_type ); ?></span>
							<span class="ibdmar-admin__rascunho-title"><?php echo esc_html( $ibdmar_r->post_title ? $ibdmar_r->post_title : __( '(sem título)', 'ibdmar' ) ); ?></span>
							<?php $ibdmar_r_link = ibdmar_admin_link_rascunho( $ibdmar_r ); ?>
							<a href="<?php echo esc_url( $ibdmar_r_link ); ?>"><?php esc_html_e( 'Continuar editando', 'ibdmar' ); ?> →</a>
						</div>
					<?php endforeach; ?>
				</div>
			<?php else : ?>
				<p class="ibdmar-admin__empty"><?php esc_html_e( 'Nenhum rascunho pendente.', 'ibdmar' ); ?></p>
			<?php endif; ?>
		</section>
	</main>
</div>
<?php
get_footer( 'blank' );
