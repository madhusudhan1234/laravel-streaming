<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\EmbedEpisode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EmbedEpisodeTest extends TestCase
{
    /** @return array<string, array{mixed, int}> */
    public static function durations(): array
    {
        return [
            'synced minutes and seconds' => ['09:06', 546],
            'with hours' => ['1:02:03', 3723],
            'uploaded decimal minutes' => [9.1, 546],
            'decimal minutes as a database string' => ['9.10', 546],
            'missing' => [null, 0],
            'unreadable' => ['soon', 0],
        ];
    }

    #[DataProvider('durations')]
    public function test_duration_is_read_in_seconds(mixed $stored, int $seconds): void
    {
        $this->assertSame($seconds, EmbedEpisode::durationSeconds($stored));
    }

    public function test_time_is_formatted_for_display(): void
    {
        $this->assertSame('9:06', EmbedEpisode::formatTime(546));
        $this->assertSame('1:02:03', EmbedEpisode::formatTime(3723));
    }

    public function test_title_is_split_into_headline_and_topics(): void
    {
        $this->assertSame(
            ['headline' => 'Astro 5.5, Tailwind Plus, TypeScript 7', 'topics' => ['Astro 5.5', 'Tailwind Plus', 'TypeScript 7']],
            EmbedEpisode::parseTitle('Episode 1 - Astro 5.5, Tailwind Plus, TypeScript 7, and More')
        );
        $this->assertSame(
            ['PHP 9.0', 'A2A'],
            EmbedEpisode::parseTitle('Episode 4 - PHP 9.0, A2A & more')['topics']
        );
    }

    public function test_title_without_a_topic_list_has_no_topics(): void
    {
        $this->assertSame(
            ['headline' => 'Building a homelab', 'topics' => []],
            EmbedEpisode::parseTitle('Building a homelab')
        );
    }
}
