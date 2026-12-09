@extends('layouts.app')

@section('title', 'Реєстрація')

@section('content')
    <section class="panel mx-auto max-w-md">
        <h1 class="text-3xl font-bold">Реєстрація</h1>
        <form method="post" action="{{ route('register') }}" class="mt-6 grid gap-4">
            @csrf
            <label class="grid gap-2">Ім’я
                <input class="field" name="name" value="{{ old('name') }}" required autocomplete="name">
            </label>
            <label class="grid gap-2">Електронна пошта
                <input class="field" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
            </label>
            <label class="grid gap-2">Пароль
                <input class="field" type="password" name="password" required autocomplete="new-password" minlength="8" maxlength="72">
            </label>
            <label class="grid gap-2">Підтвердьте пароль
                <input class="field" type="password" name="password_confirmation" required autocomplete="new-password">
            </label>
            <button class="button-primary">Створити акаунт</button>
        </form>
    </section>
@endsection
