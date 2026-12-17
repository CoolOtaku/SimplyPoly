<?php

declare(strict_types=1);

namespace SimplyPoly\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use SimplyPoly\Helper;
use SimplyPoly\Tests\Support\SimplyPolyTestCase;

final class HelperTest extends SimplyPolyTestCase
{
    public function testInitLoadsLanguageCatalog(): void
    {
        self::assertIsArray(Helper::$ALL_LANGUAGES);
        self::assertNotEmpty(Helper::$ALL_LANGUAGES);
    }

    #[DataProvider('cssPathProvider')]
    public function testCssToXpathConvertsValidPaths(string $css, string $expected): void
    {
        self::assertSame($expected, Helper::cssToXpath($css));
    }

    public static function cssPathProvider(): iterable
    {
        yield 'single element' => ['p:nth-of-type(2)', '/p[2]'];
        yield 'nested elements with whitespace' => [' body:nth-of-type(1) > div:nth-of-type(3) > p:nth-of-type(2) ', '/body[1]/div[3]/p[2]'];
        yield 'case insensitive tag' => ['H2:nth-of-type(1)', '/H2[1]'];
    }

    #[DataProvider('invalidCssPathProvider')]
    public function testCssToXpathRejectsUnsupportedSelectors(string $css): void
    {
        self::assertNull(Helper::cssToXpath($css));
    }

    public static function invalidCssPathProvider(): iterable
    {
        yield 'class selector' => ['.content'];
        yield 'id selector' => ['#title'];
        yield 'missing nth of type' => ['p'];
        yield 'malformed index' => ['p:nth-of-type(x)'];
        yield 'descendant combinator' => ['div p:nth-of-type(1)'];
    }

    public function testGetCurrentLangPrefersValidQueryParameter(): void
    {
        $GLOBALS['simplypoly_test']['options'][Helper::LANGUAGES] = ['en', 'uk'];
        $GLOBALS['simplypoly_test']['options'][Helper::DEFAULT_LANGUAGE] = 'en';
        $_GET['lang'] = 'uk';
        $_COOKIE['simplypoly_lang'] = 'en';

        self::assertSame('uk', Helper::getCurrentLang());
    }

    public function testGetCurrentLangFallsBackFromInvalidQueryToValidCookie(): void
    {
        $GLOBALS['simplypoly_test']['options'][Helper::LANGUAGES] = ['en', 'uk'];
        $GLOBALS['simplypoly_test']['options'][Helper::DEFAULT_LANGUAGE] = 'en';
        $_GET['lang'] = 'fr';
        $_COOKIE['simplypoly_lang'] = 'uk';

        self::assertSame('uk', Helper::getCurrentLang());
    }

    public function testGetCurrentLangFallsBackToDefaultAndNormalizesScalarLanguageOption(): void
    {
        $GLOBALS['simplypoly_test']['options'][Helper::LANGUAGES] = 'uk';
        $GLOBALS['simplypoly_test']['options'][Helper::DEFAULT_LANGUAGE] = 'uk';

        self::assertSame('uk', Helper::getCurrentLang());
    }

    #[DataProvider('nonFrontendRequestProvider')]
    public function testIsFrontendRequestRejectsNonFrontendContexts(\Closure $setup): void
    {
        $setup();
        self::assertFalse(Helper::isFrontendRequest());
    }

    public static function nonFrontendRequestProvider(): iterable
    {
        yield 'admin' => [static function (): void { $GLOBALS['simplypoly_test']['is_admin'] = true; }];
        yield 'elementor preview' => [static function (): void { $_GET['elementor-preview'] = '1'; }];
        yield 'elementor action' => [static function (): void { $_GET['action'] = 'elementor'; }];
        yield 'iframe fetch' => [static function (): void { $_SERVER['HTTP_SEC_FETCH_DEST'] = 'iframe'; }];
    }

    public function testIsFrontendRequestAcceptsRegularFrontendContext(): void
    {
        self::assertTrue(Helper::isFrontendRequest());
    }
}
