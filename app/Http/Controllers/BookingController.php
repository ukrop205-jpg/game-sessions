<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\GameSession;
use App\Models\Roster;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingController
{
    public function store(Request $request, GameSession $gameSession): RedirectResponse
    {
        $position = $request->validate([
            'roster_position' => ['required', 'string', 'max:40'],
        ], ['roster_position.required' => 'Оберіть команду та роль.'])['roster_position'];

        DB::transaction(function () use ($request, $gameSession, $position) {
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

            $role = Roster::positions($session->capacity)[$position] ?? null;
            if (!$role) {
                throw ValidationException::withMessages(['roster_position' => 'Оберіть роль із цієї сесії.']);
            }

            $positionCount = $session->activeBookings()
                ->whereIn('roster_position', Roster::equivalentPositions($position, $session->capacity))->count();
            if ($positionCount >= $role['limit']) {
                throw ValidationException::withMessages(['roster_position' => 'Ця роль у команді вже зайнята.']);
            }

            $booking ??= new Booking;
            $booking->user()->associate($request->user());
            $booking->roster_position = $position;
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
