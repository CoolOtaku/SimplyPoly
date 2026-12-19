<?php

namespace SimplyPoly\Views;

use SimplyPoly\Helper;

if (!defined('ABSPATH')) exit;

class AdminPageView extends AbstractView
{
    public function render($attrs): bool
    {
        if (!is_admin()) wp_die('security_check_failed', 'security_check_failed', array('response' => 403));
?>

<div class="wrap simply-poly-settings">
    <h1><?php echo get_admin_page_title() ?></h1>

    <?php
        $transfer_notice = null;
        if (function_exists('get_transient')) {
            $notice_key = 'simplypoly_transfer_notice_' . get_current_user_id();
            $transfer_notice = get_transient($notice_key);
            if ($transfer_notice) delete_transient($notice_key);
        }
    ?>

    <?php if (is_array($transfer_notice) && !empty($transfer_notice['message'])): ?>
    <div class="notice <?php echo ($transfer_notice['type'] ?? '') === 'success' ? 'notice-success' : 'notice-error'; ?> is-dismissible spp-transfer-notice">
        <p><?php echo esc_html($transfer_notice['message']); ?></p>
    </div>
    <?php endif; ?>

    <form method="POST" action="options.php">

        <?php
            settings_fields(Helper::LANGUAGES_GROUP);
            do_settings_sections(Helper::LANGUAGES_GROUP);

            $languages = get_option(Helper::LANGUAGES, []);
            if (!is_array($languages)) $languages = [$languages];
            $default_language = get_option(Helper::DEFAULT_LANGUAGE, '');
            $original_is_default = get_option(Helper::ORIGINAL_IS_DEFAULT, 1);
        ?>

        <table class="form-table">
            <tr valign="top">
                <th scope="row">
                    <?php echo '🌐 ' . esc_html__('Languages for translation', 'simply-poly'); ?>
                </th>

                <!-- Multi select languages -->
                <td>
                    <select id="language-select" name="<?php echo esc_attr(Helper::LANGUAGES); ?>[]" multiple size="5">
                        <?php foreach (Helper::$ALL_LANGUAGES as $key => $label): ?>
                        <option value="<?php echo esc_attr($key); ?>"
                            data-flag="https://flagcdn.com/<?php echo esc_attr($key); ?>.svg"
                            <?php selected(in_array($key, $languages)); ?>>
                            <?php echo esc_html($label); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>

                    <p class="description">
                        <?php echo esc_html__('Select one or more languages for translation (Ctrl/Command + click)', 'simply-poly'); ?>
                    </p>
                </td>

                <!-- Default language -->
                <td>
                    <select id="default-language" name="<?php echo esc_attr(Helper::DEFAULT_LANGUAGE); ?>">
                        <option value="">
                            <?php echo esc_html__('Default language', 'simply-poly'); ?>
                        </option>

                        <?php foreach ($languages as $key): ?>
                        <option value="<?php echo esc_attr($key); ?>"
                            data-flag="https://flagcdn.com/<?php echo esc_attr($key); ?>.svg"
                            <?php selected($default_language ?? '', $key); ?>>
                            <?php echo esc_html(Helper::$ALL_LANGUAGES[$key] ?? $key); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>

                    <p class="description">
                        <?php echo esc_html__('Main site language', 'simply-poly'); ?>
                    </p>

                    <label style="display:block; margin-top:10px;">
                        <input type="checkbox" name="<?php echo esc_attr(Helper::ORIGINAL_IS_DEFAULT); ?>" value="1"
                            <?php checked($original_is_default, 1); ?>>

                        <?php echo esc_html__('Original content is default language (no translation applied)', 'simply-poly'); ?>
                    </label>
                </td>
            </tr>

            <tr valign="top">
                <th scope="row">
                    <?php echo '⚙️ ' . esc_html__('Switcher display settings', 'simply-poly'); ?>
                </th>

                <!-- Switcher settings -->
                <td>
                    <?php
                        $show_flags = get_option(Helper::SHOW_FLAGS, 1);
                        $show_codes = get_option(Helper::SHOW_CODES, 1);
                        $show_names = get_option(Helper::SHOW_NAMES, 1);
                    ?>

                    <label>
                        <input type="checkbox" name="<?php echo esc_attr(Helper::SHOW_FLAGS); ?>" value="1"
                            <?php checked($show_flags, 1); ?>>
                        <?php echo esc_html__('Show flags', 'simply-poly'); ?>
                    </label>
                    <br>

                    <label>
                        <input type="checkbox" name="<?php echo esc_attr(Helper::SHOW_CODES); ?>" value="1"
                            <?php checked($show_codes, 1); ?>>
                        <?php echo esc_html__('Show language codes (UA, EN...)', 'simply-poly'); ?>
                    </label>
                    <br>

                    <label>
                        <input type="checkbox" name="<?php echo esc_attr(Helper::SHOW_NAMES); ?>" value="1"
                            <?php checked($show_names, 1); ?>>
                        <?php echo esc_html__('Show language names', 'simply-poly'); ?>
                    </label>

                    <p class="description">
                        <?php echo esc_html__('Control how language switcher is displayed', 'simply-poly'); ?>
                    </p>
                </td>

                <!-- Switcher sortcode -->
                <td>
                    <label>
                        <?php echo esc_html__('Dropdown switcher', 'simply-poly'); ?>
                    </label>
                    <br>
                    <input type="text" value='[simply_poly_switcher type="dropdown"]' readonly
                        onclick="this.select(); document.execCommand('copy');" />
                    <button type="button" class="button" onclick="copySortcode(this);">
                        <?php echo esc_html__('Copy', 'simply-poly'); ?>
                    </button>
                    <br>
                    <label>
                        <?php echo esc_html__('Inline switcher', 'simply-poly'); ?>
                    </label>
                    <br>
                    <input type="text" value='[simply_poly_switcher type="inline"]' readonly
                        onclick="this.select(); document.execCommand('copy');" />
                    <button type="button" class="button" onclick="copySortcode(this);">
                        <?php echo esc_html__('Copy', 'simply-poly'); ?>
                    </button>

                    <p class="description">
                        <?php echo esc_html__('Use dropdown or inline shortcode anywhere on the site to display the language switcher.', 'simply-poly'); ?>
                    </p>
                </td>
            </tr>
        </table>
        <?php submit_button(); ?>
    </form>

    <section class="spp-transfer-section" aria-labelledby="spp-transfer-title">
        <div class="spp-transfer-heading">
            <div>
                <h2 id="spp-transfer-title"><?php echo esc_html__('Translation data transfer', 'simply-poly'); ?></h2>
                <p><?php echo esc_html__('Export or import page translations and optionally the plugin language settings.', 'simply-poly'); ?></p>
            </div>
        </div>

        <div class="spp-transfer-grid">
            <article class="spp-transfer-card">
                <h3><?php echo esc_html__('Export data', 'simply-poly'); ?></h3>
                <p class="description"><?php echo esc_html__('Choose whether to export all pages or only selected pages, and whether to download one JSON file or a ZIP with a separate JSON file for each page.', 'simply-poly'); ?></p>

                <form method="POST" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="spp-transfer-form">
                    <input type="hidden" name="action" value="simplypoly_export">
                    <?php wp_nonce_field('simplypoly_export'); ?>

                    <label for="spp-export-scope"><?php echo esc_html__('Pages to export', 'simply-poly'); ?></label>
                    <select id="spp-export-scope" name="export_scope">
                        <option value="all"><?php echo esc_html__('All pages', 'simply-poly'); ?></option>
                        <option value="selected"><?php echo esc_html__('Selected pages', 'simply-poly'); ?></option>
                    </select>

                    <div class="spp-selected-pages-controls" hidden>
                        <label for="spp-export-pages"><?php echo esc_html__('Selected pages', 'simply-poly'); ?></label>
                        <select id="spp-export-pages" name="page_ids[]" multiple size="7">
                            <?php foreach (get_pages(['post_status' => ['publish', 'private', 'draft', 'pending', 'future'], 'sort_column' => 'post_title', 'sort_order' => 'ASC']) as $page): ?>
                            <option value="<?php echo esc_attr($page->ID); ?>">
                                <?php echo esc_html(get_the_title($page) . ' — #' . $page->ID); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description"><?php echo esc_html__('The importer checks the ID against the page name or slug, then tries the slug and a unique title. Conflicting identifiers are skipped.', 'simply-poly'); ?></p>
                    </div>

                    <label for="spp-export-format"><?php echo esc_html__('File format', 'simply-poly'); ?></label>
                    <select id="spp-export-format" name="export_format">
                        <option value="json"><?php echo esc_html__('One JSON file', 'simply-poly'); ?></option>
                        <option value="zip"><?php echo esc_html__('ZIP with separate JSON files', 'simply-poly'); ?></option>
                    </select>

                    <button type="submit" class="button button-primary"><?php echo esc_html__('Export', 'simply-poly'); ?></button>
                </form>
            </article>

            <article class="spp-transfer-card">
                <h3><?php echo esc_html__('Import data', 'simply-poly'); ?></h3>
                <p class="description"><?php echo esc_html__('Upload a Simply Poly JSON export or a ZIP created by the export tool.', 'simply-poly'); ?></p>

                <form method="POST" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" enctype="multipart/form-data" class="spp-transfer-form">
                    <input type="hidden" name="action" value="simplypoly_import">
                    <?php wp_nonce_field('simplypoly_import'); ?>

                    <label for="spp-import-file"><?php echo esc_html__('JSON or ZIP file', 'simply-poly'); ?></label>
                    <input id="spp-import-file" type="file" name="simplypoly_import_file" accept=".json,.zip,application/json,application/zip" required>

                    <label for="spp-import-mode"><?php echo esc_html__('How to apply page translations', 'simply-poly'); ?></label>
                    <select id="spp-import-mode" name="import_mode">
                        <option value="replace"><?php echo esc_html__('Replace translations on matched pages', 'simply-poly'); ?></option>
                        <option value="merge"><?php echo esc_html__('Merge with existing translations', 'simply-poly'); ?></option>
                    </select>

                    <label class="spp-import-settings-option">
                        <input type="checkbox" name="import_settings" value="1" checked>
                        <?php echo esc_html__('Also import plugin language and switcher settings', 'simply-poly'); ?>
                    </label>

                    <button type="submit" class="button button-primary"><?php echo esc_html__('Import', 'simply-poly'); ?></button>
                </form>
            </article>
        </div>
    </section>
</div>

<?php
        return true;
    }
}

?>
