<?php
/**
 * Regras de valor, sem dependência do WordPress (testáveis isoladamente).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Vosz_Doacoes_Valores {

	/**
	 * Converte o valor recebido do navegador em centavos.
	 *
	 * Aceita inteiro em centavos (número ou texto só com dígitos). Qualquer outra coisa é recusada:
	 * o navegador já envia centavos, então não há conversão de "R$ 1.234,56" aqui.
	 *
	 * @param mixed $bruto Valor recebido.
	 * @return int|null Centavos, ou null se inválido.
	 */
	public static function centavos( $bruto ) {
		if ( is_int( $bruto ) ) {
			return $bruto;
		}
		if ( is_string( $bruto ) && preg_match( '/^\d{1,9}$/', $bruto ) ) {
			return (int) $bruto;
		}
		if ( is_float( $bruto ) && floor( $bruto ) === $bruto && $bruto < 1e9 ) {
			return (int) $bruto;
		}
		return null;
	}

	/**
	 * Valida o valor contra os limites da campanha.
	 *
	 * @param int|null $centavos Valor em centavos.
	 * @param array    $campanha Definição da campanha.
	 * @return true|string True se válido; senão a mensagem para o doador.
	 */
	public static function validar( $centavos, array $campanha ) {
		$min = (int) $campanha['valor_minimo'];
		$max = (int) $campanha['valor_maximo'];

		if ( null === $centavos ) {
			return 'Informe um valor válido.';
		}
		if ( $centavos < $min ) {
			return 'O valor mínimo é ' . self::formatar( $min ) . '.';
		}
		if ( $centavos > $max ) {
			return 'O valor máximo por doação é ' . self::formatar( $max ) . '.';
		}
		if ( empty( $campanha['aceita_centavos'] ) && 0 !== $centavos % 100 ) {
			return 'Informe o valor em reais inteiros.';
		}
		return true;
	}

	/**
	 * Formata centavos em reais: 123456 → "R$ 1.234,56"; 10000 → "R$ 100".
	 *
	 * @param int $centavos Valor.
	 * @return string
	 */
	public static function formatar( $centavos ) {
		$centavos = (int) $centavos;
		$casas    = ( 0 === $centavos % 100 ) ? 0 : 2;
		return 'R$ ' . number_format( $centavos / 100, $casas, ',', '.' );
	}
}
