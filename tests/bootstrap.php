<?php

declare(strict_types=1);

define('ABSPATH', __DIR__ . '/wordpress/');
if (!defined('SIMPLY_POLY_VERSION')) define('SIMPLY_POLY_VERSION', '1.2.3');
define('SIMPLY_POLY_URL', 'https://example.test/wp-content/plugins/simply-poly/');
define('SIMPLY_POLY_PATH', dirname(__DIR__) . '/simply-poly/');

final class SimplyPolyWpException extends RuntimeException
{
    public function __construct(
        public readonly bool $success,
        public readonly mixed $payload,
        public readonly int $status = 200
    ) {
        parent::__construct('Simulated WordPress JSON response');
    }
}

final class SimplyPolyTestAdminBar
{
    public array $nodes = [];

    public function add_node(array $node): void
    {
        $this->nodes[] = $node;
    }
}

function simplypoly_test_reset(): void
{
    $GLOBALS['simplypoly_test'] = [
        'options' => [],
        'post_meta' => [],
        'pages' => [],
        'hooks' => [],
        'filters' => [],
        'settings' => [],
        'shortcodes' => [],
        'menu' => null,
        'json_response' => null,
        'is_admin' => false,
        'is_singular' => true,
        'is_preview' => false,
        'current_user_caps' => ['read' => true, 'edit_pages' => true, 'manage_options' => true, 'edit_post' => true],
        'post_id' => 1,
        'home_url' => 'https://example.test/sample/?existing=1',
        'current_user_logged_in' => true,
        'is_ssl' => false,
        'updated_meta' => [],
        'enqueued' => [],
    ];
    $_GET = [];
    $_POST = [];
    $_COOKIE = [];
    $_SERVER = [];
}

simplypoly_test_reset();

if (!defined('YEAR_IN_SECONDS')) define('YEAR_IN_SECONDS', 31536000);
if (!defined('COOKIEPATH')) define('COOKIEPATH', '/');
if (!defined('COOKIE_DOMAIN')) define('COOKIE_DOMAIN', '');

function __($text, $domain = null) { return $text; }
function esc_html__($text, $domain = null) { return htmlspecialchars($text, ENT_QUOTES, 'UTF-8'); }
function esc_html($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
function esc_attr($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
function esc_url($url) { return htmlspecialchars((string) $url, ENT_QUOTES, 'UTF-8'); }
function is_admin() { return $GLOBALS['simplypoly_test']['is_admin']; }
function is_singular($post_type = null) { return $GLOBALS['simplypoly_test']['is_singular']; }
function is_preview() { return $GLOBALS['simplypoly_test']['is_preview']; }
function is_user_logged_in() { return $GLOBALS['simplypoly_test']['current_user_logged_in']; }
function is_ssl() { return $GLOBALS['simplypoly_test']['is_ssl']; }
function current_user_can($capability) { return $GLOBALS['simplypoly_test']['current_user_caps'][$capability] ?? false; }
function get_option($key, $default = false) { return $GLOBALS['simplypoly_test']['options'][$key] ?? $default; }
function update_option($key, $value) { $GLOBALS['simplypoly_test']['options'][$key] = $value; return true; }
function get_post_meta($post_id, $key, $single = false) { return $GLOBALS['simplypoly_test']['post_meta'][$post_id][$key] ?? ''; }
function get_pages($args = []) { return $GLOBALS['simplypoly_test']['pages']; }
function get_the_title($post = 0) { return is_object($post) ? ($post->post_title ?? '') : ''; }
function update_post_meta($post_id, $key, $value) {
    $GLOBALS['simplypoly_test']['post_meta'][$post_id][$key] = $value;
    $GLOBALS['simplypoly_test']['updated_meta'][] = [$post_id, $key, $value];
    return true;
}
function wp_verify_nonce($nonce, $action) { return $nonce === 'valid-' . $action; }
function sanitize_text_field($value) { return trim(strip_tags((string) $value)); }
function sanitize_textarea_field($value) { return trim(strip_tags((string) $value)); }
function sanitize_key($value) { return preg_replace('/[^a-z0-9_\\-]/', '', strtolower((string) $value)); }
function sanitize_title($value) { return trim(preg_replace('/[^a-z0-9_-]+/', '-', strtolower((string) $value)), '-'); }
function absint($value) { return abs((int) $value); }
function wp_send_json_error($payload = null, $status_code = 200) { throw new SimplyPolyWpException(false, $payload, $status_code); }
function wp_send_json_success($payload = null, $status_code = 200) { throw new SimplyPolyWpException(true, $payload, $status_code); }
function add_action($hook, $callback, $priority = 10, $accepted_args = 1) { $GLOBALS['simplypoly_test']['hooks'][$hook][] = [$callback, $priority, $accepted_args]; }
function add_filter($hook, $callback, $priority = 10, $accepted_args = 1) { $GLOBALS['simplypoly_test']['filters'][$hook][] = [$callback, $priority, $accepted_args]; }
function add_shortcode($tag, $callback) { $GLOBALS['simplypoly_test']['shortcodes'][$tag] = $callback; }
function register_setting($group, $name) { $GLOBALS['simplypoly_test']['settings'][] = [$group, $name]; }
function wp_nonce_field($action, $name = '_wpnonce', $referer = true, $display = true) {
    $html = '<input type="hidden" name="' . esc_attr($name) . '" value="test-nonce">';
    if ($display) echo $html;
    return $html;
}
function add_menu_page(...$args) { $GLOBALS['simplypoly_test']['menu'] = $args; }
function get_admin_page_title() { return 'Simply Poly Settings'; }
function settings_fields($group) { echo '<input name="settings-group" value="' . esc_attr($group) . '">'; }
function do_settings_sections($page) {}
function selected($selected, $current = true, $echo = true) {
    $result = (string) $selected === (string) $current ? ' selected="selected"' : '';
    if ($echo) echo $result;
    return $result;
}
function checked($checked, $current = true, $echo = true) {
    $result = (string) $checked === (string) $current ? ' checked="checked"' : '';
    if ($echo) echo $result;
    return $result;
}
function submit_button(...$args) { echo '<button type="submit">Save</button>'; }
function wp_enqueue_style(...$args) { $GLOBALS['simplypoly_test']['enqueued'][] = ['style', $args]; }
function wp_enqueue_script(...$args) { $GLOBALS['simplypoly_test']['enqueued'][] = ['script', $args]; }
function wp_die($message = '', $title = '', $args = []) { throw new RuntimeException((string) $message); }
function admin_url($path = '') { return 'https://example.test/wp-admin/' . ltrim($path, '/'); }
function get_the_ID() { return $GLOBALS['simplypoly_test']['post_id']; }
function home_url($path = '') { return 'https://example.test' . $path; }
function add_query_arg($args = null, $url = null) { return '/sample/?existing=1'; }
function wp_parse_url($url) { return parse_url($url); }
function shortcode_atts($pairs, $atts, $shortcode = '') { return array_merge($pairs, is_array($atts) ? $atts : []); }

require_once SIMPLY_POLY_PATH . 'helper.php';
require_once SIMPLY_POLY_PATH . 'includes/controllers/abstract-controller.php';
require_once SIMPLY_POLY_PATH . 'includes/interfaces/updatable-deletable-interface.php';
require_once SIMPLY_POLY_PATH . 'includes/views/abstract-view.php';
require_once SIMPLY_POLY_PATH . 'includes/controllers/client/translation-controller.php';
require_once SIMPLY_POLY_PATH . 'includes/controllers/client/client-controller.php';
require_once SIMPLY_POLY_PATH . 'includes/views/client/switch-languages-view.php';
require_once SIMPLY_POLY_PATH . 'includes/views/admin/admin-page-view.php';
require_once SIMPLY_POLY_PATH . 'includes/controllers/admin/data-transfer-controller.php';
require_once SIMPLY_POLY_PATH . 'includes/controllers/admin/admin-page-controller.php';
require_once SIMPLY_POLY_PATH . 'includes/views/editor/editor-page-view.php';
require_once SIMPLY_POLY_PATH . 'includes/controllers/editor/editor-page-controller.php';

\SimplyPoly\Helper::init();
