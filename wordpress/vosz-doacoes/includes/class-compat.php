<?php
/**
 * Compatibilidade com WP Rocket, só por filtros (nada nas configurações dele é alterado).
 * Os filtros não fazem nada se o WP Rocket não estiver ativo.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Vosz_Doacoes_Compat {

	const PADROES_JS = array( 'js.stripe.com', 'vosz-doacoes/assets/js/vosz-doacoes.js', 'VoszDoacoes' );

	public static function iniciar() {
		// "Atrasar execução de JavaScript": o Stripe.js precisa carregar na hora.
		add_filter( 'rocket_delay_js_exclusions', array( __CLASS__, 'acrescentar_padroes' ) );
		// "Carregar JavaScript adiado" e minificação/combinação.
		add_filter( 'rocket_exclude_defer_js', array( __CLASS__, 'acrescentar_stripe' ) );
		add_filter( 'rocket_exclude_js', array( __CLASS__, 'acrescentar_padroes' ) );
		add_filter( 'rocket_minify_excluded_external_js', array( __CLASS__, 'acrescentar_dominio_stripe' ) );
		// Os endpoints nunca entram no cache de página.
		add_filter( 'rocket_cache_reject_uri', array( __CLASS__, 'rejeitar_rest' ) );
	}

	/**
	 * @param array $lista Lista atual.
	 * @return array
	 */
	public static function acrescentar_padroes( $lista ) {
		return array_values( array_unique( array_merge( (array) $lista, self::PADROES_JS ) ) );
	}

	/**
	 * @param array $lista Lista atual.
	 * @return array
	 */
	public static function acrescentar_stripe( $lista ) {
		$lista   = (array) $lista;
		$lista[] = 'js.stripe.com/(.*)';
		$lista[] = '/vosz-doacoes/assets/js/(.*)';
		return array_values( array_unique( $lista ) );
	}

	/**
	 * @param array $lista Lista atual.
	 * @return array
	 */
	public static function acrescentar_dominio_stripe( $lista ) {
		$lista   = (array) $lista;
		$lista[] = 'js.stripe.com';
		return array_values( array_unique( $lista ) );
	}

	/**
	 * @param array $lista Lista atual.
	 * @return array
	 */
	public static function rejeitar_rest( $lista ) {
		$lista   = (array) $lista;
		$lista[] = '/wp-json/vosz/v1/(.*)';
		return array_values( array_unique( $lista ) );
	}
}
