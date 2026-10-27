<?php
/**
 * Template Name: Administrativo — Notícias
 *
 * Lista de Notícias — Figma node 690:68, canvas "🔐 Administrativo". Primeira
 * seção do painel administrativo próprio construída além de Login/Dashboard
 * (decisão 2026-08-19: Ranyer pediu formulários próprios em vez de linkar
 * direto pro wp-admin — ver ibdmar-project memory). Dados 100% reais, mesmo
 * CPT 'noticia' que já alimenta /noticias/ no site público.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! ibdmar_pode_usar_painel() ) {
	wp_safe_redirect( home_url( '/administrativo/' ) );
	exit;
}

$ibdmar_current_user = wp_get_current_user();

// (2026-10-21) 'busca', não 's': 's' é query var pública do WordPress —
// com ela na URL a consulta principal da página vira uma busca e a tela
// do painel pode cair em 404.
$ibdmar_search = isset( $_GET['busca'] ) ? sanitize_text_field( wp_unslash( $_GET['busca'] ) ) : '';
$ibdmar_cat    = isset( $_GET['categoria'] ) ? sanitize_text_field( wp_unslash( $_GET['categoria'] ) ) : '';

$ibdmar_query_args = array(
	'post_type'      => 'noticia',
	'post_status'    => array( 'publish', 'draft' ),
	'posts_per_page' => -1,
	'orderby'        => 'date',
	'order'          => 'DESC',
	'lang'           => '', // lista TODAS as línguas, não só a do admin.
);
if ( $ibdmar_search ) {
	$ibdmar_query_args['s'] = $ibdmar_search;
}
if ( $ibdmar_cat ) {
	$ibdmar_query_args['tax_query'] = array(
		array(
			'taxonomy' => 'categoria_noticia',
			'field'    => 'slug',
			'terms'    => $ibdmar_cat,
		),
	);
}

$ibdmar_noticias = get_posts( $ibdmar_query_args );

$ibdmar_categorias = get_terms(
	array(
		'taxonomy'   => 'categoria_noticia',
		'hide_empty' => false,
		'lang'       => '',
	)
);

$ibdmar_idiomas = function_exists( 'pll_languages_list' ) ? pll_languages_list( array( 'fields' => 'slug' ) ) : array();

get_header( 'blank' );
?>
<div class="ibdmar-admin">
	<?php get_template_part( 'template-parts/admin/sidebar', null, array( 'active' => 'noticias' ) ); ?>

	<main class="ibdmar-admin__main">
		<header class="ibdmar-admin__topbar">
			<h1><?php esc_html_e( 'Notícias', 'ibdmar' ); ?></h1>
			<p class="ibdmar-admin__user"><?php echo esc_html( $ibdmar_current_user->display_name ); ?></p>
		</header>

		<?php
		// O aviso de falha de envio (inc/admin-uploads.php) toma o lugar da
		// mensagem de sucesso: dizer as duas coisas juntas faz o operador
		// acreditar na primeira e ir embora sem a imagem.
		if ( ! ibdmar_admin_aviso_falha_upload( __( 'A notícia foi salva, mas houve problema no envio:', 'ibdmar' ) ) ) :
			?>
			<?php if ( isset( $_GET['ibdmar_status'] ) ) : ?>
				<?php if ( 'salvo' === $_GET['ibdmar_status'] ) : ?>
					<div class="ibdmar-admin__notice ibdmar-admin__notice--success"><?php esc_html_e( 'Notícia salva com sucesso.', 'ibdmar' ); ?></div>
				<?php elseif ( 'excluido' === $_GET['ibdmar_status'] ) : ?>
					<div class="ibdmar-admin__notice ibdmar-admin__notice--success"><?php esc_html_e( 'Notícia movida para a lixeira.', 'ibdmar' ); ?></div>
				<?php endif; ?>
			<?php endif; ?>
		<?php endif; ?>

		<form class="ibdmar-admin__toolbar" method="get" action="<?php echo esc_url( home_url( '/administrativo/noticias/' ) ); ?>">
			<input type="search" name="busca" class="ibdmar-admin__search" placeholder="<?php esc_attr_e( 'Buscar notícia…', 'ibdmar' ); ?>" value="<?php echo esc_attr( $ibdmar_search ); ?>">
			<select name="categoria" class="ibdmar-admin__select" onchange="this.form.submit()">
				<option value=""><?php esc_html_e( 'Todas as categorias', 'ibdmar' ); ?></option>
				<?php foreach ( $ibdmar_categorias as $ibdmar_term ) : ?>
					<option value="<?php echo esc_attr( $ibdmar_term->slug ); ?>" <?php selected( $ibdmar_cat, $ibdmar_term->slug ); ?>><?php echo esc_html( $ibdmar_term->name ); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="submit" class="ibdmar-admin__btn ibdmar-admin__btn--ghost"><?php esc_html_e( 'Filtrar', 'ibdmar' ); ?></button>
			<a class="ibdmar-admin__btn ibdmar-admin__btn--primary ibdmar-admin__toolbar-cta" href="<?php echo esc_url( home_url( '/administrativo/noticias/formulario/' ) ); ?>"><?php esc_html_e( '+ Nova Notícia', 'ibdmar' ); ?></a>
		</form>

		<?php if ( $ibdmar_noticias ) : ?>
			<div class="ibdmar-admin__table-wrap">
				<table class="ibdmar-admin__table" role="table">
					<thead role="rowgroup">
						<tr role="row">
							<th role="columnheader"><?php esc_html_e( 'Título', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Categoria', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Status', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Idiomas', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Data', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Ações', 'ibdmar' ); ?></th>
						</tr>
					</thead>
					<tbody role="rowgroup">
						<?php foreach ( $ibdmar_noticias as $ibdmar_n ) : ?>
							<?php
							$ibdmar_terms = get_the_terms( $ibdmar_n->ID, 'categoria_noticia' );
							$ibdmar_cat_nomes = $ibdmar_terms && ! is_wp_error( $ibdmar_terms ) ? wp_list_pluck( $ibdmar_terms, 'name' ) : array();
							?>
							<tr role="row">
								<td data-label="<?php esc_attr_e( 'Título', 'ibdmar' ); ?>" class="ibdmar-admin__cell-nome"><?php echo esc_html( $ibdmar_n->post_title ? $ibdmar_n->post_title : __( '(sem título)', 'ibdmar' ) ); ?></td>
								<td data-label="<?php esc_attr_e( 'Categoria', 'ibdmar' ); ?>"><?php echo esc_html( $ibdmar_cat_nomes ? implode( ', ', $ibdmar_cat_nomes ) : '—' ); ?></td>
								<td data-label="<?php esc_attr_e( 'Status', 'ibdmar' ); ?>">
									<span class="ibdmar-admin__pill ibdmar-admin__pill--<?php echo esc_attr( $ibdmar_n->post_status ); ?>">
										<?php echo 'publish' === $ibdmar_n->post_status ? esc_html__( 'Publicado', 'ibdmar' ) : esc_html__( 'Rascunho', 'ibdmar' ); ?>
									</span>
								</td>
								<td data-label="<?php esc_attr_e( 'Idiomas', 'ibdmar' ); ?>">
									<?php foreach ( $ibdmar_idiomas as $ibdmar_lang ) : ?>
										<?php $ibdmar_has_lang = function_exists( 'pll_get_post' ) && pll_get_post( $ibdmar_n->ID, $ibdmar_lang ); ?>
										<span class="ibdmar-admin__lang<?php echo $ibdmar_has_lang ? ' is-present' : ''; ?>"><?php echo esc_html( strtoupper( $ibdmar_lang ) ); ?></span>
									<?php endforeach; ?>
								</td>
								<td data-label="<?php esc_attr_e( 'Data', 'ibdmar' ); ?>"><?php echo esc_html( mysql2date( get_option( 'date_format' ), $ibdmar_n->post_date ) ); ?></td>
								<td class="ibdmar-admin__actions" data-label="<?php esc_attr_e( 'Ações', 'ibdmar' ); ?>">
									<a href="<?php echo esc_url( home_url( '/administrativo/noticias/formulario/?post_id=' . $ibdmar_n->ID ) ); ?>"><?php esc_html_e( 'Editar', 'ibdmar' ); ?></a>
									<?php
									// Mesma ação "Traduzir agora" que já existe na listagem nativa do
									// wp-admin (mu-plugin, ibdmar_acao_traduzir_agora) — só reaproveita o
									// mesmo handler admin-post.php, sem lógica nova. Só aparece pra quem
									// pode editar o post e só no idioma de origem (pt), mesma condição do
									// mu-plugin.
									$ibdmar_pode_traduzir = ! ( defined( 'IBDMAR_TRADUCAO_DESATIVADA' ) && IBDMAR_TRADUCAO_DESATIVADA )
										&& function_exists( 'pll_get_post_language' )
										&& defined( 'IBDMAR_TRANSLATE_SOURCE_LANG' )
										&& IBDMAR_TRANSLATE_SOURCE_LANG === pll_get_post_language( $ibdmar_n->ID )
										&& current_user_can( 'edit_post', $ibdmar_n->ID );
									?>
									<?php if ( $ibdmar_pode_traduzir ) : ?>
										<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ibdmar_traduzir_agora&post_id=' . $ibdmar_n->ID ), 'ibdmar_traduzir_agora_' . $ibdmar_n->ID ) ); ?>"><?php esc_html_e( 'Traduzir agora', 'ibdmar' ); ?></a>
									<?php endif; ?>
									<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ibdmar_admin_noticia_delete&post_id=' . $ibdmar_n->ID ), 'ibdmar_admin_noticia_delete_' . $ibdmar_n->ID ) ); ?>" class="ibdmar-admin__delete-link" onclick="return confirm('<?php echo esc_js( __( 'Mover esta notícia para a lixeira?', 'ibdmar' ) ); ?>');"><?php esc_html_e( 'Excluir', 'ibdmar' ); ?></a>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php else : ?>
			<p class="ibdmar-admin__empty"><?php esc_html_e( 'Nenhuma notícia encontrada.', 'ibdmar' ); ?></p>
		<?php endif; ?>
	</main>
</div>
<?php
get_footer( 'blank' );
