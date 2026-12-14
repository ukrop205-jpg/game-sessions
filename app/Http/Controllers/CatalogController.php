<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\GameSession;
use App\Models\Roster;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CatalogController
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer', 'min:1'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $sessions = GameSession::query()
            ->where('status', 'published')
            ->with('category')
            ->withCount('activeBookings')
            ->when(filled($filters['q'] ?? null), fn ($query) => $query->where('title', 'like', '%'.$filters['q'].'%'))
            ->when($filters['category'] ?? null, fn ($query, $id) => $query->where('category_id', $id))
            ->when($filters['date'] ?? null, fn ($query, $date) => $query->whereDate('starts_at', $date))
            ->orderBy('starts_at')->orderBy('id')->paginate(9)->withQueryString();

        return view('sessions.index', [
            'sessions' => $sessions,
            'categories' => Category::orderBy('name')->get(),
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, GameSession $gameSession): View
    {
        abort_unless($gameSession->status === 'published', 404);

        $occupied = $gameSession->activeBookings()->whereNotNull('roster_position')
            ->selectRaw('roster_position, count(*) as occupied')
            ->groupBy('roster_position')->pluck('occupied', 'roster_position');

        $teams = collect(Roster::positions($gameSession->capacity))->map(function ($position, $key) use ($occupied, $gameSession) {
            $keys = Roster::equivalentPositions($key, $gameSession->capacity);

            return $position + [
                'key' => $key,
                'available' => max(0, $position['limit'] - $occupied->only($keys)->sum()),
            ];
        })->groupBy('team');

        return view('sessions.show', [
            'teams' => $teams,
            'gameSession' => $gameSession->load('category')->loadCount('activeBookings'),
            'booked' => $request->user() && $gameSession->activeBookings()->where('user_id', $request->user()->id)->exists(),
        ]);
    }

    public function image(Request $request, GameSession $gameSession): StreamedResponse
    {
        abort_unless($gameSession->status === 'published' || $request->user()?->can('admin'), 404);
        $disk = Storage::disk('public');
        abort_unless($gameSession->image_path && $disk->exists($gameSession->image_path), 404);

        return $disk->response($gameSession->image_path);
    }
}
