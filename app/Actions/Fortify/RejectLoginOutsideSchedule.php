<?php

namespace App\Actions\Fortify;

use App\Services\LoginScheduleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Fortify;

/**
 * Langkah pipeline login: tolak kalau akun sedang di luar jam kerjanya.
 *
 * Dipasang SETELAH AttemptToAuthenticate (lihat config/fortify.php) supaya cek ini
 * hanya jalan kalau password memang benar — pesan errornya tidak membocorkan
 * keberadaan akun ke orang yang cuma menebak-nebak email.
 */
class RejectLoginOutsideSchedule
{
    public function __construct(private LoginScheduleService $schedule) {}

    public function handle(Request $request, $next)
    {
        $user = Auth::user();

        if ($user && $this->schedule->blocks($user)) {
            Auth::logout();

            throw ValidationException::withMessages([
                Fortify::username() => $this->schedule->denialMessage(),
            ]);
        }

        return $next($request);
    }
}
