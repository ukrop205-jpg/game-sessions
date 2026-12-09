@extends('layouts.app')

@section('title', 'Ігрова сесія')

@section('content')
    <a class="text-sm text-lime-300" href="{{ route('sessions.index') }}">← До каталогу</a>
    <article class="panel mt-5 max-w-3xl">
        @if ($gameSession->image_path)
            <img class="mb-6 aspect-video w-full rounded-xl object-cover" src="{{ route('sessions.image', $gameSession) }}" alt="">
        @endif
        <p class="text-lime-300">{{ $gameSession->category->name }}</p>
        <h1 class="mt-2 text-4xl font-bold">{{ $gameSession->title }}</h1>
        <p class="mt-4 text-zinc-300">{{ $gameSession->starts_at->format('d.m.Y, H:i') }} · {{ $gameSession->capacity - $gameSession->active_bookings_count }} вільних місць із {{ $gameSession->capacity }}</p>
        <p class="mt-5 whitespace-pre-line">{{ $gameSession->description }}</p>
        <div class="mt-7">
            @if ($booked)
                <a class="button-secondary" href="{{ route('dashboard') }}">Ви записані · Мої заявки</a>
            @elseif (!$gameSession->starts_at->isFuture())
                <p>Запис закрито. Сесія вже почалася.</p>
            @elseif ($gameSession->active_bookings_count >= $gameSession->capacity)
                <p>Усі місця зайняті.</p>
            @else
                @auth
                    <form method="post" action="{{ route('bookings.store', $gameSession) }}">
                        @csrf
                        <button class="button-primary">Записатися</button>
                    </form>
                @else
                    <a class="button-primary" href="{{ route('login') }}">Увійти для запису</a>
                @endauth
            @endif
        </div>
    </article>
@endsection
