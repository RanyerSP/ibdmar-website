<?php
/**
 * Template Name: Administrativo — Associados
 *
 * Fila de aprovação de Associados — mesmo padrão de page-admin-noticias.php.
 * CPT real 'associado' do backend do Marcelo, criado pelo fluxo público
 * /cadastro/ (page-cadastro.php). Sem "+ Novo": cadastros só nascem pelo
 * formulário público (precisam de um usuário WP vinculado) — esta tela só
 * aprova/edita/recusa os que já existem. Mapeamento de status real em
 * inc/associado.php (mesma função usada por Minha Área).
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
	'post_type'      => 'associado',
	// (2026-10-21) 'draft' incluído: é o "Inativa" de inc/associado.php — sem
	// ele o filtro "Inativa" saía sempre vazio.
	'post_status'    => array( 'publish', 'pending', 'draft' ),
	'posts_per_page' => -1,
	'orderby'        => 'date',
	'order'          => 'DESC',
);
if ( $ibdmar_search ) {
	$ibdmar_query_args['s'] = $ibdmar_search;
}

$ibdmar_associados = get_posts( $ibdmar_query_args );

if ( $ibdmar_filtro ) {
	$ibdmar_associados = array_values(
		array_filter(
			$ibdmar_associados,
			function ( $ibdmar_a ) use ( $ibdmar_filtro ) {
				return ibdmar_associado_status_badge( $ibdmar_a )['class'] === $ibdmar_filtro;
			}
		)
	);
}

get_header( 'blank' );
?>
<div class="ibdmar-admin">
	<?php get_template_part( 'template-parts/admin/sidebar', null, array( 'active' => 'associados' ) ); ?>

	<main class="ibdmar-admin__main">
		<header class="ibdmar-admin__topbar">
			<h1><?php esc_html_e( 'Associados', 'ibdmar' ); ?></h1>
			<p class="ibdmar-admin__user"><?php echo esc_html( $ibdmar_current_user->display_name ); ?></p>
		</header>

		<?php
		// O aviso de falha de envio (inc/admin-uploads.php) toma o lugar da
		// mensagem de sucesso: dizer as duas coisas juntas faz o operador
		// acreditar na primeira e ir embora sem a imagem.
		if ( ! ibdmar_admin_aviso_falha_upload( __( 'O associado foi salvo, mas houve problema no envio:', 'ibdmar' ) ) ) :
			?>
			<?php if ( isset( $_GET['ibdmar_status'] ) ) : ?>
				<?php if ( 'salvo' === $_GET['ibdmar_status'] ) : ?>
					<div class="ibdmar-admin__notice ibdmar-admin__notice--success"><?php esc_html_e( 'Associado salvo com sucesso.', 'ibdmar' ); ?></div>
				<?php elseif ( 'excluido' === $_GET['ibdmar_status'] ) : ?>
					<div class="ibdmar-admin__notice ibdmar-admin__notice--success"><?php esc_html_e( 'Associado movido para a lixeira.', 'ibdmar' ); ?></div>
				<?php endif; ?>
			<?php endif; ?>
		<?php endif; ?>

		<form class="ibdmar-admin__toolbar" method="get" action="<?php echo esc_url( home_url( '/administrativo/associados/' ) ); ?>">
			<input type="search" name="busca" class="ibdmar-admin__search" placeholder="<?php esc_attr_e( 'Buscar associado…', 'ibdmar' ); ?>" value="<?php echo esc_attr( $ibdmar_search ); ?>">
			<select name="situacao" class="ibdmar-admin__select" onchange="this.form.submit()">
				<option value=""><?php esc_html_e( 'Todas as situações', 'ibdmar' ); ?></option>
				<option value="em-analise" <?php selected( $ibdmar_filtro, 'em-analise' ); ?>><?php esc_html_e( 'Em análise', 'ibdmar' ); ?></option>
				<option value="ativa" <?php selected( $ibdmar_filtro, 'ativa' ); ?>><?php esc_html_e( 'Ativa', 'ibdmar' ); ?></option>
				<option value="pendente" <?php selected( $ibdmar_filtro, 'pendente' ); ?>><?php esc_html_e( 'Pendente', 'ibdmar' ); ?></option>
				<option value="inativa" <?php selected( $ibdmar_filtro, 'inativa' ); ?>><?php esc_html_e( 'Inativa', 'ibdmar' ); ?></option>
			</select>
			<button type="submit" class="ibdmar-admin__btn ibdmar-admin__btn--ghost"><?php esc_html_e( 'Filtrar', 'ibdmar' ); ?></button>
		</form>

		<?php if ( $ibdmar_associados ) : ?>
			<div class="ibdmar-admin__table-wrap">
				<table class="ibdmar-admin__table" role="table">
					<thead role="rowgroup">
						<tr role="row">
							<th role="columnheader"><?php esc_html_e( 'Nome', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'E-mail', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Categoria', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Situação', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Cadastro', 'ibdmar' ); ?></th>
							<th role="columnheader"><?php esc_html_e( 'Ações', 'ibdmar' ); ?></th>
						</tr>
					</thead>
					<tbody role="rowgroup">
						<?php foreach ( $ibdmar_associados as $ibdmar_a ) : ?>
							<?php
							$ibdmar_badge     = ibdmar_associado_status_badge( $ibdmar_a );
							$ibdmar_categoria = get_field( 'categoria_associado', $ibdmar_a->ID, true );
							$ibdmar_user_id   = get_field( 'usuario_vinculado', $ibdmar_a->ID );
							$ibdmar_user_obj  = $ibdmar_user_id ? get_userdata( is_array( $ibdmar_user_id ) ? ( $ibdmar_user_id['ID'] ?? 0 ) : $ibdmar_user_id ) : false;
							?>
							<tr role="row">
								<td data-label="<?php esc_attr_e( 'Nome', 'ibdmar' ); ?>" class="ibdmar-admin__cell-nome"><?php echo esc_html( $ibdmar_a->post_title ? $ibdmar_a->post_title : __( '(sem nome)', 'ibdmar' ) ); ?></td>
								<td data-label="<?php esc_attr_e( 'E-mail', 'ibdmar' ); ?>"><?php echo $ibdmar_user_obj ? esc_html( $ibdmar_user_obj->user_email ) : '—'; ?></td>
								<td data-label="<?php esc_attr_e( 'Categoria', 'ibdmar' ); ?>"><?php echo $ibdmar_categoria ? esc_html( $ibdmar_categoria ) : '—'; ?></td>
								<td data-label="<?php esc_attr_e( 'Situação', 'ibdmar' ); ?>">
									<span class="ibdmar-admin__pill ibdmar-admin__pill--<?php echo esc_attr( $ibdmar_badge['class'] ); ?>">
										<?php echo esc_html( $ibdmar_badge['label'] ); ?>
									</span>
								</td>
								<td data-label="<?php esc_attr_e( 'Cadastro', 'ibdmar' ); ?>"><?php echo esc_html( mysql2date( get_option( 'date_format' ), $ibdmar_a->post_date ) ); ?></td>
								<td class="ibdmar-admin__actions" data-label="<?php esc_attr_e( 'Ações', 'ibdmar' ); ?>">
									<a href="<?php echo esc_url( home_url( '/administrativo/associados/formulario/?post_id=' . $ibdmar_a->ID ) ); ?>"><?php esc_html_e( 'Editar', 'ibdmar' ); ?></a>
									<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ibdmar_admin_associado_delete&post_id=' . $ibdmar_a->ID ), 'ibdmar_admin_associado_delete_' . $ibdmar_a->ID ) ); ?>" class="ibdmar-admin__delete-link" onclick="return confirm('<?php echo esc_js( __( 'Mover este associado para a lixeira?', 'ibdmar' ) ); ?>');"><?php esc_html_e( 'Excluir', 'ibdmar' ); ?></a>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php else : ?>
			<p class="ibdmar-admin__empty"><?php esc_html_e( 'Nenhum associado encontrado.', 'ibdmar' ); ?></p>
		<?php endif; ?>
	</main>
</div>
<?php
get_footer( 'blank' );
