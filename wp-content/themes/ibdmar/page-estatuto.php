<?php
/**
 * Template Name: Estatuto e Portarias
 *
 * Página "Estatuto e Portarias" — Figma node 271:2 "Estatuto e Portarias ·
 * Unificada" (Seção Estatuto com download + visualizador embutido, Seção
 * Portarias e Comunicados, CTA de volta ao Instituto). Conteúdo editável via
 * ACF (inc/acf-fields.php, grupo preso a este template).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$ibdmar_intro   = function_exists( 'get_field' ) ? get_field( 'estatuto_intro_texto' ) : '';
$ibdmar_arquivo = function_exists( 'get_field' ) ? get_field( 'estatuto_arquivo' ) : null;

/**
 * Lista unificada de "Portarias e Comunicados" — junta as portarias numeradas
 * reais (CPT 'portaria' do backend do Marcelo) com os comunicados sem número
 * (CPT 'comunicado' do tema, sem equivalente no backend ainda), e ordena
 * tudo por data, mais recente primeiro. Ver decisão 2026-08-12 em
 * ibdmar-project memory.
 */
$ibdmar_portarias_reais = get_posts( array( 'post_type' => 'portaria', 'posts_per_page' => -1 ) );
$ibdmar_comunicados     = get_posts( array( 'post_type' => 'comunicado', 'posts_per_page' => -1 ) );

$ibdmar_portarias = array();

foreach ( $ibdmar_portarias_reais as $ibdmar_p ) {
	$ibdmar_numero = function_exists( 'get_field' ) ? get_field( 'numero_portaria', $ibdmar_p->ID ) : '';
	$ibdmar_portarias[] = array(
		'titulo'   => $ibdmar_numero
			? sprintf( '%1$s — %2$s', sprintf( __( 'Portaria nº %s', 'ibdmar' ), $ibdmar_numero ), get_the_title( $ibdmar_p ) )
			: get_the_title( $ibdmar_p ),
		'data_ymd' => function_exists( 'get_field' ) ? get_field( 'data_publicacao', $ibdmar_p->ID ) : '',
		'url'      => (string) ( function_exists( 'get_field' ) ? get_field( 'arquivo_pdf', $ibdmar_p->ID ) : '' ),
	);
}

foreach ( $ibdmar_comunicados as $ibdmar_c ) {
	$ibdmar_arquivo_c = function_exists( 'get_field' ) ? get_field( 'arquivo', $ibdmar_c->ID ) : '';
	$ibdmar_portarias[] = array(
		'titulo'   => sprintf( __( 'Comunicado — %s', 'ibdmar' ), get_the_title( $ibdmar_c ) ),
		'data_ymd' => function_exists( 'get_field' ) ? get_field( 'data_publicacao', $ibdmar_c->ID ) : '',
		'url'      => ! empty( $ibdmar_arquivo_c['url'] ) ? $ibdmar_arquivo_c['url'] : '',
	);
}

usort(
	$ibdmar_portarias,
	function ( $a, $b ) {
		return strcmp( (string) $b['data_ymd'], (string) $a['data_ymd'] );
	}
);

get_template_part(
	'template-parts/sections/subpage-hero',
	null,
	array( 'title' => __( 'Estatuto, Portarias e Comunicados', 'ibdmar' ) )
);
?>

<section class="ibdmar-page-section">
	<div class="ibdmar-container">
		<div class="ibdmar-page-section__lead">
			<?php echo $ibdmar_intro ? wp_kses_post( $ibdmar_intro ) : '<p>' . esc_html__( 'Conteúdo em edição.', 'ibdmar' ) . '</p>'; ?>
		</div>

		<?php if ( ! empty( $ibdmar_arquivo['url'] ) ) : ?>
			<?php
			/**
			 * 2026-10-21: tamanho do arquivo. Era filesize( get_attached_file() )
			 * direto — com o arquivo ausente do disco (mídia apagada por fora,
			 * sync parcial entre Local e homolog) o PHP emitia warning na página
			 * e o tamanho saía "0 B". Usa o 'filesize' que o ACF já devolve no
			 * array do campo; sem ele, lê do disco só se o arquivo existir; sem
			 * nenhum dos dois, mostra só "PDF".
			 */
			$ibdmar_arquivo_bytes = ! empty( $ibdmar_arquivo['filesize'] ) ? (int) $ibdmar_arquivo['filesize'] : 0;
			if ( ! $ibdmar_arquivo_bytes && ! empty( $ibdmar_arquivo['id'] ) ) {
				$ibdmar_arquivo_caminho = get_attached_file( $ibdmar_arquivo['id'] );
				if ( $ibdmar_arquivo_caminho && file_exists( $ibdmar_arquivo_caminho ) ) {
					$ibdmar_arquivo_bytes = (int) filesize( $ibdmar_arquivo_caminho );
				}
			}
			// Ano da versão vigente do Estatuto — fora do texto traduzível, pra
			// uma nova versão não exigir retraduzir a frase nos 4 idiomas.
			$ibdmar_estatuto_ano = '2024';
			?>
			<div class="ibdmar-doc-download">
				<?php echo ibdmar_icon( 'file', array( 'size' => 28 ) ); ?>
				<div class="ibdmar-doc-download__meta">
					<p class="ibdmar-doc-download__title">
						<?php
						/* translators: %s: ano da versão vigente do Estatuto (ex.: 2024) */
						echo esc_html( sprintf( __( 'Estatuto Social do IBDMAR — %s', 'ibdmar' ), $ibdmar_estatuto_ano ) );
						?>
					</p>
					<p class="ibdmar-doc-download__size">
						<?php
						if ( $ibdmar_arquivo_bytes ) {
							/* translators: %s: tamanho do arquivo já formatado (ex.: 1,2 MB) */
							echo esc_html( sprintf( __( 'PDF · %s', 'ibdmar' ), size_format( $ibdmar_arquivo_bytes ) ) );
						} else {
							esc_html_e( 'PDF', 'ibdmar' );
						}
						?>
					</p>
				</div>
				<a href="<?php echo esc_url( $ibdmar_arquivo['url'] ); ?>" class="ibdmar-btn ibdmar-btn--secondary" download>
					<?php esc_html_e( 'Baixar PDF', 'ibdmar' ); ?>
				</a>
			</div>

			<div class="ibdmar-doc-viewer">
				<iframe src="<?php echo esc_url( $ibdmar_arquivo['url'] ); ?>" title="<?php esc_attr_e( 'Visualizador do Estatuto Social', 'ibdmar' ); ?>"></iframe>
			</div>
		<?php else : ?>
			<p class="ibdmar-page-section__lead"><?php esc_html_e( 'Arquivo do Estatuto ainda não enviado.', 'ibdmar' ); ?></p>
		<?php endif; ?>
	</div>
</section>

<?php if ( ! empty( $ibdmar_portarias ) ) : ?>
<section class="ibdmar-page-section ibdmar-page-section--subtle">
	<div class="ibdmar-container">
		<p class="ibdmar-page-section__lead"><?php esc_html_e( 'Banco de documentos oficiais do IBDMAR. Clique para visualizar ou baixar.', 'ibdmar' ); ?></p>
		<div class="ibdmar-doc-list">
			<?php foreach ( $ibdmar_portarias as $ibdmar_portaria ) : ?>
				<?php
				$ibdmar_data_obj = $ibdmar_portaria['data_ymd'] ? DateTime::createFromFormat( 'Ymd', $ibdmar_portaria['data_ymd'] ) : false;
				$ibdmar_data_str = $ibdmar_data_obj ? date_i18n( 'j M Y', $ibdmar_data_obj->getTimestamp() ) : '';
				?>
				<div class="ibdmar-doc-row">
					<?php echo ibdmar_icon( 'file', array( 'size' => 22 ) ); ?>
					<div class="ibdmar-doc-row__meta">
						<p class="ibdmar-doc-row__title"><?php echo esc_html( $ibdmar_portaria['titulo'] ); ?></p>
						<?php if ( $ibdmar_data_str ) : ?>
							<p class="ibdmar-doc-row__date"><?php echo esc_html( $ibdmar_data_str ); ?></p>
						<?php endif; ?>
					</div>
					<?php if ( ! empty( $ibdmar_portaria['url'] ) ) : ?>
						<a href="<?php echo esc_url( $ibdmar_portaria['url'] ); ?>" class="ibdmar-doc-row__download" download aria-label="<?php esc_attr_e( 'Baixar arquivo', 'ibdmar' ); ?>">
							<?php echo ibdmar_icon( 'download', array( 'size' => 18 ) ); ?>
						</a>
					<?php else : ?>
						<span class="ibdmar-doc-row__download ibdmar-doc-row__download--disabled" aria-hidden="true">
							<?php echo ibdmar_icon( 'download', array( 'size' => 18 ) ); ?>
						</span>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<section class="ibdmar-page-cta">
	<div class="ibdmar-container">
		<p class="ibdmar-page-cta__eyebrow"><?php esc_html_e( 'Sobre o IBDMAR', 'ibdmar' ); ?></p>
		<h2 class="ibdmar-page-cta__title"><?php esc_html_e( 'Conheça o Instituto', 'ibdmar' ); ?></h2>
		<p class="ibdmar-page-cta__desc"><?php esc_html_e( 'Volte para a página do Instituto: quem somos, história, missão, diretoria e membros.', 'ibdmar' ); ?></p>
		<a href="<?php echo esc_url( ibdmar_nav_translated_url( 'instituto', '/instituto/' ) ); ?>" class="ibdmar-btn">
			<?php esc_html_e( '← Ir para o Instituto', 'ibdmar' ); ?>
		</a>
	</div>
</section>

<?php
get_footer();
