<?php

declare(strict_types=1);

namespace SimplyPoly\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use SimplyPoly\Controllers\TranslationController;
use SimplyPoly\Tests\Support\SimplyPolyTestCase;

final class TranslationControllerTest extends SimplyPolyTestCase
{
    public function testGetByPostIdReturnsStoredArray(): void
    {
        $data = ['p:nth-of-type(1)' => ['uk' => 'Привіт']];
        $GLOBALS['simplypoly_test']['post_meta'][12]['_simplypoly_translations'] = $data;

        self::assertSame($data, (new TranslationController())->getByPostId(12));
    }

    public function testGetByPostIdReturnsEmptyArrayForMissingOrInvalidData(): void
    {
        $GLOBALS['simplypoly_test']['post_meta'][12]['_simplypoly_translations'] = 'invalid';
        $controller = new TranslationController();

        self::assertSame([], $controller->getByPostId(0));
        self::assertSame([], $controller->getByPostId(12));
    }

    public function testGetReturnsTranslationsAfterNonceAndCapabilityChecks(): void
    {
        $data = ['p:nth-of-type(1)' => ['uk' => 'Привіт']];
        $GLOBALS['simplypoly_test']['post_meta'][5]['_simplypoly_translations'] = $data;
        $_POST = ['nonce' => 'valid-simplypoly_get_translation', 'post_id' => '5'];

        self::assertSame($data, (new TranslationController())->get());
    }

    #[DataProvider('invalidGetRequestProvider')]
    public function testGetRejectsInvalidRequests(array $post, array $caps): void
    {
        $_POST = $post;
        $GLOBALS['simplypoly_test']['current_user_caps'] = $caps;

        try {
            (new TranslationController())->get();
            self::fail('Expected a JSON error response.');
        } catch (\SimplyPolyWpException $exception) {
            self::assertFalse($exception->success);
            self::assertSame(403, $exception->status);
            self::assertSame(['message' => 'Security check failed'], $exception->payload);
        }
    }

    public static function invalidGetRequestProvider(): iterable
    {
        yield 'missing post body' => [[], ['read' => true]];
        yield 'missing nonce' => [['post_id' => '1'], ['read' => true]];
        yield 'invalid nonce' => [['nonce' => 'wrong', 'post_id' => '1'], ['read' => true]];
        yield 'missing read capability' => [['nonce' => 'valid-simplypoly_get_translation', 'post_id' => '1'], ['read' => false]];
    }

    public function testPostPersistsDecodedTranslationMap(): void
    {
        $data = ['p:nth-of-type(1)' => ['uk' => 'Вітаю']];
        $_POST = [
            'nonce' => 'valid-simplypoly_post_translation',
            'post_id' => '7',
            'translations' => addslashes(json_encode($data)),
        ];

        try {
            (new TranslationController())->post();
            self::fail('Expected WordPress JSON success response.');
        } catch (\SimplyPolyWpException $exception) {
            self::assertTrue($exception->success);
            self::assertSame($data, $exception->payload['data']);
        }

        self::assertSame([[7, '_simplypoly_translations', $data]], $GLOBALS['simplypoly_test']['updated_meta']);
    }

    #[DataProvider('invalidPostRequestProvider')]
    public function testPostRejectsUnauthorizedRequests(array $post, array $caps): void
    {
        $_POST = $post;
        $GLOBALS['simplypoly_test']['current_user_caps'] = $caps;

        try {
            (new TranslationController())->post();
            self::fail('Expected a JSON error response.');
        } catch (\SimplyPolyWpException $exception) {
            self::assertFalse($exception->success);
            self::assertSame(403, $exception->status);
        }
    }

    public static function invalidPostRequestProvider(): iterable
    {
        yield 'invalid nonce' => [['nonce' => 'wrong', 'post_id' => '1', 'translations' => '{}'], ['edit_pages' => true]];
        yield 'missing edit capability' => [['nonce' => 'valid-simplypoly_post_translation', 'post_id' => '1', 'translations' => '{}'], ['edit_pages' => false]];
    }

    #[DataProvider('invalidPostDataProvider')]
    public function testPostRejectsInvalidData(array $post, int $expectedStatus, string $message): void
    {
        $_POST = array_merge(['nonce' => 'valid-simplypoly_post_translation'], $post);

        try {
            (new TranslationController())->post();
            self::fail('Expected a JSON error response.');
        } catch (\SimplyPolyWpException $exception) {
            self::assertFalse($exception->success);
            self::assertSame($expectedStatus, $exception->status);
            self::assertSame(['message' => $message], $exception->payload);
        }
    }

    public static function invalidPostDataProvider(): iterable
    {
        yield 'missing ID' => [['translations' => '{}'], 400, 'Invalid data'];
        yield 'empty translations' => [['post_id' => '1', 'translations' => ''], 400, 'Invalid data'];
        yield 'invalid JSON' => [['post_id' => '1', 'translations' => '{'], 400, 'Invalid JSON format'];
        yield 'JSON scalar' => [['post_id' => '1', 'translations' => '"text"'], 400, 'Invalid JSON format'];
    }

    public function testUpdateAndDeleteAreCurrentlyNoOpSuccesses(): void
    {
        $controller = new TranslationController();

        self::assertTrue($controller->update());
        self::assertTrue($controller->delete());
        self::assertSame([], $GLOBALS['simplypoly_test']['updated_meta']);
    }
}
