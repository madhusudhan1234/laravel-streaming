<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEpisodeRequest;
use App\Services\EpisodeService;
use Illuminate\Http\JsonResponse;

/**
 * Lets the tech-weekly-automation scripts upload an episode without the browser form.
 * Same validation and storage path as the dashboard (R2 upload, GitHub JSON, Redis sync).
 */
class EpisodeUploadController extends Controller
{
    public function __construct(private EpisodeService $episodes) {}

    public function store(StoreEpisodeRequest $request): JsonResponse
    {
        try {
            $episode = $this->episodes->store($request);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'Upload failed: '.$e->getMessage()], 500);
        }

        return response()->json([
            'status' => 'queued',
            'filename' => $episode['filename'],
            'url' => $episode['url'],
            'duration' => $episode['duration'],
            'file_size' => $episode['file_size'],
            'stream_url' => url('/api/stream/'.$episode['filename']),
        ], 202);
    }
}
