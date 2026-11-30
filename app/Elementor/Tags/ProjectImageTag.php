<?php

declare(strict_types=1);

namespace Fandoogh\\Elementor\\Tags;

use Elementor\\Modules\\DynamicTags\\Module;
use Fandoogh\\Core\\Managers\\ProjectManager;
use Fandoogh\\Elementor\\BaseTag;

defined('ABSPATH') || exit;

final class ProjectImageTag extends BaseTag
{
    public function get_name(): string
    {
        return 'fa-project-image';
    }

    public function get_title(): string
    {
        return __('تصویر شاخص پروژه', 'fandoogh');
    }

    public function get_categories(): array
    {
        return [Module::IMAGE_CATEGORY];
    }

    public function get_value(array $options = []): mixed
    {
        $projectId = (int) get_the_ID();

        if (! ProjectManager::isProject($projectId)) {
            return [];
        }

        $imageId = (int) get_post_thumbnail_id($projectId);
        $url = $imageId > 0 ? wp_get_attachment_image_url($imageId, 'full') : false;

        return $url ? ['id' => $imageId, 'url' => $url] : [];
    }
}
