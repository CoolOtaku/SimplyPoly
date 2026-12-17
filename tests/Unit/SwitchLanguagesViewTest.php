<?php

declare(strict_types=1);

namespace SimplyPoly\Tests\Unit;

use SimplyPoly\Helper;
use SimplyPoly\Tests\Support\SimplyPolyTestCase;
use SimplyPoly\Views\SwitchLanguagesView;

final class SwitchLanguagesViewTest extends SimplyPolyTestCase
{
    public function testConstructorRegistersShortcodeAndFrontendAssets(): void
    {
        new SwitchLanguagesView();

        self::assertArrayHasKey('simply_poly_switcher', $GLOBALS['simplypoly_test']['shortcodes']);
        self::assertCount(1, $GLOBALS['simplypoly_test']['hooks']['wp_enqueue_scripts']);
    }

    public function testRenderReturnsEmptyWhenNoLanguagesConfigured(): void
    {
        self::assertSame('', (new SwitchLanguagesView())->render([]));
    }

    public function testRenderBuildsDropdownWithConfiguredLabelsAndQuery(): void
    {
        $GLOBALS['simplypoly_test']['options'][Helper::LANGUAGES] = ['en', 'uk'];
        $GLOBALS['simplypoly_test']['options'][Helper::DEFAULT_LANGUAGE] = 'en';
        Helper::$ALL_LANGUAGES = ['en' => 'English', 'uk' => 'Українська'];
        $_GET['page'] = 'home';

        $html = (new SwitchLanguagesView())->render(['type' => 'dropdown']);

        self::assertStringContainsString('simply-poly-switcher-dropdown', $html);
        self::assertStringContainsString('English', $html);
        self::assertStringContainsString('Українська', $html);
        self::assertStringContainsString('lang=en', $html);
        self::assertStringContainsString('lang=uk', $html);
    }

    public function testInlineSwitcherHonorsVisibilityOptions(): void
    {
        $GLOBALS['simplypoly_test']['options'][Helper::LANGUAGES] = ['en', 'uk'];
        $GLOBALS['simplypoly_test']['options'][Helper::SHOW_FLAGS] = 0;
        $GLOBALS['simplypoly_test']['options'][Helper::SHOW_CODES] = 1;
        $GLOBALS['simplypoly_test']['options'][Helper::SHOW_NAMES] = 0;
        Helper::$ALL_LANGUAGES = ['en' => 'English', 'uk' => 'Українська'];

        $html = (new SwitchLanguagesView())->render(['type' => 'inline']);

        self::assertStringContainsString('simply-poly-switcher', $html);
        self::assertStringContainsString('<span>EN</span>', $html);
        self::assertStringNotContainsString('<img', $html);
        self::assertStringNotContainsString('English', $html);
    }
}
