<?php

declare(strict_types=1);

namespace Fandoogh\Modules\Reviews;

defined('ABSPATH') || exit;

final class Identity
{
    /** @return array{author:string,email:string,user_id:int}|\WP_Error */
    public static function resolve(array $input): array|\WP_Error
    {
        $userId = get_current_user_id();

        if ($userId > 0) {
            $user = wp_get_current_user();
            if (! $user instanceof \WP_User || ! $user->exists()) {
                return new \WP_Error(
                    'review_user_unavailable',
                    __('اطلاعات حساب کاربری برای ثبت نظر در دسترس نیست.', 'fandoogh')
                );
            }

            $author = sanitize_text_field(
                (string) ($user->display_name ?: $user->user_login)
            );
            $email = sanitize_email((string) $user->user_email);
        } else {
            if (get_option('comment_registration')) {
                return new \WP_Error(
                    'review_login_required',
                    __('برای ثبت نظر ابتدا وارد حساب کاربری خود شوید.', 'fandoogh')
                );
            }

            $author = sanitize_text_field(
                wp_unslash($input['author'] ?? '')
            );
            $email = sanitize_email(
                wp_unslash($input['email'] ?? '')
            );
        }

        if ($author === '' || ! is_email($email)) {
            return new \WP_Error(
                'invalid_review_identity',
                __('نام و ایمیل معتبر برای ثبت نظر لازم است.', 'fandoogh')
            );
        }

        return [
            'author' => wp_html_excerpt($author, 100, ''),
            'email' => $email,
            'user_id' => $userId,
        ];
    }
}
