<?php

declare(strict_types=1);

namespace Fandoogh\Modules\Reviews;

use Fandoogh\Core\Constants\Taxonomies;

defined('ABSPATH') || exit;

final class Ajax
{
    public function boot(): void
    {
        add_action('wp_ajax_fa_submit_review', [$this, 'submit']);
        add_action('wp_ajax_nopriv_fa_submit_review', [$this, 'submit']);
    }

    public function submit(): void
    {
        if (! check_ajax_referer('fa_reviews', 'nonce', false)) {
            wp_send_json_error(
                ['message' => __('اعتبار فرم منقضی شده است؛ صفحه را تازه‌سازی کنید.', 'fandoogh')],
                403
            );
        }

        if (sanitize_text_field(wp_unslash($_POST['fa_guard'] ?? '')) !== '') {
            wp_send_json_error(
                ['message' => __('امکان ثبت این نظر وجود ندارد.', 'fandoogh')],
                400
            );
        }

        $termId = isset($_POST['term_id'])
            ? absint(wp_unslash($_POST['term_id']))
            : 0;

        if ($termId <= 0) {
            wp_send_json_error([
                'message' => __('دسته‌بندی معتبر نیست.', 'fandoogh'),
            ]);
        }

        $term = get_term($termId, Taxonomies::PRODUCT_CATEGORY);

        if (! $term instanceof \WP_Term) {
            wp_send_json_error([
                'message' => __('دسته‌بندی محصول معتبر نیست.', 'fandoogh'),
            ]);
        }

        // Match WordPress comment identity rules: logged-in users cannot
        // submit a different name/email, and guests must log in when the
        // site's comment_registration option requires it.
        $identity = Identity::resolve([
            'author' => $_POST['author'] ?? '',
            'email' => $_POST['email'] ?? '',
        ]);

        if (is_wp_error($identity)) {
            $status = $identity->get_error_code() === 'review_login_required' ? 401 : 400;
            wp_send_json_error(['message' => $identity->get_error_message()], $status);
        }

        $content = sanitize_textarea_field(
            wp_unslash($_POST['content'] ?? '')
        );

        $rating = max(
            1,
            min(5, (int) wp_unslash($_POST['rating'] ?? 5))
        );

        if ($content === '') {
            wp_send_json_error([
                'message' => __('لطفاً متن نظر را وارد کنید.', 'fandoogh'),
            ]);
        }

        $rateCheck = (new RateLimiter())->consume($termId, $identity['email']);

        if (is_wp_error($rateCheck)) {
            wp_send_json_error([
                'message' => $rateCheck->get_error_message(),
            ]);
        }

        $result = Reviews::create(
            $termId,
            [
                'author'  => $identity['author'],
                'email'   => $identity['email'],
                'user_id' => $identity['user_id'],
                'content' => $content,
                'rating'  => $rating,
            ]
        );

        if (is_wp_error($result)) {
            wp_send_json_error([
                'message' => $result->get_error_message(),
            ]);
        }

        wp_send_json_success([
            'message' => __(
                'نظر شما ثبت شد و در انتظار تأیید است.',
                'fandoogh'
            ),
            'comment_id' => $result,
        ]);
    }
}
