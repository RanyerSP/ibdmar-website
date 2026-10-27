<?php
/**
 * Template Name: Administrativo — Mensagens de Contato
 *
 * Caixa de entrada do Fale Conosco — mesmo padrão de page-admin-noticias.php.
 * CPT privado real 'mensagem_contato' (inc/post-types.php), alimentado só
 * pelo formulário público (inc/contact-form.php) — sem "+ Nova", é uma caixa
 * de entrada, não um editor de conteúdo. Alimenta o mesmo alerta ">48h sem
 * resposta" do Dashboard (campo 'respondida').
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
$ibdmar_filtro = isset( $_GET['situacao'] ) ? sanitize_text_field( wp_unslash( $_GET['situacao'] ) ) : '';

$ibdmar_query_args = array(
	'post_type'      => 'mensagem_contato',
	'post_status'    => 'publish',
	'posts_per_page' => -1,
	'orderby'        => 'date',
	'order'          => 'DESC',
);
if ( $ibdmar_search ) {
	$ibdmar_query_args['s'] = $ibdmar_search;
}
if ( 'pendente' === $ibdmar_filtro ) {
	$ibdmar_query_args['meta_query'] = array( array( 'key' => 'respondida', 'value' => '1', 'compare' => '!=' ) );
} elseif ( 'respondida' === $ibdmar_filtro ) {
	$ibdmar_query_args['meta_query'] = array( array( 'key' => 'respondida', 'value' => '1', 'compare' => '==' ) );
}

$ibdmar_mensagens = get_posts( $ibdmar_query_args );

get_header( 'blank' );
?>
<div class="ibdmar-admin">
	<?php get_template_part( 'template-parts/admin/sidebar', null, array( 'active' => 'mensagens' ) ); ?>

	<main class="ibdmar-admin__main">
		<header class="ibdmar-admin__topbar">
			<h1><?php esc_html_e( 'Mensagens de Contato', 'ibdmar' ); ?></h1>
			<p class="ibdmar-admin__user"><?php echo esc_html( $ibdmar_current_user->display_name ); ?></p>
		</header>

		<?php if ( isset( $_GET['ibdmar_status'] ) ) : ?>
			<?php if ( 'salvo' === $_GET['ibdmar_status'] ) : ?>
				<div class="ibdmar-admin__notice ibdmar-admin__notice--success"><?php esc_html_e( 'Mensagem atualizada.', 'ibdmar' ); ?></div>
			<?php elseif ( 'excluido' === $_GET['ibdmar_status'] ) : ?>
				<div class="ibdmar-admin__notice ibdmar-admin__notice--success"><?php esc_html_e( 'Mensagem movida para a lixeira.', 'ibdmar' ); ?></div>
			<?php endif; ?>
		<?php endif; ?>

		<form class="ibdmar-admin__toolbar" method="get" action="<?php echo esc_url( home_url( '/administrativo/mensagens/' ) ); ?>">
			<input type="search" name="busca" class="ibdmar-admin__search" placeholder="<?php esc_attr_e( 'Buscar por assunto…', 'ibdmar' ); ?>" value="<?php echo esc_attr( $ibdmar_search ); ?>">
			<select name="situacao" class="ibdmar-admin__select" onchange="this.form.submit()">
				<option value=""><?php esc_html_e( 'Todas', 'ibdmar' ); ?></option>
				<option value="pendente" <?php selected( $ibdmar_filtro, 'pendente' ); ?>><?php esc_html_e( 'Sem resposta', 'ibdmar' ); ?></option>
				<option value="respondida" <?php selected( $ibdmar_filtro, 'respondida' ); ?>><?php esc_html_e( 'Respondida', 'ibdmar' ); ?></option>
			</select>
			<button type="submit" class="ibdmar-admin__btn ibdmar-admin__btn--ghost"><?php esc_html_e( 'Filtrar', 'ibdmar' ); ?></button>
		</form>

		<?php if ( $ibdmar_mensagens ) : ?>
			<div class="ibdmar-admin__table-wrap">
				<table class="ibdmar-admin__table" role="table">
					<thead role="rowgroup">
						<tr role="row">
							<th role="columnheader"><?php esc_html_e( 'Nome', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Assunto', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Data', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Status', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Ações', 'ibdmar' ); ?></th>
						</tr>
					</thead>
					<tbody role="rowgroup">
						<?php foreach ( $ibdmar_mensagens as $ibdmar_m ) : ?>
							<?php
							$ibdmar_nome_val = get_field( 'nome', $ibdmar_m->ID );
							$ibdmar_assunto  = get_field( 'assunto', $ibdmar_m->ID );
							$ibdmar_respondida_val = get_field( 'respondida', $ibdmar_m->ID );
							?>
							<tr role="row">
								<td data-label="<?php esc_attr_e( 'Nome', 'ibdmar' ); ?>" class="ibdmar-admin__cell-nome"><?php echo esc_html( $ibdmar_nome_val ? $ibdmar_nome_val : '—' ); ?></td>
								<td data-label="<?php esc_attr_e( 'Assunto', 'ibdmar' ); ?>"><?php echo esc_html( $ibdmar_assunto ? $ibdmar_assunto : '—' ); ?></td>
								<td data-label="<?php esc_attr_e( 'Data', 'ibdmar' ); ?>"><?php echo esc_html( mysql2date( get_option( 'date_format' ), $ibdmar_m->post_date ) ); ?></td>
								<td data-label="<?php esc_attr_e( 'Status', 'ibdmar' ); ?>">
									<span class="ibdmar-admin__pill ibdmar-admin__pill--<?php echo esc_attr( $ibdmar_respondida_val ? 'ativa' : 'pendente' ); ?>">
										<?php echo $ibdmar_respondida_val ? esc_html__( 'Respondida', 'ibdmar' ) : esc_html__( 'Sem resposta', 'ibdmar' ); ?>
									</span>
								</td>
								<td class="ibdmar-admin__actions" data-label="<?php esc_attr_e( 'Ações', 'ibdmar' ); ?>">
									<a href="<?php echo esc_url( home_url( '/administrativo/mensagens/formulario/?post_id=' . $ibdmar_m->ID ) ); ?>"><?php esc_html_e( 'Ver', 'ibdmar' ); ?></a>
									<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ibdmar_admin_mensagem_delete&post_id=' . $ibdmar_m->ID ), 'ibdmar_admin_mensagem_delete_' . $ibdmar_m->ID ) ); ?>" class="ibdmar-admin__delete-link" onclick="return confirm('<?php echo esc_js( __( 'Mover esta mensagem para a lixeira?', 'ibdmar' ) ); ?>');"><?php esc_html_e( 'Excluir', 'ibdmar' ); ?></a>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php else : ?>
			<p class="ibdmar-admin__empty"><?php esc_html_e( 'Nenhuma mensagem encontrada.', 'ibdmar' ); ?></p>
		<?php endif; ?>
	</main>
</div>
<?php
get_footer( 'blank' );
