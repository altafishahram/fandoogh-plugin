<?php

declare(strict_types=1);

namespace Fandoogh\\Elementor\\Tags;

use Elementor\\Modules\\DynamicTags\\Module;
use Fandoogh\\Core\\Managers\\ProjectManager;
use Fandoogh\\Elementor\\BaseTag;

defined('ABSPATH') || exit;

final class ProjectGalleryTag extends BaseTag
{
    public function get_name(): string
    {
        return 'fa-project-gallery';
    }

    public function get_title(): string
    {
        return __('گالری پروژه', 'fandoogh');
    }

    public function get_categories(): array
    {
        return [Module::GALLERY_CATEGORY];
    }

    public function get_value(array $options = []): mixed
    {
        $projectId = (int) get_the_ID();

        if (! ProjectManager::isProject($projectId)) {
            return [];
        }

        $images = [];

        foreach (ProjectManager::gallery($projectId) as $imageId) {
            $imageId = (int) $imageId;
            $url = $imageId > 0 ? wp_get_attachment_image_url($imageId, 'full') : false;

            if ($url) {
                $images[] = ['id' => $imageId, 'url' => $url];
            }
        }

        return $images;
    }
}
