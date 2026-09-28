<?php
/**
 * Campo de mídia do Administrativo — upload com pré-visualização no recorte real.
 *
 * Substitui o bloco .ibdmar-admin__upload repetido em cada formulário. A ideia
 * central: a pré-visualização não serve pra provar que um arquivo foi
 * escolhido, e sim pra mostrar O RECORTE que o site público vai aplicar —
 * que é justamente o que já deu errado aqui antes (ver o comentário em
 * template-parts/components/card-noticia.php sobre pôster vertical perdendo o
 * título no corte duro de 'ibdmar-card', 464x180).
 *
 * Por isso cada campo declara a proporção real da caixa onde a imagem vai
 * aparecer no site (medida na CSS pública, ver tabela em DESIGN-ADMIN.md) e o
 * tamanho mínimo em pixels. O JS (assets/js/admin-upload-preview.js) lê esses
 * data-* e avisa quando a imagem é pequena demais ou quando o recorte vai
 * cortar muita coisa.
 *
 * Sem JavaScript continua sendo um <input type="file"> comum que funciona.
 *
 * @param array $args {
 *   @type string $name        Obrigatório. name do input (ex.: 'capa', 'fotos[]').
 *   @type string $label       Rótulo do campo.
 *   @type int    $attachment_id  Anexo já salvo, se houver.
 *   @type string $ratio       Proporção da caixa pública, ex.: '464/180'.
 *   @type string $fit         'cover' (padrão) ou 'contain' (logos).
 *   @type string $shape       'rect' (padrão) ou 'circle' (avatares).
 *   @type string $position    object-position do recorte, igual ao do site
 *                             (ex.: 'center bottom' na capa de livro).
 *   @type int    $min_w       Largura mínima recomendada, em px.
 *   @type int    $min_h       Altura mínima recomendada, em px.
 *   @type string $destino     Onde a imagem aparece, em português claro.
 *   @type string $hint        Texto auxiliar extra.
 *   @type bool   $multiple    Permite várias imagens.
 *   @type string $frame_max   Largura máxima do quadro (padrão 200px).
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ibdmar_m = wp_parse_args(
	$args ?? array(),
	array(
		'name'          => '',
		'label'         => '',
		'attachment_id' => 0,
		'ratio'         => '3/2',
		'fit'           => 'cover',
		'shape'         => 'rect',
		'position'      => 'center',
		'min_w'         => 0,
		'min_h'         => 0,
		'destino'       => '',
		'hint'          => '',
		'multiple'      => false,
		'frame_max'     => '200px',
	)
);

if ( ! $ibdmar_m['name'] ) {
	return;
}

$ibdmar_m_id      = 'ibdmar-midia-' . sanitize_key( str_replace( array( '[', ']' ), '', $ibdmar_m['name'] ) );
$ibdmar_m_img     = $ibdmar_m['attachment_id'] ? wp_get_attachment_image_url( $ibdmar_m['attachment_id'], 'large' ) : '';
$ibdmar_m_tem_img = (bool) $ibdmar_m_img;
?>
<div class="ibdmar-media<?php echo $ibdmar_m_tem_img ? ' has-file' : ''; ?>"
	data-ibdmar-media
	data-ratio="<?php echo esc_attr( $ibdmar_m['ratio'] ); ?>"
	data-fit="<?php echo esc_attr( $ibdmar_m['fit'] ); ?>"
	data-position="<?php echo esc_attr( $ibdmar_m['position'] ); ?>"
	data-min-w="<?php echo esc_attr( (int) $ibdmar_m['min_w'] ); ?>"
	data-min-h="<?php echo esc_attr( (int) $ibdmar_m['min_h'] ); ?>"
	style="--ibdmar-media-ratio: <?php echo esc_attr( $ibdmar_m['ratio'] ); ?>; --ibdmar-media-max: <?php echo esc_attr( $ibdmar_m['frame_max'] ); ?>; --ibdmar-media-position: <?php echo esc_attr( $ibdmar_m['position'] ); ?>;">

	<?php if ( $ibdmar_m['label'] ) : ?>
		<label class="ibdmar-media__label" for="<?php echo esc_attr( $ibdmar_m_id ); ?>"><?php echo esc_html( $ibdmar_m['label'] ); ?></label>
	<?php endif; ?>

	<?php if ( $ibdmar_m['destino'] ) : ?>
		<p class="ibdmar-media__destino" id="<?php echo esc_attr( $ibdmar_m_id ); ?>-destino"><?php echo esc_html( $ibdmar_m['destino'] ); ?></p>
	<?php endif; ?>

	<div class="ibdmar-media__box" data-ibdmar-dropzone>
		<div class="ibdmar-media__frames" data-ibdmar-frames>
			<div class="ibdmar-media__frame ibdmar-media__frame--<?php echo esc_attr( $ibdmar_m['shape'] ); ?>" data-fit="<?php echo esc_attr( $ibdmar_m['fit'] ); ?>">
				<?php if ( $ibdmar_m_tem_img ) : ?>
					<img class="ibdmar-media__img" src="<?php echo esc_url( $ibdmar_m_img ); ?>" alt="">
				<?php else : ?>
					<span class="ibdmar-media__empty">
						<?php echo ibdmar_icon( 'image', array( 'size' => 22 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</span>
				<?php endif; ?>
			</div>
		</div>

		<div class="ibdmar-media__info">
			<p class="ibdmar-media__estado" data-ibdmar-estado>
				<?php echo $ibdmar_m_tem_img ? esc_html__( 'Imagem atual', 'ibdmar' ) : esc_html__( 'Nenhuma imagem', 'ibdmar' ); ?>
			</p>
			<p class="ibdmar-media__meta" data-ibdmar-meta hidden></p>
			<p class="ibdmar-media__aviso" data-ibdmar-aviso hidden></p>

			<div class="ibdmar-media__actions">
				<input type="file"
					class="ibdmar-media__input"
					id="<?php echo esc_attr( $ibdmar_m_id ); ?>"
					name="<?php echo esc_attr( $ibdmar_m['name'] ); ?>"
					accept="image/*"
					<?php echo $ibdmar_m['multiple'] ? 'multiple' : ''; ?>
					<?php echo $ibdmar_m['destino'] ? 'aria-describedby="' . esc_attr( $ibdmar_m_id ) . '-destino"' : ''; ?>>
				<label class="ibdmar-media__btn" for="<?php echo esc_attr( $ibdmar_m_id ); ?>">
					<?php echo $ibdmar_m['multiple'] ? esc_html__( 'Escolher imagens', 'ibdmar' ) : esc_html__( 'Escolher imagem', 'ibdmar' ); ?>
				</label>
				<button type="button" class="ibdmar-media__btn ibdmar-media__btn--ghost" data-ibdmar-remover hidden><?php esc_html_e( 'Remover', 'ibdmar' ); ?></button>
				<button type="button" class="ibdmar-media__btn ibdmar-media__btn--ghost" data-ibdmar-modo hidden aria-pressed="false"><?php esc_html_e( 'Ver imagem inteira', 'ibdmar' ); ?></button>
			</div>

			<p class="ibdmar-media__arraste"><?php esc_html_e( 'ou arraste o arquivo para cá', 'ibdmar' ); ?></p>
		</div>
	</div>

	<p class="ibdmar-media__status" data-ibdmar-status role="status" aria-live="polite"></p>

	<?php if ( $ibdmar_m['hint'] ) : ?>
		<p class="ibdmar-admin__field-hint"><?php echo esc_html( $ibdmar_m['hint'] ); ?></p>
	<?php endif; ?>
</div>
