<?php
/**
 * WooCommerce Integration
 */

if (!defined('ABSPATH')) {
    exit;
}

class Jexi_Pro_WooCommerce {

    public function __construct() {
        if (!class_exists('WooCommerce')) {
            return;
        }

        add_action('woocommerce_order_status_completed', array($this, 'track_order'));
        add_action('woocommerce_order_status_processing', array($this, 'track_order'));
        add_action('woocommerce_order_refunded', array($this, 'track_refund'), 10, 2);
        add_action('add_meta_boxes', array($this, 'add_journey_meta_box'));
    }

    public function track_order($order_id) {
        $order = wc_get_order($order_id);
        if (!$order) return;

        // Check if already tracked
        if ($order->get_meta('_jexi_tracked')) return;

        $ecommerce = new Jexi_Pro_Ecommerce();

        $session_id = isset($_COOKIE['jexi_session']) ? sanitize_text_field($_COOKIE['jexi_session']) : '';

        $order_data = array(
            'order_id' => $order_id,
            'order_number' => $order->get_order_number(),
            'platform' => 'woocommerce',
            'status' => $order->get_status(),
            'currency' => $order->get_currency(),
            'gross_total' => $order->get_total(),
            'net_total' => $order->get_total() - $order->get_total_tax() - $order->get_shipping_total(),
            'tax_total' => $order->get_total_tax(),
            'shipping_total' => $order->get_shipping_total(),
            'discount_total' => $order->get_total_discount(),
            'items_count' => $order->get_item_count(),
            'session_id' => $session_id
        );

        $ecommerce->track_order($order_data);
        $order->update_meta_data('_jexi_tracked', 'yes');
        $order->update_meta_data('_jexi_session_id', $session_id);
        $order->save();
    }

    public function track_refund($order_id, $refund_id) {
        $refund = wc_get_order($refund_id);
        if (!$refund) return;

        $ecommerce = new Jexi_Pro_Ecommerce();
        $ecommerce->track_refund($order_id, abs($refund->get_total()), 'woocommerce');
    }

    public function add_journey_meta_box() {
        add_meta_box(
            'jexi_customer_journey',
            __('Customer Journey', 'jexi-analytics-pro'),
            array($this, 'render_journey_meta_box'),
            'shop_order',
            'side',
            'default'
        );
    }

    public function render_journey_meta_box($post) {
        $order = wc_get_order($post->ID);
        if (!$order) return;

        $ecommerce = new Jexi_Pro_Ecommerce();
        $journey_data = $ecommerce->get_order_journey($post->ID, 'woocommerce');

        if (!$journey_data) {
            echo '<p>' . __('No tracking data available', 'jexi-analytics-pro') . '</p>';
            return;
        }

        $journey = $journey_data['journey'];
        $conversion = $journey_data['order'];
        ?>
        <div class="jexi-journey-box">
            <?php if (!empty($journey['arrival_time'])): ?>
            <p><strong><?php _e('Arrived:', 'jexi-analytics-pro'); ?></strong><br>
            <?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($journey['arrival_time']))); ?></p>
            <?php endif; ?>

            <?php if (!empty($conversion->referrer_domain)): ?>
            <p><strong><?php _e('Referrer:', 'jexi-analytics-pro'); ?></strong><br>
            <?php echo esc_html($conversion->referrer_domain); ?></p>
            <?php endif; ?>

            <?php if (!empty($conversion->landing_page)): ?>
            <p><strong><?php _e('Landing Page:', 'jexi-analytics-pro'); ?></strong><br>
            <a href="<?php echo esc_url($conversion->landing_page); ?>" target="_blank">
                <?php echo esc_html(wp_parse_url($conversion->landing_page, PHP_URL_PATH)); ?>
            </a></p>
            <?php endif; ?>

            <?php if (!empty($conversion->utm_campaign)): ?>
            <p><strong><?php _e('Campaign:', 'jexi-analytics-pro'); ?></strong><br>
            <?php echo esc_html($conversion->utm_campaign); ?>
            <?php if ($conversion->utm_source): ?>
                <br><small><?php echo esc_html($conversion->utm_source . ' / ' . $conversion->utm_medium); ?></small>
            <?php endif; ?></p>
            <?php endif; ?>

            <?php if (!empty($journey['pages_viewed'])): ?>
            <p><strong><?php _e('Pages Viewed:', 'jexi-analytics-pro'); ?></strong></p>
            <ol style="margin: 0; padding-left: 20px;">
                <?php foreach (array_slice($journey['pages_viewed'], 0, 5) as $page): ?>
                <li style="font-size: 11px;"><?php echo esc_html(wp_trim_words($page['title'] ?: $page['url'], 5)); ?></li>
                <?php endforeach; ?>
            </ol>
            <?php endif; ?>
        </div>
        <?php
    }
}
