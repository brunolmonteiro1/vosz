<?php
/**
 * Campanhas. Cada campanha é uma entrada em definicoes(); textos editáveis ficam nas opções do WordPress.
 *
 * Para uma nova celebração ("Celebre com o Vosz"), basta acrescentar outra entrada aqui
 * (ou pelo filtro vosz_doacoes_campanhas) e usar [vosz_doacao campanha="novo-id"].
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Vosz_Doacoes_Campanhas {

	/** Campos de texto que a equipe pode editar no painel. */
	const CAMPOS_EDITAVEIS = array(
		'sobretitulo',
		'titulo',
		'subtitulo',
		'apresentacao',
		'assinatura',
		'pix_chave',
		'pix_tipo',
		'pix_titular',
		'pix_banco',
		'formulario_mensagens',
		'agradecimento',
	);

	/**
	 * Definições fixas das campanhas.
	 *
	 * @return array<string, array>
	 */
	public static function definicoes() {
		$campanhas = array(
			'bodas-perola-2026' => array(
				'id'                  => 'bodas-perola-2026',
				'ativa'               => true,
				'nome_produto'        => 'Doação ao Instituto Vosz – Bodas de Pérola José Maria & Rosemeire',
				'moeda'               => 'brl',
				'valores_sugeridos'   => array( 5000, 10000, 20000, 30000, 50000, 100000 ),
				'valor_padrao'        => 10000,
				'valor_minimo'        => 1000,
				'valor_maximo'        => 5000000,
				'aceita_centavos'     => false,
				'metodos'             => array( 'card', 'pix' ),
				'pix_expira_segundos' => 3600,
				'textos'              => array(
					'sobretitulo'          => 'Bodas de Pérola · 30 anos',
					'titulo'               => 'José Maria & Rosemeire',
					'subtitulo'            => 'Em vez de presentes, uma doação ao Instituto Vosz.',
					'apresentacao'         => '[TEXTO DO CASAL — substituir no painel: Vosz Doações → Configurações]',
					'assinatura'           => 'Com carinho, José Maria & Rosemeire',
					'pix_chave'            => '',
					'pix_tipo'             => 'CNPJ',
					'pix_titular'          => 'Instituto Vosz',
					'pix_banco'            => '',
					'formulario_mensagens' => '',
					'agradecimento'        => 'Sua doação chegou ao Instituto Vosz. Obrigado por celebrar com a gente.',
				),
			),
		);

		/**
		 * Permite acrescentar campanhas sem editar o plugin.
		 *
		 * @param array $campanhas Campanhas indexadas pelo id.
		 */
		return apply_filters( 'vosz_doacoes_campanhas', $campanhas );
	}

	/**
	 * Campanha com os textos já mesclados às edições do painel.
	 *
	 * @param string $id Identificador.
	 * @return array|null
	 */
	public static function obter( $id ) {
		$id         = sanitize_key( (string) $id );
		$definicoes = self::definicoes();
		if ( ! isset( $definicoes[ $id ] ) ) {
			return null;
		}
		$campanha = $definicoes[ $id ];
		$editados = get_option( 'vosz_doacoes_textos_' . $id, array() );
		if ( is_array( $editados ) ) {
			foreach ( self::CAMPOS_EDITAVEIS as $campo ) {
				if ( isset( $editados[ $campo ] ) && '' !== $editados[ $campo ] ) {
					$campanha['textos'][ $campo ] = $editados[ $campo ];
				}
			}
		}
		return $campanha;
	}

	/**
	 * Campanha ativa ou null.
	 *
	 * @param string $id Identificador.
	 * @return array|null
	 */
	public static function obter_ativa( $id ) {
		$campanha = self::obter( $id );
		return ( $campanha && ! empty( $campanha['ativa'] ) ) ? $campanha : null;
	}
}
