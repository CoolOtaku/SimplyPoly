<?php

namespace SimplyPoly\Controllers;

use SimplyPoly\Helper;
use SimplyPoly\Views\AdminPageView;

if (!defined('ABSPATH')) exit;

class AdminPageController extends AbstractController
{
    public function __construct()
    {
        parent::__construct();

        add_action('admin_menu', [$this, 'get']);
        add_action('admin_init', [$this, 'post']);
        add_action('admin_enqueue_scripts', [$this, 'enqueueAssets']);
        new DataTransferController();
    }

    public function get($attrs = null): bool
    {
        add_menu_page(
            '⚙ ' . __('Simply Poly Settings', 'simply-poly'),
            esc_html(Helper::PLUGIN_NAME),
            'manage_options',
            'simply-poly-main',
            [new AdminPageView(), 'render'],
            'dashicons-admin-site-alt3',
            25
        );

        return true;
    }

    public function post($attrs = null): bool
    {
        register_setting(Helper::LANGUAGES_GROUP, Helper::LANGUAGES);
        register_setting(Helper::LANGUAGES_GROUP, Helper::DEFAULT_LANGUAGE);
        register_setting(Helper::LANGUAGES_GROUP, Helper::ORIGINAL_IS_DEFAULT);

        register_setting(Helper::LANGUAGES_GROUP, Helper::SHOW_FLAGS);
        register_setting(Helper::LANGUAGES_GROUP, Helper::SHOW_CODES);
        register_setting(Helper::LANGUAGES_GROUP, Helper::SHOW_NAMES);

        return true;
    }

    public function enqueueAssets($hook_suffix): void
    {
        if ($hook_suffix !== 'toplevel_page_simply-poly-main') return;

        wp_enqueue_style(
            'simply-poly-shared',
            SIMPLY_POLY_URL . 'assets/css/main.css',
            [],
            SIMPLY_POLY_VERSION
        );
        wp_enqueue_style(
            'simply-poly-admin',
            SIMPLY_POLY_URL . 'assets/css/admin.css',
            ['simply-poly-shared'],
            SIMPLY_POLY_VERSION
        );
        wp_enqueue_style('select2', 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css');
        wp_enqueue_script('select2', 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js', ['jquery']);
        wp_enqueue_script(
            'simply-poly-admin',
            SIMPLY_POLY_URL . 'assets/js/admin.js',
            ['jquery', 'select2'],
            SIMPLY_POLY_VERSION,
            true
        );
    }
}
