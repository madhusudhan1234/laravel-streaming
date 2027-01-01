<?php

namespace App\Support;

class EmbedEpisode
{
    /**
     * Synced episodes store "MM:SS" (or "H:MM:SS"); fresh uploads store decimal minutes.
     */
    public static function durationSeconds(mixed $duration): int
    {
        if (is_numeric($duration)) {
            return max(0, (int) round((float) $duration * 60));
        }

        if (! is_string($duration) || ! preg_match('/^(\d+:)?\d+:\d{2}$/', trim($duration))) {
            return 0;
        }

        return array_reduce(
            explode(':', trim($duration)),
            fn (int $total, string $part): int => $total * 60 + (int) $part,
            0
        );
    }

    public static function formatTime(int $seconds): string
    {
        return $seconds >= 3600
            ? sprintf('%d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds, 60) % 60, $seconds % 60)
            : sprintf('%d:%02d', intdiv($seconds, 60), $seconds % 60);
    }

    /**
     * "Episode 5 - A, B & More" has the headline "A, B" and the topics A and B.
     *
     * @return array{headline: string, topics: list<string>}
     */
    public static function parseTitle(string $title): array
    {
        $headline = preg_replace('/^\s*episode\s+\d+\s*[-–—:|]\s*/iu', '', $title);
        $headline = trim(preg_replace('/\s*(,\s*and|,|&|\band)\s+more\W*$/iu', '', $headline));

        if ($headline === '') {
            return ['headline' => trim($title), 'topics' => []];
        }

        $topics = preg_split('/\s*(?:,\s*and\s+|,|&)\s*/iu', $headline, -1, PREG_SPLIT_NO_EMPTY);

        return ['headline' => $headline, 'topics' => count($topics) > 1 ? $topics : []];
    }
}
