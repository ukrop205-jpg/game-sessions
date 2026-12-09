<?php

namespace App\Http\Controllers;

use App\Models\{Booking, Category, GameSession};
use Illuminate\Http\{RedirectResponse, Request};
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminSessionController
{
    public function index(): View
    {
        return view('admin.sessions.index', [
            'sessions' => GameSession::with('category')->withCount(['bookings', 'activeBookings'])->latest('starts_at')->paginate(12),
            'published' => GameSession::where('status', 'published')->count(),
            'active' => Booking::whereNull('cancelled_at')->count(),
            'cancelled' => Booking::whereNotNull('cancelled_at')->count(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new GameSession);
    }

    public function edit(GameSession $gameSession): View
    {
        return $this->form($gameSession);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new GameSession);
    }

    public function update(Request $request, GameSession $gameSession): RedirectResponse
    {
        return $this->save($request, $gameSession);
    }

    public function publish(GameSession $gameSession): RedirectResponse
    {
        GameSession::whereKey($gameSession->id)->update(['status' => 'published']);

        return to_route('admin.sessions.index')->with('status', 'Сесію опубліковано.');
    }

    public function archive(GameSession $gameSession): RedirectResponse
    {
        GameSession::whereKey($gameSession->id)->update(['status' => 'archived']);

        return to_route('admin.sessions.index')->with('status', 'Сесію архівовано.');
    }

    public function destroy(GameSession $gameSession): RedirectResponse
    {
        [$archived, $image] = DB::transaction(function () use ($gameSession) {
            $session = GameSession::query()->lockForUpdate()->findOrFail($gameSession->id);

            if ($session->bookings()->exists()) {
                $session->update(['status' => 'archived']);

                return [true, null];
            }

            $image = $session->image_path;
            $session->delete();

            return [false, $image];
        }, 3);

        if ($image) {
            Storage::disk('public')->delete($image);
        }

        return to_route('admin.sessions.index')->with('status', $archived
            ? 'Сесію архівовано, оскільки вона має історію заявок.'
            : 'Сесію видалено.');
    }

    public function bookings(GameSession $gameSession): View
    {
        return view('admin.sessions.bookings', [
            'gameSession' => $gameSession->loadCount(['bookings', 'activeBookings']),
            'bookings' => $gameSession->bookings()->with('user')->latest()->paginate(15),
        ]);
    }

    private function form(GameSession $gameSession): View
    {
        return view('admin.sessions.form', [
            'gameSession' => $gameSession,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    private function save(Request $request, GameSession $gameSession): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:10000'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'capacity' => ['required', 'integer', 'min:1', 'max:10000'],
            'image' => ['nullable', 'file', 'image', 'mimes:jpeg,png,webp', 'max:4096'],
        ]);
        unset($data['image']);

        $image = $request->file('image')?->store('sessions', 'public');

        if ($image === false) {
            throw ValidationException::withMessages(['image' => 'Не вдалося зберегти зображення.']);
        }

        try {
            $previousImage = DB::transaction(function () use ($gameSession, $data, $image) {
                $session = $gameSession->exists
                    ? GameSession::query()->lockForUpdate()->findOrFail($gameSession->id)
                    : new GameSession;

                if ($session->exists && $session->activeBookings()->count() > $data['capacity']) {
                    throw ValidationException::withMessages(['capacity' => 'Ліміт менший за кількість активних заявок.']);
                }

                $previousImage = $session->image_path;
                $session->fill($data);
                if ($image) {
                    $session->image_path = $image;
                }
                $session->save();

                return $previousImage;
            }, 3);
        } catch (\Throwable $exception) {
            if ($image) {
                Storage::disk('public')->delete($image);
            }
            throw $exception;
        }

        if ($image && $previousImage) {
            Storage::disk('public')->delete($previousImage);
        }

        return to_route('admin.sessions.index')->with('status', 'Сесію збережено.');
    }
}
