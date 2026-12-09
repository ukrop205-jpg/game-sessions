@extends('layouts.app')

@section('title', 'Головна')

@section('content')
    <section class="rounded-3xl border border-zinc-800 bg-gradient-to-br from-zinc-900 to-lime-950 px-8 py-16 sm:px-14">
        <h1 class="max-w-2xl text-5xl font-bold tracking-tight sm:text-6xl">Ігрові сесії</h1>
        <p class="mt-5 max-w-xl text-lg text-zinc-300">Знайди зустріч у Squad, Arma 3 або Deep Rock Galactic і забронюй місце в команді.</p>
        <a class="button-primary mt-8" href="{{ route('sessions.index') }}">Відкрити каталог</a>
    </section>
@endsection
