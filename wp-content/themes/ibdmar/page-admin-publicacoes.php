<?php
/**
 * Template Name: Administrativo — Publicações (Livros)
 *
 * Lista de Livros — mesmo padrão de page-admin-noticias.php. Rodada 1 do
 * novo ciclo de telas administrativas (Ranyer, 2026-08-22): reaproveita o
 * shell/CSS já validado em Notícias. Escopo desta primeira tela é só o tipo
 * "Livro" (decisão do Ranyer). O Podcast ganhou tela própria logo depois
 * (page-admin-podcast.php); só a Revista continua na tela nativa do wp-admin,
 * mesmo CPT real 'publicacao' do backend do Marcelo.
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

$ibdmar_query_args = array(
	'post_type'      => 'publicacao',
	'post_status'    => array( 'publish', 'draft' ),
	'posts_per_page' => -1,
	'orderby'        => 'date',
	'order'          => 'DESC',
	'lang'           => '',
	'tax_query'      => array(
		array(
			'taxonomy' => 'tipo_publicacao',
			// (2026-11-02) Era 'field' => 'slug' com 'livro': o Polylang resolve
			// o slug pelo idioma da requisição, então o 'lang' => '' acima
			// pedia todos os idiomas e a tax_query devolvia só o português —
			// as versões em inglês, espanhol e francês não apareciam, nem no
			// filtro "Só em <idioma>". Mesmo bug já corrigido no site público
			// (ver o topo de page-livros.php). Agora vão os IDs do termo nos
			// quatro idiomas.
			'field'    => 'term_id',
			'terms'    => ibdmar_admin_termos_todos_idiomas( 'tipo_publicacao', 'livro' ),
		),
	),
);
if ( $ibdmar_search ) {
	$ibdmar_query_args['s'] = $ibdmar_search;
}

$ibdmar_livros = get_posts( $ibdmar_query_args );

// (2026-11-01) Uma linha por livro, não uma por idioma: a consulta traz os 4
// idiomas ('lang' => '' acima) e as traduções apareciam como linhas repetidas,
// sem nada que dissesse que eram o mesmo livro. Ver inc/admin-traducoes.php.
$ibdmar_filtro_idioma = ibdmar_admin_filtro_idioma();
$ibdmar_linhas        = ibdmar_admin_linhas_por_traducao( $ibdmar_livros, $ibdmar_filtro_idioma );
$ibdmar_form_url      = home_url( '/administrativo/publicacoes/formulario/' );
$ibdmar_com_idioma    = count( ibdmar_admin_idiomas() ) > 1;

get_header( 'blank' );
?>
<div class="ibdmar-admin">
	<?php get_template_part( 'template-parts/admin/sidebar', null, array( 'active' => 'publicacoes' ) ); ?>

	<main class="ibdmar-admin__main">
		<header class="ibdmar-admin__topbar">
			<h1><?php esc_html_e( 'Publicações — Livros', 'ibdmar' ); ?></h1>
			<p class="ibdmar-admin__user"><?php echo esc_html( $ibdmar_current_user->display_name ); ?></p>
		</header>

		<?php
		// O aviso de falha de envio (inc/admin-uploads.php) toma o lugar da
		// mensagem de sucesso: dizer as duas coisas juntas faz o operador
		// acreditar na primeira e ir embora sem a imagem.
		if ( ! ibdmar_admin_aviso_falha_upload( __( 'O livro foi salvo, mas houve problema no envio:', 'ibdmar' ) ) ) :
			?>
			<?php if ( isset( $_GET['ibdmar_status'] ) ) : ?>
				<?php if ( 'salvo' === $_GET['ibdmar_status'] ) : ?>
					<div class="ibdmar-admin__notice ibdmar-admin__notice--success"><?php esc_html_e( 'Livro salvo com sucesso.', 'ibdmar' ); ?></div>
				<?php elseif ( 'excluido' === $_GET['ibdmar_status'] ) : ?>
					<div class="ibdmar-admin__notice ibdmar-admin__notice--success"><?php esc_html_e( 'Livro movido para a lixeira.', 'ibdmar' ); ?></div>
				<?php endif; ?>
			<?php endif; ?>
		<?php endif; ?>

		<p class="ibdmar-admin__field-hint"><?php esc_html_e( 'Esta tela cobre os Livros do catálogo. Os episódios ficam em Podcast Ao Mar!, no menu ao lado; a Revista continua em Publicações → wp-admin.', 'ibdmar' ); ?></p>

		<form class="ibdmar-admin__toolbar" method="get" action="<?php echo esc_url( home_url( '/administrativo/publicacoes/' ) ); ?>">
			<input type="search" name="busca" class="ibdmar-admin__search" placeholder="<?php esc_attr_e( 'Buscar livro…', 'ibdmar' ); ?>" value="<?php echo esc_attr( $ibdmar_search ); ?>">
			<?php ibdmar_admin_campo_filtro_idioma( $ibdmar_filtro_idioma ); ?>
			<button type="submit" class="ibdmar-admin__btn ibdmar-admin__btn--ghost"><?php esc_html_e( 'Filtrar', 'ibdmar' ); ?></button>
			<a class="ibdmar-admin__btn ibdmar-admin__btn--primary ibdmar-admin__toolbar-cta" href="<?php echo esc_url( home_url( '/administrativo/publicacoes/formulario/' ) ); ?>"><?php esc_html_e( '+ Novo Livro', 'ibdmar' ); ?></a>
		</form>

		<?php ibdmar_admin_resumo_traducoes( $ibdmar_linhas, $ibdmar_filtro_idioma ); ?>

		<?php if ( $ibdmar_linhas ) : ?>
			<div class="ibdmar-admin__table-wrap">
				<table class="ibdmar-admin__table" role="table">
					<thead role="rowgroup">
						<tr role="row">
							<th role="columnheader"><?php esc_html_e( 'Capa', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Título', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Autor', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'PDF', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Status', 'ibdmar' ); ?></th>
							<?php if ( $ibdmar_com_idioma ) : ?>
								<th role="columnheader"><?php esc_html_e( 'Traduções', 'ibdmar' ); ?></th>
							<?php endif; ?>
							<th role="columnheader"><?php esc_html_e( 'Data', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Ações', 'ibdmar' ); ?></th>
						</tr>
					</thead>
					<tbody role="rowgroup">
						<?php foreach ( $ibdmar_linhas as $ibdmar_linha ) : ?>
							<?php
							$ibdmar_l         = $ibdmar_linha['post'];
							$ibdmar_autor_val = get_field( 'autor', $ibdmar_l->ID );
							$ibdmar_pdf_val   = get_field( 'arquivo_pdf', $ibdmar_l->ID );
							$ibdmar_capa_id   = get_post_thumbnail_id( $ibdmar_l->ID );
							?>
							<tr role="row">
								<td data-label="<?php esc_attr_e( 'Capa', 'ibdmar' ); ?>" class="ibdmar-admin__cell-midia">
									<?php if ( $ibdmar_capa_id ) : ?>
										<?php echo wp_get_attachment_image( $ibdmar_capa_id, array( 40, 56 ), false, array( 'class' => 'ibdmar-admin__table-thumb' ) ); ?>
									<?php else : ?>
										—
									<?php endif; ?>
								</td>
								<td data-label="<?php esc_attr_e( 'Título', 'ibdmar' ); ?>" class="ibdmar-admin__cell-nome"><?php echo esc_html( $ibdmar_l->post_title ? $ibdmar_l->post_title : __( '(sem título)', 'ibdmar' ) ); ?></td>
								<td data-label="<?php esc_attr_e( 'Autor', 'ibdmar' ); ?>"><?php echo esc_html( $ibdmar_autor_val ? $ibdmar_autor_val : '—' ); ?></td>
								<td data-label="<?php esc_attr_e( 'PDF', 'ibdmar' ); ?>"><?php echo $ibdmar_pdf_val ? esc_html__( 'Sim', 'ibdmar' ) : '—'; ?></td>
								<td data-label="<?php esc_attr_e( 'Status', 'ibdmar' ); ?>">
									<span class="ibdmar-admin__pill ibdmar-admin__pill--<?php echo esc_attr( $ibdmar_l->post_status ); ?>">
										<?php echo 'publish' === $ibdmar_l->post_status ? esc_html__( 'Publicado', 'ibdmar' ) : esc_html__( 'Rascunho', 'ibdmar' ); ?>
									</span>
								</td>
								<?php if ( $ibdmar_com_idioma ) : ?>
									<td data-label="<?php esc_attr_e( 'Traduções', 'ibdmar' ); ?>">
										<?php echo ibdmar_admin_celula_traducoes( $ibdmar_linha, $ibdmar_form_url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- montado e escapado em inc/admin-traducoes.php. ?>
									</td>
								<?php endif; ?>
								<td data-label="<?php esc_attr_e( 'Data', 'ibdmar' ); ?>"><?php echo esc_html( mysql2date( get_option( 'date_format' ), $ibdmar_l->post_date ) ); ?></td>
								<td class="ibdmar-admin__actions" data-label="<?php esc_attr_e( 'Ações', 'ibdmar' ); ?>">
									<a href="<?php echo esc_url( home_url( '/administrativo/publicacoes/formulario/?post_id=' . $ibdmar_l->ID ) ); ?>"><?php esc_html_e( 'Editar', 'ibdmar' ); ?></a>
									<?php $ibdmar_url_traduzir = empty( $ibdmar_linha['faltam'] ) ? '' : ibdmar_admin_url_traduzir( $ibdmar_l->ID ); ?>
									<?php if ( $ibdmar_url_traduzir ) : ?>
										<a href="<?php echo esc_url( $ibdmar_url_traduzir ); ?>"><?php esc_html_e( 'Traduzir agora', 'ibdmar' ); ?></a>
									<?php endif; ?>
									<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ibdmar_admin_publicacao_delete&post_id=' . $ibdmar_l->ID ), 'ibdmar_admin_publicacao_delete_' . $ibdmar_l->ID ) ); ?>" class="ibdmar-admin__delete-link" onclick="return confirm('<?php echo esc_js( trim( __( 'Mover este livro para a lixeira?', 'ibdmar' ) . ' ' . ibdmar_admin_aviso_exclusao( $ibdmar_linha ) ) ); ?>');"><?php esc_html_e( 'Excluir', 'ibdmar' ); ?></a>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php else : ?>
			<p class="ibdmar-admin__empty"><?php esc_html_e( 'Nenhum livro cadastrado ainda.', 'ibdmar' ); ?></p>
		<?php endif; ?>
	</main>
</div>
<?php
get_footer( 'blank' );
