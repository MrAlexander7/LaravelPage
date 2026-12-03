@extends('layouts.app')

@section('title', 'Контакти - Unix_system')

@section('content')
<main class="page-container contact-page">
    <section class="surface-card contact-intro">
        <div class="section-header">
            <span class="manual-label">CONTACT(5)</span>
            <h1>Контакти</h1>
        </div>
        <p>Маєте запитання щодо матеріалів сайту або досвіду роботи з Unix і дистрибутивами Linux? Залиште повідомлення через форму нижче або напишіть на <a href="mailto:admin@unix-system.local">admin@unix-system.local</a>.</p>
    </section>

    @if (session('status'))
        <div class="status-banner" role="status">
            {{ session('status') }}
        </div>
    @endif

    @if ($submittedMessage)
        <section id="submitted-result" class="surface-card submitted-result" aria-label="Надіслане повідомлення">
            <div class="section-header">
                <h2>Надіслане повідомлення #{{ $submittedMessage->id }}</h2>
            </div>
            <dl class="submitted-meta">
                <div>
                    <dt>Автор</dt>
                    <dd>{{ $submittedMessage->name }}</dd>
                </div>
                <div>
                    <dt>Електронна пошта</dt>
                    <dd>{{ $submittedMessage->email }}</dd>
                </div>
                <div>
                    <dt>Улюблений дистрибутив</dt>
                    <dd>{{ $submittedMessage->favorite_distro }}</dd>
                </div>
                @if ($submittedMessage->ip_address)
                    <div>
                        <dt>IP-адреса</dt>
                        <dd>{{ $submittedMessage->ip_address }}</dd>
                    </div>
                @endif
                <div>
                    <dt>Дата</dt>
                    <dd>{{ $submittedMessage->created_at?->format('d.m.Y H:i') }}</dd>
                </div>
            </dl>
            <p class="submitted-body">{{ $submittedMessage->message }}</p>
        </section>
    @endif

    <section class="surface-card contact-card">
        <div class="section-header">
            <h2>Форма зворотного зв'язку</h2>
        </div>
        <form id="contact-form" method="POST" action="{{ route('contact.store') }}">
            @csrf

            <div class="form-field">
                <label for="name">Ім'я</label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name') }}"
                    maxlength="100"
                    required
                >
                @error('name')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-field">
                <label for="email">Електронна пошта</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email') }}"
                    maxlength="150"
                    required
                >
                @error('email')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-field">
                <label for="favorite_distro">Улюблений дистрибутив</label>
                <select id="favorite_distro" name="favorite_distro" required>
                    <option value="">Оберіть дистрибутив</option>
                    @foreach ($allowedDistros as $distro)
                        <option value="{{ $distro }}" @selected(old('favorite_distro') === $distro)>{{ $distro }}</option>
                    @endforeach
                </select>
                @error('favorite_distro')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-field">
                <label for="message">Повідомлення</label>
                <textarea
                    id="message"
                    name="message"
                    maxlength="1000"
                    required
                >{{ old('message') }}</textarea>
                @error('message')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <button type="submit" class="btn-primary contact-submit">Надіслати повідомлення</button>
        </form>
    </section>

    <section class="surface-card latest-messages-section">
        <div class="section-header">
            <h2>Останні повідомлення</h2>
        </div>
        <div id="latest-messages-list">
            @if ($latestMessages->isEmpty())
                <p class="latest-messages-empty">Повідомлень поки що немає.</p>
            @else
                <ul class="latest-messages-list">
                    @foreach ($latestMessages as $item)
                        <li class="latest-message-item">
                            <div class="latest-message-header">
                                <span class="latest-message-author">{{ $item->name }}</span>
                                <span class="latest-message-meta">{{ $item->favorite_distro }} · {{ $item->created_at?->format('d.m.Y H:i') }}</span>
                            </div>
                            <p class="latest-message-text">{{ $item->message }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>
</main>
@endsection
