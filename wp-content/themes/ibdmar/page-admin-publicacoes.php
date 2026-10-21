<?php
/**
 * Template Name: Administrativo — Publicações (Livros)
 *
 * Lista de Livros — mesmo padrão de page-admin-noticias.php. Rodada 1 do
 * novo ciclo de telas administrativas (Ranyer, 2026-08-22): reaproveita o
 * shell/CSS já validado em Notícias. Escopo desta primeira tela é só o tipo
 * "Livro" (decisão do Ranyer) — Podcast/Revista continuam na tela nativa do
 * wp-admin por enquanto, mesmo CPT real 'publicacao' do backend do Marcelo.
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
			'field'    => 'slug',
			'terms'    => 'livro',
		),
	),
);
if ( $ibdmar_search ) {
	$ibdmar_query_args['s'] = $ibdmar_search;
}

$ibdmar_livros = get_posts( $ibdmar_query_args );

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

		<p class="ibdmar-admin__field-hint"><?php esc_html_e( 'Por enquanto esta tela cobre só os Livros do catálogo. Podcast e Revista continuam em Publicações → wp-admin.', 'ibdmar' ); ?></p>

		<form class="ibdmar-admin__toolbar" method="get" action="<?php echo esc_url( home_url( '/administrativo/publicacoes/' ) ); ?>">
			<input type="search" name="busca" class="ibdmar-admin__search" placeholder="<?php esc_attr_e( 'Buscar livro…', 'ibdmar' ); ?>" value="<?php echo esc_attr( $ibdmar_search ); ?>">
			<button type="submit" class="ibdmar-admin__btn ibdmar-admin__btn--ghost"><?php esc_html_e( 'Filtrar', 'ibdmar' ); ?></button>
			<a class="ibdmar-admin__btn ibdmar-admin__btn--primary ibdmar-admin__toolbar-cta" href="<?php echo esc_url( home_url( '/administrativo/publicacoes/formulario/' ) ); ?>"><?php esc_html_e( '+ Novo Livro', 'ibdmar' ); ?></a>
		</form>

		<?php if ( $ibdmar_livros ) : ?>
			<div class="ibdmar-admin__table-wrap">
				<table class="ibdmar-admin__table" role="table">
					<thead role="rowgroup">
						<tr role="row">
							<th role="columnheader"><?php esc_html_e( 'Capa', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Título', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Autor', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'PDF', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Status', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Data', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Ações', 'ibdmar' ); ?></th>
						</tr>
					</thead>
					<tbody role="rowgroup">
						<?php foreach ( $ibdmar_livros as $ibdmar_l ) : ?>
							<?php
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
								<td data-label="<?php esc_attr_e( 'Data', 'ibdmar' ); ?>"><?php echo esc_html( mysql2date( get_option( 'date_format' ), $ibdmar_l->post_date ) ); ?></td>
								<td class="ibdmar-admin__actions" data-label="<?php esc_attr_e( 'Ações', 'ibdmar' ); ?>">
									<a href="<?php echo esc_url( home_url( '/administrativo/publicacoes/formulario/?post_id=' . $ibdmar_l->ID ) ); ?>"><?php esc_html_e( 'Editar', 'ibdmar' ); ?></a>
									<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ibdmar_admin_publicacao_delete&post_id=' . $ibdmar_l->ID ), 'ibdmar_admin_publicacao_delete_' . $ibdmar_l->ID ) ); ?>" class="ibdmar-admin__delete-link" onclick="return confirm('<?php echo esc_js( __( 'Mover este livro para a lixeira?', 'ibdmar' ) ); ?>');"><?php esc_html_e( 'Excluir', 'ibdmar' ); ?></a>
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
