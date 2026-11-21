<?php

declare(strict_types=1);

namespace Fandoogh\CRM\PartnerPricing;

defined('ABSPATH') || exit;

final class Access
{
    public const USER_META = '_fa_is_partner';
    public const ALLOWED_PAGES_OPTION = 'fa_partner_pricing_allowed_pages';

    public static function isPartner(): bool
    {
        $id = get_current_user_id();
        return $id > 0 && get_user_meta($id, self::USER_META, true) === 'yes';
    }

    /**
     * @return array<int>
     */
    public static function getAllowedPages(): array
    {
        $pages = get_option(self::ALLOWED_PAGES_OPTION, []);
        return is_array($pages) ? array_values(array_map('absint', array_filter($pages))) : [];
    }

    public static function isAllowedPage(?int $pageId = null): bool
    {
        $allowed = self::getAllowedPages();
        if (empty($allowed)) {
            return false;
        }

        if ($pageId !== null && $pageId > 0) {
            return in_array($pageId, $allowed, true);
        }

        if (is_admin() && ! wp_doing_ajax()) {
            return false;
        }

        if (function_exists('is_page') && is_page($allowed)) {
            return true;
        }

        if (function_exists('get_queried_object_id')) {
            $currentId = (int) get_queried_object_id();
            if ($currentId > 0 && in_array($currentId, $allowed, true)) {
                return true;
            }
        }

        if (function_exists('get_the_ID')) {
            $theId = (int) get_the_ID();
            if ($theId > 0 && in_array($theId, $allowed, true)) {
                return true;
            }
        }

        if (isset($_GET['elementor-preview'])) {
            $previewId = absint($_GET['elementor-preview']);
            if ($previewId > 0 && in_array($previewId, $allowed, true)) {
                return true;
            }
        }

        return false;
    }

    public static function saveAllowedPages(array $pageIds): void
    {
        $clean = array_values(array_unique(array_filter(array_map('absint', $pageIds))));
        update_option(self::ALLOWED_PAGES_OPTION, $clean, false);
    }

    public static function canManage(int $userId): bool
    {
        return (current_user_can('manage_options') || current_user_can('manage_woocommerce'))
            && current_user_can('edit_user', $userId);
    }
}
