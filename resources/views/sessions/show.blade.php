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
        <p class="mt-4 text-zinc-300">{{ $gameSession->starts_at->format('d.m.Y, H:i') }} · {{ \App\Models\Roster::format($gameSession->capacity) }} · {{ $gameSession->capacity }} гравців</p>
        <p class="mt-1 text-sm text-zinc-300">Зареєстровано {{ $gameSession->active_bookings_count }} / {{ $gameSession->capacity }}</p>
        <p class="mt-5 whitespace-pre-line">{{ $gameSession->description }}</p>
        <div class="mt-7">
            @if ($booked)
                <a class="button-secondary" href="{{ route('dashboard') }}">Ви записані · Мої заявки</a>
            @elseif (!$gameSession->starts_at->isFuture())
                <p>Запис закрито. Сесія вже почалася.</p>
            @elseif ($gameSession->active_bookings_count >= $gameSession->capacity)
                <p>Усі місця зайняті.</p>
            @else
                @guest
                    <a class="button-primary" href="{{ route('login') }}">Увійти для запису</a>
                @endguest
            @endif
        </div>
    </article>
    @php($canBook = auth()->check() && !$booked && $gameSession->starts_at->isFuture() && $gameSession->active_bookings_count < $gameSession->capacity)
    <section class="mt-8" aria-labelledby="roster-heading">
        <h2 id="roster-heading" class="text-2xl font-bold">Склад сесії та ролі</h2>
        <form method="post" action="{{ route('bookings.store', $gameSession) }}" class="mt-4">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ($teams as $team => $positions)
                    <fieldset class="panel">
                        <legend class="px-2 text-lg font-semibold">{{ $team }}</legend>
                        <ul class="divide-y divide-zinc-800">
                            @foreach ($positions as $position)
                                @php($open = $position['available'] > 0 && $gameSession->active_bookings_count < $gameSession->capacity && $gameSession->starts_at->isFuture())
                                <li class="py-3">
                                    <label class="flex items-center gap-3">
                                        @if ($canBook && $open)
                                            <input class="accent-lime-300" type="radio" name="roster_position" value="{{ $position['key'] }}" @checked(old('roster_position') === $position['key']) required>
                                        @endif
                                        <span>{{ $position['role'] }}</span>
                                        <span class="ml-auto text-sm text-zinc-400">{{ $open ? 'Вільно: '.$position['available'] : 'Недоступно' }}</span>
                                    </label>
                                </li>
                            @endforeach
                        </ul>
                    </fieldset>
                @endforeach
            </div>
            @if ($canBook)
                <button class="button-primary mt-4">Забронювати роль</button>
            @endif
        </form>
    </section>
@endsection
