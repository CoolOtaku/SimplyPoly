<?php

declare(strict_types=1);

namespace SimplyPoly\Tests\Unit;

use SimplyPoly\Helper;
use SimplyPoly\Tests\Support\SimplyPolyTestCase;
use SimplyPoly\Views\AdminPageView;

final class AdminPageViewTest extends SimplyPolyTestCase
{
    public function testRenderDeniesFrontendRequests(): void
    {
        $this->expectException(\RuntimeException::class);
        (new AdminPageView())->render(null);
    }

    public function testRenderShowsSettingsAndEnqueuesAdminAssets(): void
    {
        $GLOBALS['simplypoly_test']['is_admin'] = true;
        $GLOBALS['simplypoly_test']['options'][Helper::LANGUAGES] = ['en'];
        $GLOBALS['simplypoly_test']['options'][Helper::DEFAULT_LANGUAGE] = 'en';
        Helper::$ALL_LANGUAGES = ['en' => 'English'];

        ob_start();
        self::assertTrue((new AdminPageView())->render(null));
        $html = ob_get_clean();

        self::assertStringContainsString('Languages for translation', $html);
        self::assertStringContainsString('Default language', $html);
        self::assertStringContainsString('[simply_poly_switcher type="dropdown"]', $html);
        self::assertCount(3, $GLOBALS['simplypoly_test']['enqueued']);
    }
}
