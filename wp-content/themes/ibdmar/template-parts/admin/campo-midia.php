<?php
/**
 * Campo de mídia do Administrativo — upload com pré-visualização fiel ao site.
 *
 * Substitui o bloco .ibdmar-admin__upload repetido em cada formulário. A ideia
 * central: a pré-visualização não serve pra provar que um arquivo foi
 * escolhido, e sim pra mostrar COMO o site público vai exibir a imagem.
 *
 * Desde 2026-09-28 as imagens de conteúdo aparecem sempre inteiras, numa
 * caixa na proporção do conteúdo (inc/moldura.php + assets/css/moldura.css) —
 * e a pré-visualização usa essas mesmas classes. Cada campo declara a proporção
 * real da caixa no site, a largura dela em px (para a prévia mostrar menor,
 * na mesma escala, uma imagem que o site não vai esticar) e o tamanho ideal
 * em pixels (2x, para tela retina). O JS (assets/js/admin-upload-preview.js)
 * lê esses data-* e diz se a imagem vai ficar nítida naquele espaço.
 *
 * Sem JavaScript continua sendo um <input type="file"> comum que funciona.
 *
 * @param array $args {
 *   @type string $name        Obrigatório. name do input (ex.: 'capa', 'fotos[]').
 *   @type string $label       Rótulo do campo.
 *   @type int    $attachment_id  Anexo já salvo, se houver.
 *   @type string $ratio       Proporção da caixa pública, ex.: '464/180'.
 *   @type string $fit         'inteira' (padrão: moldura, imagem inteira),
 *                             'contain' (logos) ou 'cover'
 *                             (só avatar em círculo, que corta por natureza).
 *   @type string $shape       'rect' (padrão) ou 'circle' (avatares — implica
 *                             fit 'cover').
 *   @type string $position    object-position do corte (só fit 'cover').
 *   @type int    $largura     Largura da caixa no site, em px (desktop).
 *   @type int    $min_w       Largura ideal, em px (2x da caixa).
 *   @type int    $min_h       Altura ideal, em px (2x da caixa).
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
		'fit'           => 'inteira',
		'shape'         => 'rect',
		'position'      => 'center',
		'largura'       => 0,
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

if ( 'circle' === $ibdmar_m['shape'] ) {
	$ibdmar_m['fit'] = 'cover';
}

$ibdmar_m_id      = 'ibdmar-midia-' . sanitize_key( str_replace( array( '[', ']' ), '', $ibdmar_m['name'] ) );
$ibdmar_m_img     = $ibdmar_m['attachment_id'] ? wp_get_attachment_image_url( $ibdmar_m['attachment_id'], 'large' ) : '';
$ibdmar_m_full    = $ibdmar_m['attachment_id'] ? wp_get_attachment_image_src( $ibdmar_m['attachment_id'], 'full' ) : false;
$ibdmar_m_tem_img = (bool) $ibdmar_m_img;
?>
<div class="ibdmar-media<?php echo $ibdmar_m_tem_img ? ' has-file' : ''; ?>"
	data-ibdmar-media
	data-ratio="<?php echo esc_attr( $ibdmar_m['ratio'] ); ?>"
	data-fit="<?php echo esc_attr( $ibdmar_m['fit'] ); ?>"
	data-position="<?php echo esc_attr( $ibdmar_m['position'] ); ?>"
	data-largura="<?php echo esc_attr( (int) $ibdmar_m['largura'] ); ?>"
	data-min-w="<?php echo esc_attr( (int) $ibdmar_m['min_w'] ); ?>"
	data-min-h="<?php echo esc_attr( (int) $ibdmar_m['min_h'] ); ?>"
	<?php
	// (2026-10-21) Teto do POST inteiro (post_max_size), para o JS somar
	// todos os arquivos do formulário antes de enviar: acima disso o PHP
	// descarta o POST todo e a pessoa via uma página em branco. Fica aqui,
	// e não no wp_localize_script de inc/enqueue.php, porque é o template
	// que todo formulário com imagem já usa.
	?>
	data-ibdmar-post-max="<?php echo esc_attr( (int) wp_convert_hr_to_bytes( (string) ini_get( 'post_max_size' ) ) ); ?>"
	data-ibdmar-aviso-envio="<?php /* translators: 1: soma dos arquivos escolhidos, ex.: "12,4 MB"; 2: limite do servidor, ex.: "8,0 MB". */ echo esc_attr__( 'Os arquivos escolhidos somam %s e o servidor aceita no máximo %s por envio. Envie menos arquivos de cada vez ou reduza as imagens.', 'ibdmar' ); ?>"
	style="--ibdmar-media-ratio: <?php echo esc_attr( $ibdmar_m['ratio'] ); ?>; --ibdmar-media-max: <?php echo esc_attr( $ibdmar_m['frame_max'] ); ?>; --ibdmar-media-position: <?php echo esc_attr( $ibdmar_m['position'] ); ?>;">

	<?php if ( $ibdmar_m['label'] ) : ?>
		<label class="ibdmar-media__label" for="<?php echo esc_attr( $ibdmar_m_id ); ?>"><?php echo esc_html( $ibdmar_m['label'] ); ?></label>
	<?php endif; ?>

	<?php if ( $ibdmar_m['destino'] ) : ?>
		<p class="ibdmar-media__destino" id="<?php echo esc_attr( $ibdmar_m_id ); ?>-destino"><?php echo esc_html( $ibdmar_m['destino'] ); ?></p>
	<?php endif; ?>

	<div class="ibdmar-media__box" data-ibdmar-dropzone>
		<?php
		// (2026-11-05) Campo de várias imagens (hoje só a galeria do
		// congresso): a tira de prévias ocupa a largura toda da caixa, em
		// vez da coluna estreita de --ibdmar-media-max. Com 15 fotos
		// escolhidas de uma vez, a coluna de 260px empilhava 8 fileiras de
		// miniaturas de ~126px, e conferir o que ia subir virava rolagem.
		?>
		<div class="ibdmar-media__frames<?php echo $ibdmar_m['multiple'] ? ' ibdmar-media__frames--varias' : ''; ?>" data-ibdmar-frames>
			<div class="ibdmar-media__frame ibdmar-media__frame--<?php echo esc_attr( $ibdmar_m['shape'] ); ?>" data-fit="<?php echo esc_attr( $ibdmar_m['fit'] ); ?>">
				<?php if ( $ibdmar_m_tem_img && 'inteira' === $ibdmar_m['fit'] ) : ?>
					<?php // Mesma marcação da moldura pública; o JS aplica o teto de ampliação na escala da prévia. ?>
					<span class="ibdmar-moldura">
						<img class="ibdmar-moldura__img" src="<?php echo esc_url( $ibdmar_m_img ); ?>" alt=""<?php echo $ibdmar_m_full ? ' data-nat-w="' . (int) $ibdmar_m_full[1] . '" data-nat-h="' . (int) $ibdmar_m_full[2] . '"' : ''; ?>>
					</span>
				<?php elseif ( $ibdmar_m_tem_img ) : ?>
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
