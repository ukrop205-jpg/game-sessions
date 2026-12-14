@extends('layouts.app')

@section('title', 'Заявки на сесію')

@section('content')
    <a class="text-lime-300" href="{{ route('admin.sessions.index') }}">← До адмінпанелі</a>
    <h1 class="mt-4 text-4xl font-bold">Заявки · {{ $gameSession->title }}</h1>
    <p class="mt-3 text-zinc-300">{{ $gameSession->active_bookings_count }} активних · {{ $gameSession->bookings_count - $gameSession->active_bookings_count }} скасованих · {{ $gameSession->capacity }} місць</p>
    <ul class="mt-6 grid gap-3">
        @forelse ($bookings as $booking)
            <li class="panel flex flex-wrap justify-between gap-4">
                <div><strong>{{ $booking->user->name }}</strong><p class="text-zinc-300">{{ $booking->user->email }}</p></div>
                <span>{{ $booking->rosterLabel() ?? 'Роль не вибрано' }} · {{ $booking->cancelled_at ? 'Скасовано' : 'Активна' }}</span>
            </li>
        @empty
            <li>Заявок ще немає.</li>
        @endforelse
    </ul>
    <div class="mt-6">{{ $bookings->links() }}</div>
@endsection
