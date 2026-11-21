<?php
declare(strict_types=1);
namespace Fandoogh\Support;
defined('ABSPATH') || exit;

final class Module
{
    public function boot(): void
    {
        (new Entries())->boot();
        (new Forms\Application())->boot();
        (new Chat())->boot();
        (new Webhook())->boot();
        (new Orders())->boot();
        Queue::boot();
    }
}
