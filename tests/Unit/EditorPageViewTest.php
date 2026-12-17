<?php

declare(strict_types=1);

namespace SimplyPoly\Tests\Unit;

use SimplyPoly\Tests\Support\SimplyPolyTestCase;
use SimplyPoly\Views\EditorPageView;

final class EditorPageViewTest extends SimplyPolyTestCase
{
    public function testRenderRejectsUsersWithoutPageEditCapability(): void
    {
        $GLOBALS['simplypoly_test']['current_user_caps']['edit_pages'] = false;

        $this->expectException(\RuntimeException::class);
        (new EditorPageView())->render(null);
    }

    public function testRenderRejectsMissingPostId(): void
    {
        $_GET = [];

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('No post ID provided!');
        (new EditorPageView())->render(null);
    }
}
