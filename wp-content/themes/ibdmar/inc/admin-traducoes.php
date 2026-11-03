<?php
/**
 * Listas do painel: uma linha por publicação, não uma por idioma.
 *
 * O problema (Ranyer, 2026-11-01: "temos sempre várias publicações de uma
 * mesma página"): no Polylang cada idioma é um post separado, e as listas do
 * painel pedem `'lang' => ''` de propósito, para a equipe enxergar o que
 * existe em todos os idiomas. O resultado era a MESMA notícia aparecendo
 * quatro vezes seguidas, com o mesmo título traduzido, sem nada que dissesse
 * que as quatro linhas eram a mesma publicação — e a coluna "Idiomas" piorava
 * a confusão, porque ela mostra o grupo inteiro e saía idêntica nas quatro.
 *
 * Em 2026-10-21 isso já tinha sido atacado meia-boca, com uma coluna "Idioma"
 * dizendo de qual idioma era cada linha (ver o comentário em
 * page-admin-eventos.php). As linhas repetidas continuaram.
 *
 * Agora a lista mostra uma linha por GRUPO DE TRADUÇÃO: a versão em português
 * (o idioma de origem, IBDMAR_TRANSLATE_SOURCE_LANG) representa a publicação,
 * e a coluna "Traduções" traz um selo por idioma — o que existe vira link
 * direto para o formulário daquela versão, o que falta fica apagado. Um
 * seletor na barra de filtros permite voltar a ver um idioma por vez, e
 * mostrar só o que ainda falta traduzir.
 *
 * Tudo aqui é leitura: nenhuma função deste arquivo cria, apaga ou liga
 * traduções. Sem o Polylang ativo, cada post é um grupo de um, o seletor não
 * aparece e as listas ficam exatamente como eram.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Idiomas do site, na ordem do Polylang ('pt', 'en', 'es', 'fr').
 *
 * @return string[] Vazio quando o Polylang não está ativo.
 */
function ibdmar_admin_idiomas() {
	if ( ! function_exists( 'pll_languages_list' ) ) {
		return array();
	}
	return (array) pll_languages_list( array( 'fields' => 'slug' ) );
}

/**
 * Nome do idioma como o Polylang o mostra ("Português", "English"…), com o
 * slug em maiúsculas como reserva.
 *
 * @param string $slug Slug do idioma.
 * @return string
 */
function ibdmar_admin_nome_idioma( $slug ) {
	static $nomes = null;
	if ( null === $nomes ) {
		$nomes  = array();
		$slugs  = ibdmar_admin_idiomas();
		$rotulos = function_exists( 'pll_languages_list' ) ? (array) pll_languages_list( array( 'fields' => 'name' ) ) : array();
		if ( count( $slugs ) === count( $rotulos ) ) {
			$nomes = array_combine( $slugs, $rotulos );
		}
	}
	return isset( $nomes[ $slug ] ) ? $nomes[ $slug ] : strtoupper( $slug );
}

/**
 * Idioma de origem do conteúdo — o que a equipe escreve e de onde a tradução
 * automática parte. Definido pelo mu-plugin (IBDMAR_TRANSLATE_SOURCE_LANG);
 * sem ele, o idioma padrão do Polylang.
 *
 * @return string '' quando não dá para saber.
 */
function ibdmar_admin_idioma_origem() {
	if ( defined( 'IBDMAR_TRANSLATE_SOURCE_LANG' ) ) {
		return (string) IBDMAR_TRANSLATE_SOURCE_LANG;
	}
	return function_exists( 'pll_default_language' ) ? (string) pll_default_language() : '';
}

/**
 * Valor do seletor "Idioma" da barra de filtros, já validado.
 *
 * @return string '' (agrupado, padrão), 'falta' (só o que tem tradução
 *                faltando) ou o slug de um idioma.
 */
function ibdmar_admin_filtro_idioma() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- filtro de listagem, só muda o que a tela mostra.
	$valor = isset( $_GET['idioma'] ) ? sanitize_key( wp_unslash( $_GET['idioma'] ) ) : '';
	if ( 'falta' === $valor ) {
		return 'falta';
	}
	return in_array( $valor, ibdmar_admin_idiomas(), true ) ? $valor : '';
}

/**
 * As versões de um post em cada idioma, incluindo ele mesmo.
 *
 * Posts na lixeira (e ids de posts já apagados que o Polylang ainda guarda na
 * relação) ficam de fora: a lista mostraria um selo de tradução que, ao
 * clicar, abriria um formulário vazio.
 *
 * @param int $post_id Qualquer post do grupo.
 * @return array<string, int> slug do idioma => ID do post.
 */
function ibdmar_admin_traducoes_do_post( $post_id ) {
	if ( ! function_exists( 'pll_get_post_translations' ) ) {
		return array();
	}

	$versoes = array();
	foreach ( (array) pll_get_post_translations( $post_id ) as $idioma => $id ) {
		$id = (int) $id;
		if ( ! $id || ! $idioma ) {
			continue;
		}
		$status = get_post_status( $id );
		if ( ! $status || 'trash' === $status || 'auto-draft' === $status ) {
			continue;
		}
		$versoes[ $idioma ] = $id;
	}
	return $versoes;
}

/**
 * Transforma a lista de posts da consulta (que vem com todos os idiomas) nas
 * linhas que a tabela deve desenhar.
 *
 * Cada linha é:
 *   'post'       => WP_Post que representa a linha (a versão em português,
 *                   quando existe; senão, a primeira encontrada);
 *   'versoes'    => array<string, int> idioma => ID das versões existentes;
 *   'faltam'     => string[] idiomas sem versão;
 *   'traduzidos' => int quantos idiomas já existem.
 *
 * A ordem dos grupos é a da consulta, pela linha que representa o grupo —
 * assim "mais recentes primeiro" continua sendo pela data da publicação em
 * português, não pela data em que alguém traduziu.
 *
 * @param WP_Post[] $posts  Resultado de get_posts(), com 'lang' => ''.
 * @param string    $filtro Valor de ibdmar_admin_filtro_idioma().
 * @return array[] Lista de linhas.
 */
function ibdmar_admin_linhas_por_traducao( $posts, $filtro = '' ) {
	$idiomas = ibdmar_admin_idiomas();

	// Sem Polylang: cada post é uma linha, como sempre foi.
	if ( empty( $idiomas ) || ! function_exists( 'pll_get_post_language' ) ) {
		return array_map(
			function ( $post ) {
				return array( 'post' => $post, 'versoes' => array(), 'faltam' => array(), 'traduzidos' => 0 );
			},
			$posts
		);
	}

	$origem = ibdmar_admin_idioma_origem();
	$grupos = array();

	foreach ( $posts as $post ) {
		$versoes = ibdmar_admin_traducoes_do_post( $post->ID );
		if ( empty( $versoes ) ) {
			// Post sem idioma definido (cadastrado antes do Polylang, ou
			// idioma apagado): fica sozinho, com o próprio ID como chave,
			// para não se juntar a nenhum outro por engano.
			$versoes = array( (string) pll_get_post_language( $post->ID ) => $post->ID );
		}

		// Chave do grupo: o menor ID entre as versões. É o mesmo valor para
		// qualquer membro do grupo, então as quatro linhas caem na mesma
		// entrada, venham em que ordem vierem.
		$chave = min( array_values( $versoes ) );

		if ( ! isset( $grupos[ $chave ] ) ) {
			$grupos[ $chave ] = array( 'versoes' => $versoes, 'posts' => array(), 'ordem' => count( $grupos ) );
		}
		$idioma_do_post = (string) pll_get_post_language( $post->ID );
		$grupos[ $chave ]['posts'][ $idioma_do_post ] = $post;
	}

	$linhas = array();
	foreach ( $grupos as $grupo ) {
		// Representante da linha: a versão em português se ela veio na
		// consulta; senão a primeira que veio (um item que só existe em
		// inglês continua aparecendo, em vez de sumir da tela).
		$principal = isset( $grupo['posts'][ $origem ] ) ? $grupo['posts'][ $origem ] : reset( $grupo['posts'] );

		// Post sem idioma nenhum (cadastrado antes do Polylang, ou num CPT
		// que não é traduzível): não é "faltando tradução", é um registro
		// fora do sistema de idiomas. Sem isto ele apareceria com os quatro
		// selos apagados e entraria no filtro "só o que falta traduzir",
		// onde nunca sairia — não há como traduzi-lo sem antes dar um
		// idioma a ele, no wp-admin.
		$sem_idioma = array_keys( $grupo['versoes'] ) === array( '' );
		$faltam     = $sem_idioma ? array() : array_values( array_diff( $idiomas, array_keys( $grupo['versoes'] ) ) );

		$linha = array(
			'post'       => $principal,
			'versoes'    => $grupo['versoes'],
			'faltam'     => $faltam,
			'traduzidos' => count( array_intersect( $idiomas, array_keys( $grupo['versoes'] ) ) ),
		);

		if ( 'falta' === $filtro ) {
			if ( ! empty( $faltam ) ) {
				$linhas[] = $linha;
			}
			continue;
		}

		if ( '' !== $filtro ) {
			// Um idioma por vez: a linha passa a ser o post daquele idioma,
			// e some quando o grupo ainda não tem essa versão.
			if ( ! isset( $grupo['posts'][ $filtro ] ) ) {
				continue;
			}
			$linha['post'] = $grupo['posts'][ $filtro ];
		}

		$linhas[] = $linha;
	}

	return $linhas;
}

/**
 * Link "Traduzir agora" de um post, ou '' quando não cabe.
 *
 * Mesma ação (e mesmo handler) da listagem nativa do wp-admin
 * (ibdmar_acao_traduzir_agora, no mu-plugin), com as mesmas condições: a
 * tradução automática ligada, o post no idioma de origem e a pessoa podendo
 * editá-lo. Estava escrita à mão só em page-admin-noticias.php; agora vale
 * para todas as listas.
 *
 * @param int $post_id Post.
 * @return string URL com nonce, ou ''.
 */
function ibdmar_admin_url_traduzir( $post_id ) {
	if ( defined( 'IBDMAR_TRADUCAO_DESATIVADA' ) && IBDMAR_TRADUCAO_DESATIVADA ) {
		return '';
	}
	if ( ! function_exists( 'pll_get_post_language' ) || ! ibdmar_admin_idioma_origem() ) {
		return '';
	}
	if ( ibdmar_admin_idioma_origem() !== pll_get_post_language( $post_id ) ) {
		return '';
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return '';
	}
	return wp_nonce_url(
		admin_url( 'admin-post.php?action=ibdmar_traduzir_agora&post_id=' . $post_id ),
		'ibdmar_traduzir_agora_' . $post_id
	);
}

/**
 * Conteúdo da célula "Traduções": um selo por idioma do site.
 *
 * O idioma que já existe vira link para o formulário daquela versão (é assim
 * que se abre a tradução para revisar — antes era preciso achar a linha dela
 * no meio das repetidas). O que falta fica apagado e sem link. O title de
 * cada selo diz o nome do idioma por extenso e, quando existe, o status
 * daquela versão.
 *
 * @param array  $linha          Uma linha de ibdmar_admin_linhas_por_traducao().
 * @param string $url_formulario URL do formulário da tela, sem o post_id
 *                               (ex.: home_url('/administrativo/noticias/formulario/')).
 * @return string HTML já escapado.
 */
function ibdmar_admin_celula_traducoes( $linha, $url_formulario ) {
	$idiomas = ibdmar_admin_idiomas();
	$versoes = isset( $linha['versoes'] ) ? $linha['versoes'] : array();

	// Sem idiomas no site, ou registro sem idioma nenhum (ver o comentário
	// em ibdmar_admin_linhas_por_traducao()): quatro selos apagados diriam
	// que faltam traduções, quando o caso é outro.
	if ( empty( $idiomas ) || array_keys( $versoes ) === array( '' ) ) {
		return '—';
	}

	$atual = isset( $linha['post'] ) ? (int) $linha['post']->ID : 0;
	$html  = '';

	foreach ( $idiomas as $idioma ) {
		$rotulo = strtoupper( $idioma );
		$nome   = ibdmar_admin_nome_idioma( $idioma );

		if ( empty( $linha['versoes'][ $idioma ] ) ) {
			$html .= sprintf(
				'<span class="ibdmar-admin__lang" title="%s">%s</span>',
				/* translators: %s: nome do idioma. */
				esc_attr( sprintf( __( 'Ainda não traduzido para %s', 'ibdmar' ), $nome ) ),
				esc_html( $rotulo )
			);
			continue;
		}

		$id        = (int) $linha['versoes'][ $idioma ];
		$rascunho  = 'publish' !== get_post_status( $id );
		$titulo    = $rascunho
			/* translators: %s: nome do idioma. */
			? sprintf( __( 'Editar a versão em %s (rascunho)', 'ibdmar' ), $nome )
			/* translators: %s: nome do idioma. */
			: sprintf( __( 'Editar a versão em %s', 'ibdmar' ), $nome );
		$classes   = 'ibdmar-admin__lang is-present';
		$classes  .= $rascunho ? ' is-rascunho' : '';
		$classes  .= $id === $atual ? ' is-atual' : '';

		$html .= sprintf(
			'<a class="%s" href="%s" title="%s">%s</a>',
			esc_attr( $classes ),
			esc_url( add_query_arg( 'post_id', $id, $url_formulario ) ),
			esc_attr( $titulo ),
			esc_html( $rotulo )
		);
	}

	return $html;
}

/**
 * Seletor "Idioma" da barra de filtros das listas.
 *
 * Fica dentro do <form> da barra (method="get"), como o seletor de categoria
 * de Notícias, e se envia sozinho ao mudar. Não aparece sem o Polylang.
 *
 * @param string $filtro Valor atual (ibdmar_admin_filtro_idioma()).
 * @return void Imprime o HTML.
 */
function ibdmar_admin_campo_filtro_idioma( $filtro ) {
	$idiomas = ibdmar_admin_idiomas();
	if ( count( $idiomas ) < 2 ) {
		return;
	}
	?>
	<select name="idioma" class="ibdmar-admin__select" onchange="this.form.submit()" aria-label="<?php esc_attr_e( 'Mostrar por idioma', 'ibdmar' ); ?>">
		<option value="" <?php selected( $filtro, '' ); ?>><?php esc_html_e( 'Uma linha por publicação', 'ibdmar' ); ?></option>
		<option value="falta" <?php selected( $filtro, 'falta' ); ?>><?php esc_html_e( 'Só o que falta traduzir', 'ibdmar' ); ?></option>
		<?php foreach ( $idiomas as $ibdmar_idioma ) : ?>
			<option value="<?php echo esc_attr( $ibdmar_idioma ); ?>" <?php selected( $filtro, $ibdmar_idioma ); ?>>
				<?php
				/* translators: %s: nome do idioma. */
				echo esc_html( sprintf( __( 'Só em %s', 'ibdmar' ), ibdmar_admin_nome_idioma( $ibdmar_idioma ) ) );
				?>
			</option>
		<?php endforeach; ?>
	</select>
	<?php
}

/**
 * Frase acima da tabela explicando o que está sendo mostrado, e quantas
 * publicações são — sem ela, "15 linhas" para 60 posts parece coisa faltando.
 *
 * @param array  $linhas Linhas que a tabela vai desenhar.
 * @param string $filtro Valor atual do seletor.
 * @return void Imprime o HTML.
 */
function ibdmar_admin_resumo_traducoes( $linhas, $filtro ) {
	if ( count( ibdmar_admin_idiomas() ) < 2 ) {
		return;
	}

	$total = count( $linhas );

	// Lista vazia: quem fala é a mensagem de "nenhum … encontrado" logo
	// abaixo. "0 publicações." antes dela é ruído.
	if ( 0 === $total ) {
		return;
	}

	if ( 'falta' === $filtro ) {
		$texto = sprintf(
			/* translators: %d: número de publicações com tradução faltando. */
			_n(
				'%d publicação ainda não está em todos os idiomas.',
				'%d publicações ainda não estão em todos os idiomas.',
				$total,
				'ibdmar'
			),
			$total
		);
	} elseif ( '' !== $filtro ) {
		$texto = sprintf(
			/* translators: 1: número de publicações, 2: nome do idioma. */
			__( '%1$d publicações com versão em %2$s. Os selos mostram os outros idiomas do mesmo conteúdo.', 'ibdmar' ),
			$total,
			ibdmar_admin_nome_idioma( $filtro )
		);
	} else {
		$texto = sprintf(
			/* translators: %d: número de publicações. */
			_n(
				'%d publicação. Cada linha é uma publicação; os selos ao lado são as versões em outros idiomas — clique num deles para abrir aquela versão.',
				'%d publicações. Cada linha é uma publicação; os selos ao lado são as versões em outros idiomas — clique num deles para abrir aquela versão.',
				$total,
				'ibdmar'
			),
			$total
		);
	}
	?>
	<p class="ibdmar-admin__field-hint ibdmar-admin__resumo-traducoes"><?php echo esc_html( $texto ); ?></p>
	<?php
}

/**
 * Move para a lixeira um post E as versões dele nos outros idiomas.
 *
 * Por que isto virou necessário em 2026-11-01: com uma linha por idioma, quem
 * quisesse tirar uma notícia do ar apagava as quatro linhas, uma a uma.
 * Agora a lista mostra uma linha por publicação — se o "Excluir" dessa linha
 * levasse só o post em português, as versões em inglês, espanhol e francês
 * continuariam publicadas, acessíveis pelas URLs delas e aparecendo no site
 * naqueles idiomas, sem nenhuma linha no painel para encontrá-las. O botão
 * passa a fazer o que a tela promete: tirar a publicação do ar.
 *
 * É lixeira, não exclusão definitiva: o conteúdo continua recuperável em
 * wp-admin → Lixeira, versão por versão.
 *
 * @param int $post_id Qualquer versão da publicação.
 * @return int Quantas versões foram para a lixeira.
 */
function ibdmar_admin_lixeira_com_traducoes( $post_id ) {
	$ids = ibdmar_admin_traducoes_do_post( $post_id );
	if ( empty( $ids ) ) {
		$ids = array( $post_id );
	}

	$movidos = 0;
	foreach ( $ids as $id ) {
		if ( wp_trash_post( (int) $id ) ) {
			++$movidos;
		}
	}
	return $movidos;
}

/**
 * Frase extra do confirm() do "Excluir", dizendo quantas traduções vão junto.
 *
 * Sem ela o aviso ("Mover esta notícia para a lixeira?") esconderia que o
 * clique leva também as outras três versões.
 *
 * @param array $linha Linha de ibdmar_admin_linhas_por_traducao().
 * @return string Frase pronta, ou '' quando só existe uma versão.
 */
function ibdmar_admin_aviso_exclusao( $linha ) {
	$quantas = isset( $linha['versoes'] ) ? count( $linha['versoes'] ) : 1;
	if ( $quantas < 2 ) {
		return '';
	}
	return sprintf(
		/* translators: %d: número de traduções que vão para a lixeira junto com o original. */
		_n(
			'A versão em outro idioma vai junto.',
			'As %d versões nos outros idiomas vão junto.',
			$quantas - 1,
			'ibdmar'
		),
		$quantas - 1
	);
}

/**
 * IDs de um termo em TODOS os idiomas, a partir do slug em português.
 *
 * Para filtrar uma lista do painel por taxonomia sem perder as traduções. O
 * bug que isto corrige: uma `tax_query` com `'field' => 'slug'` resolve o
 * slug pelo idioma da requisição (o Polylang filtra até o get_terms() interno
 * do WP_Tax_Query), então pedir o slug PT "livro" numa lista com
 * `'lang' => ''` trazia só os livros em português — as versões em inglês
 * ("book"), espanhol ("libro") e francês ("livre") ficavam de fora. É o mesmo
 * bug já documentado em page-livros.php e inc/nav-fallback.php para o site
 * público, que tinha ficado de pé nas telas do painel.
 *
 * @param string $taxonomy Taxonomia ('tipo_publicacao', 'categoria_noticia').
 * @param string $slug_pt  Slug do termo em português.
 * @return int[] IDs dos termos; vazio quando o termo não existe.
 */
function ibdmar_admin_termos_todos_idiomas( $taxonomy, $slug_pt ) {
	$termos = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'slug'       => $slug_pt,
			'hide_empty' => false,
			// Sem isto o próprio get_terms() já volta vazio fora do PT.
			'lang'       => '',
		)
	);

	if ( empty( $termos ) || is_wp_error( $termos ) ) {
		return array();
	}

	$pt_id = (int) $termos[0]->term_id;

	if ( ! function_exists( 'pll_get_term_translations' ) ) {
		return array( $pt_id );
	}

	$ids = array_map( 'intval', array_values( (array) pll_get_term_translations( $pt_id ) ) );
	$ids = array_values( array_unique( array_filter( $ids ) ) );

	return $ids ? $ids : array( $pt_id );
}

/**
 * Bloco "Idioma" da coluna lateral dos formulários do painel.
 *
 * Por que existe (2026-11-02): com os selos da coluna "Traduções", abrir a
 * versão em inglês de um livro passou a ser um clique — e o formulário era
 * idêntico ao do original, sem nada dizendo qual versão estava ali. Dava para
 * reescrever a tradução achando que se estava corrigindo o original. Só o
 * formulário de Notícias tinha esse indicador; agora é o mesmo bloco em
 * todos.
 *
 * Numa tradução o bloco avisa, e oferece o caminho de volta ao original: é
 * ele que a equipe edita no dia a dia, e é dele que a tradução automática
 * parte — uma correção feita só na tradução é desfeita no próximo salvamento
 * do original (ver "TRADUÇÕES ACOMPANHAM O ORIGINAL", no mu-plugin).
 *
 * @param int    $post_id        Post aberto no formulário; 0 num registro novo.
 * @param string $url_formulario URL do formulário da tela, sem o post_id —
 *                               para o link "abrir o original".
 * @return void Imprime o HTML.
 */
function ibdmar_admin_campo_idioma_do_post( $post_id, $url_formulario = '' ) {
	if ( count( ibdmar_admin_idiomas() ) < 2 || ! function_exists( 'pll_get_post_language' ) ) {
		return;
	}

	$origem = ibdmar_admin_idioma_origem();
	$idioma = $post_id ? (string) pll_get_post_language( $post_id ) : $origem;
	$e_traducao = $post_id && $idioma && $origem && $idioma !== $origem;

	$original_id = 0;
	if ( $e_traducao ) {
		$versoes     = ibdmar_admin_traducoes_do_post( $post_id );
		$original_id = isset( $versoes[ $origem ] ) ? (int) $versoes[ $origem ] : 0;
	}
	?>
	<div class="ibdmar-admin__field<?php echo $e_traducao ? ' ibdmar-admin__field--traducao' : ''; ?>">
		<label><?php esc_html_e( 'Idioma', 'ibdmar' ); ?></label>
		<p class="ibdmar-admin__lang-current"><?php echo esc_html( $idioma ? ibdmar_admin_nome_idioma( $idioma ) : '—' ); ?></p>
		<?php if ( $e_traducao ) : ?>
			<p class="ibdmar-admin__field-hint">
				<?php
				printf(
					/* translators: %s: nome do idioma desta versão. */
					esc_html__( 'Esta é a versão em %s, não o original. O que você escrever aqui pode ser substituído quando o original em português for salvo de novo.', 'ibdmar' ),
					esc_html( ibdmar_admin_nome_idioma( $idioma ) )
				);
				?>
			</p>
			<?php if ( $original_id && $url_formulario ) : ?>
				<p class="ibdmar-admin__field-hint">
					<a href="<?php echo esc_url( add_query_arg( 'post_id', $original_id, $url_formulario ) ); ?>"><?php esc_html_e( 'Abrir o original em português', 'ibdmar' ); ?></a>
				</p>
			<?php endif; ?>
		<?php else : ?>
			<p class="ibdmar-admin__field-hint"><?php esc_html_e( 'Traduções são criadas pelo wp-admin (ícone "+" na tela de tradução) ou revisadas na Auditoria de Tradução.', 'ibdmar' ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}
