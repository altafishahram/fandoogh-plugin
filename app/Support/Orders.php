<?php
declare(strict_types=1);
namespace Fandoogh\Support;
defined('ABSPATH') || exit;

final class Orders
{
    public function boot(): void
    {
        add_action('woocommerce_order_status_processing', [$this, 'enqueue']);
        add_action('woocommerce_order_status_completed', [$this, 'enqueue']);
    }

    public function enqueue(int $orderId): void
    {
        if (empty(Settings::get()['order_notifications']) || !function_exists('wc_get_order')) return;
        $order = wc_get_order($orderId);
        if (!$order) return;
        $key = '_fa_support_entry';
        $existing = (int) $order->get_meta($key);
        if ($existing > 0 && get_post_type($existing) === 'fa_support_entry') { Entries::notify($existing); return; }
        $lock = 'fa_support_order_' . $orderId;
        if (!add_option($lock, time(), '', false)) {
            if ((int) get_option($lock) < time() - 120) delete_option($lock);
            return;
        }
        try {
            $items = [];
            foreach ($order->get_items() as $item) $items[] = ['name' => $item->get_name(), 'quantity' => $item->get_quantity(), 'total' => $item->get_total()];
            $id = Entries::create('order', [
                'order_id' => $orderId,
                'message' => sprintf(__('سفارش %1$s — وضعیت: %2$s — مبلغ: %3$s', 'fandoogh'), $order->get_order_number(), wc_get_order_status_name($order->get_status()), html_entity_decode(wp_strip_all_tags($order->get_formatted_order_total()), ENT_QUOTES, 'UTF-8')),
                'customer' => trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name()),
                'phone' => $order->get_billing_phone(),
                'address' => wp_strip_all_tags($order->get_formatted_shipping_address() ?: $order->get_formatted_billing_address()),
                'items' => $items,
                'total' => $order->get_total(),
                'currency' => $order->get_currency(),
            ], (int) $order->get_user_id());
            if (is_wp_error($id)) return;
            // This is the persisted queue reference, not a delivery-success flag.
            $order->update_meta_data($key, $id);
            $order->save_meta_data();
            Entries::notify($id);
        } finally { delete_option($lock); }
    }

    public static function credentialsMatch($order, string $key, string $email): bool
    {
        return $order && $key !== '' && $email !== '' && hash_equals((string) $order->get_order_key(), $key) && strcasecmp((string) $order->get_billing_email(), $email) === 0;
    }

    public static function lookup(string $text, string $chat): void
    {
        if (empty(Settings::get()['bot_order_tracking'])) return;
        $rateKey = 'fa_support_order_lookup_' . hash('sha256', $chat);
        if (get_transient($rateKey)) return;
        set_transient($rateKey, 1, 10);
        $parts = preg_split('/\s+/', trim($text));
        $result = __('اطلاعات سفارش معتبر نیست. دستور: /order شماره‌سفارش کلید‌سفارش ایمیل', 'fandoogh');
        if (function_exists('wc_get_order') && count($parts) === 4 && ctype_digit($parts[1]) && is_email($parts[3])) {
            $order = wc_get_order((int) $parts[1]);
            if (self::credentialsMatch($order, $parts[2], $parts[3])) $result = sprintf(__('وضعیت سفارش: %s', 'fandoogh'), wc_get_order_status_name($order->get_status()));
        }
        if ($chat !== '') Messaging::send($result, $chat);
    }
}
