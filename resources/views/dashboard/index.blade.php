@extends('layouts.app')

@section('title', 'Мої заявки')

@section('content')
    <h1 class="text-4xl font-bold">Мої заявки</h1>
    <div class="mt-6 grid gap-4">
        @forelse ($bookings as $booking)
            <article class="panel flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-xl font-semibold">
                        @if ($booking->gameSession->status === 'published')
                            <a href="{{ route('sessions.show', $booking->gameSession) }}">{{ $booking->gameSession->title }}</a>
                        @else
                            {{ $booking->gameSession->title }}
                        @endif
                    </h2>
                    <p class="mt-1 text-zinc-300">{{ $booking->gameSession->starts_at->format('d.m.Y, H:i') }} · {{ $booking->cancelled_at ? 'Скасовано' : 'Активна' }}</p>
                    <p class="mt-1 text-sm text-zinc-300">{{ $booking->rosterLabel() ?? 'Роль не вибрано' }}</p>
                </div>
                @unless ($booking->cancelled_at)
                    <form method="post" action="{{ route('bookings.destroy', $booking->gameSession) }}">
                        @csrf
                        @method('DELETE')
                        <button class="button-secondary">Скасувати заявку</button>
                    </form>
                @endunless
            </article>
        @empty
            <p>Заявок ще немає. <a class="text-lime-300 underline" href="{{ route('sessions.index') }}">Перейти до каталогу</a></p>
        @endforelse
    </div>
    <div class="mt-6">{{ $bookings->links() }}</div>
@endsection
