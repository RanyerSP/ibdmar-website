<?php
/**
 * Template Name: Administrativo — Notícias
 *
 * Lista de Notícias — Figma node 690:68, canvas "🔐 Administrativo". Primeira
 * seção do painel administrativo próprio construída além de Login/Dashboard
 * (decisão 2026-08-19: Ranyer pediu formulários próprios em vez de linkar
 * direto pro wp-admin — ver ibdmar-project memory). Dados 100% reais, mesmo
 * CPT 'noticia' que já alimenta /noticias/ no site público.
 *
 * (2026-11-01) Uma linha por notícia, não uma por idioma: a consulta continua
 * trazendo os 4 idiomas ('lang' => ''), mas as versões do mesmo conteúdo são
 * juntadas num grupo só e a coluna "Traduções" leva a cada uma. Ver
 * inc/admin-traducoes.php.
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
	// (2026-11-02) Era 'field' => 'slug' com o slug escolhido: como o
	// Polylang resolve o slug pelo idioma da requisição, filtrar por
	// "institucional" (pt) trazia só as notícias em português daquela
	// editoria, e o filtro "Só em English" junto com ele não devolvia nada.
	// Agora o termo escolhido vale pelos quatro idiomas — a editoria é a
	// mesma, mudou só a palavra. Ver ibdmar_admin_termos_todos_idiomas().
	$ibdmar_cat_ids = ibdmar_admin_termos_todos_idiomas( 'categoria_noticia', $ibdmar_cat );
	if ( empty( $ibdmar_cat_ids ) ) {
		// Slug de uma editoria em outro idioma (link antigo, ou a pessoa
		// escolheu "Academic Radar" na lista): o termo existe, mas não com
		// esse slug em português. Vale só ele mesmo.
		$ibdmar_cat_termos = get_terms(
			array(
				'taxonomy'   => 'categoria_noticia',
				'slug'       => $ibdmar_cat,
				'hide_empty' => false,
				'lang'       => '',
			)
		);
		$ibdmar_cat_ids = ( ! empty( $ibdmar_cat_termos ) && ! is_wp_error( $ibdmar_cat_termos ) )
			? array( (int) $ibdmar_cat_termos[0]->term_id )
			: array( 0 );
	}
	$ibdmar_query_args['tax_query'] = array(
		array(
			'taxonomy' => 'categoria_noticia',
			'field'    => 'term_id',
			'terms'    => $ibdmar_cat_ids,
		),
	);
}

$ibdmar_noticias = get_posts( $ibdmar_query_args );

// (2026-11-02) Agrupado por idioma, como o seletor de Categoria do
// formulário (page-admin-noticia-form.php): era a mesma lista plana com as
// ~36 editorias dos 4 idiomas misturadas e três "Institucional" seguidos.
// Ver ibdmar_admin_termos_por_idioma() em inc/admin-formularios.php.
$ibdmar_grupos_categoria = ibdmar_admin_termos_por_idioma( 'categoria_noticia' );

// Uma linha por grupo de tradução (padrão), um idioma por vez, ou só o que
// falta traduzir — conforme o seletor "Idioma" da barra de filtros.
$ibdmar_filtro_idioma = ibdmar_admin_filtro_idioma();
$ibdmar_linhas        = ibdmar_admin_linhas_por_traducao( $ibdmar_noticias, $ibdmar_filtro_idioma );
$ibdmar_form_url      = home_url( '/administrativo/noticias/formulario/' );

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
				<?php foreach ( $ibdmar_grupos_categoria as $ibdmar_grupo ) : ?>
					<?php if ( '' !== $ibdmar_grupo['rotulo'] ) : ?>
						<optgroup label="<?php echo esc_attr( $ibdmar_grupo['rotulo'] ); ?>">
					<?php endif; ?>
					<?php foreach ( $ibdmar_grupo['termos'] as $ibdmar_term ) : ?>
						<option value="<?php echo esc_attr( $ibdmar_term->slug ); ?>" <?php selected( $ibdmar_cat, $ibdmar_term->slug ); ?>><?php echo esc_html( $ibdmar_term->name ); ?></option>
					<?php endforeach; ?>
					<?php if ( '' !== $ibdmar_grupo['rotulo'] ) : ?>
						</optgroup>
					<?php endif; ?>
				<?php endforeach; ?>
			</select>
			<?php ibdmar_admin_campo_filtro_idioma( $ibdmar_filtro_idioma ); ?>
			<button type="submit" class="ibdmar-admin__btn ibdmar-admin__btn--ghost"><?php esc_html_e( 'Filtrar', 'ibdmar' ); ?></button>
			<a class="ibdmar-admin__btn ibdmar-admin__btn--primary ibdmar-admin__toolbar-cta" href="<?php echo esc_url( home_url( '/administrativo/noticias/formulario/' ) ); ?>"><?php esc_html_e( '+ Nova Notícia', 'ibdmar' ); ?></a>
		</form>

		<?php ibdmar_admin_resumo_traducoes( $ibdmar_linhas, $ibdmar_filtro_idioma ); ?>

		<?php if ( $ibdmar_linhas ) : ?>
			<div class="ibdmar-admin__table-wrap">
				<table class="ibdmar-admin__table" role="table">
					<thead role="rowgroup">
						<tr role="row">
							<th role="columnheader"><?php esc_html_e( 'Título', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Categoria', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Status', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Traduções', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Data', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Ações', 'ibdmar' ); ?></th>
						</tr>
					</thead>
					<tbody role="rowgroup">
						<?php foreach ( $ibdmar_linhas as $ibdmar_linha ) : ?>
							<?php
							$ibdmar_n     = $ibdmar_linha['post'];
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
								<td data-label="<?php esc_attr_e( 'Traduções', 'ibdmar' ); ?>">
									<?php echo ibdmar_admin_celula_traducoes( $ibdmar_linha, $ibdmar_form_url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- montado e escapado em inc/admin-traducoes.php. ?>
								</td>
								<td data-label="<?php esc_attr_e( 'Data', 'ibdmar' ); ?>"><?php echo esc_html( mysql2date( get_option( 'date_format' ), $ibdmar_n->post_date ) ); ?></td>
								<td class="ibdmar-admin__actions" data-label="<?php esc_attr_e( 'Ações', 'ibdmar' ); ?>">
									<a href="<?php echo esc_url( home_url( '/administrativo/noticias/formulario/?post_id=' . $ibdmar_n->ID ) ); ?>"><?php esc_html_e( 'Editar', 'ibdmar' ); ?></a>
									<?php
									// "Traduzir agora": mesma ação (e mesmo handler) da listagem nativa do
									// wp-admin. Desde 2026-11-01 a condição mora em
									// ibdmar_admin_url_traduzir() (inc/admin-traducoes.php), para valer
									// igual em todas as listas do painel. E só aparece quando ainda falta
									// algum idioma: com os quatro prontos não há o que traduzir.
									$ibdmar_url_traduzir = empty( $ibdmar_linha['faltam'] ) ? '' : ibdmar_admin_url_traduzir( $ibdmar_n->ID );
									?>
									<?php if ( $ibdmar_url_traduzir ) : ?>
										<a href="<?php echo esc_url( $ibdmar_url_traduzir ); ?>"><?php esc_html_e( 'Traduzir agora', 'ibdmar' ); ?></a>
									<?php endif; ?>
									<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ibdmar_admin_noticia_delete&post_id=' . $ibdmar_n->ID ), 'ibdmar_admin_noticia_delete_' . $ibdmar_n->ID ) ); ?>" class="ibdmar-admin__delete-link" onclick="return confirm('<?php echo esc_js( trim( __( 'Mover esta notícia para a lixeira?', 'ibdmar' ) . ' ' . ibdmar_admin_aviso_exclusao( $ibdmar_linha ) ) ); ?>');"><?php esc_html_e( 'Excluir', 'ibdmar' ); ?></a>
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
