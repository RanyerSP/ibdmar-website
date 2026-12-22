<?php
/**
 * Template Name: Cadastro
 *
 * Cadastro real de associado — Figma node 461:420 (grupo Associados). Campos
 * reais do node: Nome completo, E-mail, Telefone, CPF (obrigatório só para
 * brasileiros desde 2026-10-09, com a pergunta de nacionalidade), Senha, Confirmar
 * senha, checkbox de aceite, botão "Criar conta", link "Já é associado?
 * Entrar". Pedido do Ranyer 2026-08-22 (antes fora de escopo).
 *
 * Senha e Confirmar senha saíram do formulário em 2026-10-21 (diferença
 * consciente em relação ao Figma). Com a senha escolhida aqui, alguém podia
 * cadastrar o e-mail de outra pessoa com uma senha dele e entrar na conta
 * depois que ela clicasse no link de confirmação. Agora a conta nasce com uma
 * senha aleatória que ninguém conhece, e a pessoa cria a dela ao abrir o link
 * do e-mail (ibdmar_processar_verificacao_email(), em inc/auth-security.php,
 * leva a /nova-senha/).
 *
 * Ao enviar: cria um usuário WP real (role subscriber) + um post 'associado'
 * real (post_status=pending — "Em análise", ver inc/associado.php pro
 * mapeamento de status completo) e manda o e-mail de confirmação; não loga
 * (ver o fim do envio, abaixo). Sem aprovação automática — fica pendente até
 * a equipe revisar (decisão confirmada com o Ranyer).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ibdmar_entrar_url = ibdmar_nav_translated_url( 'entrar', '/entrar/' );

// Só afasta daqui quem JÁ tem pra onde ir (staff ou associado com cadastro).
// Um usuário logado sem associado é exatamente quem essa página serve — é o
// destino real do ramo (c) do login (ver page-login.php) — bug real
// encontrado testando o fluxo ponta a ponta 2026-08-22: o guard antigo
// redirecionava esse caso pra ibdmar_post_login_redirect_url(), que devolve
// a própria URL de /cadastro/ pra esse mesmo usuário — loop infinito.
// A regra de "staff" aqui precisa ser a mesma de ibdmar_post_login_redirect_url()
// (ibdmar_pode_usar_painel()): com regras diferentes, quem passasse numa e não
// na outra voltaria pra cá em loop.
if ( is_user_logged_in() && ( ibdmar_pode_usar_painel() || ibdmar_get_associado_post( get_current_user_id() ) ) ) {
	wp_safe_redirect( ibdmar_post_login_redirect_url( get_current_user_id() ) );
	exit;
}

$ibdmar_cadastro_erro = '';

// Envios aceitos por IP dentro de uma hora (contando os com erro). Freia
// criação de contas em massa — cada uma dispara um e-mail de confirmação — e
// o envio em série de avisos de "tentaram se cadastrar com seu e-mail" (ver
// abaixo). Ver seção 3 de inc/auth-security.php.
$ibdmar_cadastro_max_por_hora = 10;

if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['ibdmar_cadastro_nonce'] ) ) {
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ibdmar_cadastro_nonce'] ) ), 'ibdmar_cadastro' ) ) {
		$ibdmar_cadastro_erro = __( 'Sessão expirada, tente novamente.', 'ibdmar' );
	} elseif ( ibdmar_armadilha_acionada() ) {
		// Robô que preencheu o campo-armadilha: mesma resposta de um cadastro
		// que deu certo, sem criar nada.
		wp_safe_redirect( add_query_arg( 'ibdmar_cadastro', 'confirmar-email', $ibdmar_entrar_url ) );
		exit;
	} elseif ( ibdmar_limite_atingido( 'cadastro', $ibdmar_cadastro_max_por_hora ) ) {
		$ibdmar_cadastro_erro = __( 'Não foi possível criar a conta. Tente novamente.', 'ibdmar' );
	} else {
		ibdmar_limite_registrar( 'cadastro', HOUR_IN_SECONDS );

		$nome       = isset( $_POST['nome'] ) ? sanitize_text_field( wp_unslash( $_POST['nome'] ) ) : '';
		$email      = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$telefone   = isset( $_POST['telefone'] ) ? sanitize_text_field( wp_unslash( $_POST['telefone'] ) ) : '';
		$cpf        = isset( $_POST['cpf'] ) ? sanitize_text_field( wp_unslash( $_POST['cpf'] ) ) : '';
		$aceite     = ! empty( $_POST['aceite_termos'] );
		// CPF obrigatório só para brasileiros (2026-10-09). Sem o campo
		// (formulário aberto antes da mudança), vale "brasileira", que é a
		// regra de antes: CPF obrigatório.
		$nacionalidade = isset( $_POST['nacionalidade'] ) && 'estrangeira' === $_POST['nacionalidade'] ? 'estrangeira' : 'brasileira';
		$cpf_vazio     = '' === trim( $cpf );

		// Sem senha desde 2026-10-21 (ver o topo do arquivo). Um formulário
		// aberto antes da mudança ainda manda 'senha' e 'confirmar_senha': são
		// ignoradas, e a pessoa cria a senha pelo link do e-mail como todos.
		if ( ! $nome || ! is_email( $email ) ) {
			$ibdmar_cadastro_erro = __( 'Preencha nome e e-mail.', 'ibdmar' );
		} elseif ( '' !== trim( $telefone ) && ! ibdmar_telefone_valido( trim( $telefone ) ) ) {
			// (2026-11-01) O telefone passava direto: o cadastro gravava o que
			// viesse, inclusive letras. Passa a valer aqui a mesma regra que a
			// Minha Área já usa para a correção do próprio telefone
			// (ibdmar_telefone_valido(), em inc/privacidade.php): 8 a 15 dígitos,
			// '+' opcional no começo, pontuação usual aceita. O campo continua
			// opcional — vazio passa.
			$ibdmar_cadastro_erro = __( 'Telefone inválido. Digite só os números, com DDD — ou, de fora do Brasil, comece com "+" e o código do país.', 'ibdmar' );
		} elseif ( 'brasileira' === $nacionalidade && $cpf_vazio ) {
			$ibdmar_cadastro_erro = __( 'Informe o CPF. Ele é obrigatório para brasileiros.', 'ibdmar' );
		} elseif ( ! $cpf_vazio && ! ibdmar_validar_cpf( $cpf ) ) {
			// Quem preenche é conferido, brasileiro ou não.
			$ibdmar_cadastro_erro = __( 'CPF inválido. Confira os números digitados.', 'ibdmar' );
		} elseif ( ! $aceite ) {
			$ibdmar_cadastro_erro = __( 'É preciso aceitar os termos para continuar.', 'ibdmar' );
		} elseif ( is_user_logged_in() && ( email_exists( $email ) || username_exists( $email ) ) ) {
			// Quem já está logado não está testando endereços de ninguém: segue
			// a mensagem de sempre. Pelo desvio abaixo ele iria para /entrar/,
			// que manda o logado de volta pra cá, sem aviso nenhum (2026-10-21).
			$ibdmar_cadastro_erro = __( 'Já existe uma conta com este e-mail.', 'ibdmar' );
		} elseif ( email_exists( $email ) || username_exists( $email ) ) {
			// E-mail que já tem conta (2026-10-21): mesma resposta de um cadastro
			// que deu certo, sem criar nada. Até aqui a tela dizia "Já existe uma
			// conta com este e-mail", o que confirmava, para quem testasse
			// endereços, quem tem conta no IBDMAR. Quem é dono do e-mail recebe
			// um aviso com o link do "Esqueci a senha" no lugar do link de
			// confirmação (ibdmar_avisar_cadastro_repetido(), em
			// inc/auth-security.php). username_exists() também: o login das
			// contas do cadastro é o próprio e-mail, e uma conta antiga com esse
			// login e outro e-mail faria wp_insert_user() falhar com uma
			// mensagem diferente desta.
			$ibdmar_dono = get_user_by( 'email', $email );
			if ( ! $ibdmar_dono ) {
				$ibdmar_dono = get_user_by( 'login', $email );
			}
			ibdmar_avisar_cadastro_repetido( $ibdmar_dono );

			wp_safe_redirect( add_query_arg( 'ibdmar_cadastro', 'confirmar-email', $ibdmar_entrar_url ) );
			exit;
		} else {
			$cpf = $cpf_vazio ? '' : ibdmar_normalizar_cpf( $cpf );
			// Senha aleatória, que ninguém vê nem recebe (2026-10-21): a conta
			// não entra com ela, e o clique no link de confirmação a troca por
			// outra aleatória antes de levar à criação da senha de verdade.
			$user_id = wp_insert_user(
				array(
					'user_login'   => $email,
					'user_email'   => $email,
					'user_pass'    => wp_generate_password( 32, true, true ),
					'display_name' => $nome,
					'role'         => 'subscriber',
				)
			);

			if ( is_wp_error( $user_id ) ) {
				$ibdmar_cadastro_erro = __( 'Não foi possível criar a conta. Tente novamente.', 'ibdmar' );
			} else {
				// Prova do consentimento: data, IP e a versão dos documentos
				// que estavam no ar neste momento. O checkbox já foi validado
				// acima ($aceite); sem este registro, o site exigia concordar
				// e não guardava prova de nada (Art. 8º §2º da LGPD — ver
				// inc/consentimento.php).
				ibdmar_registrar_aceite( $user_id, 'cadastro' );

				$associado_id = wp_insert_post(
					array(
						'post_type'   => 'associado',
						'post_status' => 'pending',
						'post_title'  => $nome,
					)
				);

				if ( $associado_id && ! is_wp_error( $associado_id ) && function_exists( 'update_field' ) ) {
					update_field( 'usuario_vinculado', $user_id, $associado_id );
					update_field( 'cpf', $cpf, $associado_id );
					update_field( 'nacionalidade', $nacionalidade, $associado_id );
					update_field( 'telefone', $telefone, $associado_id );
				}

				// Confirmação de e-mail: a conta nasce inativa e recebe um link
				// de ativação. Não logamos automaticamente — o usuário só entra
				// após confirmar o e-mail e criar a senha, na tela para onde o
				// link leva (ver inc/auth-security.php). Depois disso, o login
				// normal cai em /minha-area/ pela regra de redirect de sempre.
				ibdmar_iniciar_verificacao_email( $user_id );

				wp_safe_redirect( add_query_arg( 'ibdmar_cadastro', 'confirmar-email', $ibdmar_entrar_url ) );
				exit;
			}
		}
	}
}

// (2026-11-01) O que a pessoa digitou volta preenchido quando o envio dá
// erro — antes o formulário voltava em branco e ela redigitava tudo por causa
// de um dígito do CPF. São valores que já passaram por sanitize_text_field()/
// sanitize_email() acima e saem por esc_attr() no value do campo. Só chegam
// aqui os envios que deram erro: o que dá certo redireciona antes.
$ibdmar_nome_digitado     = isset( $nome ) ? $nome : '';
$ibdmar_email_digitado    = isset( $email ) ? $email : '';
$ibdmar_telefone_digitado = isset( $telefone ) ? $telefone : '';
$ibdmar_cpf_digitado      = isset( $cpf ) ? $cpf : '';

// Nacionalidade marcada no formulário: a que a pessoa escolheu, se o envio
// voltou com erro; senão, "Brasileira" no site em português e "Outra" nos
// outros idiomas.
if ( isset( $nacionalidade ) ) {
	$ibdmar_nacionalidade_marcada = $nacionalidade;
} else {
	$ibdmar_nacionalidade_marcada = ( function_exists( 'pll_current_language' ) && 'pt' !== pll_current_language() ) ? 'estrangeira' : 'brasileira';
}

get_header();

get_template_part(
	'template-parts/sections/subpage-hero',
	null,
	array(
		'title'  => __( 'Cadastro', 'ibdmar' ),
		'parent' => array(
			'label' => __( 'Associados', 'ibdmar' ),
			'url'   => ibdmar_nav_translated_url( 'associados', '/associados/' ),
		),
	)
);
?>

<section class="ibdmar-page-section">
	<div class="ibdmar-container">
		<div class="ibdmar-login-card">
			<h2 class="ibdmar-login-card__title"><?php esc_html_e( 'Criar conta de associado', 'ibdmar' ); ?></h2>
			<p class="ibdmar-login-card__subtitle"><?php esc_html_e( 'Seu cadastro fica em análise até a equipe do IBDMAR confirmar.', 'ibdmar' ); ?></p>

			<?php if ( $ibdmar_cadastro_erro ) : ?>
				<p class="ibdmar-contact-form__status ibdmar-contact-form__status--error" role="alert"><?php echo esc_html( $ibdmar_cadastro_erro ); ?></p>
			<?php endif; ?>

			<form class="ibdmar-login-card__form" method="post" action="">
				<?php wp_nonce_field( 'ibdmar_cadastro', 'ibdmar_cadastro_nonce' ); ?>
				<?php ibdmar_campo_armadilha(); ?>
				<?php
				/*
				 * 2026-09-24: atributos pro celular preencher e digitar mais fácil —
				 * autocomplete (name/email/tel) deixa o navegador sugerir os dados já
				 * salvos; CPF abre o teclado numérico (inputmode) e não é sugerido
				 * pelo navegador (dado sensível, autocomplete off). O "new-password"
				 * dos campos de senha foi junto com eles para /nova-senha/
				 * (2026-10-21).
				 *
				 * 2026-11-01: CPF e telefone ganharam máscara
				 * (data-ibdmar-mascara, ver assets/js/form-mascaras.js). O campo
				 * passa a aceitar só o que pode ser um CPF ou um telefone e põe a
				 * pontuação sozinho — dava para digitar
				 * "156156asfsa561fgasgva" no CPF e só descobrir o erro depois de
				 * enviar. É conforto de digitação: as conferências que valem
				 * continuam sendo as do servidor, no topo deste arquivo.
				 */
				?>
				<div class="ibdmar-footer__field">
					<label for="ibdmar-cadastro-nome"><?php esc_html_e( 'Nome completo', 'ibdmar' ); ?></label>
					<input type="text" id="ibdmar-cadastro-nome" name="nome" value="<?php echo esc_attr( $ibdmar_nome_digitado ); ?>" autocomplete="name" required<?php echo $ibdmar_cadastro_erro ? '' : ' autofocus'; ?>>
				</div>
				<div class="ibdmar-footer__field">
					<label for="ibdmar-cadastro-email"><?php esc_html_e( 'E-mail', 'ibdmar' ); ?></label>
					<input type="email" id="ibdmar-cadastro-email" name="email" value="<?php echo esc_attr( $ibdmar_email_digitado ); ?>" autocomplete="email" placeholder="<?php echo esc_attr_x( 'seu@email.com', 'placeholder de e-mail', 'ibdmar' ); ?>" required>
				</div>
				<div class="ibdmar-footer__field">
					<label for="ibdmar-cadastro-telefone"><?php esc_html_e( 'Telefone', 'ibdmar' ); ?></label>
					<input type="tel" id="ibdmar-cadastro-telefone" name="telefone" value="<?php echo esc_attr( $ibdmar_telefone_digitado ); ?>" autocomplete="tel" inputmode="tel" maxlength="30" placeholder="(31) 99999-9999" data-ibdmar-mascara="telefone" aria-describedby="ibdmar-cadastro-telefone-dica">
					<p class="ibdmar-campo-dica" id="ibdmar-cadastro-telefone-dica"><?php esc_html_e( 'Só números: DDD e telefone. De fora do Brasil, comece com "+" e o código do país.', 'ibdmar' ); ?></p>
				</div>
				<fieldset class="ibdmar-cadastro-nacionalidade">
					<legend><?php esc_html_e( 'Nacionalidade', 'ibdmar' ); ?></legend>
					<div class="ibdmar-cadastro-nacionalidade__opcoes">
						<?php foreach ( ibdmar_nacionalidades() as $ibdmar_valor => $ibdmar_rotulo ) : ?>
							<label class="ibdmar-cadastro-nacionalidade__opcao">
								<input type="radio" name="nacionalidade" value="<?php echo esc_attr( $ibdmar_valor ); ?>" <?php checked( $ibdmar_nacionalidade_marcada, $ibdmar_valor ); ?>>
								<span><?php echo esc_html( $ibdmar_rotulo ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				</fieldset>
				<?php
				/*
				 * 2026-10-27: o campo aceita só os números do CPF, e nada além
				 * disso. Antes era um texto livre de qualquer tamanho: dava pra
				 * digitar letras, 8 dígitos ou 40, e o erro só aparecia depois
				 * de enviar o formulário, com a página recarregada e o resto
				 * dos campos para reler.
				 *
				 * São três camadas, da mais fraca pra mais forte:
				 *   - maxlength/pattern: o próprio navegador cobra um CPF
				 *     completo antes de enviar, e mostra o 'title' como
				 *     explicação. Vale sem JavaScript nenhum.
				 *   - a máscara (assets/js/form-mascaras.js, pelo
				 *     data-ibdmar-mascara): apaga o que não for número a cada
				 *     tecla e põe a pontuação sozinha, então um CPF colado com
				 *     máscara, ou digitado cru, fica igual nos dois casos.
				 *   - ibdmar_validar_cpf() no servidor (topo deste arquivo), que
				 *     confere os dígitos verificadores. É a única que de fato
				 *     decide: as duas de cima rodam no computador de quem
				 *     preenche e podem ser desligadas.
				 *
				 * (2026-11-03) O 'pattern' aceita as DUAS formas, de propósito:
				 * com a máscara ligada o campo vale "000.000.000-00", e sem
				 * JavaScript a pessoa digita os 11 números direto. Um pattern
				 * só do formato com pontuação recusaria quem está sem
				 * JavaScript, que é justamente quem a camada do navegador
				 * deveria proteger. O 'minlength' saiu junto: o pattern já
				 * cobra o tamanho exato nos dois casos, e com a máscara ele
				 * recusava o campo no meio da digitação.
				 */
				?>
				<div class="ibdmar-footer__field ibdmar-cadastro-cpf-campo" id="ibdmar-cadastro-cpf-campo">
					<label for="ibdmar-cadastro-cpf"><?php esc_html_e( 'CPF', 'ibdmar' ); ?></label>
					<input type="text" id="ibdmar-cadastro-cpf" name="cpf"
						value="<?php echo esc_attr( $ibdmar_cpf_digitado ); ?>"
						inputmode="numeric" autocomplete="off"
						maxlength="14" pattern="([0-9]{3}\.[0-9]{3}\.[0-9]{3}-[0-9]{2}|[0-9]{11})"
						placeholder="000.000.000-00"
						data-ibdmar-mascara="cpf"
						aria-describedby="ibdmar-cadastro-cpf-dica"
						title="<?php esc_attr_e( 'O CPF tem 11 números. Os pontos e o traço aparecem sozinhos enquanto você digita.', 'ibdmar' ); ?>">
					<p class="ibdmar-campo-dica" id="ibdmar-cadastro-cpf-dica"><?php esc_html_e( 'Só os 11 números do CPF — os pontos e o traço aparecem sozinhos.', 'ibdmar' ); ?></p>
				</div>
				<?php
				// No lugar dos campos de senha (2026-10-21): o aviso de que ela é
				// criada depois, pelo link do e-mail. Ver o topo do arquivo.
				?>
				<p class="ibdmar-login-card__subtitle"><?php esc_html_e( 'Você vai receber um link no seu e-mail: ao abri-lo, você confirma o endereço e cria a senha da sua conta.', 'ibdmar' ); ?></p>
				<label class="ibdmar-cadastro-terms">
					<input type="checkbox" name="aceite_termos" value="1" required>
					<?php
					// A frase vai num <span> só: o <label> é flex, e sem ele cada
					// trecho de texto e cada link viravam uma coluna estreita no
					// celular (2026-10-02).
					?>
					<span>
					<?php
					printf(
						/* translators: 1: link to privacy policy, 2: link to terms of use */
						esc_html__( 'Li e aceito a %1$s e os %2$s.', 'ibdmar' ),
						// Mesma página cuja versão vai para o registro do aceite
						// (inc/consentimento.php): a do idioma do cadastro, ou a
						// portuguesa se não houver tradução.
						'<a href="' . esc_url( ibdmar_aceite_url( 'politica-de-privacidade' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Política de Privacidade', 'ibdmar' ) . '</a>',
						'<a href="' . esc_url( ibdmar_aceite_url( 'termos-de-uso' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Termos de Uso', 'ibdmar' ) . '</a>'
					);
					?>
					</span>
				</label>
				<button type="submit" class="ibdmar-btn ibdmar-btn--primary ibdmar-login-card__submit"><?php esc_html_e( 'Criar conta', 'ibdmar' ); ?></button>
			</form>

			<p class="ibdmar-login-card__signup">
				<?php esc_html_e( 'Já é associado?', 'ibdmar' ); ?>
				<a href="<?php echo esc_url( $ibdmar_entrar_url ); ?>"><?php esc_html_e( 'Entrar', 'ibdmar' ); ?></a>
			</p>
		</div>
	</div>
</section>

<script>
( function () {
	// CPF só para brasileiros (2026-10-09): o campo aparece com "Brasileira"
	// marcada e vira obrigatório; com "Outra", some e fica desativado, então
	// não é enviado (um CPF digitado antes da troca não vira erro escondido).
	// Sem JavaScript o campo fica visível, e o servidor aplica a mesma regra
	// (topo deste arquivo).
	var campo = document.getElementById( 'ibdmar-cadastro-cpf-campo' );
	var cpf = document.getElementById( 'ibdmar-cadastro-cpf' );
	var opcoes = document.querySelectorAll( 'input[name="nacionalidade"]' );
	if ( ! campo || ! cpf || ! opcoes.length ) {
		return;
	}
	function atualizar() {
		var marcada = document.querySelector( 'input[name="nacionalidade"]:checked' );
		var brasileira = ! marcada || 'brasileira' === marcada.value;
		campo.hidden = ! brasileira;
		cpf.disabled = ! brasileira;
		cpf.required = brasileira;
	}
	for ( var i = 0; i < opcoes.length; i++ ) {
		opcoes[ i ].addEventListener( 'change', atualizar );
	}
	atualizar();

	/*
	 * (2026-11-03) Aqui havia um segundo ouvinte de 'input' no CPF, do
	 * 2026-10-27, que apagava o que não fosse número. Ele saiu porque a
	 * máscara (assets/js/form-mascaras.js) já faz isso e ainda põe a
	 * pontuação — e os dois juntos brigavam a cada tecla: um tirava os
	 * pontos que o outro acabara de pôr, e cada um recolocava o cursor
	 * contando um valor diferente. Este bloco continua cuidando só do
	 * mostrar/esconder do campo pela nacionalidade.
	 */
} )();
</script>
<?php
get_footer();
