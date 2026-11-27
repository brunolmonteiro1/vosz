<?php
/**
 * [vosz_doacao campanha="bodas-perola-2026"] — página completa da campanha.
 * CSS e JS só carregam nas páginas que usam o shortcode.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Vosz_Doacoes_Shortcode {

	/** Stripe.js da mesma linha da API (endive). Pode ser trocado por constante, ex.: .../dahlia/stripe.js */
	const STRIPE_JS = 'https://js.stripe.com/endive/stripe.js';

	public static function iniciar() {
		add_shortcode( 'vosz_doacao', array( __CLASS__, 'renderizar' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'registrar_arquivos' ) );
	}

	public static function registrar_arquivos() {
		$stripe_js = defined( 'VOSZ_DOACOES_STRIPE_JS' ) ? VOSZ_DOACOES_STRIPE_JS : self::STRIPE_JS;
		wp_register_script( 'vosz-stripe-js', $stripe_js, array(), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		wp_register_script( 'vosz-doacoes', VOSZ_DOACOES_URL . 'assets/js/vosz-doacoes.js', array(), VOSZ_DOACOES_VERSAO, true );
		wp_register_style( 'vosz-doacoes-fontes', 'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Montserrat:wght@400;500;600&display=swap', array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		wp_register_style( 'vosz-doacoes', VOSZ_DOACOES_URL . 'assets/css/vosz-doacoes.css', array( 'vosz-doacoes-fontes' ), VOSZ_DOACOES_VERSAO );
	}

	/**
	 * URL da página atual, sem o parâmetro de retorno.
	 *
	 * @return string
	 */
	private static function url_da_pagina() {
		$id  = get_queried_object_id();
		$url = $id ? get_permalink( $id ) : home_url( '/' );
		return remove_query_arg( 'vosz_sessao', $url );
	}

	/**
	 * Consulta a sessão quando o doador volta do pagamento (?vosz_sessao=cs_...).
	 *
	 * @param string $campanha_id Campanha da página.
	 * @return string|null 'paga' | 'aguardando' | 'aberta' | null
	 */
	private static function situacao_do_retorno( $campanha_id ) {
		if ( empty( $_GET['vosz_sessao'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return null;
		}
		$id = sanitize_text_field( wp_unslash( $_GET['vosz_sessao'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! preg_match( '/^cs_(test|live)_[A-Za-z0-9]{10,200}$/', $id ) || ! Vosz_Doacoes_Config::pronto() ) {
			return null;
		}

		$cache = 'vosz_dr_' . md5( $id );
		$valor = get_transient( $cache );
		if ( false !== $valor ) {
			return $valor ? $valor : null;
		}

		$situacao = '';
		try {
			$sessao    = Vosz_Doacoes_Stripe::cliente()->checkout->sessions->retrieve( $id );
			$metadados = $sessao->metadata ? $sessao->metadata->toArray() : array();
			if ( isset( $metadados['origem'], $metadados['campanha'] ) && VOSZ_DOACOES_ORIGEM === $metadados['origem'] && $campanha_id === $metadados['campanha'] ) {
				if ( 'complete' === $sessao->status ) {
					$situacao = ( 'unpaid' === $sessao->payment_status ) ? 'aguardando' : 'paga';
				} else {
					$situacao = 'aberta';
				}
			}
		} catch ( \Exception $e ) {
			$situacao = '';
		}
		set_transient( $cache, $situacao, 'paga' === $situacao ? HOUR_IN_SECONDS : MINUTE_IN_SECONDS );
		return $situacao ? $situacao : null;
	}

	/**
	 * @param array $atributos Atributos.
	 * @return string
	 */
	public static function renderizar( $atributos ) {
		$atributos = shortcode_atts( array( 'campanha' => '' ), $atributos, 'vosz_doacao' );
		$campanha  = Vosz_Doacoes_Campanhas::obter_ativa( $atributos['campanha'] );

		if ( ! $campanha ) {
			return current_user_can( 'manage_options' )
				? '<p><strong>Vosz Doações:</strong> campanha "' . esc_html( $atributos['campanha'] ) . '" não encontrada ou inativa.</p>'
				: '';
		}

		// Página com pagamento não pode ir para o cache (WP Rocket e outros respeitam esta constante).
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}

		$t        = $campanha['textos'];
		$retorno  = self::url_da_pagina();
		$situacao = self::situacao_do_retorno( $campanha['id'] );
		$pronto   = Vosz_Doacoes_Config::pronto();

		wp_enqueue_style( 'vosz-doacoes' );
		wp_enqueue_script( 'vosz-doacoes' ); // Também cuida do botão "Copiar chave" do Pix direto.
		if ( $pronto && 'paga' !== $situacao && 'aguardando' !== $situacao ) {
			wp_enqueue_script( 'vosz-stripe-js' );
			wp_localize_script(
				'vosz-doacoes',
				'VoszDoacoes',
				array(
					'chavePublica' => Vosz_Doacoes_Config::chave_publica(),
					'endpoint'     => esc_url_raw( rest_url( 'vosz/v1/sessao' ) ),
					'fontesCss'    => 'https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600&display=swap',
				)
			);
		}

		ob_start();
		include VOSZ_DOACOES_DIR . 'templates/campanha.php';
		return ob_get_clean();
	}
}
