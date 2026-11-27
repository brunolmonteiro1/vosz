<?php
/**
 * Chaves e modo. Ordem de leitura: constante no wp-config.php → opção salva no painel.
 *
 * Constantes aceitas (opcionais):
 *   VOSZ_DOACOES_MODO                      'teste' ou 'producao'
 *   VOSZ_DOACOES_STRIPE_PK_TESTE           pk_test_...
 *   VOSZ_DOACOES_STRIPE_SK_TESTE           sk_test_... ou rk_test_...
 *   VOSZ_DOACOES_STRIPE_WHSEC_TESTE        whsec_...
 *   VOSZ_DOACOES_STRIPE_PK_PRODUCAO        pk_live_...
 *   VOSZ_DOACOES_STRIPE_SK_PRODUCAO        sk_live_... ou rk_live_...
 *   VOSZ_DOACOES_STRIPE_WHSEC_PRODUCAO     whsec_...
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Vosz_Doacoes_Config {

	const OPCAO = 'vosz_doacoes_config';

	/** Campo → prefixos aceitos. */
	const CAMPOS = array(
		'pk_teste'       => array( 'pk_test_' ),
		'sk_teste'       => array( 'sk_test_', 'rk_test_' ),
		'whsec_teste'    => array( 'whsec_' ),
		'pk_producao'    => array( 'pk_live_' ),
		'sk_producao'    => array( 'sk_live_', 'rk_live_' ),
		'whsec_producao' => array( 'whsec_' ),
	);

	/** Campos secretos: nunca voltam para a tela. */
	const SECRETOS = array( 'sk_teste', 'whsec_teste', 'sk_producao', 'whsec_producao' );

	/**
	 * @return array
	 */
	public static function salvas() {
		$valor = get_option( self::OPCAO, array() );
		return is_array( $valor ) ? $valor : array();
	}

	/**
	 * Nome da constante equivalente ao campo.
	 *
	 * @param string $campo Ex.: sk_teste.
	 * @return string
	 */
	public static function constante( $campo ) {
		list( $tipo, $modo ) = explode( '_', $campo, 2 );
		return 'VOSZ_DOACOES_STRIPE_' . strtoupper( $tipo ) . '_' . strtoupper( $modo );
	}

	/**
	 * @param string $campo Campo.
	 * @return bool
	 */
	public static function definido_por_constante( $campo ) {
		return defined( self::constante( $campo ) );
	}

	/**
	 * @param string $campo Campo.
	 * @return string
	 */
	public static function valor( $campo ) {
		$constante = self::constante( $campo );
		if ( defined( $constante ) ) {
			return trim( (string) constant( $constante ) );
		}
		$salvas = self::salvas();
		return isset( $salvas[ $campo ] ) ? trim( (string) $salvas[ $campo ] ) : '';
	}

	/**
	 * Modo ativo: 'teste' (padrão) ou 'producao'.
	 *
	 * @return string
	 */
	public static function modo() {
		if ( defined( 'VOSZ_DOACOES_MODO' ) ) {
			return 'producao' === VOSZ_DOACOES_MODO ? 'producao' : 'teste';
		}
		$salvas = self::salvas();
		return ( isset( $salvas['modo'] ) && 'producao' === $salvas['modo'] ) ? 'producao' : 'teste';
	}

	/** @return string */
	public static function chave_publica() {
		return self::valor( 'pk_' . self::modo() );
	}

	/** @return string */
	public static function chave_secreta() {
		return self::valor( 'sk_' . self::modo() );
	}

	/**
	 * Segredos de webhook configurados (dos dois modos), para validar eventos de teste e de produção.
	 *
	 * @return array<string,string> modo → segredo
	 */
	public static function segredos_webhook() {
		$segredos = array();
		foreach ( array( 'teste', 'producao' ) as $modo ) {
			$valor = self::valor( 'whsec_' . $modo );
			if ( '' !== $valor ) {
				$segredos[ $modo ] = $valor;
			}
		}
		return $segredos;
	}

	/**
	 * Pronto para criar sessões no modo ativo?
	 *
	 * @return bool
	 */
	public static function pronto() {
		return '' !== self::chave_publica() && '' !== self::chave_secreta();
	}

	/**
	 * Confere o prefixo de uma chave.
	 *
	 * @param string $campo Campo.
	 * @param string $valor Valor.
	 * @return bool
	 */
	public static function prefixo_valido( $campo, $valor ) {
		if ( ! isset( self::CAMPOS[ $campo ] ) ) {
			return false;
		}
		foreach ( self::CAMPOS[ $campo ] as $prefixo ) {
			if ( 0 === strpos( $valor, $prefixo ) && strlen( $valor ) > strlen( $prefixo ) + 8 ) {
				return (bool) preg_match( '/^[A-Za-z0-9_]+$/', $valor );
			}
		}
		return false;
	}

	/**
	 * Final mascarado para exibir no painel: "•••• 4f2a".
	 *
	 * @param string $valor Valor.
	 * @return string
	 */
	public static function mascarar( $valor ) {
		if ( '' === $valor ) {
			return '';
		}
		return '•••• ' . substr( $valor, -4 );
	}
}
