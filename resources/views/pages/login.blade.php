@extends('layouts.app')

@section('title', 'Вхід - Unix_system')

@section('content')
<main class="page-container login-page">
    <section class="surface-card login-card">
        <div class="section-header">
            <span class="manual-label">AUTH(1)</span>
            <h1>Вхід на сайт</h1>
        </div>
        <p class="login-lead">Демонстраційна форма перевірки облікових даних</p>

        @if (session('login_status'))
            <div class="status-banner" role="status">
                {{ session('login_status') }}
            </div>
        @endif

        <form action="{{ route('login.attempt') }}" method="POST">
            @csrf
            <div class="form-field">
                <label for="email">Електронна пошта</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email') }}"
                    placeholder="name@example.com"
                    required
                >
                @error('email')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-field">
                <label for="password">Пароль</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Щонайменше 6 символів"
                    required
                >
                @error('password')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <button type="submit" class="btn-primary login-submit">Увійти</button>
        </form>
    </section>
</main>
@endsection
