<?php
/**
 * Proteção contra abuso do endpoint público (que não pode depender de nonce por causa do cache).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Vosz_Doacoes_Protecao {

	/** Sessões por IP na janela. */
	const LIMITE_IP = 8;
	/** Janela do limite por IP, em segundos. */
	const JANELA_IP = 600;
	/** Sessões no site inteiro por hora (freio geral). */
	const LIMITE_GLOBAL = 300;

	/**
	 * IP do visitante. Por padrão só REMOTE_ADDR (cabeçalhos podem ser forjados).
	 * Atrás de Cloudflare, defina VOSZ_DOACOES_CONFIAR_CLOUDFLARE no wp-config.php.
	 *
	 * @return string
	 */
	public static function ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '';
		if ( defined( 'VOSZ_DOACOES_CONFIAR_CLOUDFLARE' ) && VOSZ_DOACOES_CONFIAR_CLOUDFLARE && ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
			$ip = (string) $_SERVER['HTTP_CF_CONNECTING_IP'];
		}
		$ip = filter_var( $ip, FILTER_VALIDATE_IP );
		return $ip ? $ip : '0.0.0.0';
	}

	/**
	 * Conta uma tentativa e diz se ainda está dentro dos limites.
	 * Guarda só um hash do IP, nunca o IP.
	 *
	 * @return bool
	 */
	public static function dentro_do_limite() {
		$limite_ip     = (int) apply_filters( 'vosz_doacoes_limite_ip', self::LIMITE_IP );
		$limite_global = (int) apply_filters( 'vosz_doacoes_limite_global', self::LIMITE_GLOBAL );

		$chave_ip = 'vosz_dl_' . substr( hash_hmac( 'sha256', self::ip(), wp_salt( 'nonce' ) ), 0, 32 );
		$chave_gl = 'vosz_dl_global_' . gmdate( 'YmdH' );

		$uso_ip = (int) get_transient( $chave_ip );
		$uso_gl = (int) get_transient( $chave_gl );
		if ( $uso_ip >= $limite_ip || $uso_gl >= $limite_global ) {
			return false;
		}
		set_transient( $chave_ip, $uso_ip + 1, self::JANELA_IP );
		set_transient( $chave_gl, $uso_gl + 1, HOUR_IN_SECONDS );
		return true;
	}

	/**
	 * Se o navegador informou Origin/Referer, precisa ser o próprio site.
	 *
	 * @param WP_REST_Request $requisicao Requisição.
	 * @return bool
	 */
	public static function origem_valida( $requisicao ) {
		$origem = $requisicao->get_header( 'origin' );
		if ( ! $origem ) {
			$origem = $requisicao->get_header( 'referer' );
		}
		if ( ! $origem ) {
			return true; // Alguns navegadores omitem; os demais controles continuam valendo.
		}
		$host_origem = wp_parse_url( $origem, PHP_URL_HOST );
		$host_site   = wp_parse_url( home_url(), PHP_URL_HOST );
		return $host_origem && strtolower( $host_origem ) === strtolower( $host_site );
	}

	/**
	 * Assinatura da URL de retorno, gerada ao montar a página.
	 * Impede que alguém use o endpoint para criar sessões que voltem para outro endereço.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	public static function assinar( $url ) {
		return hash_hmac( 'sha256', 'vosz-retorno|' . $url, wp_salt( 'auth' ) );
	}

	/**
	 * @param string $url        URL.
	 * @param string $assinatura Assinatura recebida.
	 * @return bool
	 */
	public static function assinatura_valida( $url, $assinatura ) {
		if ( ! is_string( $url ) || ! is_string( $assinatura ) || '' === $assinatura ) {
			return false;
		}
		if ( ! hash_equals( self::assinar( $url ), $assinatura ) ) {
			return false;
		}
		$host_url  = wp_parse_url( $url, PHP_URL_HOST );
		$host_site = wp_parse_url( home_url(), PHP_URL_HOST );
		return $host_url && strtolower( $host_url ) === strtolower( $host_site );
	}
}
