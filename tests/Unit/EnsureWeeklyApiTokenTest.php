<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Middleware\EnsureWeeklyApiToken;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use PHPUnit\Framework\TestCase;

final class EnsureWeeklyApiTokenTest extends TestCase
{
    private function statusFor(?string $configured, ?string $sent): int
    {
        $request = Request::create('/api/episodes/upload', 'POST');
        if ($sent !== null) {
            $request->headers->set('Authorization', 'Bearer '.$sent);
        }

        return (new EnsureWeeklyApiToken($configured))
            ->handle($request, fn () => new Response('ok', 200))
            ->getStatusCode();
    }

    public function test_valid_token_passes(): void
    {
        $this->assertSame(200, $this->statusFor('secret-token', 'secret-token'));
    }

    public function test_wrong_token_is_rejected(): void
    {
        $this->assertSame(401, $this->statusFor('secret-token', 'nope'));
    }

    public function test_missing_token_is_rejected(): void
    {
        $this->assertSame(401, $this->statusFor('secret-token', null));
    }

    public function test_everything_is_rejected_when_no_token_is_configured(): void
    {
        $this->assertSame(401, $this->statusFor('', ''));
        $this->assertSame(401, $this->statusFor('', 'anything'));
    }
}
