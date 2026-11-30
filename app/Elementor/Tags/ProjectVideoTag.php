<?php

declare(strict_types=1);

namespace Fandoogh\\Elementor\\Tags;

use Elementor\\Modules\\DynamicTags\\Module;
use Fandoogh\\Core\\Managers\\ProjectManager;
use Fandoogh\\Elementor\\BaseTag;

defined('ABSPATH') || exit;

final class ProjectVideoTag extends BaseTag
{
    public function get_name(): string
    {
        return 'fa-project-video';
    }

    public function get_title(): string
    {
        return __('نشانی ویدئوی پروژه', 'fandoogh');
    }

    public function get_categories(): array
    {
        return [Module::URL_CATEGORY];
    }

    public function get_value(array $options = []): mixed
    {
        $projectId = (int) get_the_ID();

        return ProjectManager::isProject($projectId)
            ? ProjectManager::video($projectId)
            : '';
    }
}
