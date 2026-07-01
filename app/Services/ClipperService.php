<?php

namespace App\Services;

use App\Models\ClipperSubmission;
use App\Models\StoreSetting;
use Illuminate\Support\Facades\Http;

class ClipperService
{
    private const ALLOWED_HOSTS = [
        'youtube.com', 'www.youtube.com', 'youtu.be',
        'm.youtube.com', 'youtube-nocookie.com',
        'tiktok.com', 'www.tiktok.com', 'vm.tiktok.com', 'vt.tiktok.com',
        'instagram.com', 'www.instagram.com',
        'vimeo.com', 'www.vimeo.com',
        'facebook.com', 'www.facebook.com', 'fb.watch',
    ];

    // Bot detection thresholds
    private const MIN_VIDEO_AGE_DAYS   = 7;
    private const MIN_ENGAGEMENT_RATIO = 0.003; // 0.3% likes/views minimum
    private const MIN_VIEWS_FOR_RATIO  = 50_000; // only check ratio above this
    private const BOT_PURGE_DROP       = 0.80;   // flag if views drop below 80% of previous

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
        }

        return ['status' => 'unknown', 'reason' => 'Gagal cek Safe Browsing'];
    }

    // Returns ['views' => int, 'likes' => int, 'age_days' => int|null, 'risks' => string[]]
    // age_days and risks are null/[] if API key missing or request fails
    public function fetchStats(ClipperSubmission $submission): array
    {
        $empty = ['views' => 0, 'likes' => 0, 'age_days' => null, 'risks' => []];

        if ($submission->platform !== 'youtube' || ! $submission->video_id) {
            return $empty;
        }

        $apiKey = StoreSetting::get('clipper_youtube_api_key');
        if (! $apiKey) {
            return $empty;
        }

        try {
            $response = Http::timeout(10)->get('https://www.googleapis.com/youtube/v3/videos', [
                'id'   => $submission->video_id,
                'part' => 'statistics,snippet',
                'key'  => $apiKey,
            ]);

            if (! $response->successful()) {
                return $empty;
            }

            $item = $response->json('items.0');
            if (! $item) {
                return $empty;
            }

            $views    = (int) ($item['statistics']['viewCount'] ?? 0);
            $likes    = (int) ($item['statistics']['likeCount'] ?? 0);
            $ageDays  = $this->videoAgeDays($item['snippet']['publishedAt'] ?? null);
            $risks    = $this->detectRisks($views, $likes, $ageDays);

            return ['views' => $views, 'likes' => $likes, 'age_days' => $ageDays, 'risks' => $risks];
        } catch (\Throwable) {
        }

        return $empty;
    }

    public function isViewDropSuspicious(int $previousViews, int $newViews): bool
    {
        return $previousViews > 1000
            && $newViews < $previousViews * self::BOT_PURGE_DROP;
    }

    private function detectRisks(int $views, int $likes, ?int $ageDays): array
    {
        $risks = [];

        if ($views >= self::MIN_VIEWS_FOR_RATIO && $likes > 0) {
            $ratio = $likes / $views;
            if ($ratio < self::MIN_ENGAGEMENT_RATIO) {
                $pct = number_format($ratio * 100, 2);
                $risks[] = "Engagement mencurigakan: rasio likes/views {$pct}% (minimum " . (self::MIN_ENGAGEMENT_RATIO * 100) . "%)";
            }
        }

        return $risks;
    }

    private function videoAgeDays(?string $publishedAt): ?int
    {
        if (! $publishedAt) {
            return null;
        }
        try {
            return (int) now()->diffInDays(\Carbon\Carbon::parse($publishedAt), true);
        } catch (\Throwable) {
            return null;
        }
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
