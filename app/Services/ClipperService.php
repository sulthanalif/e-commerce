<?php

namespace App\Services;

use App\Models\ClipperSubmission;
use App\Models\StoreSetting;
use Illuminate\Support\Facades\Http;

class ClipperService
{
    // ponytail: whitelist approach — block everything not on this list
    private const ALLOWED_HOSTS = [
        'youtube.com', 'www.youtube.com', 'youtu.be',
        'm.youtube.com', 'youtube-nocookie.com',
        'tiktok.com', 'www.tiktok.com', 'vm.tiktok.com', 'vt.tiktok.com',
        'instagram.com', 'www.instagram.com',
        'vimeo.com', 'www.vimeo.com',
        'facebook.com', 'www.facebook.com', 'fb.watch',
    ];

    public function detectPlatform(string $url): string
    {
        $host = strtolower(parse_url($url, PHP_URL_HOST) ?? '');

        return match (true) {
            str_contains($host, 'youtube.com'), $host === 'youtu.be' => 'youtube',
            str_contains($host, 'tiktok.com')                        => 'tiktok',
            str_contains($host, 'instagram.com')                     => 'instagram',
            str_contains($host, 'vimeo.com')                         => 'vimeo',
            str_contains($host, 'facebook.com'), $host === 'fb.watch' => 'facebook',
            default                                                   => 'other',
        };
    }

    public function extractVideoId(string $url, string $platform): ?string
    {
        return match ($platform) {
            'youtube' => $this->extractYoutubeId($url),
            'vimeo'   => $this->extractVimeoId($url),
            default   => null,
        };
    }

    // Returns ['status' => 'safe'|'unsafe'|'unknown', 'reason' => string]
    public function validateUrl(string $url): array
    {
        $host     = strtolower(parse_url($url, PHP_URL_HOST) ?? '');
        $rootHost = preg_replace('/^www\./', '', $host);

        $allowedRoots = array_map(fn($h) => preg_replace('/^www\./', '', $h), self::ALLOWED_HOSTS);

        if (! in_array($rootHost, $allowedRoots, true)) {
            return ['status' => 'unsafe', 'reason' => 'Domain tidak diizinkan'];
        }

        $apiKey = StoreSetting::get('clipper_safe_browsing_key');
        if (! $apiKey) {
            return ['status' => 'unknown', 'reason' => 'Safe Browsing API belum dikonfigurasi'];
        }

        try {
            $response = Http::timeout(5)->post(
                "https://safebrowsing.googleapis.com/v4/threatMatches:find?key={$apiKey}",
                [
                    'client' => ['clientId' => config('app.name'), 'clientVersion' => '1.0'],
                    'threatInfo' => [
                        'threatTypes'      => ['MALWARE', 'SOCIAL_ENGINEERING', 'UNWANTED_SOFTWARE'],
                        'platformTypes'    => ['ANY_PLATFORM'],
                        'threatEntryTypes' => ['URL'],
                        'threatEntries'    => [['url' => $url]],
                    ],
                ]
            );

            if ($response->successful()) {
                $matches = $response->json('matches', []);
                return empty($matches)
                    ? ['status' => 'safe', 'reason' => 'Lulus Safe Browsing check']
                    : ['status' => 'unsafe', 'reason' => 'Terdeteksi sebagai ancaman oleh Google Safe Browsing'];
            }
        } catch (\Throwable) {
            // API down atau timeout — degrade gracefully
        }

        return ['status' => 'unknown', 'reason' => 'Gagal cek Safe Browsing'];
    }

    // Returns view count (int), 0 jika tidak bisa difetch
    public function fetchViews(ClipperSubmission $submission): int
    {
        if ($submission->platform !== 'youtube' || ! $submission->video_id) {
            return 0;
        }

        $apiKey = StoreSetting::get('clipper_youtube_api_key');
        if (! $apiKey) {
            return 0;
        }

        try {
            $response = Http::timeout(10)->get('https://www.googleapis.com/youtube/v3/videos', [
                'id'   => $submission->video_id,
                'part' => 'statistics',
                'key'  => $apiKey,
            ]);

            if ($response->successful()) {
                return (int) ($response->json('items.0.statistics.viewCount') ?? 0);
            }
        } catch (\Throwable) {
            // fail silently
        }

        return 0;
    }

    private function extractYoutubeId(string $url): ?string
    {
        if (preg_match('/youtu\.be\/([a-zA-Z0-9_-]{11})/', $url, $m)) {
            return $m[1];
        }
        if (preg_match('/(?:v=|\/shorts\/|\/embed\/)([a-zA-Z0-9_-]{11})/', $url, $m)) {
            return $m[1];
        }
        return null;
    }

    private function extractVimeoId(string $url): ?string
    {
        if (preg_match('/vimeo\.com\/(?:video\/)?(\d+)/', $url, $m)) {
            return $m[1];
        }
        return null;
    }
}
