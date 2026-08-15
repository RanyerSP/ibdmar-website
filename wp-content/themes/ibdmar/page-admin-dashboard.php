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
 *   - Cards de resumo: contagem real de posts publicados por CPT.
 *   - "Mensagens sem resposta": real, via o novo CPT 'mensagem_contato'
 *     (inc/contact-form.php) alimentado pelo formulário Fale Conosco real.
 *   - "Rascunhos Pendentes": query real de post_status=draft.
 *   - "Associados pendentes": reinterpretado como associado em rascunho
 *     (não existe conceito de "aprovação" no schema real do Marcelo) —
 *     decisão documentada na memória do projeto, não inventada por acaso.
 *   - O alerta "link quebrado" do Figma foi omitido de propósito — não há
 *     como checar isso sem um crawler real, não ia inventar um número.
 *   - Sidebar linka direto pras telas reais de wp-admin de cada CPT (não
 *     duplica CRUD que o wp-admin nativo já resolve) — "Parceiros" do
 *     Figma não tem CPT real correspondente, por isso não tem item aqui.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! is_user_logged_in() || ! current_user_can( 'edit_posts' ) ) {
	wp_safe_redirect( home_url( '/administrativo/' ) );
	exit;
}

$ibdmar_current_user = wp_get_current_user();

function ibdmar_admin_count( $post_type, $status = 'publish' ) {
	$counts = wp_count_posts( $post_type );
	return isset( $counts->$status ) ? (int) $counts->$status : 0;
}

$ibdmar_cards = array(
	array(
		'label' => __( 'Notícias', 'ibdmar' ),
		'desc'  => sprintf( _n( '%d publicada', '%d publicadas', ibdmar_admin_count( 'noticia' ), 'ibdmar' ), ibdmar_admin_count( 'noticia' ) ),
		'link'  => admin_url( 'edit.php?post_type=noticia' ),
	),
	array(
		'label' => __( 'Publicações', 'ibdmar' ),
		'desc'  => sprintf(
			/* translators: 1: número de livros, 2: número de episódios de podcast */
			__( '%1$d livros · %2$d podcasts', 'ibdmar' ),
			ibdmar_admin_count_tax( 'livro' ),
			ibdmar_admin_count_tax( 'podcast' )
		),
		'link'  => admin_url( 'edit.php?post_type=publicacao' ),
	),
	array(
		'label' => __( 'Eventos', 'ibdmar' ),
		'desc'  => sprintf( _n( '%d evento cadastrado', '%d eventos cadastrados', ibdmar_admin_count( 'evento' ), 'ibdmar' ), ibdmar_admin_count( 'evento' ) ),
		'link'  => admin_url( 'edit.php?post_type=evento' ),
	),
	array(
		'label' => __( 'Associados', 'ibdmar' ),
		'desc'  => sprintf( _n( '%d associado ativo', '%d associados ativos', ibdmar_admin_count( 'associado' ), 'ibdmar' ), ibdmar_admin_count( 'associado' ) ),
		'link'  => admin_url( 'edit.php?post_type=associado' ),
	),
	array(
		'label' => __( 'Rede Internacional', 'ibdmar' ),
		'desc'  => sprintf( _n( '%d instituição parceira', '%d instituições parceiras', ibdmar_admin_count( 'membro_rede' ), 'ibdmar' ), ibdmar_admin_count( 'membro_rede' ) ),
		'link'  => admin_url( 'edit.php?post_type=membro_rede' ),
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
		'link'  => admin_url( 'edit.php?post_type=mensagem_contato' ),
		'link_label' => __( 'Ver mensagens', 'ibdmar' ),
	);
}

$ibdmar_assoc_rascunho = ibdmar_admin_count( 'associado', 'draft' );
if ( $ibdmar_assoc_rascunho > 0 ) {
	$ibdmar_alertas[] = array(
		'texto' => sprintf( _n( '%d associado em rascunho, pendente de publicação', '%d associados em rascunho, pendentes de publicação', $ibdmar_assoc_rascunho, 'ibdmar' ), $ibdmar_assoc_rascunho ),
		'link'  => admin_url( 'edit.php?post_type=associado&post_status=draft' ),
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

get_header( 'blank' );
?>
<div class="ibdmar-admin">
	<aside class="ibdmar-admin__sidebar">
		<p class="ibdmar-admin__wordmark"><?php esc_html_e( 'IBDMAR · ADMIN', 'ibdmar' ); ?></p>
		<nav class="ibdmar-admin__nav">
			<a class="ibdmar-admin__nav-item is-active" href="<?php echo esc_url( home_url( '/administrativo/painel/' ) ); ?>"><?php esc_html_e( 'Dashboard', 'ibdmar' ); ?></a>
			<a class="ibdmar-admin__nav-item" href="<?php echo esc_url( admin_url( 'edit.php?post_type=noticia' ) ); ?>"><?php esc_html_e( 'Notícias', 'ibdmar' ); ?></a>
			<a class="ibdmar-admin__nav-item" href="<?php echo esc_url( admin_url( 'edit.php?post_type=publicacao' ) ); ?>"><?php esc_html_e( 'Publicações', 'ibdmar' ); ?></a>
			<a class="ibdmar-admin__nav-item" href="<?php echo esc_url( admin_url( 'edit.php?post_type=evento' ) ); ?>"><?php esc_html_e( 'Eventos', 'ibdmar' ); ?></a>
			<a class="ibdmar-admin__nav-item" href="<?php echo esc_url( admin_url( 'edit.php?post_type=associado' ) ); ?>"><?php esc_html_e( 'Associados', 'ibdmar' ); ?></a>
			<a class="ibdmar-admin__nav-item" href="<?php echo esc_url( admin_url( 'edit.php?post_type=membro_rede' ) ); ?>"><?php esc_html_e( 'Rede Internacional', 'ibdmar' ); ?></a>
			<a class="ibdmar-admin__nav-item" href="<?php echo esc_url( admin_url( 'edit.php?post_type=mensagem_contato' ) ); ?>"><?php esc_html_e( 'Mensagens de Contato', 'ibdmar' ); ?></a>
			<a class="ibdmar-admin__nav-item" href="<?php echo esc_url( admin_url( 'edit.php?post_type=assinante_newsletter' ) ); ?>"><?php esc_html_e( 'Newsletter', 'ibdmar' ); ?></a>
			<a class="ibdmar-admin__nav-item" href="<?php echo esc_url( admin_url( 'upload.php' ) ); ?>"><?php esc_html_e( 'Mídia', 'ibdmar' ); ?></a>
			<a class="ibdmar-admin__nav-item" href="<?php echo esc_url( admin_url( 'users.php' ) ); ?>"><?php esc_html_e( 'Usuários', 'ibdmar' ); ?></a>
			<a class="ibdmar-admin__nav-item" href="<?php echo esc_url( admin_url( 'options-general.php' ) ); ?>"><?php esc_html_e( 'Configurações', 'ibdmar' ); ?></a>
		</nav>
		<a class="ibdmar-admin__nav-item ibdmar-admin__nav-item--exit" href="<?php echo esc_url( wp_logout_url( home_url( '/administrativo/' ) ) ); ?>"><?php esc_html_e( 'Sair', 'ibdmar' ); ?></a>
	</aside>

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
							<a href="<?php echo esc_url( get_edit_post_link( $ibdmar_r->ID ) ); ?>"><?php esc_html_e( 'Continuar editando', 'ibdmar' ); ?> →</a>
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
