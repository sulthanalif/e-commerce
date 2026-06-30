<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;

class ErrorLogController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('role:superadmin'),
        ];
    }

    public function index(Request $request)
    {
        $logDir = storage_path('logs');

        $files = collect(File::glob("{$logDir}/laravel-*.log"))
            ->map(fn ($p) => basename($p))
            ->sortDesc()
            ->values()
            ->toArray();

        $selectedFile = $request->input('file', $files[0] ?? 'laravel.log');
        $logPath      = $logDir . '/' . basename($selectedFile); // basename: prevent path traversal

        $level  = $request->input('level', '');
        $search = $request->input('search', '');
        $page   = max(1, (int) $request->input('page', 1));
        $perPage = 50;

        $entries = [];

        if (File::exists($logPath)) {
            $entries = $this->parseLog(File::get($logPath));
        }

        if ($level) {
            $entries = array_values(array_filter($entries, fn ($e) => $e['level'] === strtoupper($level)));
        }

        if ($search) {
            $lower = strtolower($search);
            $entries = array_values(array_filter($entries, fn ($e) =>
                str_contains(strtolower($e['message']), $lower) ||
                str_contains(strtolower($e['trace'] ?? ''), $lower)
            ));
        }

        $total   = count($entries);
        $entries = array_slice($entries, ($page - 1) * $perPage, $perPage);

        return Inertia::render('access/ErrorLog', [
            'files'        => $files,
            'selectedFile' => $selectedFile,
            'entries'      => $entries,
            'total'        => $total,
            'page'         => $page,
            'perPage'      => $perPage,
            'filters'      => $request->only(['file', 'level', 'search']),
        ]);
    }

    private function parseLog(string $content): array
    {
        $pattern = '/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\] \w+\.(\w+): (.+?)(?=^\[\d{4}|\z)/ms';
        preg_match_all($pattern, $content, $matches, PREG_SET_ORDER);

        $entries = [];
        foreach (array_reverse($matches) as $m) {
            $body  = trim($m[3]);
            $trace = '';

            if (str_contains($body, '[stacktrace]')) {
                [$msg, $trace] = explode('[stacktrace]', $body, 2);
                $body = trim($msg);
            } elseif (preg_match('/(\{.*\})\n(#0 .+)/s', $body, $jsonTrace)) {
                $body  = preg_replace('/\{.*\}/s', '', $body, 1);
                $trace = $jsonTrace[0];
            }

            // Strip trailing JSON context blob from message line
            $message = preg_replace('/\s*\{.*\}$/s', '', trim($body));

            $entries[] = [
                'datetime' => $m[1],
                'level'    => strtoupper($m[2]),
                'message'  => $message ?: trim($body),
                'trace'    => trim($trace),
            ];
        }

        return $entries;
    }
}
