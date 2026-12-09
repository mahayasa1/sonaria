<?php

namespace App\Http\Middleware;

use App\Support\RewardCollector;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Menempelkan key "_rewards" ke response JSON API kalau user yang sedang login
 * baru saja mendapat XP/level/badge/achievement/main quest di request ini.
 *
 * Hanya reward milik user yang login yang ditempel. Saat Ketua me-review practice,
 * reward milik member TIDAK ikut ke response Ketua (member dapat lewat notifikasi).
 */
class AttachRewards
{
    public function __construct(protected RewardCollector $rewards)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        $user = $request->user();

        if (! $user || ! $response instanceof JsonResponse || ! $response->isSuccessful()) {
            return $response;
        }

        $payload = $this->rewards->forUser((int) $user->users_id);

        if (! $payload) {
            return $response;
        }

        $data = $response->getData(true);

        // Response berupa list (mis. index) tidak bisa disisipi key tambahan.
        if (! is_array($data) || array_is_list($data)) {
            return $response;
        }

        $data['_rewards'] = $payload;
        $response->setData($data);

        return $response;
    }
}
