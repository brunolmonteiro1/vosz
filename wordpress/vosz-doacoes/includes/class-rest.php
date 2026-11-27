<?php
/**
 * POST /wp-json/vosz/v1/sessao — cria a Checkout Session com o valor validado no servidor.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Vosz_Doacoes_Rest {

	public static function registrar_rotas() {
		register_rest_route(
			'vosz/v1',
			'/sessao',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'criar_sessao' ),
				'permission_callback' => '__return_true', // Público por definição (doadores não fazem login).
				'args'                => array(
					'campanha'   => array(
						'type'     => 'string',
						'required' => true,
					),
					'valor'      => array( 'required' => true ),
					'chave'      => array(
						'type'     => 'string',
						'required' => true,
					),
					'retorno'    => array(
						'type'     => 'string',
						'required' => true,
					),
					'assinatura' => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			)
		);
	}

	/**
	 * @param string $mensagem Texto ao doador.
	 * @param int    $status   HTTP.
	 * @param string $codigo   Código interno.
	 * @return WP_REST_Response
	 */
	private static function erro( $mensagem, $status, $codigo ) {
		$resposta = new WP_REST_Response(
			array(
				'erro'     => $codigo,
				'mensagem' => $mensagem,
			),
			$status
		);
		$resposta->header( 'Cache-Control', 'no-store' );
		return $resposta;
	}

	/**
	 * @param WP_REST_Request $requisicao Requisição.
	 * @return WP_REST_Response
	 */
	public static function criar_sessao( $requisicao ) {
		// Armadilha para robôs: campo invisível que pessoas não preenchem.
		if ( '' !== (string) $requisicao->get_param( 'site' ) ) {
			return self::erro( 'Não foi possível iniciar a doação.', 400, 'recusado' );
		}

		if ( ! Vosz_Doacoes_Protecao::origem_valida( $requisicao ) ) {
			return self::erro( 'Origem não autorizada.', 403, 'origem' );
		}

		$campanha = Vosz_Doacoes_Campanhas::obter_ativa( (string) $requisicao->get_param( 'campanha' ) );
		if ( ! $campanha ) {
			return self::erro( 'Campanha não encontrada ou encerrada.', 404, 'campanha' );
		}

		$centavos  = Vosz_Doacoes_Valores::centavos( $requisicao->get_param( 'valor' ) );
		$validacao = Vosz_Doacoes_Valores::validar( $centavos, $campanha );
		if ( true !== $validacao ) {
			return self::erro( $validacao, 422, 'valor' );
		}

		$chave = (string) $requisicao->get_param( 'chave' );
		if ( ! preg_match( '/^[A-Za-z0-9-]{16,64}$/', $chave ) ) {
			return self::erro( 'Recarregue a página e tente de novo.', 400, 'chave' );
		}

		$retorno = (string) $requisicao->get_param( 'retorno' );
		if ( ! Vosz_Doacoes_Protecao::assinatura_valida( $retorno, (string) $requisicao->get_param( 'assinatura' ) ) ) {
			return self::erro( 'Recarregue a página e tente de novo.', 400, 'retorno' );
		}

		if ( ! Vosz_Doacoes_Config::pronto() ) {
			return self::erro( 'As doações on-line ainda não estão disponíveis. Use o Pix abaixo.', 503, 'configuracao' );
		}

		$modo        = Vosz_Doacoes_Config::modo();
		$idempotente = 'vosz-' . hash( 'sha256', implode( '|', array( $campanha['id'], $centavos, $chave, $modo, $retorno ) ) );
		$cache       = 'vosz_ds_' . substr( $idempotente, 5, 40 );

		// Repetição da mesma tentativa (duplo clique, rede instável): devolve a mesma sessão.
		$anterior = get_transient( $cache );
		if ( is_array( $anterior ) && ! empty( $anterior['client_secret'] ) ) {
			return self::resposta( $anterior );
		}

		if ( ! Vosz_Doacoes_Protecao::dentro_do_limite() ) {
			return self::erro( 'Muitas tentativas seguidas. Aguarde alguns minutos e tente de novo.', 429, 'limite' );
		}

		try {
			$sessao = Vosz_Doacoes_Stripe::cliente()->checkout->sessions->create(
				Vosz_Doacoes_Stripe::parametros_sessao( $campanha, $centavos, $retorno ),
				array( 'idempotency_key' => $idempotente )
			);
		} catch ( \Stripe\Exception\ApiErrorException $e ) {
			// Só o tipo e o código: nada de valores, nomes ou chaves no log.
			error_log( 'Vosz Doações: falha ao criar sessão (' . get_class( $e ) . ' ' . $e->getStripeCode() . ' ' . $e->getHttpStatus() . ')' ); // phpcs:ignore
			return self::erro( 'Não foi possível iniciar o pagamento agora. Tente de novo em instantes ou use o Pix abaixo.', 502, 'stripe' );
		}

		Vosz_Doacoes_Registro::iniciar( $sessao->id, $campanha['id'], $centavos, $modo );

		$dados = array(
			'client_secret' => $sessao->client_secret,
			'valor'         => $centavos,
			'valor_texto'   => Vosz_Doacoes_Valores::formatar( $centavos ),
		);
		set_transient( $cache, $dados, 50 * MINUTE_IN_SECONDS );

		return self::resposta( $dados );
	}

	/**
	 * @param array $dados Dados.
	 * @return WP_REST_Response
	 */
	private static function resposta( array $dados ) {
		$resposta = new WP_REST_Response( $dados, 200 );
		$resposta->header( 'Cache-Control', 'no-store' );
		return $resposta;
	}
}
