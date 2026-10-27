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
					// Staff (ibdmar_pode_usar_painel()) também tem acesso direto, sem
					// precisar de cadastro de associado — mesmo nível de acesso do
					// usuário ativo (Ranyer, 2026-08-22, mesmo dia). Quem não se
					// qualifica vê "Entrar" no lugar.
					//
					// Desde 2026-10-21 a regra mora em ibdmar_pode_baixar_livros()
					// (inc/associado.php), e o botão leva ao download protegido
					// (ibdmar_livro_pdf_url()), que confere a mesma regra antes de
					// entregar o arquivo. Antes o botão era o endereço do arquivo em
					// uploads/, que abria para qualquer um que o tivesse. Desde a
					// mesma data o arquivo em si também sai do caminho público, para
					// uploads/ibdmar-privado/livros/ (ibdmar_livro_pdf_para_privado(),
					// em inc/associado.php); $ibdmar_pdf, a URL que o ACF devolve, só
					// diz aqui se o livro tem PDF e nunca vai para a tela.
					$ibdmar_pode_baixar = $ibdmar_pdf && ibdmar_pode_baixar_livros();
					?>
					<article class="ibdmar-book-card">
						<div class="ibdmar-book-card__media">
							<?php if ( has_post_thumbnail() ) : ?>
								<?php
								// (2026-10-27) Era the_post_thumbnail( 'ibdmar-book-cover' ),
								// um recorte 670x1005: nenhum outro tamanho tem a mesma
								// proporção, então o WordPress não montava srcset, e a capa
								// enviada antes de o tamanho existir saía no PNG original
								// (0,7–1,15 MB cada no homolog). Agora a fonte é um tamanho
								// sem corte, com srcset de todos os tamanhos da capa (entre
								// eles o 'ibdmar-400', do tamanho do card, inc/setup.php) e sizes
								// com a largura real do card na grade de publicacoes.css (4
								// colunas a partir de 1280px, 2 a partir de 768px, 1 abaixo;
								// container de até 1440px úteis, 24px de margem e de
								// espaço entre os cards). O enquadramento 3:4 pelo rodapé
								// continua no CSS (object-fit). Ao mudar a grade, mudar o
								// sizes junto.
								echo wp_get_attachment_image(
									get_post_thumbnail_id(),
									'large',
									false,
									array(
										'sizes' => '(min-width: 1488px) 342px, (min-width: 1280px) calc((100vw - 120px) / 4), (min-width: 768px) calc((100vw - 72px) / 2), calc(100vw - 48px)',
									)
								);
								?>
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
										<a href="<?php echo esc_url( ibdmar_livro_pdf_url( get_the_ID() ) ); ?>" class="ibdmar-btn ibdmar-btn--secondary" download>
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
