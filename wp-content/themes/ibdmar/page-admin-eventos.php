<?php
/**
 * Template Name: Administrativo — Eventos
 *
 * Lista de Eventos (Congressos) — mesmo padrão de page-admin-noticias.php.
 * CPT real 'evento' do backend do Marcelo. Rodada 2 do ciclo de telas
 * administrativas (Ranyer, 2026-08-22/23).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! is_user_logged_in() || ! current_user_can( 'edit_posts' ) ) {
	wp_safe_redirect( home_url( '/administrativo/' ) );
	exit;
}

$ibdmar_current_user = wp_get_current_user();

$ibdmar_search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';

$ibdmar_query_args = array(
	'post_type'      => 'evento',
	'post_status'    => array( 'publish', 'draft' ),
	'posts_per_page' => -1,
	'orderby'        => 'date',
	'order'          => 'DESC',
	'lang'           => '',
);
if ( $ibdmar_search ) {
	$ibdmar_query_args['s'] = $ibdmar_search;
}

$ibdmar_eventos = get_posts( $ibdmar_query_args );

get_header( 'blank' );
?>
<div class="ibdmar-admin">
	<?php get_template_part( 'template-parts/admin/sidebar', null, array( 'active' => 'eventos' ) ); ?>

	<main class="ibdmar-admin__main">
		<header class="ibdmar-admin__topbar">
			<h1><?php esc_html_e( 'Eventos', 'ibdmar' ); ?></h1>
			<p class="ibdmar-admin__user"><?php echo esc_html( $ibdmar_current_user->display_name ); ?></p>
		</header>

		<?php
		// O aviso de falha de envio (inc/admin-uploads.php) toma o lugar da
		// mensagem de sucesso: dizer as duas coisas juntas faz o operador
		// acreditar na primeira e ir embora sem a imagem.
		if ( ! ibdmar_admin_aviso_falha_upload( __( 'O evento foi salvo, mas houve problema no envio:', 'ibdmar' ) ) ) :
			?>
			<?php if ( isset( $_GET['ibdmar_status'] ) ) : ?>
				<?php if ( 'salvo' === $_GET['ibdmar_status'] ) : ?>
					<div class="ibdmar-admin__notice ibdmar-admin__notice--success"><?php esc_html_e( 'Evento salvo com sucesso.', 'ibdmar' ); ?></div>
				<?php elseif ( 'excluido' === $_GET['ibdmar_status'] ) : ?>
					<div class="ibdmar-admin__notice ibdmar-admin__notice--success"><?php esc_html_e( 'Evento movido para a lixeira.', 'ibdmar' ); ?></div>
				<?php endif; ?>
			<?php endif; ?>
		<?php endif; ?>

		<form class="ibdmar-admin__toolbar" method="get" action="<?php echo esc_url( home_url( '/administrativo/eventos/' ) ); ?>">
			<input type="search" name="s" class="ibdmar-admin__search" placeholder="<?php esc_attr_e( 'Buscar evento…', 'ibdmar' ); ?>" value="<?php echo esc_attr( $ibdmar_search ); ?>">
			<button type="submit" class="ibdmar-admin__btn ibdmar-admin__btn--ghost"><?php esc_html_e( 'Filtrar', 'ibdmar' ); ?></button>
			<a class="ibdmar-admin__btn ibdmar-admin__btn--primary ibdmar-admin__toolbar-cta" href="<?php echo esc_url( home_url( '/administrativo/eventos/formulario/' ) ); ?>"><?php esc_html_e( '+ Novo Evento', 'ibdmar' ); ?></a>
		</form>

		<?php if ( $ibdmar_eventos ) : ?>
			<div class="ibdmar-admin__table-wrap">
				<table class="ibdmar-admin__table" role="table">
					<thead role="rowgroup">
						<tr role="row">
							<th role="columnheader"><?php esc_html_e( 'Capa', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Título', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Local', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Data', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Fotos', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Status', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Ações', 'ibdmar' ); ?></th>
						</tr>
					</thead>
					<tbody role="rowgroup">
						<?php foreach ( $ibdmar_eventos as $ibdmar_ev ) : ?>
							<?php
							$ibdmar_local_val    = get_field( 'local', $ibdmar_ev->ID );
							$ibdmar_data_inicio  = get_field( 'data_inicio', $ibdmar_ev->ID );
							$ibdmar_capa_id      = get_post_thumbnail_id( $ibdmar_ev->ID );
							$ibdmar_galeria_qtd  = count( get_attached_media( 'image', $ibdmar_ev->ID ) );
							?>
							<tr role="row">
								<td data-label="<?php esc_attr_e( 'Capa', 'ibdmar' ); ?>" class="ibdmar-admin__cell-midia">
									<?php if ( $ibdmar_capa_id ) : ?>
										<?php echo wp_get_attachment_image( $ibdmar_capa_id, array( 56, 56 ), false, array( 'class' => 'ibdmar-admin__table-thumb' ) ); ?>
									<?php else : ?>
										—
									<?php endif; ?>
								</td>
								<td data-label="<?php esc_attr_e( 'Título', 'ibdmar' ); ?>" class="ibdmar-admin__cell-nome"><?php echo esc_html( $ibdmar_ev->post_title ? $ibdmar_ev->post_title : __( '(sem título)', 'ibdmar' ) ); ?></td>
								<td data-label="<?php esc_attr_e( 'Local', 'ibdmar' ); ?>"><?php echo esc_html( $ibdmar_local_val ? $ibdmar_local_val : '—' ); ?></td>
								<td data-label="<?php esc_attr_e( 'Data', 'ibdmar' ); ?>"><?php echo esc_html( $ibdmar_data_inicio ? date_i18n( get_option( 'date_format' ), strtotime( $ibdmar_data_inicio ) ) : '—' ); ?></td>
								<td data-label="<?php esc_attr_e( 'Fotos', 'ibdmar' ); ?>"><?php echo esc_html( $ibdmar_galeria_qtd ); ?></td>
								<td data-label="<?php esc_attr_e( 'Status', 'ibdmar' ); ?>">
									<span class="ibdmar-admin__pill ibdmar-admin__pill--<?php echo esc_attr( $ibdmar_ev->post_status ); ?>">
										<?php echo 'publish' === $ibdmar_ev->post_status ? esc_html__( 'Publicado', 'ibdmar' ) : esc_html__( 'Rascunho', 'ibdmar' ); ?>
									</span>
								</td>
								<td class="ibdmar-admin__actions" data-label="<?php esc_attr_e( 'Ações', 'ibdmar' ); ?>">
									<a href="<?php echo esc_url( home_url( '/administrativo/eventos/formulario/?post_id=' . $ibdmar_ev->ID ) ); ?>"><?php esc_html_e( 'Editar', 'ibdmar' ); ?></a>
									<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ibdmar_admin_evento_delete&post_id=' . $ibdmar_ev->ID ), 'ibdmar_admin_evento_delete_' . $ibdmar_ev->ID ) ); ?>" class="ibdmar-admin__delete-link" onclick="return confirm('<?php echo esc_js( __( 'Mover este evento para a lixeira?', 'ibdmar' ) ); ?>');"><?php esc_html_e( 'Excluir', 'ibdmar' ); ?></a>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php else : ?>
			<p class="ibdmar-admin__empty"><?php esc_html_e( 'Nenhum evento cadastrado ainda.', 'ibdmar' ); ?></p>
		<?php endif; ?>
	</main>
</div>
<?php
get_footer( 'blank' );
