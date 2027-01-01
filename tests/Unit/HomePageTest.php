<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Controllers\EpisodeController;
use App\Services\EpisodeService;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\Request;

final class HomePageTest extends TestCase
{
    public function test_home_page_receives_parsed_titles_and_durations(): void
    {
        $episodes = $this->createMock(EpisodeService::class);
        $episodes->method('getAll')->willReturn([
            ['id' => 7, 'title' => 'Episode 7 - Rust, Go & More', 'duration' => '03:21'],
        ]);
        $request = Request::create('/', server: ['HTTP_X_INERTIA' => 'true']);

        $page = (new EpisodeController($episodes))->index()->toResponse($request)->getData(true);

        $this->assertSame('Home', $page['component']);
        $this->assertSame([[
            'id' => 7,
            'title' => 'Episode 7 - Rust, Go & More',
            'duration' => '03:21',
            'headline' => 'Rust, Go',
            'topics' => ['Rust', 'Go'],
            'duration_seconds' => 201,
        ]], $page['props']['episodes']);
    }
}
