<?php
/**
 * Plugin Name:       Vosz Doações
 * Description:       Doações avulsas do Instituto Vosz com o formulário integrado oficial do Stripe (cartão e Pix). Uso: [vosz_doacao campanha="bodas-perola-2026"].
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Instituto Vosz
 * License:           GPL-2.0-or-later
 * Text Domain:       vosz-doacoes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'VOSZ_DOACOES_VERSAO', '1.0.0' );
define( 'VOSZ_DOACOES_ARQUIVO', __FILE__ );
define( 'VOSZ_DOACOES_DIR', plugin_dir_path( __FILE__ ) );
define( 'VOSZ_DOACOES_URL', plugin_dir_url( __FILE__ ) );

/** Versão da API do Stripe usada nas chamadas (a mesma gerada pelo painel). */
define( 'VOSZ_DOACOES_API_STRIPE', '2026-11-18.endive' );

/** Identifica as sessões criadas por este plugin, para não tocar em pagamentos de outras integrações. */
define( 'VOSZ_DOACOES_ORIGEM', 'wordpress-vosz-doacoes' );

require_once VOSZ_DOACOES_DIR . 'includes/class-valores.php';
require_once VOSZ_DOACOES_DIR . 'includes/class-campanhas.php';
require_once VOSZ_DOACOES_DIR . 'includes/class-config.php';
require_once VOSZ_DOACOES_DIR . 'includes/class-registro.php';
require_once VOSZ_DOACOES_DIR . 'includes/class-stripe.php';
require_once VOSZ_DOACOES_DIR . 'includes/class-protecao.php';
require_once VOSZ_DOACOES_DIR . 'includes/class-rest.php';
require_once VOSZ_DOACOES_DIR . 'includes/class-webhook.php';
require_once VOSZ_DOACOES_DIR . 'includes/class-shortcode.php';
require_once VOSZ_DOACOES_DIR . 'includes/class-compat.php';

if ( is_admin() ) {
	require_once VOSZ_DOACOES_DIR . 'includes/class-admin.php';
	Vosz_Doacoes_Admin::iniciar();
}

register_activation_hook( __FILE__, array( 'Vosz_Doacoes_Registro', 'instalar' ) );

add_action( 'plugins_loaded', array( 'Vosz_Doacoes_Registro', 'atualizar_se_preciso' ) );
add_action( 'rest_api_init', array( 'Vosz_Doacoes_Rest', 'registrar_rotas' ) );
add_action( 'rest_api_init', array( 'Vosz_Doacoes_Webhook', 'registrar_rota' ) );
add_action( 'init', array( 'Vosz_Doacoes_Shortcode', 'iniciar' ) );
add_action( 'plugins_loaded', array( 'Vosz_Doacoes_Compat', 'iniciar' ) );
