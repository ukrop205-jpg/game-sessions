<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\GameSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingController
{
    public function store(Request $request, GameSession $gameSession): RedirectResponse
    {
        DB::transaction(function () use ($request, $gameSession) {
            $session = GameSession::query()->lockForUpdate()->findOrFail($gameSession->id);
            abort_unless($session->status === 'published', 404);

            if (!$session->starts_at->isFuture()) {
                throw ValidationException::withMessages(['booking' => 'Запис закрито. Сесія вже почалася.']);
            }

            $booking = $session->bookings()->where('user_id', $request->user()->id)->first();

            if ($booking && $booking->cancelled_at === null) {
                throw ValidationException::withMessages(['booking' => 'Ви вже записані на цю сесію.']);
            }

            if ($session->activeBookings()->count() >= $session->capacity) {
                throw ValidationException::withMessages(['booking' => 'Вільних місць немає.']);
            }

            $booking ??= new Booking;
            $booking->user()->associate($request->user());
            $booking->cancelled_at = null;
            $session->bookings()->save($booking);
        }, 3);

        return to_route('dashboard')->with('status', 'Місце заброньовано.');
    }

    public function destroy(Request $request, GameSession $gameSession): RedirectResponse
    {
        DB::transaction(function () use ($request, $gameSession) {
            $session = GameSession::query()->lockForUpdate()->findOrFail($gameSession->id);
            $session->activeBookings()->where('user_id', $request->user()->id)->update(['cancelled_at' => now()]);
        }, 3);

        return to_route('dashboard')->with('status', 'Заявку скасовано.');
    }
}
