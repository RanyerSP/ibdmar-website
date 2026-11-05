<?php
/**
 * MODELO DE COMPONENTE — copie, renomeie e troque o conteúdo.
 *
 * Isto não é um arquivo do tema: é a referência da skill fe-componente, e
 * existe para que um componente novo já nasça com tudo que o IBDMar exige.
 * O destino real é wp-content/themes/ibdmar/template-parts/components/<nome>.php
 *
 * Cada marca ⬛ abaixo aponta uma coisa que o projeto exige e que é fácil
 * esquecer. Apague os comentários ⬛ depois de copiar; os comentários que
 * explicam DECISÃO (por que a proporção é essa, por que o link é assim) devem
 * ficar — é a convenção do tema, que documenta o porquê no próprio arquivo.
 *
 * ---------------------------------------------------------------------------
 * Componente "⬛ Nome do componente" — Figma node ⬛ 00:00 (⬛ página/seção).
 *
 * Espera receber:
 *   $args['post']          (WP_Post) ⬛ o registro a mostrar
 *   $args['heading_level'] (int)     ⬛ 2 ou 3; padrão 3
 */

// ⬛ Guarda obrigatória: impede que alguém abra o arquivo direto pela URL e
// execute o PHP fora do WordPress. Todo arquivo .php do tema tem isto.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * ⬛ Prefixo nas variáveis: $ibdmar_*.
 *
 * Um template-part roda no MESMO escopo de quem o incluiu. Uma variável
 * chamada $post, $item ou $i sobrescreve a de quem chamou e produz um bug que
 * só aparece quando o componente é reusado numa segunda tela — o mais difícil
 * de encontrar, porque o arquivo funciona sozinho.
 */
$ibdmar_modelo_post = $args['post'] ?? null;

// ⬛ Saída cedo: o componente não pode derrubar a página se vier sem dado.
if ( ! $ibdmar_modelo_post instanceof WP_Post ) {
	return;
}

/*
 * ⬛ Nível do título por parâmetro, não fixo.
 *
 * O TAMANHO na tela vem da classe (o CSS define a fonte em
 * .ibdmar-modelo__title); o NÍVEL existe para o leitor de tela, que navega
 * pela lista de títulos. Quem usa o componente sabe o que tem acima dele:
 * na Home há um <h2> de seção, então o card é h3; numa listagem em que o card
 * vem logo depois do <h1> do hero, é h2.
 *
 * Mesmo padrão de template-parts/components/card-noticia.php.
 */
$ibdmar_modelo_heading = ( isset( $args['heading_level'] ) && 2 === (int) $args['heading_level'] ) ? 'h2' : 'h3';
?>
<article class="ibdmar-modelo">

	<?php /* ⬛ IMAGEM: sempre por ibdmar_moldura(), nunca <img> escrito à mão.
	       * Ela resolve de uma vez: proporção da caixa, srcset com todos os
	       * tamanhos, sizes real, width/height (sem pulo de layout), imagem
	       * inteira quando o arquivo vem fora do padrão, e nunca ampliar além
	       * do tamanho real. A pré-visualização do painel usa as MESMAS
	       * classes, então o que a equipe vê ao escolher o arquivo é o que o
	       * site mostra.
	       *
	       * 'ratio'  = a proporção do conteúdo que esta caixa recebe DE
	       *            VERDADE (notícia 1:1 ou 4:5, livro 2:3, podcast 1:1,
	       *            vídeo 16:9, fotos 3:2). Escolher a proporção errada é
	       *            o que fazia uma capa quadrada perder 61% da altura.
	       * 'sizes'  = a largura real em que a imagem APARECE, por faixa de
	       *            tela. Tem de bater com o CSS do componente, senão o
	       *            navegador escolhe o arquivo errado.
	       * 'alt'    = '' só quando a imagem é decorativa E o link/título ao
	       *            lado já diz tudo. Caso contrário, descreva.
	       */ ?>
	<?php if ( has_post_thumbnail( $ibdmar_modelo_post ) ) : ?>
		<?php
		echo ibdmar_moldura( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- devolve marcação já escapada por dentro (inc/moldura.php).
			get_post_thumbnail_id( $ibdmar_modelo_post ),
			array(
				'ratio' => '4/5',
				'sizes' => '(min-width: 768px) 360px, calc(100vw - 32px)',
				'alt'   => '',
			)
		);
		?>
	<?php endif; ?>

	<div class="ibdmar-modelo__body">

		<?php /* ⬛ DATA: get_the_date() respeita o idioma e o formato do site.
		       * date('d/m/Y') escrito à mão não respeita nenhum dos dois. */ ?>
		<p class="ibdmar-modelo__date"><?php echo esc_html( get_the_date( '', $ibdmar_modelo_post ) ); ?></p>

		<?php /* ⬛ O nível do título é variável, então ele é impresso em PHP. O
		       * phpcs:ignore está aí porque o valor só pode ser 'h2' ou 'h3',
		       * decidido acima — não vem de fora. */ ?>
		<<?php echo $ibdmar_modelo_heading; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 'h2' ou 'h3', fixo acima. ?> class="ibdmar-modelo__title">
			<a href="<?php echo esc_url( get_permalink( $ibdmar_modelo_post ) ); ?>">
				<?php echo esc_html( get_the_title( $ibdmar_modelo_post ) ); ?>
			</a>
		</<?php echo $ibdmar_modelo_heading; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>

		<?php /* ⬛ ESCAPE pelo lugar: esc_html() no corpo, esc_attr() em
		       * atributo, esc_url() em href/src. Ver a skill fe-escape. */ ?>
		<p class="ibdmar-modelo__excerpt">
			<?php echo esc_html( wp_trim_words( get_the_excerpt( $ibdmar_modelo_post ), 20 ) ); ?>
		</p>

		<?php /* ⬛ LINK SÓ COM ÍCONE precisa de nome acessível, senão o leitor
		       * de tela anuncia "link" e nada mais. aria-label dentro de
		       * esc_attr_e() — aria-label também é texto de interface e
		       * também precisa dos quatro idiomas.
		       *
		       * ⬛ ibdmar_icon() já põe aria-hidden="true" no SVG: o ícone é
		       * decoração, quem carrega o nome é o aria-label do link. */ ?>
		<a href="<?php echo esc_url( get_permalink( $ibdmar_modelo_post ) ); ?>"
			class="ibdmar-modelo__arrow"
			aria-label="<?php esc_attr_e( 'Ver detalhes', 'ibdmar' ); ?>">
			<?php echo ibdmar_icon( 'arrow-right', array( 'size' => 20 ) ); ?>
		</a>

	</div>
</article>
