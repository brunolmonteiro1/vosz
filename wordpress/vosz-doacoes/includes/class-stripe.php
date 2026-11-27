<?php
/**
 * Acesso à API do Stripe com a biblioteca oficial (stripe-php 23.1.0, API 2026-11-18.endive).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Vosz_Doacoes_Stripe {

	/**
	 * Carrega a biblioteca oficial só quando necessário, sem conflitar com outra cópia já carregada.
	 */
	public static function carregar_biblioteca() {
		if ( ! class_exists( '\Stripe\StripeClient' ) ) {
			require_once VOSZ_DOACOES_DIR . 'lib/stripe-php/init.php';
		}
	}

	/**
	 * @param string|null $chave Chave secreta (padrão: do modo ativo).
	 * @return \Stripe\StripeClient
	 */
	public static function cliente( $chave = null ) {
		self::carregar_biblioteca();
		$config = array(
			'api_key'        => null === $chave ? Vosz_Doacoes_Config::chave_secreta() : $chave,
			'stripe_version' => VOSZ_DOACOES_API_STRIPE,
		);
		/**
		 * Ajustes do cliente (usado só nos testes automatizados, para apontar a um Stripe simulado).
		 *
		 * @param array $config Configuração do StripeClient.
		 */
		$config = apply_filters( 'vosz_doacoes_stripe_cliente', $config );
		\Stripe\Stripe::setAppInfo( 'Vosz Doações', VOSZ_DOACOES_VERSAO );
		\Stripe\Stripe::setMaxNetworkRetries( 2 );
		return new \Stripe\StripeClient( $config );
	}

	/**
	 * Parâmetros da Checkout Session (separado para ser testável).
	 *
	 * @param array  $campanha  Campanha.
	 * @param int    $centavos  Valor validado.
	 * @param string $retorno   URL de retorno (sem o parâmetro da sessão).
	 * @return array
	 */
	public static function parametros_sessao( array $campanha, $centavos, $retorno ) {
		$metadados = array(
			'campanha'     => $campanha['id'],
			'origem'       => VOSZ_DOACOES_ORIGEM,
			'versao_plugin' => VOSZ_DOACOES_VERSAO,
		);

		$separador = ( false === strpos( $retorno, '?' ) ) ? '?' : '&';

		$parametros = array(
			'mode'                       => 'payment',
			'ui_mode'                    => 'form',
			'submit_type'                => 'donate',
			'locale'                     => 'pt-BR',
			'billing_address_collection' => 'auto',
			'name_collection'            => array( 'individual' => array( 'enabled' => true ) ),
			'integration_identifier'     => 'custom_embedded_web_0001',
			'line_items'                 => array(
				array(
					'quantity'   => 1,
					'price_data' => array(
						'currency'     => $campanha['moeda'],
						'unit_amount'  => (int) $centavos,
						'product_data' => array(
							'name'     => $campanha['nome_produto'],
							'metadata' => array( 'campanha' => $campanha['id'] ),
						),
					),
				),
			),
			'metadata'                   => $metadados,
			'payment_intent_data'        => array(
				'description' => $campanha['nome_produto'],
				'metadata'    => $metadados,
			),
			'return_url'                 => $retorno . $separador . 'vosz_sessao={CHECKOUT_SESSION_ID}',
		);

		if ( ! empty( $campanha['metodos'] ) ) {
			$parametros['payment_method_types'] = array_values( $campanha['metodos'] );
		}
		if ( in_array( 'pix', (array) $campanha['metodos'], true ) && ! empty( $campanha['pix_expira_segundos'] ) ) {
			$parametros['payment_method_options'] = array(
				'pix' => array( 'expires_after_seconds' => (int) $campanha['pix_expira_segundos'] ),
			);
		}

		/**
		 * Último ajuste dos parâmetros antes de enviar ao Stripe.
		 *
		 * @param array $parametros Parâmetros.
		 * @param array $campanha   Campanha.
		 */
		return apply_filters( 'vosz_doacoes_parametros_sessao', $parametros, $campanha );
	}
}
