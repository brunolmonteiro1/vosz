<?php
/**
 * Painel: Vosz Doações → Doações / Configurações. Só administradores (manage_options).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Vosz_Doacoes_Admin {

	const CAPACIDADE = 'manage_options';

	const STATUS_ROTULOS = array(
		'iniciada'   => 'Iniciada (não paga)',
		'aguardando' => 'Aguardando Pix',
		'paga'       => 'Paga',
		'falhou'     => 'Falhou',
		'expirada'   => 'Expirada',
	);

	public static function iniciar() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_vosz_doacoes_salvar', array( __CLASS__, 'salvar' ) );
		add_action( 'admin_post_vosz_doacoes_exportar', array( __CLASS__, 'exportar' ) );
		add_action( 'admin_post_vosz_doacoes_testar', array( __CLASS__, 'testar' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( VOSZ_DOACOES_ARQUIVO ), array( __CLASS__, 'links' ) );
	}

	/**
	 * @param array $links Links.
	 * @return array
	 */
	public static function links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=vosz-doacoes-config' ) ) . '">Configurações</a>' );
		return $links;
	}

	public static function menu() {
		add_menu_page( 'Vosz Doações', 'Vosz Doações', self::CAPACIDADE, 'vosz-doacoes', array( __CLASS__, 'pagina_doacoes' ), 'dashicons-heart', 58 );
		add_submenu_page( 'vosz-doacoes', 'Doações', 'Doações', self::CAPACIDADE, 'vosz-doacoes', array( __CLASS__, 'pagina_doacoes' ) );
		add_submenu_page( 'vosz-doacoes', 'Configurações', 'Configurações', self::CAPACIDADE, 'vosz-doacoes-config', array( __CLASS__, 'pagina_config' ) );
	}

	private static function exigir_permissao() {
		if ( ! current_user_can( self::CAPACIDADE ) ) {
			wp_die( 'Sem permissão.', 403 );
		}
	}

	/* ------------------------------------------------------------------ Doações */

	public static function pagina_doacoes() {
		self::exigir_permissao();
		$filtros = array(
			'campanha' => isset( $_GET['campanha'] ) ? sanitize_key( wp_unslash( $_GET['campanha'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
			'status'   => isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
			'modo'     => isset( $_GET['modo'] ) ? sanitize_key( wp_unslash( $_GET['modo'] ) ) : Vosz_Doacoes_Config::modo(), // phpcs:ignore WordPress.Security.NonceVerification
		);
		$linhas = Vosz_Doacoes_Registro::listar( $filtros, 200 );
		$totais = Vosz_Doacoes_Registro::totais();
		?>
		<div class="wrap">
			<h1>Doações</h1>
			<p>Registro mínimo para conferência. A fonte oficial é o painel do Stripe (nome e e-mail do doador ficam lá, não aqui).</p>

			<h2>Totais</h2>
			<table class="widefat striped" style="max-width:760px">
				<thead><tr><th>Campanha</th><th>Modo</th><th>Situação</th><th>Quantidade</th><th>Total</th></tr></thead>
				<tbody>
				<?php if ( ! $totais ) : ?>
					<tr><td colspan="5">Nenhuma doação registrada ainda.</td></tr>
				<?php endif; ?>
				<?php foreach ( $totais as $linha ) : ?>
					<tr>
						<td><?php echo esc_html( $linha['campanha'] ); ?></td>
						<td><?php echo esc_html( 'producao' === $linha['modo'] ? 'Produção' : 'Teste' ); ?></td>
						<td><?php echo esc_html( isset( self::STATUS_ROTULOS[ $linha['status'] ] ) ? self::STATUS_ROTULOS[ $linha['status'] ] : $linha['status'] ); ?></td>
						<td><?php echo esc_html( $linha['quantidade'] ); ?></td>
						<td><?php echo esc_html( Vosz_Doacoes_Valores::formatar( (int) $linha['total'] ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<h2>Últimas 200</h2>
			<form method="get" style="margin-bottom:12px">
				<input type="hidden" name="page" value="vosz-doacoes">
				<select name="modo">
					<option value="teste" <?php selected( $filtros['modo'], 'teste' ); ?>>Teste</option>
					<option value="producao" <?php selected( $filtros['modo'], 'producao' ); ?>>Produção</option>
				</select>
				<select name="status">
					<option value="">Todas as situações</option>
					<?php foreach ( self::STATUS_ROTULOS as $valor => $rotulo ) : ?>
						<option value="<?php echo esc_attr( $valor ); ?>" <?php selected( $filtros['status'], $valor ); ?>><?php echo esc_html( $rotulo ); ?></option>
					<?php endforeach; ?>
				</select>
				<select name="campanha">
					<option value="">Todas as campanhas</option>
					<?php foreach ( array_keys( Vosz_Doacoes_Campanhas::definicoes() ) as $id ) : ?>
						<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $filtros['campanha'], $id ); ?>><?php echo esc_html( $id ); ?></option>
					<?php endforeach; ?>
				</select>
				<button class="button">Filtrar</button>
				<a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array_merge( array( 'action' => 'vosz_doacoes_exportar' ), $filtros ), admin_url( 'admin-post.php' ) ), 'vosz_doacoes_exportar' ) ); ?>">Exportar CSV</a>
			</form>

			<table class="widefat striped">
				<thead><tr><th>Criada em (UTC)</th><th>Campanha</th><th>Valor</th><th>Situação</th><th>Sessão no Stripe</th></tr></thead>
				<tbody>
				<?php if ( ! $linhas ) : ?>
					<tr><td colspan="5">Nada com esses filtros.</td></tr>
				<?php endif; ?>
				<?php foreach ( $linhas as $linha ) : ?>
					<?php
					$base = 'producao' === $linha['modo'] ? 'https://dashboard.stripe.com/' : 'https://dashboard.stripe.com/test/';
					$link = $linha['payment_intent'] ? $base . 'payments/' . rawurlencode( $linha['payment_intent'] ) : $base . 'checkout/sessions/' . rawurlencode( $linha['sessao_id'] );
					?>
					<tr>
						<td><?php echo esc_html( $linha['criada_em'] ); ?></td>
						<td><?php echo esc_html( $linha['campanha'] ); ?></td>
						<td><?php echo esc_html( Vosz_Doacoes_Valores::formatar( (int) $linha['valor_centavos'] ) ); ?></td>
						<td><?php echo esc_html( isset( self::STATUS_ROTULOS[ $linha['status'] ] ) ? self::STATUS_ROTULOS[ $linha['status'] ] : $linha['status'] ); ?></td>
						<td><a href="<?php echo esc_url( $link ); ?>" target="_blank" rel="noopener">Abrir</a></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	public static function exportar() {
		self::exigir_permissao();
		check_admin_referer( 'vosz_doacoes_exportar' );
		$filtros = array();
		foreach ( array( 'campanha', 'status', 'modo' ) as $campo ) {
			$filtros[ $campo ] = isset( $_GET[ $campo ] ) ? sanitize_key( wp_unslash( $_GET[ $campo ] ) ) : '';
		}
		$linhas = Vosz_Doacoes_Registro::listar( $filtros, 0 );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="vosz-doacoes-' . gmdate( 'Y-m-d' ) . '.csv"' );
		$saida = fopen( 'php://output', 'w' );
		fwrite( $saida, "\xEF\xBB\xBF" ); // Acentos corretos no Excel.
		fputcsv( $saida, array( 'criada_em_utc', 'atualizada_em_utc', 'campanha', 'modo', 'situacao', 'valor', 'sessao_id', 'payment_intent' ), ';' );
		foreach ( $linhas as $linha ) {
			fputcsv(
				$saida,
				array(
					$linha['criada_em'],
					$linha['atualizada_em'],
					$linha['campanha'],
					$linha['modo'],
					$linha['status'],
					number_format( $linha['valor_centavos'] / 100, 2, ',', '' ),
					$linha['sessao_id'],
					$linha['payment_intent'],
				),
				';'
			);
		}
		fclose( $saida ); // phpcs:ignore
		exit;
	}

	/* ------------------------------------------------------------ Configurações */

	public static function pagina_config() {
		self::exigir_permissao();
		$salvas  = Vosz_Doacoes_Config::salvas();
		$modo    = Vosz_Doacoes_Config::modo();
		$aviso   = isset( $_GET['vosz_aviso'] ) ? sanitize_key( wp_unslash( $_GET['vosz_aviso'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$detalhe = isset( $_GET['vosz_detalhe'] ) ? sanitize_text_field( wp_unslash( $_GET['vosz_detalhe'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$avisos  = array(
			'salvo'      => array( 'success', 'Configurações salvas.' ),
			'prefixo'    => array( 'error', 'Alguma chave não tem o formato esperado e não foi salva: ' . $detalhe ),
			'conexao_ok' => array( 'success', 'Conexão com o Stripe funcionando no modo ' . ( 'producao' === $modo ? 'produção' : 'teste' ) . '.' ),
			'conexao_erro' => array( 'error', 'O Stripe recusou a chave secreta do modo ativo. Confira a chave. ' . $detalhe ),
			'sem_chave'  => array( 'error', 'Preencha as chaves do modo ativo antes de testar.' ),
		);
		?>
		<div class="wrap">
			<h1>Vosz Doações — Configurações</h1>
			<?php if ( isset( $avisos[ $aviso ] ) ) : ?>
				<div class="notice notice-<?php echo esc_attr( $avisos[ $aviso ][0] ); ?>"><p><?php echo esc_html( $avisos[ $aviso ][1] ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" autocomplete="off">
				<input type="hidden" name="action" value="vosz_doacoes_salvar">
				<?php wp_nonce_field( 'vosz_doacoes_salvar' ); ?>

				<h2>Modo</h2>
				<?php if ( defined( 'VOSZ_DOACOES_MODO' ) ) : ?>
					<p>Definido no wp-config.php: <strong><?php echo esc_html( 'producao' === $modo ? 'Produção' : 'Teste' ); ?></strong>.</p>
				<?php else : ?>
					<fieldset>
						<label><input type="radio" name="modo" value="teste" <?php checked( $modo, 'teste' ); ?>> Teste (sandbox — nenhuma cobrança real)</label><br>
						<label><input type="radio" name="modo" value="producao" <?php checked( $modo, 'producao' ); ?>> Produção (cobranças reais)</label>
					</fieldset>
				<?php endif; ?>

				<h2>Chaves do Stripe</h2>
				<p>Chaves em <a href="https://dashboard.stripe.com/apikeys" target="_blank" rel="noopener">dashboard.stripe.com/apikeys</a>. Campos secretos nunca voltam para a tela: deixe em branco para manter o valor atual.</p>
				<table class="form-table" role="presentation">
					<?php
					$rotulos = array(
						'pk_teste'       => 'Chave publicável de teste (pk_test_…)',
						'sk_teste'       => 'Chave secreta de teste (sk_test_… ou rk_test_…)',
						'whsec_teste'    => 'Segredo do webhook de teste (whsec_…)',
						'pk_producao'    => 'Chave publicável de produção (pk_live_…)',
						'sk_producao'    => 'Chave secreta de produção (sk_live_… ou rk_live_…)',
						'whsec_producao' => 'Segredo do webhook de produção (whsec_…)',
					);
					foreach ( $rotulos as $campo => $rotulo ) :
						$secreto   = in_array( $campo, Vosz_Doacoes_Config::SECRETOS, true );
						$constante = Vosz_Doacoes_Config::definido_por_constante( $campo );
						$atual     = Vosz_Doacoes_Config::valor( $campo );
						?>
						<tr>
							<th scope="row"><label for="vosz-<?php echo esc_attr( $campo ); ?>"><?php echo esc_html( $rotulo ); ?></label></th>
							<td>
								<?php if ( $constante ) : ?>
									<em>Definida no wp-config.php</em> <?php echo esc_html( Vosz_Doacoes_Config::mascarar( $atual ) ); ?>
								<?php elseif ( $secreto ) : ?>
									<input type="password" class="regular-text" id="vosz-<?php echo esc_attr( $campo ); ?>" name="chaves[<?php echo esc_attr( $campo ); ?>]" value="" autocomplete="new-password" spellcheck="false">
									<p class="description"><?php echo $atual ? esc_html( 'Configurada: ' . Vosz_Doacoes_Config::mascarar( $atual ) ) : 'Não configurada.'; ?>
										<?php if ( $atual ) : ?>
											<label style="margin-left:12px"><input type="checkbox" name="apagar[]" value="<?php echo esc_attr( $campo ); ?>"> apagar</label>
										<?php endif; ?>
									</p>
								<?php else : ?>
									<input type="text" class="regular-text code" id="vosz-<?php echo esc_attr( $campo ); ?>" name="chaves[<?php echo esc_attr( $campo ); ?>]" value="<?php echo esc_attr( $atual ); ?>" spellcheck="false">
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</table>

				<h2>Webhook</h2>
				<p>No Stripe, em Desenvolvedores → Webhooks (ou Workbench → Destinos de eventos), crie um destino com esta URL:</p>
				<p><code><?php echo esc_html( rest_url( 'vosz/v1/webhook' ) ); ?></code></p>
				<p>Eventos: <code>checkout.session.completed</code>, <code>checkout.session.async_payment_succeeded</code>, <code>checkout.session.async_payment_failed</code> e (opcional) <code>checkout.session.expired</code>. Copie o segredo de assinatura (whsec_…) para o campo acima, no modo correspondente.</p>

				<?php foreach ( Vosz_Doacoes_Campanhas::definicoes() as $id => $definicao ) : ?>
					<?php
					$campanha = Vosz_Doacoes_Campanhas::obter( $id );
					$t        = $campanha['textos'];
					$nome     = 'textos[' . $id . ']';
					?>
					<h2>Campanha <code><?php echo esc_html( $id ); ?></code></h2>
					<p>Shortcode: <code>[vosz_doacao campanha="<?php echo esc_html( $id ); ?>"]</code></p>
					<table class="form-table" role="presentation">
						<?php
						$campos = array(
							'sobretitulo'          => array( 'Linha acima do título', 'text' ),
							'titulo'               => array( 'Título', 'text' ),
							'subtitulo'            => array( 'Subtítulo', 'text' ),
							'apresentacao'         => array( 'Texto do casal (aceita parágrafos)', 'textarea' ),
							'assinatura'           => array( 'Assinatura', 'text' ),
							'agradecimento'        => array( 'Mensagem de agradecimento após o pagamento', 'textarea' ),
							'pix_chave'            => array( 'Chave Pix direta (vazio = bloco escondido)', 'text' ),
							'pix_tipo'             => array( 'Tipo da chave (CNPJ, e-mail, telefone, aleatória)', 'text' ),
							'pix_titular'          => array( 'Titular da conta', 'text' ),
							'pix_banco'            => array( 'Banco', 'text' ),
							'formulario_mensagens' => array( 'Shortcode do formulário de mensagens (MetForm), ex.: [metform form_id="123"]', 'text' ),
						);
						foreach ( $campos as $campo => $info ) :
							$valor = isset( $t[ $campo ] ) ? $t[ $campo ] : '';
							?>
							<tr>
								<th scope="row"><label for="vosz-<?php echo esc_attr( $id . '-' . $campo ); ?>"><?php echo esc_html( $info[0] ); ?></label></th>
								<td>
									<?php if ( 'textarea' === $info[1] ) : ?>
										<textarea class="large-text" rows="5" id="vosz-<?php echo esc_attr( $id . '-' . $campo ); ?>" name="<?php echo esc_attr( $nome . '[' . $campo . ']' ); ?>"><?php echo esc_textarea( $valor ); ?></textarea>
									<?php else : ?>
										<input type="text" class="large-text" id="vosz-<?php echo esc_attr( $id . '-' . $campo ); ?>" name="<?php echo esc_attr( $nome . '[' . $campo . ']' ); ?>" value="<?php echo esc_attr( $valor ); ?>">
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</table>
				<?php endforeach; ?>

				<?php submit_button( 'Salvar configurações' ); ?>
			</form>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="vosz_doacoes_testar">
				<?php wp_nonce_field( 'vosz_doacoes_testar' ); ?>
				<?php submit_button( 'Testar conexão com o Stripe (modo ativo)', 'secondary' ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * @param string $aviso   Código.
	 * @param string $detalhe Texto extra.
	 */
	private static function voltar( $aviso, $detalhe = '' ) {
		$args = array(
			'page'       => 'vosz-doacoes-config',
			'vosz_aviso' => $aviso,
		);
		if ( '' !== $detalhe ) {
			$args['vosz_detalhe'] = $detalhe;
		}
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function salvar() {
		self::exigir_permissao();
		check_admin_referer( 'vosz_doacoes_salvar' );

		$salvas    = Vosz_Doacoes_Config::salvas();
		$recusadas = array();

		if ( isset( $_POST['modo'] ) ) {
			$salvas['modo'] = 'producao' === $_POST['modo'] ? 'producao' : 'teste';
		}

		$apagar = isset( $_POST['apagar'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['apagar'] ) ) : array();
		$chaves = isset( $_POST['chaves'] ) ? (array) wp_unslash( $_POST['chaves'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		foreach ( Vosz_Doacoes_Config::CAMPOS as $campo => $prefixos ) {
			if ( Vosz_Doacoes_Config::definido_por_constante( $campo ) ) {
				continue;
			}
			if ( in_array( $campo, $apagar, true ) ) {
				unset( $salvas[ $campo ] );
				continue;
			}
			$valor     = isset( $chaves[ $campo ] ) ? trim( (string) $chaves[ $campo ] ) : '';
			$secreto   = in_array( $campo, Vosz_Doacoes_Config::SECRETOS, true );
			if ( '' === $valor ) {
				if ( ! $secreto ) {
					unset( $salvas[ $campo ] ); // Campo público apagado na tela.
				}
				continue;
			}
			if ( ! Vosz_Doacoes_Config::prefixo_valido( $campo, $valor ) ) {
				$recusadas[] = $campo;
				continue;
			}
			$salvas[ $campo ] = $valor;
		}
		// Nunca autoload: as chaves só são lidas quando necessário.
		update_option( Vosz_Doacoes_Config::OPCAO, $salvas, false );

		$textos = isset( $_POST['textos'] ) ? (array) wp_unslash( $_POST['textos'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		foreach ( Vosz_Doacoes_Campanhas::definicoes() as $id => $definicao ) {
			if ( ! isset( $textos[ $id ] ) || ! is_array( $textos[ $id ] ) ) {
				continue;
			}
			$limpos = array();
			foreach ( Vosz_Doacoes_Campanhas::CAMPOS_EDITAVEIS as $campo ) {
				$bruto = isset( $textos[ $id ][ $campo ] ) ? (string) $textos[ $id ][ $campo ] : '';
				if ( in_array( $campo, array( 'apresentacao', 'agradecimento' ), true ) ) {
					$limpos[ $campo ] = sanitize_textarea_field( $bruto );
				} elseif ( 'formulario_mensagens' === $campo ) {
					// Só um shortcode do MetForm, nada mais.
					$limpos[ $campo ] = preg_match( '/^\[metform\s+form_id="?\d+"?\s*\]$/', trim( $bruto ) ) ? trim( $bruto ) : '';
				} else {
					$limpos[ $campo ] = sanitize_text_field( $bruto );
				}
				// Igual ao padrão do código → não guarda, para que mudanças futuras no padrão valham.
				if ( isset( $definicao['textos'][ $campo ] ) && $limpos[ $campo ] === $definicao['textos'][ $campo ] ) {
					unset( $limpos[ $campo ] );
				}
			}
			update_option( 'vosz_doacoes_textos_' . $id, $limpos, false );
		}

		if ( $recusadas ) {
			self::voltar( 'prefixo', implode( ', ', $recusadas ) );
		}
		self::voltar( 'salvo' );
	}

	public static function testar() {
		self::exigir_permissao();
		check_admin_referer( 'vosz_doacoes_testar' );
		if ( ! Vosz_Doacoes_Config::pronto() ) {
			self::voltar( 'sem_chave' );
		}
		try {
			Vosz_Doacoes_Stripe::cliente()->checkout->sessions->all( array( 'limit' => 1 ) );
		} catch ( \Stripe\Exception\ApiErrorException $e ) {
			self::voltar( 'conexao_erro', '(' . $e->getHttpStatus() . ')' );
		}
		self::voltar( 'conexao_ok' );
	}
}
