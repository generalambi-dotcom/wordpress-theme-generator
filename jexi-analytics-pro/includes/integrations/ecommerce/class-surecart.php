<?php
/**
 * SureCart Integration
 */

if (!defined('ABSPATH')) {
    exit;
}

class Jexi_Pro_SureCart {

    public function __construct() {
        if (!defined('SURECART_PLUGIN_FILE')) {
            return;
        }

        add_action('surecart/checkout/succeeded', array($this, 'track_checkout'));
        add_action('surecart/charge/refunded', array($this, 'track_refund'));
    }

    public function track_checkout($checkout) {
        $ecommerce = new Jexi_Pro_Ecommerce();
        $session_id = isset($_COOKIE['jexi_session']) ? sanitize_text_field($_COOKIE['jexi_session']) : '';

        $order_data = array(
            'order_id' => $checkout->id ?? 0,
            'order_number' => $checkout->order_number ?? '',
            'platform' => 'surecart',
            'status' => 'completed',
            'currency' => $checkout->currency ?? 'USD',
            'gross_total' => ($checkout->amount_due ?? 0) / 100,
            'net_total' => ($checkout->subtotal_amount ?? 0) / 100,
            'tax_total' => ($checkout->tax_amount ?? 0) / 100,
            'shipping_total' => 0,
            'discount_total' => ($checkout->discount_amount ?? 0) / 100,
            'items_count' => count($checkout->line_items ?? array()),
            'session_id' => $session_id
        );

        $ecommerce->track_order($order_data);
    }

    public function track_refund($charge) {
        $ecommerce = new Jexi_Pro_Ecommerce();
        $refund_amount = ($charge->amount_refunded ?? 0) / 100;
        $ecommerce->track_refund($charge->checkout ?? '', $refund_amount, 'surecart');
    }
}
