<?php

use BitWasp\Bitcoin\Bitcoin;
use BitWasp\Bitcoin\Network\NetworkFactory;
use BitWasp\Bitcoin\Key\Deterministic\HierarchicalKeyFactory;
use BitWasp\Bitcoin\Address\SegwitAddress;
use BitWasp\Bitcoin\Script\WitnessProgram;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WC_Crypto_Gateway_HD extends WC_Payment_Gateway {

    public function __construct() {
        $this->id                 = 'crypto_gateway_hd';
        $this->icon               = '';
        $this->has_fields         = false;
        $this->method_title       = 'Pagamento con Criptovalute (HD)';
        $this->method_description = 'Accetta pagamenti in Bitcoin generando indirizzi unici per ogni ordine.';

        $this->init_form_fields();
        $this->init_settings();
        $this->title = $this->get_option('title');
        $this->description = $this->get_option('description');

        add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
    }

    public function init_form_fields() {
        $this->form_fields = array(
            'enabled' => array(
                'title'   => 'Abilita/Disabilita',
                'type'    => 'checkbox',
                'label'   => 'Abilita Gateway Cripto HD',
                'default' => 'yes'
            ),
            'title' => array(
                'title'   => 'Titolo',
                'type'    => 'text',
                'default' => 'Bitcoin (Pagamento Sicuro)'
            ),
            'description' => array(
                'title'       => 'Descrizione',
                'type'        => 'textarea',
                'description' => 'Questa descrizione appare nella pagina di checkout.',
                'default'     => 'Paga in modo sicuro e privato. Un indirizzo di pagamento unico verrà generato per te.'
            ),
            'btc_xpub' => array(
                'title'       => 'Bitcoin (BTC) Extended Public Key (xpub)',
                'type'        => 'text',
                'description' => 'Inserisci la tua chiave xpub per la rete principale di Bitcoin.',
                'default'     => ''
            ),
        );
    }

    public function process_payment( $order_id ) {
        $order = wc_get_order($order_id);
        $btc_xpub = $this->get_option('btc_xpub');

        if (empty($btc_xpub)) {
            wc_add_notice('Gateway Bitcoin non configurato correttamente. Contattare l\'amministratore del sito.', 'error');
            return array('result' => 'failure');
        }

        try {
            Bitcoin::setNetwork(NetworkFactory::bitcoin());
            $network = Bitcoin::getNetwork();

            $factory = new HierarchicalKeyFactory();
            $master_key = $factory->fromExtended($btc_xpub, $network);

            $derivation_path = '0/' . $order_id;
            $child_key = $master_key->derivePath($derivation_path);
            
            $program = WitnessProgram::v0($child_key->getPublicKey()->getPubKeyHash());
            $address = new SegwitAddress($program);
            $address_string = $address->getAddress($network);

            $order->update_meta_data('btc_payment_address', $address_string);
            $order->update_meta_data('btc_derivation_path', $derivation_path);
            $order->update_status('on-hold', __('In attesa di pagamento Bitcoin.', 'woocommerce'));
            $order->add_order_note('Indirizzo Bitcoin generato: ' . $address_string . '<br>Percorso di derivazione: m/' . $derivation_path);
            $order->save();

            WC()->cart->empty_cart();

            return array(
                'result'   => 'success',
                'redirect' => $this->get_return_url($order)
            );

        } catch (\Exception $e) {
            wc_add_notice('Errore durante la generazione dell\'indirizzo Bitcoin.', 'error');
            error_log('Crypto HD Gateway Error: ' . $e->getMessage());
            return array('result' => 'failure');
        }
    }
}
