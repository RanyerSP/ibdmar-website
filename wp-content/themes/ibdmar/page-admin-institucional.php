<?php
/**
 * Template Name: Administrativo — Institucional
 *
 * Lista compartilhada dos 6 CPTs simples (Diretoria, Conselho Fiscal,
 * Apoios Permanentes, Memoriais, Áreas de Atuação, Benefícios de
 * Associado) — config em inc/admin-institucional.php. ?tipo= escolhe qual
 * CPT mostrar; abas no topo trocam entre eles.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! ibdmar_pode_usar_painel() ) {
	wp_safe_redirect( home_url( '/administrativo/' ) );
	exit;
}

$ibdmar_current_user = wp_get_current_user();
$ibdmar_config        = ibdmar_institucional_config();
$ibdmar_tipo          = isset( $_GET['tipo'] ) ? sanitize_key( wp_unslash( $_GET['tipo'] ) ) : 'diretoria';

if ( ! isset( $ibdmar_config[ $ibdmar_tipo ] ) ) {
	$ibdmar_tipo = 'diretoria';
}

$ibdmar_tipo_config = $ibdmar_config[ $ibdmar_tipo ];

$ibdmar_query_args = array(
	'post_type'      => $ibdmar_tipo,
	'posts_per_page' => -1,
	// (2026-11-01) 'lang' => '': traz as versões de todos os idiomas. Sem
	// isso o Polylang entregava só as em português (o idioma da página do
	// painel), e as traduções — que existem e vão para o site — não tinham
	// como ser abertas daqui. A lista continua com uma linha por registro:
	// as versões são juntadas num grupo só, e a coluna "Traduções" leva a
	// cada uma. Ver inc/admin-traducoes.php.
	'lang'           => '',
);
$ibdmar_query_args['orderby'] = 'title';
$ibdmar_query_args['order']   = 'ASC';

$ibdmar_itens = get_posts( $ibdmar_query_args );

// Pela 'ordem' em PHP, não por meta_key: registro sem o campo sumia da
// lista e não dava nem para achá-lo (ver ibdmar_ordenar_por_ordem()).
if ( $ibdmar_tipo_config['has_ordem'] ) {
	$ibdmar_itens = ibdmar_ordenar_por_ordem( $ibdmar_itens );
}

// (2026-11-01) Uma linha por registro, com os outros idiomas em selos ao
// lado. Ver inc/admin-traducoes.php.
$ibdmar_filtro_idioma = ibdmar_admin_filtro_idioma();
$ibdmar_linhas        = ibdmar_admin_linhas_por_traducao( $ibdmar_itens, $ibdmar_filtro_idioma );
$ibdmar_form_url      = home_url( '/administrativo/institucional/formulario/?tipo=' . $ibdmar_tipo );
$ibdmar_com_idioma    = count( ibdmar_admin_idiomas() ) > 1;

// (2026-10-21) Textos longos (homenagem, trajetória do Memorial) não cabem
// numa célula de tabela: a lista mostra só os campos curtos.
$ibdmar_campos_lista = array_values(
	array_filter(
		$ibdmar_tipo_config['fields'],
		function ( $ibdmar_field ) {
			return ! in_array( $ibdmar_field['type'], array( 'textarea', 'wysiwyg' ), true );
		}
	)
);

get_header( 'blank' );
?>
<div class="ibdmar-admin">
	<?php get_template_part( 'template-parts/admin/sidebar', null, array( 'active' => 'institucional' ) ); ?>

	<main class="ibdmar-admin__main">
		<header class="ibdmar-admin__topbar">
			<h1><?php esc_html_e( 'Institucional', 'ibdmar' ); ?></h1>
			<p class="ibdmar-admin__user"><?php echo esc_html( $ibdmar_current_user->display_name ); ?></p>
		</header>

		<nav class="ibdmar-admin__subtabs">
			<?php foreach ( $ibdmar_config as $ibdmar_tipo_key => $ibdmar_tipo_item ) : ?>
				<a class="ibdmar-admin__subtab<?php echo $ibdmar_tipo_key === $ibdmar_tipo ? ' is-active' : ''; ?>" href="<?php echo esc_url( home_url( '/administrativo/institucional/?tipo=' . $ibdmar_tipo_key ) ); ?>"><?php echo esc_html( $ibdmar_tipo_item['label'] ); ?></a>
			<?php endforeach; ?>
		</nav>

		<?php
		// O aviso de falha de envio (inc/admin-uploads.php) toma o lugar da
		// mensagem de sucesso: dizer as duas coisas juntas faz o operador
		// acreditar na primeira e ir embora sem a imagem.
		if ( ! ibdmar_admin_aviso_falha_upload( __( 'O registro foi salvo, mas houve problema no envio:', 'ibdmar' ) ) ) :
			?>
			<?php if ( isset( $_GET['ibdmar_status'] ) ) : ?>
				<?php if ( 'salvo' === $_GET['ibdmar_status'] ) : ?>
					<div class="ibdmar-admin__notice ibdmar-admin__notice--success"><?php esc_html_e( 'Salvo com sucesso.', 'ibdmar' ); ?></div>
				<?php elseif ( 'excluido' === $_GET['ibdmar_status'] ) : ?>
					<div class="ibdmar-admin__notice ibdmar-admin__notice--success"><?php esc_html_e( 'Movido para a lixeira.', 'ibdmar' ); ?></div>
				<?php endif; ?>
			<?php endif; ?>
		<?php endif; ?>

		<form class="ibdmar-admin__toolbar" method="get" action="<?php echo esc_url( home_url( '/administrativo/institucional/' ) ); ?>">
			<input type="hidden" name="tipo" value="<?php echo esc_attr( $ibdmar_tipo ); ?>">
			<?php ibdmar_admin_campo_filtro_idioma( $ibdmar_filtro_idioma ); ?>
			<a class="ibdmar-admin__btn ibdmar-admin__btn--primary ibdmar-admin__toolbar-cta" href="<?php echo esc_url( home_url( '/administrativo/institucional/formulario/?tipo=' . $ibdmar_tipo ) ); ?>">+ <?php echo esc_html( sprintf( __( 'Novo(a) %s', 'ibdmar' ), $ibdmar_tipo_config['label_singular'] ) ); ?></a>
		</form>

		<?php ibdmar_admin_resumo_traducoes( $ibdmar_linhas, $ibdmar_filtro_idioma ); ?>

		<?php if ( $ibdmar_linhas ) : ?>
			<div class="ibdmar-admin__table-wrap">
				<table class="ibdmar-admin__table" role="table">
					<thead role="rowgroup">
						<tr role="row">
							<?php if ( $ibdmar_tipo_config['thumbnail'] ) : ?>
								<th role="columnheader"><?php esc_html_e( 'Capa', 'ibdmar' ); ?></th>
							<?php endif; ?>
							<th role="columnheader"><?php esc_html_e( 'Título', 'ibdmar' ); ?></th>
							<?php foreach ( $ibdmar_campos_lista as $ibdmar_field ) : ?>
								<th role="columnheader"><?php echo esc_html( $ibdmar_field['label'] ); ?></th>
							<?php endforeach; ?>
							<?php if ( $ibdmar_tipo_config['has_ordem'] ) : ?>
								<th role="columnheader"><?php esc_html_e( 'Ordem', 'ibdmar' ); ?></th>
							<?php endif; ?>
							<?php if ( $ibdmar_com_idioma ) : ?>
								<th role="columnheader"><?php esc_html_e( 'Traduções', 'ibdmar' ); ?></th>
							<?php endif; ?>
							<th role="columnheader"><?php esc_html_e( 'Ações', 'ibdmar' ); ?></th>
						</tr>
					</thead>
					<tbody role="rowgroup">
						<?php foreach ( $ibdmar_linhas as $ibdmar_linha ) : ?>
							<?php $ibdmar_item = $ibdmar_linha['post']; ?>
							<tr role="row">
								<?php if ( $ibdmar_tipo_config['thumbnail'] ) : ?>
									<td data-label="<?php esc_attr_e( 'Capa', 'ibdmar' ); ?>" class="ibdmar-admin__cell-midia">
										<?php if ( has_post_thumbnail( $ibdmar_item->ID ) ) : ?>
											<?php echo get_the_post_thumbnail( $ibdmar_item->ID, array( 40, 40 ), array( 'class' => 'ibdmar-admin__table-thumb' ) ); ?>
										<?php else : ?>
											—
										<?php endif; ?>
									</td>
								<?php endif; ?>
								<td data-label="<?php esc_attr_e( 'Título', 'ibdmar' ); ?>" class="ibdmar-admin__cell-nome"><?php echo esc_html( $ibdmar_item->post_title ? $ibdmar_item->post_title : __( '(sem título)', 'ibdmar' ) ); ?></td>
								<?php foreach ( $ibdmar_campos_lista as $ibdmar_field ) : ?>
									<?php
									$ibdmar_val = get_field( $ibdmar_field['name'], $ibdmar_item->ID, true );
									if ( ! $ibdmar_val && ! empty( $ibdmar_field['fallback'] ) ) {
										$ibdmar_val = get_field( $ibdmar_field['fallback'], $ibdmar_item->ID, true );
									}
									?>
									<td data-label="<?php echo esc_attr( $ibdmar_field['label'] ); ?>">
										<?php if ( 'date' === $ibdmar_field['type'] ) : ?>
											<?php echo $ibdmar_val ? esc_html( date_i18n( get_option( 'date_format' ), strtotime( $ibdmar_val ) ) ) : '—'; ?>
										<?php elseif ( 'file' === $ibdmar_field['type'] ) : ?>
											<?php echo $ibdmar_val ? esc_html__( 'Sim', 'ibdmar' ) : '—'; ?>
										<?php else : ?>
											<?php echo $ibdmar_val ? esc_html( is_array( $ibdmar_val ) ? implode( ', ', $ibdmar_val ) : $ibdmar_val ) : '—'; ?>
										<?php endif; ?>
									</td>
								<?php endforeach; ?>
								<?php if ( $ibdmar_tipo_config['has_ordem'] ) : ?>
									<td data-label="<?php esc_attr_e( 'Ordem', 'ibdmar' ); ?>"><?php echo esc_html( get_field( 'ordem', $ibdmar_item->ID ) ?: '0' ); ?></td>
								<?php endif; ?>
								<?php if ( $ibdmar_com_idioma ) : ?>
									<td data-label="<?php esc_attr_e( 'Traduções', 'ibdmar' ); ?>">
										<?php echo ibdmar_admin_celula_traducoes( $ibdmar_linha, $ibdmar_form_url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- montado e escapado em inc/admin-traducoes.php. ?>
									</td>
								<?php endif; ?>
								<td class="ibdmar-admin__actions" data-label="<?php esc_attr_e( 'Ações', 'ibdmar' ); ?>">
									<a href="<?php echo esc_url( home_url( '/administrativo/institucional/formulario/?tipo=' . $ibdmar_tipo . '&post_id=' . $ibdmar_item->ID ) ); ?>"><?php esc_html_e( 'Editar', 'ibdmar' ); ?></a>
									<?php $ibdmar_url_traduzir = empty( $ibdmar_linha['faltam'] ) ? '' : ibdmar_admin_url_traduzir( $ibdmar_item->ID ); ?>
									<?php if ( $ibdmar_url_traduzir ) : ?>
										<a href="<?php echo esc_url( $ibdmar_url_traduzir ); ?>"><?php esc_html_e( 'Traduzir agora', 'ibdmar' ); ?></a>
									<?php endif; ?>
									<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ibdmar_admin_institucional_delete&ibdmar_tipo=' . $ibdmar_tipo . '&post_id=' . $ibdmar_item->ID ), 'ibdmar_admin_institucional_delete_' . $ibdmar_item->ID ) ); ?>" class="ibdmar-admin__delete-link" onclick="return confirm('<?php echo esc_js( trim( __( 'Mover para a lixeira?', 'ibdmar' ) . ' ' . ibdmar_admin_aviso_exclusao( $ibdmar_linha ) ) ); ?>');"><?php esc_html_e( 'Excluir', 'ibdmar' ); ?></a>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php else : ?>
			<p class="ibdmar-admin__empty"><?php esc_html_e( 'Nenhum item cadastrado ainda.', 'ibdmar' ); ?></p>
		<?php endif; ?>
	</main>
</div>
<?php
get_footer( 'blank' );
