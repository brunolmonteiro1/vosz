<?php
/**
 * POST /wp-json/vosz/v1/webhook — eventos do Stripe, com assinatura verificada.
 *
 * Eventos tratados:
 *   checkout.session.completed               → paga (payment_status=paid) ou aguardando (unpaid, ex.: Pix)
 *   checkout.session.async_payment_succeeded → paga
 *   checkout.session.async_payment_failed    → falhou
 *   checkout.session.expired                 → expirada (opcional)
 *
 * Sessões que não foram criadas por este plugin (metadata.origem diferente) são ignoradas.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Vosz_Doacoes_Webhook {

	const EVENTOS = array(
		'checkout.session.completed',
		'checkout.session.async_payment_succeeded',
		'checkout.session.async_payment_failed',
		'checkout.session.expired',
	);

	public static function registrar_rota() {
		register_rest_route(
			'vosz/v1',
			'/webhook',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'receber' ),
				'permission_callback' => '__return_true', // A autenticação é a assinatura do Stripe.
			)
		);
	}

	/**
	 * @param string $mensagem Mensagem curta.
	 * @param int    $status   HTTP.
	 * @return WP_REST_Response
	 */
	private static function responder( $mensagem, $status = 200 ) {
		return new WP_REST_Response( array( 'resultado' => $mensagem ), $status );
	}

	/**
	 * @param WP_REST_Request $requisicao Requisição.
	 * @return WP_REST_Response
	 */
	public static function receber( $requisicao ) {
		$corpo      = $requisicao->get_body();
		$assinatura = (string) $requisicao->get_header( 'stripe_signature' );
		$segredos   = Vosz_Doacoes_Config::segredos_webhook();

		if ( '' === $assinatura || empty( $segredos ) ) {
			return self::responder( 'assinatura ausente', 400 );
		}

		Vosz_Doacoes_Stripe::carregar_biblioteca();
		$evento = null;
		foreach ( $segredos as $segredo ) {
			try {
				$evento = \Stripe\Webhook::constructEvent( $corpo, $assinatura, $segredo );
				break;
			} catch ( \Exception $e ) {
				$evento = null;
			}
		}
		if ( ! $evento ) {
			return self::responder( 'assinatura inválida', 400 );
		}

		return self::processar( $evento );
	}

	/**
	 * Processa um evento já autenticado.
	 *
	 * @param \Stripe\Event $evento Evento.
	 * @return WP_REST_Response
	 */
	public static function processar( $evento ) {
		if ( ! in_array( $evento->type, self::EVENTOS, true ) ) {
			return self::responder( 'ignorado: tipo' );
		}

		$sessao    = $evento->data->object;
		$metadados = isset( $sessao->metadata ) ? $sessao->metadata->toArray() : array();
		if ( empty( $metadados['origem'] ) || VOSZ_DOACOES_ORIGEM !== $metadados['origem'] ) {
			return self::responder( 'ignorado: outra integração' );
		}

		$status = self::status_do_evento( $evento->type, (string) $sessao->payment_status );
		if ( null === $status ) {
			return self::responder( 'ignorado: sem mudança' );
		}

		if ( ! Vosz_Doacoes_Registro::marcar_evento( $evento->id ) ) {
			return self::responder( 'já processado' );
		}

		try {
			$final = Vosz_Doacoes_Registro::atualizar(
				array(
					'sessao_id'      => (string) $sessao->id,
					'campanha'       => sanitize_key( isset( $metadados['campanha'] ) ? $metadados['campanha'] : '' ),
					'valor_centavos' => (int) $sessao->amount_total,
					'modo'           => $evento->livemode ? 'producao' : 'teste',
					'status'         => $status,
					'metodo'         => '',
					'payment_intent' => is_string( $sessao->payment_intent ) ? $sessao->payment_intent : '',
				)
			);
		} catch ( \Throwable $e ) {
			Vosz_Doacoes_Registro::desmarcar_evento( $evento->id );
			error_log( 'Vosz Doações: falha ao gravar evento ' . $evento->type ); // phpcs:ignore
			return self::responder( 'erro ao gravar', 500 );
		}

		/**
		 * Disparado depois que uma doação muda de status (ex.: para enviar um aviso interno).
		 *
		 * @param string        $final  Status gravado.
		 * @param \Stripe\Event $evento Evento.
		 */
		do_action( 'vosz_doacoes_status_atualizado', $final, $evento );

		return self::responder( 'ok: ' . $final );
	}

	/**
	 * @param string $tipo           Tipo do evento.
	 * @param string $payment_status payment_status da sessão.
	 * @return string|null
	 */
	public static function status_do_evento( $tipo, $payment_status ) {
		switch ( $tipo ) {
			case 'checkout.session.completed':
				if ( 'paid' === $payment_status || 'no_payment_required' === $payment_status ) {
					return 'paga';
				}
				return 'unpaid' === $payment_status ? 'aguardando' : null;
			case 'checkout.session.async_payment_succeeded':
				return 'paga';
			case 'checkout.session.async_payment_failed':
				return 'falhou';
			case 'checkout.session.expired':
				return 'expirada';
		}
		return null;
	}
}
