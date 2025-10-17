<?php
/*
Plugin Name: Crypto Gateway HD
Plugin URI: https://example.com/
Description: Un gateway di pagamento WooCommerce che genera indirizzi Bitcoin unici per ogni ordine.
Version: 2.0
Author: Tuo Nome
Author URI: https://example.com/
*/

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

// Carica l'autoloader di Composer. È fondamentale.
if (file_exists(plugin_dir_path(__FILE__) . 'vendor/autoload.php')) {
    require_once plugin_dir_path(__FILE__) . 'vendor/autoload.php';
} else {
    add_action('admin_notices', function() {
        echo '<div class="error"><p><strong>Crypto Gateway HD Error:</strong> Le dipendenze di Composer non sono state installate. Il plugin non può funzionare. Eseguire `composer install` nella cartella del plugin.</p></div>';
    });
    return;
}

add_action( 'plugins_loaded', 'init_crypto_gateway_hd' );
function init_crypto_gateway_hd() {
    if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
        return;
    }

    require_once plugin_dir_path( __FILE__ ) . 'includes/class-wc-crypto-gateway-hd.php';

    add_filter( 'woocommerce_payment_gateways', function( $gateways ) {
        $gateways[] = 'WC_Crypto_Gateway_HD';
        return $gateways;
    });
}

add_action( 'woocommerce_thankyou_crypto_gateway_hd', 'crypto_hd_payment_instructions', 10, 1 );
add_action( 'woocommerce_email_before_order_table', 'crypto_hd_payment_instructions', 10, 2 );

function crypto_hd_payment_instructions( $order_id_or_order, $sent_to_admin = false ) {
    $order = ($order_id_or_order instanceof WC_Order) ? $order_id_or_order : wc_get_order($order_id_or_order);

    if ( $order && $order->get_payment_method() === 'crypto_gateway_hd' ) {
        $address = $order->get_meta('btc_payment_address');

        if ($address) {
            echo '<div style="margin-bottom: 20px; border: 1px solid #e0e0e0; padding: 15px; border-radius: 5px;">';
            echo '<h2 style="margin-top: 0;">Istruzioni per il pagamento in Bitcoin</h2>';
            echo '<p>Per completare il tuo ordine, per favore invia l'importo totale al seguente indirizzo Bitcoin unico:</p>';
            echo '<p style="font-family: monospace; font-size: 14px; font-weight: bold; border: 1px solid #ddd; padding: 10px; background-color: #f9f9f9; word-wrap: break-word;">' . esc_html($address) . '</p>';
            echo '<p><strong>Importante:</strong> Questo indirizzo è valido solo per questo ordine. Non riutilizzarlo per altri pagamenti.</p>';
            echo '</div>';
        }
    }
}
