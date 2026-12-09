@extends('layouts.app')

@section('title', 'Вхід')

@section('content')
    <section class="panel mx-auto max-w-md">
        <h1 class="text-3xl font-bold">Вхід</h1>
        <form method="post" action="{{ route('login') }}" class="mt-6 grid gap-4">
            @csrf
            <label class="grid gap-2">Електронна пошта
                <input class="field" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
            </label>
            <label class="grid gap-2">Пароль
                <input class="field" type="password" name="password" required autocomplete="current-password">
            </label>
            <button class="button-primary">Увійти</button>
        </form>
    </section>
@endsection
