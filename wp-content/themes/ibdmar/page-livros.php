<?php
/**
 * Template Name: Publicações — Livros
 *
 * Catálogo de Livros — Figma node 116:3 "[IDM-37] Catálogo de Livros".
 * Substitui o antigo CPT dedicado 'livro' (archive-livro.php) — os livros
 * agora são posts do CPT real 'publicacao' do backend do Marcelo
 * (wp-content/mu-plugins/ibdmar-cpts.php), filtrados pela taxonomia
 * 'tipo_publicacao' (termo "Livro"). Ver ibdmar-project memory (unificação
 * de Publicações, 2026-08-15).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

/**
 * 'tipo_publicacao' é taxonomia traduzível pelo Polylang (cada idioma tem seu
 * próprio termo/slug — ex.: "livro" (pt) / "book" (en) / "libro" (es) /
 * "livre" (fr)). Filtrar direto por slug "livro" só funcionava em PT: o
 * Polylang restringe a resolução de slug de taxonomias traduzíveis ao idioma
 * da query, então em qualquer outro idioma o termo "não existia" e a
 * tax_query retornava 0 resultados. Resolve o termo PT primeiro, depois pede
 * pro Polylang o equivalente no idioma atual (2026-09-05, achado ao traduzir
 * o catálogo de Livros). O `get_term_by( 'slug', ... )` sozinho também não
 * serve pra achar o termo PT original: o Polylang intercepta qualquer busca
 * por slug numa taxonomia traduzível e já filtra pelo idioma atual da
 * requisição, então em EN essa busca pelo slug PT "livro" retorna vazio —
 * precisa do `'lang' => ''` explícito pra desligar esse filtro (mesmo padrão
 * já documentado em inc/nav-fallback.php pra 'categoria_noticia').
 */
$ibdmar_termos_livro  = get_terms(
	array(
		'taxonomy'   => 'tipo_publicacao',
		'slug'       => 'livro',
		'hide_empty' => false,
		'lang'       => '',
	)
);
$ibdmar_termo_livro_id = ! empty( $ibdmar_termos_livro ) && ! is_wp_error( $ibdmar_termos_livro ) ? $ibdmar_termos_livro[0]->term_id : 0;
if ( $ibdmar_termo_livro_id && function_exists( 'pll_get_term' ) ) {
	$ibdmar_termo_livro_id = pll_get_term( $ibdmar_termo_livro_id ) ?: $ibdmar_termo_livro_id;
}

$ibdmar_livros = new WP_Query(
	array(
		'post_type'      => 'publicacao',
		'posts_per_page' => -1,
		'tax_query'      => array(
			array(
				'taxonomy' => 'tipo_publicacao',
				'field'    => 'term_id',
				'terms'    => $ibdmar_termo_livro_id,
			),
		),
	)
);

get_template_part(
	'template-parts/sections/subpage-hero',
	null,
	array(
		'title'  => __( 'Livros', 'ibdmar' ),
		'parent' => array( 'label' => __( 'Publicações', 'ibdmar' ) ),
		'image'  => 'subpage-hero-publicacoes.jpg',
	)
);
?>

<section class="ibdmar-page-section">
	<div class="ibdmar-container">
		<p class="ibdmar-page-section__lead">
			<?php esc_html_e( 'Obras publicadas e apoiadas pelo IBDMAR sobre o Direito do Mar e temas correlatos.', 'ibdmar' ); ?>
		</p>

		<?php if ( $ibdmar_livros->have_posts() ) : ?>
			<div class="ibdmar-books-grid">
				<?php
				while ( $ibdmar_livros->have_posts() ) :
					$ibdmar_livros->the_post();
					$ibdmar_autor = function_exists( 'get_field' ) ? get_field( 'autor' ) : '';
					$ibdmar_link  = function_exists( 'get_field' ) ? get_field( 'link_externo' ) : '';
					$ibdmar_pdf   = function_exists( 'get_field' ) ? get_field( 'arquivo_pdf' ) : '';

					// Baixar PDF é benefício de associado com anuidade ativa (Ranyer,
					// 2026-08-22) — mesmo mapeamento de status de inc/associado.php.
					// Staff (edit_posts) também tem acesso direto, sem precisar de
					// cadastro de associado — mesmo nível de acesso do usuário ativo
					// (Ranyer, 2026-08-22, mesmo dia). Quem não se qualifica vê
					// "Entrar" no lugar, não o link direto.
					$ibdmar_pode_baixar = false;
					if ( $ibdmar_pdf && is_user_logged_in() ) {
						if ( current_user_can( 'edit_posts' ) ) {
							$ibdmar_pode_baixar = true;
						} else {
							$ibdmar_associado_atual = ibdmar_get_associado_post( get_current_user_id() );
							if ( $ibdmar_associado_atual ) {
								$ibdmar_badge_atual = ibdmar_associado_status_badge( $ibdmar_associado_atual );
								$ibdmar_pode_baixar = 'ativa' === $ibdmar_badge_atual['class'];
							}
						}
					}
					?>
					<article class="ibdmar-book-card">
						<div class="ibdmar-book-card__media">
							<?php if ( has_post_thumbnail() ) : ?>
								<?php echo ibdmar_moldura( get_post_thumbnail_id(), array( 'ratio' => '3/4', 'variant' => 'pad', 'sizes' => '(min-width: 1280px) 342px, (min-width: 768px) 50vw, calc(100vw - 32px)', 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<?php else : ?>
								<span class="ibdmar-book-card__placeholder" aria-hidden="true"></span>
							<?php endif; ?>
						</div>
						<div class="ibdmar-book-card__body">
							<h3 class="ibdmar-book-card__title"><?php the_title(); ?></h3>
							<?php if ( $ibdmar_autor ) : ?>
								<p class="ibdmar-book-card__autor"><?php echo esc_html( $ibdmar_autor ); ?></p>
							<?php endif; ?>
							<p class="ibdmar-book-card__desc"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 16 ) ); ?></p>
							<?php if ( $ibdmar_link || $ibdmar_pdf ) : ?>
								<div class="ibdmar-book-card__actions">
									<?php if ( $ibdmar_pdf && $ibdmar_pode_baixar ) : ?>
										<a href="<?php echo esc_url( $ibdmar_pdf ); ?>" class="ibdmar-btn ibdmar-btn--secondary" download>
											<?php esc_html_e( 'Baixar PDF', 'ibdmar' ); ?>
										</a>
									<?php elseif ( $ibdmar_pdf ) : ?>
										<a href="<?php echo esc_url( ibdmar_nav_translated_url( 'entrar', '/entrar/' ) ); ?>" class="ibdmar-btn ibdmar-btn--secondary">
											<?php esc_html_e( 'Entrar', 'ibdmar' ); ?>
										</a>
									<?php endif; ?>
									<?php if ( $ibdmar_link ) : ?>
										<a href="<?php echo esc_url( $ibdmar_link ); ?>" class="ibdmar-btn ibdmar-btn--outline" target="_blank" rel="noopener">
											<?php esc_html_e( 'Comprar', 'ibdmar' ); ?>
										</a>
									<?php endif; ?>
								</div>
							<?php endif; ?>
						</div>
					</article>
					<?php
				endwhile;
				wp_reset_postdata();
				?>
			</div>
		<?php else : ?>
			<p class="ibdmar-section-empty"><?php esc_html_e( 'Nenhum livro cadastrado ainda.', 'ibdmar' ); ?></p>
		<?php endif; ?>
	</div>
</section>

<?php
get_footer();
