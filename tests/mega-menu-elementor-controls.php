<?php

declare(strict_types=1);

namespace Elementor {
    final class Controls_Manager
    {
        public const TEXT = 'text';
        public const SELECT = 'select';
        public const SELECT2 = 'select2';
        public const SWITCHER = 'switcher';
        public const COLOR = 'color';
        public const HEADING = 'heading';
        public const DIMENSIONS = 'dimensions';
        public const SLIDER = 'slider';
        public const TAB_STYLE = 'style';
    }

    abstract class Group_Control_Base
    {
        public static function get_type(): string { return static::TYPE; }
    }
    final class Group_Control_Background extends Group_Control_Base { public const TYPE = 'background'; }
    final class Group_Control_Border extends Group_Control_Base { public const TYPE = 'border'; }
    final class Group_Control_Box_Shadow extends Group_Control_Base { public const TYPE = 'box_shadow'; }
    final class Group_Control_Typography extends Group_Control_Base { public const TYPE = 'typography'; }

    abstract class Widget_Base
    {
        public array $controls = [];
        public array $sections = [];
        public function start_controls_section(string $id, array $args): void { $this->sections[$id] = $args; }
        public function end_controls_section(): void {}
        public function add_control(string $id, array $args): void { $this->add($id, $args, 'control'); }
        public function add_responsive_control(string $id, array $args): void { $this->add($id, $args, 'responsive'); }
        public function add_group_control(string $type, array $args): void { $this->add((string) ($args['name'] ?? $type), $args + ['group_type' => $type], 'group'); }
        private function add(string $id, array $args, string $kind): void
        {
            if (isset($this->controls[$id])) {
                throw new \RuntimeException('Duplicate Elementor control ID: ' . $id);
            }
            $this->controls[$id] = ['kind' => $kind] + $args;
        }
        public function registerForTest(): void { $this->register_controls(); }
        abstract protected function register_controls(): void;
    }
}

namespace Fandoogh\Elementor {
    abstract class Widget extends \Elementor\Widget_Base
    {
        abstract protected function registerWidgetControls(): void;
        protected function register_controls(): void { $this->registerWidgetControls(); }
    }
}

namespace Fandoogh\Modules\MegaMenu {
    final class Service
    {
        public static function buttonIcons(): array { return ['dashicons-screenoptions' => 'شبکه دسته‌بندی']; }
    }
    final class Repository
    {
        public static function parentCategories(bool $includeEmpty = false): array { return []; }
    }
}

namespace {
    define('ABSPATH', __DIR__ . '/');
    function __(string $text, string $domain = ''): string { return $text; }

    require dirname(__DIR__) . '/modules/mega-menu/StyleControls.php';
    require dirname(__DIR__) . '/modules/mega-menu/ElementorWidget.php';
    require dirname(__DIR__) . '/modules/mega-menu/MobileElementorWidget.php';

    $desktop = new \Fandoogh\Modules\MegaMenu\ElementorWidget();
    $desktop->registerForTest();
    $mobile = new \Fandoogh\Modules\MegaMenu\MobileElementorWidget();
    $mobile->registerForTest();

    foreach (['content', 'style_trigger', 'style_dropdown', 'style_sidebar', 'style_content_area', 'style_category_cards', 'style_banner', 'style_close_button'] as $section) {
        if (! isset($desktop->sections[$section])) {
            throw new RuntimeException('Missing desktop style section: ' . $section);
        }
    }

    foreach (['trigger_typography', 'trigger_background', 'trigger_padding', 'trigger_margin', 'dropdown_width', 'dropdown_padding', 'sidebar_item_padding', 'sidebar_hover_background', 'sidebar_active_background', 'cards_columns', 'card_title_typography', 'card_hover_shadow_control', 'banner_background_control'] as $control) {
        if (! isset($desktop->controls[$control])) {
            throw new RuntimeException('Missing desktop style control: ' . $control);
        }
    }

    foreach (['content', 'style_mobile_container', 'style_mobile_header', 'style_mobile_items', 'style_mobile_images'] as $section) {
        if (! isset($mobile->sections[$section])) {
            throw new RuntimeException('Missing mobile style section: ' . $section);
        }
    }

    foreach (['mobile_container_padding', 'mobile_header_padding', 'mobile_item_typography', 'mobile_item_padding_control', 'mobile_item_hover_background', 'mobile_item_active_background', 'mobile_image_width', 'mobile_icon_size'] as $control) {
        if (! isset($mobile->controls[$control])) {
            throw new RuntimeException('Missing mobile style control: ' . $control);
        }
    }

    foreach (['button_bg', 'button_color', 'menu_width', 'grid_columns'] as $legacyControl) {
        if (isset($desktop->controls[$legacyControl])) {
            throw new RuntimeException('Legacy desktop control must be removed: ' . $legacyControl);
        }
    }
    foreach (['mobile_bg', 'mobile_text_color', 'mobile_item_bg', 'mobile_image_size'] as $legacyControl) {
        if (isset($mobile->controls[$legacyControl])) {
            throw new RuntimeException('Legacy mobile control must be removed: ' . $legacyControl);
        }
    }
    $responsiveDesktop = count(array_filter($desktop->controls, static fn(array $control): bool => $control['kind'] === 'responsive'));
    $responsiveMobile = count(array_filter($mobile->controls, static fn(array $control): bool => $control['kind'] === 'responsive'));
    $typographyGroups = count(array_filter($desktop->controls + $mobile->controls, static fn(array $control): bool => ($control['group_type'] ?? '') === 'typography'));

    if ($responsiveDesktop < 10 || $responsiveMobile < 5) {
        throw new RuntimeException('Expected responsive controls on both desktop and mobile widgets.');
    }
    if ($typographyGroups < 6) {
        throw new RuntimeException('Expected native Elementor typography controls for global fonts.');
    }
    foreach (['trigger_text_color', 'mobile_item_text_color'] as $control) {
        $widget = $control === 'trigger_text_color' ? $desktop : $mobile;
        if (! isset($widget->controls[$control]['global'])) {
            throw new RuntimeException('Global color support is missing for ' . $control);
        }
    }
    if (($desktop->controls['trigger_background']['fields_options']['color']['global']['default'] ?? null) !== ''
        || ($desktop->controls['trigger_border']['fields_options']['color']['global']['default'] ?? null) !== '') {
        throw new RuntimeException('Global colors must be available in Elementor background and border controls.');
    }
    if (($desktop->controls['trigger_typography']['global']['default'] ?? null) !== ''
        || ($mobile->controls['mobile_item_typography']['global']['default'] ?? null) !== '') {
        throw new RuntimeException('Global fonts must be available in Elementor typography controls.');
    }

    echo "Mega menu Elementor controls tests passed.\n";
}
