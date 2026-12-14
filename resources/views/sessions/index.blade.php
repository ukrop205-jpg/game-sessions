@extends('layouts.app')

@section('title', 'Каталог сесій')

@section('content')
    <h1 class="text-4xl font-bold">Каталог сесій</h1>

    <form method="get" action="{{ route('sessions.index') }}" class="panel mt-6 grid gap-4 sm:grid-cols-4 sm:items-end">
        <label class="grid gap-2">Пошук за назвою
            <input class="field" type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100">
        </label>
        <label class="grid gap-2">Гра
            <select class="field" name="category">
                <option value="">Усі ігри</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) ($filters['category'] ?? '') === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="grid gap-2">Дата
            <input class="field" type="date" name="date" value="{{ $filters['date'] ?? '' }}">
        </label>
        <div class="flex flex-wrap items-center gap-3">
            <button class="button-primary">Застосувати</button>
            <a class="text-sm text-zinc-300 underline" href="{{ route('sessions.index') }}">Скинути</a>
        </div>
    </form>

    <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($sessions as $gameSession)
            <article class="panel flex flex-col gap-3">
                @if ($gameSession->image_path)
                    <img class="aspect-video w-full rounded-lg object-cover" src="{{ route('sessions.image', $gameSession) }}" alt="" loading="lazy">
                @endif
                <p class="text-sm text-lime-300">{{ $gameSession->category->name }}</p>
                <h2 class="text-xl font-semibold"><a class="hover:underline" href="{{ route('sessions.show', $gameSession) }}">{{ $gameSession->title }}</a></h2>
                <p class="text-sm text-zinc-300">{{ $gameSession->starts_at->format('d.m.Y, H:i') }} · {{ \App\Models\Roster::format($gameSession->capacity) }} · {{ $gameSession->active_bookings_count }}/{{ $gameSession->capacity }} гравців</p>
            </article>
        @empty
            <p>За цими фільтрами сесій немає.</p>
        @endforelse
    </div>
    <div class="mt-8">{{ $sessions->links() }}</div>
@endsection
