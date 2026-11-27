<?php
/**
 * Registro mínimo das doações (tabela própria). Sem nome, e-mail, CPF ou dado de cartão:
 * o Stripe é a fonte oficial; aqui fica só o necessário para conferir e exportar.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Vosz_Doacoes_Registro {

	const VERSAO_TABELA = '1';

	/** Ordem de "força" dos status: um evento atrasado não rebaixa um status mais avançado. */
	const PESO = array(
		'iniciada'   => 0,
		'expirada'   => 1,
		'aguardando' => 2,
		'falhou'     => 3,
		'paga'       => 4,
	);

	/** @return string */
	public static function tabela() {
		global $wpdb;
		return $wpdb->prefix . 'vosz_doacoes';
	}

	/** @return string */
	public static function tabela_eventos() {
		global $wpdb;
		return $wpdb->prefix . 'vosz_doacoes_eventos';
	}

	public static function instalar() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		$tabela  = self::tabela();
		$eventos = self::tabela_eventos();

		dbDelta(
			"CREATE TABLE {$tabela} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			sessao_id varchar(255) NOT NULL,
			campanha varchar(64) NOT NULL,
			valor_centavos bigint(20) unsigned NOT NULL,
			moeda varchar(8) NOT NULL DEFAULT 'brl',
			modo varchar(10) NOT NULL,
			status varchar(20) NOT NULL,
			metodo varchar(30) NOT NULL DEFAULT '',
			payment_intent varchar(255) NOT NULL DEFAULT '',
			criada_em datetime NOT NULL,
			atualizada_em datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY sessao_id (sessao_id),
			KEY campanha_status (campanha,status)
			) {$charset};"
		);
		dbDelta(
			"CREATE TABLE {$eventos} (
			evento_id varchar(255) NOT NULL,
			recebido_em datetime NOT NULL,
			PRIMARY KEY  (evento_id)
			) {$charset};"
		);
		update_option( 'vosz_doacoes_versao_tabela', self::VERSAO_TABELA, false );
	}

	public static function atualizar_se_preciso() {
		if ( get_option( 'vosz_doacoes_versao_tabela' ) !== self::VERSAO_TABELA ) {
			self::instalar();
		}
	}

	/**
	 * Registra a sessão recém-criada.
	 *
	 * @param string $sessao_id Id cs_...
	 * @param string $campanha  Campanha.
	 * @param int    $centavos  Valor.
	 * @param string $modo      teste|producao.
	 */
	public static function iniciar( $sessao_id, $campanha, $centavos, $modo ) {
		global $wpdb;
		$agora = current_time( 'mysql', true );
		$wpdb->query(
			$wpdb->prepare(
				'INSERT IGNORE INTO ' . self::tabela() . ' (sessao_id, campanha, valor_centavos, moeda, modo, status, criada_em, atualizada_em) VALUES (%s, %s, %d, %s, %s, %s, %s, %s)',
				$sessao_id,
				$campanha,
				$centavos,
				'brl',
				$modo,
				'iniciada',
				$agora,
				$agora
			)
		);
	}

	/**
	 * Marca o evento como processado. Retorna false se já tinha sido.
	 *
	 * @param string $evento_id evt_...
	 * @return bool
	 */
	public static function marcar_evento( $evento_id ) {
		global $wpdb;
		$linhas = $wpdb->query(
			$wpdb->prepare(
				'INSERT IGNORE INTO ' . self::tabela_eventos() . ' (evento_id, recebido_em) VALUES (%s, %s)',
				$evento_id,
				current_time( 'mysql', true )
			)
		);
		return 1 === (int) $linhas;
	}

	/**
	 * Desfaz a marcação (quando o processamento falhou e o Stripe deve reenviar).
	 *
	 * @param string $evento_id evt_...
	 */
	public static function desmarcar_evento( $evento_id ) {
		global $wpdb;
		$wpdb->delete( self::tabela_eventos(), array( 'evento_id' => $evento_id ), array( '%s' ) );
	}

	/**
	 * Atualiza (ou cria) a doação a partir de um evento do Stripe.
	 *
	 * @param array $dados sessao_id, campanha, valor_centavos, modo, status, metodo, payment_intent.
	 * @return string Status final gravado.
	 */
	public static function atualizar( array $dados ) {
		global $wpdb;
		$tabela = self::tabela();
		$agora  = current_time( 'mysql', true );
		$atual  = $wpdb->get_row(
			$wpdb->prepare( "SELECT status FROM {$tabela} WHERE sessao_id = %s", $dados['sessao_id'] ),
			ARRAY_A
		);

		if ( ! $atual ) {
			$wpdb->insert(
				$tabela,
				array(
					'sessao_id'      => $dados['sessao_id'],
					'campanha'       => $dados['campanha'],
					'valor_centavos' => (int) $dados['valor_centavos'],
					'moeda'          => 'brl',
					'modo'           => $dados['modo'],
					'status'         => $dados['status'],
					'metodo'         => (string) $dados['metodo'],
					'payment_intent' => (string) $dados['payment_intent'],
					'criada_em'      => $agora,
					'atualizada_em'  => $agora,
				),
				array( '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
			);
			return $dados['status'];
		}

		$status = self::status_resultante( $atual['status'], $dados['status'] );
		$campos = array(
			'status'         => $status,
			'valor_centavos' => (int) $dados['valor_centavos'],
			'atualizada_em'  => $agora,
		);
		if ( '' !== (string) $dados['metodo'] ) {
			$campos['metodo'] = (string) $dados['metodo'];
		}
		if ( '' !== (string) $dados['payment_intent'] ) {
			$campos['payment_intent'] = (string) $dados['payment_intent'];
		}
		$wpdb->update( $tabela, $campos, array( 'sessao_id' => $dados['sessao_id'] ) );
		return $status;
	}

	/**
	 * Decide o status quando chega um evento novo.
	 * Regra: só avança. Exceção: Pix "aguardando" pode virar "falhou".
	 *
	 * @param string $atual Status gravado.
	 * @param string $novo  Status do evento.
	 * @return string
	 */
	public static function status_resultante( $atual, $novo ) {
		$peso_atual = isset( self::PESO[ $atual ] ) ? self::PESO[ $atual ] : 0;
		$peso_novo  = isset( self::PESO[ $novo ] ) ? self::PESO[ $novo ] : 0;
		return $peso_novo >= $peso_atual ? $novo : $atual;
	}

	/**
	 * Lista para o painel / exportação.
	 *
	 * @param array $filtros campanha, status, modo.
	 * @param int   $limite  Máximo de linhas (0 = todas).
	 * @return array
	 */
	public static function listar( array $filtros = array(), $limite = 200 ) {
		global $wpdb;
		$where = array( '1=1' );
		$args  = array();
		foreach ( array( 'campanha', 'status', 'modo' ) as $campo ) {
			if ( ! empty( $filtros[ $campo ] ) ) {
				$where[] = "{$campo} = %s";
				$args[]  = $filtros[ $campo ];
			}
		}
		$sql = 'SELECT sessao_id, campanha, valor_centavos, modo, status, metodo, payment_intent, criada_em, atualizada_em FROM ' . self::tabela() . ' WHERE ' . implode( ' AND ', $where ) . ' ORDER BY id DESC';
		if ( $limite > 0 ) {
			$sql   .= ' LIMIT %d';
			$args[] = (int) $limite;
		}
		$sql = $args ? $wpdb->prepare( $sql, $args ) : $sql; // phpcs:ignore WordPress.DB.PreparedSQL
		return $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL
	}

	/**
	 * Totais pagos por campanha e modo.
	 *
	 * @return array
	 */
	public static function totais() {
		global $wpdb;
		return $wpdb->get_results(
			'SELECT campanha, modo, status, COUNT(*) AS quantidade, SUM(valor_centavos) AS total FROM ' . self::tabela() . ' GROUP BY campanha, modo, status ORDER BY campanha, modo, status',
			ARRAY_A
		);
	}
}
