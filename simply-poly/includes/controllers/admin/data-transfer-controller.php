<?php

namespace SimplyPoly\Controllers;

use SimplyPoly\Helper;

if (!defined('ABSPATH')) exit;

class DataTransferController
{
    private const FORMAT = 'simply-poly';
    private const FORMAT_VERSION = 1;
    private const MAX_IMPORT_SIZE = 20971520;
    private const MAX_ARCHIVE_FILES = 1001;
    private const MAX_JSON_FILE_SIZE = 2097152;

    public function __construct()
    {
        add_action('admin_post_simplypoly_export', [$this, 'export']);
        add_action('admin_post_simplypoly_import', [$this, 'import']);
    }

    public function export(): void
    {
        if (!current_user_can('manage_options')) wp_die(__('You are not allowed to export Simply Poly data.', 'simply-poly'), '', ['response' => 403]);
        check_admin_referer('simplypoly_export');

        try {
            $pages = $this->getExportPages();
            if (empty($pages)) {
                $this->redirectWithNotice('error', __('Choose at least one page to export.', 'simply-poly'));
            }

            $format = sanitize_key($_POST['export_format'] ?? 'json');
            if ($format === 'zip') {
                $this->sendZip($pages);
            }

            $document = $this->createDocument($pages, $this->getPluginSettings());
            $filename = 'simply-poly-export-' . gmdate('Y-m-d-His') . '.json';
            $this->sendDownload($this->encodeJson($document), $filename, 'application/json; charset=utf-8');
        } catch (\Throwable $error) {
            $this->redirectWithNotice('error', __('The export could not be created. Check that the selected pages and server ZIP support are available.', 'simply-poly'));
        }
    }

    public function import(): void
    {
        if (!current_user_can('manage_options')) wp_die(__('You are not allowed to import Simply Poly data.', 'simply-poly'), '', ['response' => 403]);
        check_admin_referer('simplypoly_import');

        try {
            $upload = $_FILES['simplypoly_import_file'] ?? null;
            if (!is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($upload['tmp_name'])) {
                throw new \RuntimeException('No valid file was uploaded.');
            }
            if (!is_uploaded_file($upload['tmp_name'])) throw new \RuntimeException('The upload is invalid.');
            if (($upload['size'] ?? 0) > self::MAX_IMPORT_SIZE) throw new \RuntimeException('The import file is too large.');

            $extension = strtolower(pathinfo($upload['name'] ?? '', PATHINFO_EXTENSION));
            $documents = $extension === 'zip'
                ? $this->readZipDocuments($upload['tmp_name'])
                : ($extension === 'json' ? [$this->readJsonFile($upload['tmp_name'])] : []);

            if (empty($documents)) throw new \RuntimeException('Upload a Simply Poly JSON or ZIP export.');

            $settings = null;
            $importPages = [];
            foreach ($documents as $document) {
                $this->validateEnvelope($document);
                if (isset($document['settings'])) $settings = $this->validateSettings($document['settings']);
                foreach ($document['pages'] as $page) $importPages[] = $this->validatePage($page);
            }

            if (count($importPages) > 1000) throw new \RuntimeException('The import contains too many pages.');
            if (empty($importPages) && empty($settings)) throw new \RuntimeException('The file contains no settings or pages.');

            $settingsApplied = !empty($_POST['import_settings']) && !empty($settings);
            if ($settingsApplied) $this->applyPluginSettings($settings);

            $mode = sanitize_key($_POST['import_mode'] ?? 'replace');
            $merge = $mode === 'merge';
            $result = $this->importPages($importPages, $merge);

            $message = sprintf(
                __('Import complete. Updated: %1$d. Unmatched: %2$d. Ambiguous: %3$d. No edit access: %4$d.', 'simply-poly'),
                $result['updated'],
                $result['unmatched'],
                $result['ambiguous'],
                $result['forbidden']
            );
            if ($settingsApplied) $message .= ' ' . __('Plugin settings were imported.', 'simply-poly');

            $this->redirectWithNotice('success', $message);
        } catch (\Throwable $error) {
            $this->redirectWithNotice('error', __('Import failed. Check the file format, page data, file size, and ZIP support.', 'simply-poly'));
        }
    }

    private function getExportPages(): array
    {
        $scope = sanitize_key($_POST['export_scope'] ?? 'all');
        $selectedIds = array_values(array_filter(array_map('absint', (array) ($_POST['page_ids'] ?? []))));
        if ($scope === 'selected' && empty($selectedIds)) return [];

        $pages = get_pages([
            'post_status' => ['publish', 'private', 'draft', 'pending', 'future'],
            'sort_column' => 'post_title',
            'sort_order' => 'ASC',
        ]);

        $export = [];
        foreach ($pages as $page) {
            if ($scope === 'selected' && !in_array((int) $page->ID, $selectedIds, true)) continue;
            if (!current_user_can('edit_post', $page->ID)) continue;

            $export[] = [
                'id' => (int) $page->ID,
                'title' => get_the_title($page),
                'slug' => (string) $page->post_name,
                'translations' => $this->normalizeTranslations(get_post_meta($page->ID, '_simplypoly_translations', true)),
            ];
        }

        return $export;
    }

    private function getPluginSettings(): array
    {
        return [
            'languages' => $this->normalizeLanguages(get_option(Helper::LANGUAGES, [])),
            'default_language' => (string) get_option(Helper::DEFAULT_LANGUAGE, ''),
            'original_is_default' => (bool) get_option(Helper::ORIGINAL_IS_DEFAULT, 1),
            'switcher' => [
                'show_flags' => (bool) get_option(Helper::SHOW_FLAGS, 1),
                'show_codes' => (bool) get_option(Helper::SHOW_CODES, 1),
                'show_names' => (bool) get_option(Helper::SHOW_NAMES, 1),
            ],
        ];
    }

    private function createDocument(array $pages, ?array $settings): array
    {
        return [
            'format' => self::FORMAT,
            'version' => self::FORMAT_VERSION,
            'exported_at' => gmdate(DATE_ATOM),
            'settings' => $settings,
            'pages' => $pages,
        ];
    }

    private function sendZip(array $pages): never
    {
        if (!class_exists(\ZipArchive::class)) throw new \RuntimeException('PHP ZIP extension is not installed.');

        $temporaryFile = wp_tempnam('simply-poly-export.zip');
        if (!$temporaryFile) throw new \RuntimeException('Unable to create a temporary archive.');

        try {
            $archive = new \ZipArchive();
            if ($archive->open($temporaryFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('Unable to open the temporary archive.');
            }

            if (!$archive->addFromString('settings.json', $this->encodeJson($this->createDocument([], $this->getPluginSettings())))) {
                throw new \RuntimeException('Unable to add settings to the archive.');
            }
            foreach ($pages as $page) {
                $slug = sanitize_file_name($page['slug'] ?: 'page');
                $filename = sprintf('pages/%d-%s.json', $page['id'], $slug);
                if (!$archive->addFromString($filename, $this->encodeJson($this->createDocument([$page], null)))) {
                    throw new \RuntimeException('Unable to add a page to the archive.');
                }
            }

            if (!$archive->close()) throw new \RuntimeException('Unable to finalize the archive.');
            $contents = file_get_contents($temporaryFile);
            if (!is_string($contents)) throw new \RuntimeException('Unable to read the archive.');
        } finally {
            if (is_file($temporaryFile)) unlink($temporaryFile);
        }

        $this->sendDownload($contents, 'simply-poly-export-' . gmdate('Y-m-d-His') . '.zip', 'application/zip');
    }

    private function sendDownload(string $contents, string $filename, string $contentType): never
    {
        if (function_exists('nocache_headers')) nocache_headers();
        header('Content-Type: ' . $contentType);
        header('Content-Disposition: attachment; filename="' . sanitize_file_name($filename) . '"');
        header('Content-Length: ' . strlen($contents));
        header('X-Content-Type-Options: nosniff');
        echo $contents;
        exit;
    }

    private function encodeJson(array $document): string
    {
        return json_encode($document, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
    }

    private function readZipDocuments(string $path): array
    {
        if (!class_exists(\ZipArchive::class)) throw new \RuntimeException('PHP ZIP extension is not installed.');

        $archive = new \ZipArchive();
        if ($archive->open($path) !== true) throw new \RuntimeException('Invalid ZIP archive.');
        try {
            if ($archive->numFiles > self::MAX_ARCHIVE_FILES) throw new \RuntimeException('The archive contains too many files.');

            $documents = [];
            $totalJsonSize = 0;
            for ($index = 0; $index < $archive->numFiles; $index++) {
                $stat = $archive->statIndex($index);
                if (!$stat || !preg_match('/\.json$/i', $stat['name'])) continue;
                if (($stat['size'] ?? 0) > self::MAX_JSON_FILE_SIZE) throw new \RuntimeException('An archive JSON file is too large.');
                $totalJsonSize += (int) ($stat['size'] ?? 0);
                if ($totalJsonSize > self::MAX_IMPORT_SIZE) throw new \RuntimeException('The archive expands beyond the import size limit.');

                $contents = $archive->getFromIndex($index);
                if (!is_string($contents)) throw new \RuntimeException('Unable to read an archive JSON file.');
                if (strlen($contents) > self::MAX_JSON_FILE_SIZE) throw new \RuntimeException('An archive JSON file is too large.');
                $documents[] = $this->decodeJson($contents);
            }

            return $documents;
        } finally {
            $archive->close();
        }
    }

    private function readJsonFile(string $path): array
    {
        $contents = file_get_contents($path);
        if (!is_string($contents)) throw new \RuntimeException('Unable to read the JSON file.');
        return $this->decodeJson($contents);
    }

    private function decodeJson(string $contents): array
    {
        if (strlen($contents) > self::MAX_JSON_FILE_SIZE) throw new \RuntimeException('The JSON file is too large.');
        $document = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($document)) throw new \RuntimeException('The JSON document must be an object.');
        return $document;
    }

    private function validateEnvelope(array $document): void
    {
        if (($document['format'] ?? null) !== self::FORMAT || (int) ($document['version'] ?? 0) !== self::FORMAT_VERSION) {
            throw new \RuntimeException('Unsupported Simply Poly export format.');
        }
        if (!isset($document['pages']) || !is_array($document['pages']) || !array_is_list($document['pages'])) {
            throw new \RuntimeException('The export must contain a pages array.');
        }
        if (isset($document['settings']) && $document['settings'] !== null && !is_array($document['settings'])) {
            throw new \RuntimeException('Invalid settings block.');
        }
    }

    private function validatePage($page): array
    {
        if (!is_array($page)) throw new \RuntimeException('Invalid page record.');

        $rawId = $page['id'] ?? 0;
        $rawTitle = $page['title'] ?? '';
        $rawSlug = $page['slug'] ?? '';
        if ((!is_int($rawId) && !(is_string($rawId) && preg_match('/^\d+$/', $rawId))) || !is_string($rawTitle) || !is_string($rawSlug)) {
            throw new \RuntimeException('Page identifiers have invalid types.');
        }

        $id = absint($rawId);
        $title = sanitize_text_field($rawTitle);
        $slug = sanitize_title($rawSlug);
        if (!$id && $slug === '' && $title === '') throw new \RuntimeException('A page needs an ID, slug, or title to match.');

        return [
            'id' => $id,
            'title' => $title,
            'slug' => $slug,
            'translations' => $this->normalizeTranslations($page['translations'] ?? null, true),
        ];
    }

    private function normalizeTranslations($translations, bool $strict = false): array
    {
        if ($translations === null || $translations === '') return [];
        if (!is_array($translations)) throw new \RuntimeException('Translations must be an object.');

        $normalized = [];
        foreach ($translations as $path => $languageValues) {
            if (!is_string($path) || Helper::cssToXpath($path) === null || !is_array($languageValues)) {
                if ($strict) throw new \RuntimeException('A translation path is invalid.');
                continue;
            }

            foreach ($languageValues as $language => $value) {
                if (!is_string($language) || !preg_match('/^[a-z]{2,3}$/i', $language) || !is_string($value)) {
                    if ($strict) throw new \RuntimeException('A translation entry is invalid.');
                    continue;
                }
                $normalized[$path][strtolower($language)] = sanitize_textarea_field($value);
            }
        }

        return $normalized;
    }

    private function normalizeLanguages($languages): array
    {
        if (!is_array($languages)) $languages = [$languages];
        return array_values(array_unique(array_filter(array_map(static function ($language) {
            return is_string($language) && preg_match('/^[a-z]{2,3}$/i', $language) ? strtolower($language) : null;
        }, $languages))));
    }

    private function applyPluginSettings(array $settings): void
    {
        $languages = $this->normalizeLanguages($settings['languages'] ?? []);
        $defaultLanguage = sanitize_key($settings['default_language'] ?? '');
        if ($defaultLanguage !== '' && !in_array($defaultLanguage, $languages, true)) {
            throw new \RuntimeException('The default language must be included in the language list.');
        }

        $switcher = is_array($settings['switcher'] ?? null) ? $settings['switcher'] : [];
        update_option(Helper::LANGUAGES, $languages);
        update_option(Helper::DEFAULT_LANGUAGE, $defaultLanguage);
        update_option(Helper::ORIGINAL_IS_DEFAULT, empty($settings['original_is_default']) ? 0 : 1);
        update_option(Helper::SHOW_FLAGS, empty($switcher['show_flags']) ? 0 : 1);
        update_option(Helper::SHOW_CODES, empty($switcher['show_codes']) ? 0 : 1);
        update_option(Helper::SHOW_NAMES, empty($switcher['show_names']) ? 0 : 1);
    }

    private function validateSettings($settings): array
    {
        if (!is_array($settings) || !isset($settings['languages']) || !is_array($settings['languages']) || !array_key_exists('default_language', $settings) || !is_string($settings['default_language'])) {
            throw new \RuntimeException('The settings block is incomplete.');
        }
        if (!array_key_exists('original_is_default', $settings) || !is_array($settings['switcher'] ?? null)) {
            throw new \RuntimeException('The settings block is incomplete.');
        }

        foreach (['original_is_default'] as $key) {
            if (!$this->isImportBoolean($settings[$key])) throw new \RuntimeException('A settings value is invalid.');
        }
        foreach (['show_flags', 'show_codes', 'show_names'] as $key) {
            if (!array_key_exists($key, $settings['switcher']) || !$this->isImportBoolean($settings['switcher'][$key])) {
                throw new \RuntimeException('A switcher setting is invalid.');
            }
        }

        $languages = $this->normalizeLanguages($settings['languages']);
        $defaultLanguage = sanitize_key($settings['default_language']);
        if ($defaultLanguage !== '' && !in_array($defaultLanguage, $languages, true)) {
            throw new \RuntimeException('The default language must be included in the language list.');
        }

        return [
            'languages' => $languages,
            'default_language' => $defaultLanguage,
            'original_is_default' => (bool) $settings['original_is_default'],
            'switcher' => [
                'show_flags' => (bool) $settings['switcher']['show_flags'],
                'show_codes' => (bool) $settings['switcher']['show_codes'],
                'show_names' => (bool) $settings['switcher']['show_names'],
            ],
        ];
    }

    private function isImportBoolean($value): bool
    {
        return is_bool($value) || $value === 0 || $value === 1;
    }

    private function importPages(array $importPages, bool $merge): array
    {
        $availablePages = get_pages([
            'post_status' => ['publish', 'private', 'draft', 'pending', 'future'],
            'sort_column' => 'post_title',
            'sort_order' => 'ASC',
        ]);
        $byId = $bySlug = $byTitle = [];
        foreach ($availablePages as $page) {
            $byId[(int) $page->ID] = $page;
            $bySlug[(string) $page->post_name][] = $page;
            $byTitle[$this->normalizeTitle(get_the_title($page))][] = $page;
        }

        $result = ['updated' => 0, 'unmatched' => 0, 'ambiguous' => 0, 'forbidden' => 0];
        $pendingUpdates = [];
        $duplicateTargets = [];
        foreach ($importPages as $importPage) {
            $matches = [];
            if ($importPage['id'] && isset($byId[$importPage['id']])) {
                $idPage = $byId[$importPage['id']];
                $sameSlug = $importPage['slug'] !== '' && $importPage['slug'] === (string) $idPage->post_name;
                $sameTitle = $importPage['title'] !== '' && $this->normalizeTitle($importPage['title']) === $this->normalizeTitle(get_the_title($idPage));
                if ($sameSlug || $sameTitle || ($importPage['slug'] === '' && $importPage['title'] === '')) {
                    $matches = [$idPage];
                }
            }

            if (empty($matches) && $importPage['slug'] !== '') {
                $matches = $bySlug[$importPage['slug']] ?? [];
            }
            if (empty($matches) && $importPage['title'] !== '') {
                $matches = $byTitle[$this->normalizeTitle($importPage['title'])] ?? [];
            }

            if (count($matches) > 1) {
                $result['ambiguous']++;
                continue;
            }
            if (empty($matches)) {
                $result['unmatched']++;
                continue;
            }

            $postId = (int) $matches[0]->ID;
            if (!current_user_can('edit_post', $postId)) {
                $result['forbidden']++;
                continue;
            }

            if (isset($duplicateTargets[$postId])) {
                $result['ambiguous']++;
                continue;
            }
            if (isset($pendingUpdates[$postId])) {
                unset($pendingUpdates[$postId]);
                $duplicateTargets[$postId] = true;
                $result['ambiguous'] += 2;
                continue;
            }

            $pendingUpdates[$postId] = $importPage['translations'];
        }

        foreach ($pendingUpdates as $postId => $incoming) {
            if ($merge) {
                $existing = $this->normalizeTranslations(get_post_meta($postId, '_simplypoly_translations', true));
                foreach ($incoming as $path => $languageValues) {
                    $existing[$path] = array_merge($existing[$path] ?? [], $languageValues);
                }
                $incoming = $existing;
            }

            update_post_meta($postId, '_simplypoly_translations', $incoming);
            $result['updated']++;
        }

        return $result;
    }

    private function normalizeTitle(string $title): string
    {
        $title = trim(preg_replace('/\s+/u', ' ', $title) ?? $title);
        return function_exists('mb_strtolower') ? mb_strtolower($title, 'UTF-8') : strtolower($title);
    }

    private function redirectWithNotice(string $type, string $message): never
    {
        $key = 'simplypoly_transfer_notice_' . get_current_user_id();
        set_transient($key, ['type' => $type, 'message' => $message], 120);
        wp_safe_redirect(admin_url('admin.php?page=simply-poly-main'));
        exit;
    }
}
