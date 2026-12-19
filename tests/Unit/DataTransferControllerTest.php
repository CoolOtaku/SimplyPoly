<?php

declare(strict_types=1);

namespace SimplyPoly\Tests\Unit;

use SimplyPoly\Controllers\DataTransferController;
use SimplyPoly\Helper;
use SimplyPoly\Tests\Support\SimplyPolyTestCase;

final class DataTransferControllerTest extends SimplyPolyTestCase
{
    public function testImportMatchesByIdWhenPageIdentityAlsoMatches(): void
    {
        $page = (object) ['ID' => 17, 'post_name' => 'about', 'post_title' => 'About Us'];
        $GLOBALS['simplypoly_test']['pages'] = [$page];

        $result = $this->invokePrivate('importPages', [[[
            'id' => 17,
            'title' => 'About Us',
            'slug' => 'about',
            'translations' => ['p:nth-of-type(1)' => ['uk' => 'Про нас']],
        ]], false]);

        self::assertSame(['updated' => 1, 'unmatched' => 0, 'ambiguous' => 0, 'forbidden' => 0], $result);
        self::assertSame(['p:nth-of-type(1)' => ['uk' => 'Про нас']], $GLOBALS['simplypoly_test']['post_meta'][17]['_simplypoly_translations']);
    }

    public function testImportFallsBackToSlugWhenIdDiffers(): void
    {
        $GLOBALS['simplypoly_test']['pages'] = [
            (object) ['ID' => 29, 'post_name' => 'contact', 'post_title' => 'Contact'],
        ];

        $result = $this->invokePrivate('importPages', [[[
            'id' => 99,
            'title' => 'Contact',
            'slug' => 'contact',
            'translations' => ['h1:nth-of-type(1)' => ['de' => 'Kontakt']],
        ]], false]);

        self::assertSame(1, $result['updated']);
        self::assertArrayHasKey(29, $GLOBALS['simplypoly_test']['post_meta']);
    }

    public function testImportSkipsConflictingIdInsteadOfOverwritingUnrelatedPage(): void
    {
        $GLOBALS['simplypoly_test']['pages'] = [
            (object) ['ID' => 22, 'post_name' => 'unrelated', 'post_title' => 'Unrelated Page'],
        ];

        $result = $this->invokePrivate('importPages', [[[
            'id' => 22,
            'title' => 'Source Page',
            'slug' => 'source-page',
            'translations' => ['p:nth-of-type(1)' => ['uk' => 'Переклад']],
        ]], false]);

        self::assertSame(1, $result['unmatched']);
        self::assertArrayNotHasKey(22, $GLOBALS['simplypoly_test']['post_meta']);
    }

    public function testMergePreservesExistingPathsAndAddsIncomingTranslations(): void
    {
        $GLOBALS['simplypoly_test']['pages'] = [
            (object) ['ID' => 5, 'post_name' => 'about', 'post_title' => 'About'],
        ];
        $GLOBALS['simplypoly_test']['post_meta'][5]['_simplypoly_translations'] = [
            'p:nth-of-type(1)' => ['en' => 'About'],
            'h2:nth-of-type(1)' => ['en' => 'Details'],
        ];

        $this->invokePrivate('importPages', [[[
            'id' => 5,
            'title' => 'About',
            'slug' => 'about',
            'translations' => ['p:nth-of-type(1)' => ['uk' => 'Про нас']],
        ]], true]);

        self::assertSame([
            'p:nth-of-type(1)' => ['en' => 'About', 'uk' => 'Про нас'],
            'h2:nth-of-type(1)' => ['en' => 'Details'],
        ], $GLOBALS['simplypoly_test']['post_meta'][5]['_simplypoly_translations']);
    }

    public function testReplaceReplacesExistingTranslations(): void
    {
        $GLOBALS['simplypoly_test']['pages'] = [
            (object) ['ID' => 5, 'post_name' => 'about', 'post_title' => 'About'],
        ];
        $GLOBALS['simplypoly_test']['post_meta'][5]['_simplypoly_translations'] = [
            'p:nth-of-type(1)' => ['en' => 'Old'],
        ];

        $this->invokePrivate('importPages', [[[
            'id' => 5,
            'title' => 'About',
            'slug' => 'about',
            'translations' => ['p:nth-of-type(1)' => ['uk' => 'Нове']],
        ]], false]);

        self::assertSame(['p:nth-of-type(1)' => ['uk' => 'Нове']], $GLOBALS['simplypoly_test']['post_meta'][5]['_simplypoly_translations']);
    }

    public function testDuplicateRecordsForTheSamePageAreSkippedAsAmbiguous(): void
    {
        $GLOBALS['simplypoly_test']['pages'] = [
            (object) ['ID' => 5, 'post_name' => 'about', 'post_title' => 'About'],
        ];
        $page = [
            'id' => 5,
            'title' => 'About',
            'slug' => 'about',
            'translations' => ['p:nth-of-type(1)' => ['uk' => 'Текст']],
        ];

        $result = $this->invokePrivate('importPages', [[$page, $page], false]);

        self::assertSame(0, $result['updated']);
        self::assertSame(2, $result['ambiguous']);
        self::assertArrayNotHasKey(5, $GLOBALS['simplypoly_test']['post_meta']);
    }

    public function testSettingsImportNormalizesLanguagesAndValidatesDefaultLanguage(): void
    {
        $this->invokePrivate('applyPluginSettings', [[
            'languages' => ['UK', 'en', 'invalid code'],
            'default_language' => 'uk',
            'original_is_default' => true,
            'switcher' => ['show_flags' => true, 'show_codes' => false, 'show_names' => true],
        ]]);

        self::assertSame(['uk', 'en'], $GLOBALS['simplypoly_test']['options'][Helper::LANGUAGES]);
        self::assertSame('uk', $GLOBALS['simplypoly_test']['options'][Helper::DEFAULT_LANGUAGE]);
        self::assertSame(1, $GLOBALS['simplypoly_test']['options'][Helper::SHOW_FLAGS]);
        self::assertSame(0, $GLOBALS['simplypoly_test']['options'][Helper::SHOW_CODES]);
        self::assertSame(1, $GLOBALS['simplypoly_test']['options'][Helper::SHOW_NAMES]);

        try {
            $this->invokePrivate('applyPluginSettings', [['languages' => ['en'], 'default_language' => 'uk']]);
            self::fail('Expected an invalid default language to be rejected.');
        } catch (\RuntimeException) {
            self::assertSame('uk', $GLOBALS['simplypoly_test']['options'][Helper::DEFAULT_LANGUAGE]);
        }
    }

    public function testImportRejectsInvalidTranslationSelectors(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->invokePrivate('validatePage', [[
            'id' => 1,
            'title' => 'Home',
            'slug' => 'home',
            'translations' => ['body' => ['uk' => 'Текст']],
        ]]);
    }

    public function testSettingsValidationRejectsIncompleteSettingsBlock(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->invokePrivate('validateSettings', [['languages' => ['en'], 'default_language' => 'en']]);
    }

    private function invokePrivate(string $methodName, array $arguments = []): mixed
    {
        $method = new \ReflectionMethod(DataTransferController::class, $methodName);
        return $method->invokeArgs(new DataTransferController(), $arguments);
    }
}
