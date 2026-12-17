<?php

declare(strict_types=1);

namespace SimplyPoly\Tests\Unit;

use SimplyPoly\Controllers\ClientController;
use SimplyPoly\Helper;
use SimplyPoly\Tests\Support\SimplyPolyTestCase;

final class ClientControllerTest extends SimplyPolyTestCase
{
    public function testHandleLanguageStoresOnlyConfiguredLanguage(): void
    {
        $GLOBALS['simplypoly_test']['options'][Helper::LANGUAGES] = ['en', 'uk'];
        $_GET['lang'] = 'uk';

        (new ClientController())->handleLanguage();

        self::assertSame('uk', $_COOKIE['simplypoly_lang']);
    }

    public function testHandleLanguageIgnoresUnknownLanguage(): void
    {
        $GLOBALS['simplypoly_test']['options'][Helper::LANGUAGES] = ['en', 'uk'];
        $_GET['lang'] = 'fr';

        (new ClientController())->handleLanguage();

        self::assertArrayNotHasKey('simplypoly_lang', $_COOKIE);
    }

    public function testGetDoesNotStartBufferForUnsupportedContext(): void
    {
        $GLOBALS['simplypoly_test']['is_singular'] = false;
        $controller = new ClientController();
        $level = ob_get_level();

        $controller->get();

        self::assertSame($level, ob_get_level());
    }

    public function testGetStartsBufferForSingularFrontendPage(): void
    {
        $controller = new ClientController();
        $level = ob_get_level();

        $controller->get();

        self::assertSame($level + 1, ob_get_level());
        ob_end_clean();
    }

    public function testPostLeavesHtmlUntouchedWhenPostHasNoTranslations(): void
    {
        self::assertSame('<main>Original</main>', (new ClientController())->post('<main>Original</main>'));
    }

    public function testPostLeavesHtmlUntouchedForDefaultOriginalLanguage(): void
    {
        $GLOBALS['simplypoly_test']['post_meta'][1]['_simplypoly_translations'] = ['body:nth-of-type(1) > p:nth-of-type(1)' => ['uk' => 'Привіт']];
        $GLOBALS['simplypoly_test']['options'][Helper::LANGUAGES] = ['en', 'uk'];
        $GLOBALS['simplypoly_test']['options'][Helper::DEFAULT_LANGUAGE] = 'en';
        $GLOBALS['simplypoly_test']['options'][Helper::ORIGINAL_IS_DEFAULT] = 1;
        $_GET['lang'] = 'en';
        $html = '<html><body><p>Hello</p></body></html>';

        self::assertSame($html, (new ClientController())->post($html));
    }

    public function testPostReplacesMatchingTextForSelectedLanguage(): void
    {
        $GLOBALS['simplypoly_test']['post_meta'][1]['_simplypoly_translations'] = [
            'body:nth-of-type(1) > p:nth-of-type(1)' => ['uk' => 'Привіт'],
        ];
        $GLOBALS['simplypoly_test']['options'][Helper::LANGUAGES] = ['en', 'uk'];
        $GLOBALS['simplypoly_test']['options'][Helper::DEFAULT_LANGUAGE] = 'en';
        $_GET['lang'] = 'uk';
        $html = '<html><body><p>Hello</p></body></html>';

        $result = (new ClientController())->post($html);

        self::assertStringContainsString('&#1055;&#1088;&#1080;&#1074;&#1110;&#1090;', $result);
        self::assertStringNotContainsString('Hello', $result);
    }

    public function testPostIgnoresInvalidPathsAndMissingTranslations(): void
    {
        $GLOBALS['simplypoly_test']['post_meta'][1]['_simplypoly_translations'] = [
            '.invalid' => ['uk' => 'X'],
            'body:nth-of-type(1) > p:nth-of-type(2)' => ['uk' => 'Y'],
        ];
        $GLOBALS['simplypoly_test']['options'][Helper::LANGUAGES] = ['uk'];
        $_GET['lang'] = 'uk';
        $html = '<html><body><p>Hello</p></body></html>';

        self::assertStringContainsString('Hello', (new ClientController())->post($html));
    }
}
