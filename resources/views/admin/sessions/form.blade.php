@extends('layouts.app')

@section('title', 'Форма сесії')

@section('content')
    <a class="text-lime-300" href="{{ route('admin.sessions.index') }}">← До адмінпанелі</a>
    <section class="panel mt-4 max-w-2xl">
        <h1 class="text-3xl font-bold">{{ $gameSession->exists ? 'Редагувати сесію' : 'Створити сесію' }}</h1>
        <form method="post" enctype="multipart/form-data" class="mt-6 grid gap-4"
              action="{{ $gameSession->exists ? route('admin.sessions.update', $gameSession) : route('admin.sessions.store') }}">
            @csrf
            @if ($gameSession->exists)
                @method('PUT')
            @endif
            <label class="grid gap-2">Назва
                <input class="field" name="title" value="{{ old('title', $gameSession->title) }}" required maxlength="255">
            </label>
            <label class="grid gap-2">Гра
                <select class="field" name="category_id" required>
                    <option value="">Оберіть гру</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) old('category_id', $gameSession->category_id) === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="grid gap-2">Опис
                <textarea class="field" name="description" rows="5" required maxlength="10000">{{ old('description', $gameSession->description) }}</textarea>
            </label>
            <label class="grid gap-2">Дата й час
                <input class="field" type="datetime-local" name="starts_at" value="{{ old('starts_at', $gameSession->starts_at?->format('Y-m-d\TH:i')) }}" required>
            </label>
            <label class="grid gap-2">Кількість місць
                <input class="field" type="number" name="capacity" value="{{ old('capacity', $gameSession->capacity ?? 9) }}" min="1" max="10000" list="formation-sizes" required>
                <datalist id="formation-sizes">
                    <option value="9">Відділення</option>
                    <option value="27">Взвод</option>
                </datalist>
            </label>
            @if ($gameSession->image_path)
                <img class="max-w-48 rounded-lg" src="{{ route('sessions.image', $gameSession) }}" alt="Поточне зображення сесії">
            @endif
            <label class="grid gap-2">Зображення (JPEG, PNG або WebP, до 4 МБ)
                <input class="field" type="file" name="image" accept="image/jpeg,image/png,image/webp">
            </label>
            <button class="button-primary justify-self-start">Зберегти</button>
        </form>
    </section>
@endsection
