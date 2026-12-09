<?php

namespace App\Support\Event;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Pelanggaran aturan bisnis event (event tidak aktif, klaim ganda, di luar
 * batas review, dst.). Di-render otomatis: JSON 422 untuk API, redirect back
 * dengan error untuk halaman Inertia. Tidak perlu try/catch di controller.
 */
class EventException extends RuntimeException
{
    public static function because(string $message): self
    {
        return new self($message);
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $this->getMessage()], 422);
        }

        return back()->withErrors(['event' => $this->getMessage()]);
    }
}
