@extends('layouts.app')

@section('title', 'Адмінпанель')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-4xl font-bold">Адмінпанель</h1>
        <a class="button-primary" href="{{ route('admin.sessions.create') }}">Створити сесію</a>
    </div>
    <dl class="my-6 grid gap-4 sm:grid-cols-4">
        @foreach (['Усього сесій' => $sessions->total(), 'Опубліковано' => $published, 'Активних заявок' => $active, 'Скасовано заявок' => $cancelled] as $label => $value)
            <div class="panel"><dt>{{ $label }}</dt><dd class="mt-2 text-3xl font-bold text-lime-300">{{ $value }}</dd></div>
        @endforeach
    </dl>
    @php($labels = ['draft' => 'Чернетка', 'published' => 'Опублікована', 'archived' => 'Архівна'])
    <div class="grid gap-4">
        @forelse ($sessions as $gameSession)
            <article class="panel flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-bold">{{ $gameSession->title }}</h2>
                    <p class="text-sm text-zinc-300">{{ $gameSession->category->name }} · {{ $labels[$gameSession->status] }} · {{ $gameSession->active_bookings_count }}/{{ $gameSession->capacity }} місць зайнято</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a class="button-secondary" href="{{ route('admin.sessions.edit', $gameSession) }}">Редагувати</a>
                    <a class="button-secondary" href="{{ route('admin.sessions.bookings', $gameSession) }}">Заявки ({{ $gameSession->bookings_count }})</a>
                    @if ($gameSession->status !== 'published')
                        <form method="post" action="{{ route('admin.sessions.publish', $gameSession) }}">
                            @csrf
                            @method('PATCH')
                            <button class="button-secondary">Опублікувати</button>
                        </form>
                    @endif
                    @if ($gameSession->status !== 'archived')
                        <form method="post" action="{{ route('admin.sessions.archive', $gameSession) }}">
                            @csrf
                            @method('PATCH')
                            <button class="button-secondary">Архівувати</button>
                        </form>
                    @endif
                    @if (!$gameSession->bookings_count)
                        <form method="post" action="{{ route('admin.sessions.destroy', $gameSession) }}" data-confirm="Видалити цю сесію?">
                            @csrf
                            @method('DELETE')
                            <button class="button-secondary text-red-300">Видалити</button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <p>Сесій ще немає.</p>
        @endforelse
    </div>
    <div class="mt-6">{{ $sessions->links() }}</div>
@endsection
