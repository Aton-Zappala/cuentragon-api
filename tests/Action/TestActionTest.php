<?php

declare(strict_types=1);

namespace App\Tests\Action;

use App\Tests\ApiTestCase;

final class TestActionTest extends ApiTestCase
{
    public function testRespondeOk(): void
    {
        self::assertSame('ok', self::assertJsonResponse(200, $this->get('/test'))['status']);
    }
}
