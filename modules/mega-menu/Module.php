<?php

declare(strict_types=1);

namespace Fandoogh\Modules\MegaMenu;

defined('ABSPATH') || exit;

final class Module
{
    public function boot(): void
    {
        (new Frontend())->boot();
        (new Shortcode())->boot();
        (new MobileShortcode())->boot();

        // Clear the cached menu whenever categories or products change.
        foreach (['created_product_cat', 'edited_product_cat', 'delete_product_cat', 'woocommerce_new_product', 'woocommerce_update_product', 'woocommerce_delete_product'] as $hook) {
            add_action($hook, [Repository::class, 'flush']);
        }
    }
}
