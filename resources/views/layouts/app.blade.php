<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | Ігрові сесії</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-zinc-950 text-zinc-100">
    <header class="border-b border-zinc-800">
        <nav aria-label="Головне меню" class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-6 gap-y-3 px-6 py-5 text-sm">
            <a class="font-bold text-lime-300" href="{{ route('home') }}">Ігрові сесії</a>
            <a href="{{ route('sessions.index') }}">Каталог</a>
            <a href="{{ route('tools.squad') }}">Калькулятор Squad</a>
            <a href="{{ route('tools.arma') }}">Друг Arma</a>
            @auth
                <a href="{{ route('dashboard') }}">Мої заявки</a>
                @can('admin')
                    <a href="{{ route('admin.sessions.index') }}">Адмінпанель</a>
                @endcan
                <form class="sm:ml-auto" method="post" action="{{ route('logout') }}">
                    @csrf
                    <button class="button-secondary">Вийти</button>
                </form>
            @else
                <a class="sm:ml-auto" href="{{ route('login') }}">Увійти</a>
                <a class="button-primary" href="{{ route('register') }}">Реєстрація</a>
            @endauth
        </nav>
    </header>

    <main class="mx-auto max-w-6xl px-6 py-12">
        @if (session('status'))
            <p role="status" class="mb-6 rounded-lg border border-lime-900 bg-lime-950 px-4 py-3 text-lime-100">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <ul role="alert" class="mb-6 list-inside list-disc rounded-lg border border-red-900 bg-red-950 px-4 py-3 text-red-100">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        @endif
        @yield('content')
    </main>
</body>
</html>
