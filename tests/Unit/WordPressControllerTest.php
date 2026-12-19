<?php

declare(strict_types=1);

namespace SimplyPoly\Tests\Unit;

use SimplyPoly\Controllers\AdminPageController;
use SimplyPoly\Controllers\EditorPageController;
use SimplyPoly\Helper;
use SimplyPoly\Tests\Support\SimplyPolyTestCase;

final class WordPressControllerTest extends SimplyPolyTestCase
{
    public function testAdminControllerRegistersHooksSettingsAndMenu(): void
    {
        $controller = new AdminPageController();

        self::assertCount(1, $GLOBALS['simplypoly_test']['hooks']['admin_menu']);
        self::assertCount(1, $GLOBALS['simplypoly_test']['hooks']['admin_init']);
        self::assertTrue($controller->get());
        self::assertSame('simply-poly-main', $GLOBALS['simplypoly_test']['menu'][3]);

        self::assertTrue($controller->post());
        self::assertSame([
            [Helper::LANGUAGES_GROUP, Helper::LANGUAGES],
            [Helper::LANGUAGES_GROUP, Helper::DEFAULT_LANGUAGE],
            [Helper::LANGUAGES_GROUP, Helper::ORIGINAL_IS_DEFAULT],
            [Helper::LANGUAGES_GROUP, Helper::SHOW_FLAGS],
            [Helper::LANGUAGES_GROUP, Helper::SHOW_CODES],
            [Helper::LANGUAGES_GROUP, Helper::SHOW_NAMES],
        ], $GLOBALS['simplypoly_test']['settings']);
    }

    public function testAdminAssetsLoadOnlyOnSimplyPolySettingsScreen(): void
    {
        $controller = new AdminPageController();

        $controller->enqueueAssets('dashboard');
        self::assertSame([], $GLOBALS['simplypoly_test']['enqueued']);

        $controller->enqueueAssets('toplevel_page_simply-poly-main');
        self::assertCount(3, array_filter($GLOBALS['simplypoly_test']['enqueued'], static fn ($asset) => $asset[0] === 'style'));
        self::assertCount(2, array_filter($GLOBALS['simplypoly_test']['enqueued'], static fn ($asset) => $asset[0] === 'script'));

        $adminStyle = array_values(array_filter($GLOBALS['simplypoly_test']['enqueued'], static fn ($asset) => $asset[0] === 'style' && $asset[1][0] === 'simply-poly-admin'))[0];
        $adminScript = array_values(array_filter($GLOBALS['simplypoly_test']['enqueued'], static fn ($asset) => $asset[0] === 'script' && $asset[1][0] === 'simply-poly-admin'))[0];
        self::assertSame(SIMPLY_POLY_VERSION, $adminStyle[1][3]);
        self::assertSame(SIMPLY_POLY_VERSION, $adminScript[1][3]);
    }

    public function testEditorControllerRegistersAjaxAndAdminHooks(): void
    {
        new EditorPageController();

        self::assertArrayHasKey('wp_ajax_simplypoly_get_translations', $GLOBALS['simplypoly_test']['hooks']);
        self::assertArrayHasKey('wp_ajax_simplypoly_post_translation', $GLOBALS['simplypoly_test']['hooks']);
        self::assertArrayHasKey('admin_action_simplypoly', $GLOBALS['simplypoly_test']['hooks']);
        self::assertArrayHasKey('admin_bar_menu', $GLOBALS['simplypoly_test']['hooks']);
        self::assertArrayHasKey('page_row_actions', $GLOBALS['simplypoly_test']['filters']);
    }

    public function testAddButtonForPageAddsOnlyForNonTrashedPages(): void
    {
        $controller = new EditorPageController();
        $page = (object) ['post_type' => 'page', 'post_status' => 'publish', 'ID' => 10];
        $actions = $controller->addButtonForPage([], $page);

        self::assertArrayHasKey('simplypoly_translate', $actions);
        self::assertStringContainsString('post=10', $actions['simplypoly_translate']);

        $trashed = (object) ['post_type' => 'page', 'post_status' => 'trash', 'ID' => 11];
        self::assertSame([], $controller->addButtonForPage([], $trashed));
    }

    public function testAddButtonForPageIgnoresNonPagePosts(): void
    {
        $controller = new EditorPageController();
        $post = (object) ['post_type' => 'post', 'post_status' => 'publish', 'ID' => 10];

        self::assertSame([], $controller->addButtonForPage([], $post));
    }

    public function testEditorGetReturnsAjaxSuccessWithTranslations(): void
    {
        $translations = ['p:nth-of-type(1)' => ['uk' => 'Вітаю']];
        $GLOBALS['simplypoly_test']['post_meta'][9]['_simplypoly_translations'] = $translations;
        $_POST = ['nonce' => 'valid-simplypoly_get_translation', 'post_id' => '9'];

        try {
            (new EditorPageController())->get();
            self::fail('Expected WordPress JSON success response.');
        } catch (\SimplyPolyWpException $exception) {
            self::assertTrue($exception->success);
            self::assertSame(['data' => $translations], $exception->payload);
        }
    }

    public function testEditorPostDelegatesToTranslationPersistence(): void
    {
        $translations = ['p:nth-of-type(1)' => ['uk' => 'Вітаю']];
        $_POST = [
            'nonce' => 'valid-simplypoly_post_translation',
            'post_id' => '9',
            'translations' => addslashes(json_encode($translations)),
        ];

        try {
            (new EditorPageController())->post();
            self::fail('Expected WordPress JSON success response.');
        } catch (\SimplyPolyWpException $exception) {
            self::assertTrue($exception->success);
            self::assertSame($translations, $exception->payload['data']);
        }

        self::assertSame($translations, $GLOBALS['simplypoly_test']['post_meta'][9]['_simplypoly_translations']);
    }

    public function testEditorUpdateAndDeleteDelegateToTranslationController(): void
    {
        $controller = new EditorPageController();

        self::assertTrue($controller->update());
        self::assertTrue($controller->delete());
    }

    public function testAdminBarTranslateButtonRequiresLoggedInPageEditorOnPage(): void
    {
        $controller = new EditorPageController();
        $adminBar = new \SimplyPolyTestAdminBar();

        $GLOBALS['simplypoly_test']['post_id'] = 42;
        $controller->addButtonForAdminBar($adminBar);

        self::assertCount(1, $adminBar->nodes);
        self::assertSame('simplypoly_translate', $adminBar->nodes[0]['id']);
        self::assertStringContainsString('post=42', $adminBar->nodes[0]['href']);

        $GLOBALS['simplypoly_test']['current_user_logged_in'] = false;
        $controller->addButtonForAdminBar($adminBar);
        self::assertCount(1, $adminBar->nodes);
    }

    public function testAdminBarTranslateButtonRequiresEditCapabilityAndPageContext(): void
    {
        $controller = new EditorPageController();
        $adminBar = new \SimplyPolyTestAdminBar();
        $GLOBALS['simplypoly_test']['current_user_caps']['edit_pages'] = false;
        $controller->addButtonForAdminBar($adminBar);
        self::assertSame([], $adminBar->nodes);

        $GLOBALS['simplypoly_test']['current_user_caps']['edit_pages'] = true;
        $GLOBALS['simplypoly_test']['is_singular'] = false;
        $controller->addButtonForAdminBar($adminBar);
        self::assertSame([], $adminBar->nodes);
    }
}
