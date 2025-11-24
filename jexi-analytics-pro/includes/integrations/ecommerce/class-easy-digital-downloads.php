<?php
/**
 * Easy Digital Downloads Integration
 */

if (!defined('ABSPATH')) {
    exit;
}

class Jexi_Pro_EDD {

    public function __construct() {
        if (!class_exists('Easy_Digital_Downloads')) {
            return;
        }

        add_action('edd_complete_purchase', array($this, 'track_purchase'));
        add_action('edd_payment_refunded', array($this, 'track_refund'));
    }

    public function track_purchase($payment_id) {
        $payment = edd_get_payment($payment_id);
        if (!$payment) return;

        if ($payment->get_meta('_jexi_tracked')) return;

        $ecommerce = new Jexi_Pro_Ecommerce();
        $session_id = isset($_COOKIE['jexi_session']) ? sanitize_text_field($_COOKIE['jexi_session']) : '';

        $order_data = array(
            'order_id' => $payment_id,
            'order_number' => $payment->number,
            'platform' => 'edd',
            'status' => $payment->status,
            'currency' => $payment->currency,
            'gross_total' => $payment->total,
            'net_total' => $payment->subtotal,
            'tax_total' => $payment->tax,
            'shipping_total' => 0,
            'discount_total' => $payment->discounted_amount,
            'items_count' => count($payment->cart_details),
            'session_id' => $session_id
        );

        $ecommerce->track_order($order_data);
        $payment->update_meta('_jexi_tracked', 'yes');
        $payment->update_meta('_jexi_session_id', $session_id);
    }

    public function track_refund($payment_id) {
        $payment = edd_get_payment($payment_id);
        if (!$payment) return;

        $ecommerce = new Jexi_Pro_Ecommerce();
        $ecommerce->track_refund($payment_id, $payment->total, 'edd');
    }
}
