<?php

declare(strict_types=1);

namespace Fandoogh\Modules\MegaMenu;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

defined('ABSPATH') || exit;

/**
 * Shared Elementor style controls for the desktop and mobile category menus.
 * Native Elementor controls provide global styles and responsive values.
 */
final class StyleControls
{
    public static function color(Widget_Base $widget, string $name, string $label, string $selector, string $property = 'color'): void
    {
        $widget->add_control($name, [
            'label' => __($label, 'fandoogh'),
            'type' => Controls_Manager::COLOR,
            'global' => ['default' => ''],
            'selectors' => [$selector => $property . ': {{VALUE}};'],
        ]);
    }

    public static function typography(Widget_Base $widget, string $name, string $label, string $selector): void
    {
        $widget->add_group_control(Group_Control_Typography::get_type(), [
            'name' => $name,
            'label' => __($label, 'fandoogh'),
            'selector' => $selector,
            'global' => ['default' => ''],
        ]);
    }

    public static function background(Widget_Base $widget, string $name, string $label, string $selector): void
    {
        $widget->add_group_control(Group_Control_Background::get_type(), [
            'name' => $name,
            'label' => __($label, 'fandoogh'),
            'types' => ['classic', 'gradient'],
            'selector' => $selector,
            'fields_options' => [
                'color' => ['global' => ['default' => '']],
                'color_b' => ['global' => ['default' => '']],
            ],
        ]);
    }

    public static function border(Widget_Base $widget, string $name, string $label, string $selector): void
    {
        $widget->add_group_control(Group_Control_Border::get_type(), [
            'name' => $name,
            'label' => __($label, 'fandoogh'),
            'selector' => $selector,
            'fields_options' => ['color' => ['global' => ['default' => '']]],
        ]);
    }

    public static function shadow(Widget_Base $widget, string $name, string $label, string $selector): void
    {
        $widget->add_group_control(Group_Control_Box_Shadow::get_type(), [
            'name' => $name,
            'label' => __($label, 'fandoogh'),
            'selector' => $selector,
        ]);
    }

    public static function dimensions(Widget_Base $widget, string $name, string $label, string $selector, string $property): void
    {
        $widget->add_responsive_control($name, [
            'label' => __($label, 'fandoogh'),
            'type' => Controls_Manager::DIMENSIONS,
            'size_units' => ['px', 'em', '%'],
            'selectors' => [$selector => $property . ': {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};'],
        ]);
    }

    public static function slider(Widget_Base $widget, string $name, string $label, string $selector, string $property, array $units = ['px', '%']): void
    {
        $widget->add_responsive_control($name, [
            'label' => __($label, 'fandoogh'),
            'type' => Controls_Manager::SLIDER,
            'size_units' => $units,
            'range' => [
                'px' => ['min' => 0, 'max' => 1600],
                '%' => ['min' => 0, 'max' => 100],
                'em' => ['min' => 0, 'max' => 20],
                'rem' => ['min' => 0, 'max' => 20],
                'vw' => ['min' => 0, 'max' => 100],
            ],
            'selectors' => [$selector => $property . ': {{SIZE}}{{UNIT}};'],
        ]);
    }

    public static function select(Widget_Base $widget, string $name, string $label, string $selector, string $property, array $options): void
    {
        $widget->add_responsive_control($name, [
            'label' => __($label, 'fandoogh'),
            'type' => Controls_Manager::SELECT,
            'options' => $options,
            'selectors' => [$selector => $property . ': {{VALUE}};'],
        ]);
    }

    public static function gap(Widget_Base $widget, string $name, string $label, string $selector): void
    {
        self::slider($widget, $name, $label, $selector, 'gap', ['px', 'em', 'rem']);
    }
}
