@extends('layouts.app')

@section('title', 'Unix_system')

@php
    $distroMeta = [
        'Manjaro' => ['family' => 'Arch', 'year' => '2011'],
        'Ubuntu' => ['family' => 'Debian', 'year' => '2004'],
        'Arch Linux' => ['family' => 'Незалежний', 'year' => '2002'],
        'Debian' => ['family' => 'Незалежний', 'year' => '1993'],
        'Fedora' => ['family' => 'Red Hat', 'year' => '2003'],
        'openSUSE' => ['family' => 'SUSE', 'year' => '2005'],
        'CentOS' => ['family' => 'RHEL', 'year' => '2004'],
        'Red Hat Enterprise Linux' => ['family' => 'Комерційний', 'year' => '2000'],
    ];
@endphp

@section('content')
<main class="page-container">
    <section class="banner">
        <div class="banner-text">
            <span class="manual-label">UNIX(1)</span>
            <h1>Unix_system</h1>
            <p class="banner-subtitle">Довідник про історію Unix, стандарт POSIX та сучасні дистрибутиви Linux</p>
            <div class="banner-actions">
                <a href="#catalog" class="btn-primary">Переглянути дистрибутиви</a>
                <a href="#unix-history" class="btn-secondary">Читати історію</a>
            </div>
        </div>
        <figure class="banner-media">
            <div class="banner-plate">
                <img src="{{ asset('images/banner.png') }}" alt="Банер Unix_system" class="banner-img">
            </div>
            <figcaption class="banner-caption">Рис. 01 · Родина систем UNIX та Linux</figcaption>
        </figure>
    </section>

    <section class="catalog-section" id="catalog">
        <div class="section-header">
            <h2>Системи</h2>
        </div>
        <ul class="catalog-grid">
            @foreach ($systems as $system)
                @php
                    $meta = $distroMeta[$system['name']] ?? ['family' => 'Linux', 'year' => '—'];
                @endphp
                <li class="distro-card">
                    <div class="distro-logo-well">
                        <img src="{{ asset($system['image']) }}" alt="{{ $system['name'] }}" class="distro-logo">
                    </div>
                    <div class="distro-info">
                        <a href="{{ $system['url'] }}" target="_blank" rel="noopener noreferrer" class="distro-link">
                            <span>{{ $system['name'] }}</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M7 17L17 7"></path>
                                <path d="M7 7h10v10"></path>
                            </svg>
                        </a>
                        <p class="distro-meta">{{ $meta['family'] }} · {{ $meta['year'] }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
    </section>

    <section class="article-controls-grid" id="unix-history">
        <article class="Main">
            <div class="section-header">
                <h2>Unix системи</h2>
            </div>
            <p>Unix створили у 1969 році в лабораторіях AT&amp;T Bell Laboratories Кен Томпсон, Денніс Рітчі та їхні колеги. Першу версію написали на асемблері для мінікомп'ютера PDP-7 компанії Digital Equipment Corporation. Це багатозадачна й багатокористувацька операційна система.</p>
            <p>На початку 1970-х років систему переписали мовою програмування C, яку також створили у Bell Labs. Завдяки цьому Unix стало простіше переносити на нові архітектури процесорів без переписування всього коду з нуля.</p>

            <h3>Історія</h3>
            <p>Автори Unix заклали кілька простих правил: система працює з файлами та пристроями через спільний інтерфейс, а невеликі утиліти виконують по одному завданню і поєднуються через конвеєри. Такий підхід спростив автоматизацію та написання скриптів.</p>

            <h3>Поширення UNIX</h3>
            <p>У 1970-х роках AT&amp;T через антимонопольні обмеження не могла продавати програмне забезпечення як окремий бізнес, тому надавала початковий код університетам за символічну плату. Найактивніше систему розвивали в Каліфорнійському університеті в Берклі, де з'явилася гілка BSD з підтримкою мережевого стека TCP/IP та новими системними утилітами.</p>

            <h3>UNIX у комерційному світі</h3>
            <p>У 1980-х роках технологічні компанії почали випускати власні комерційні версії Unix для робочих станцій і серверів, серед яких SunOS, Solaris, IBM AIX та HP-UX. Щоб програми залишалися сумісними між різними реалізаціями, у 1988 році затвердили стандарт POSIX.</p>

            <h3>Розвиток альтернатив</h3>
            <p>На початку 1990-х років з'явилися відкриті Unix-подібні системи. У 1991 році Лінус Торвальдс опублікував першу версію ядра Linux, яке разом з інструментами проєкту GNU стало основою для сучасних дистрибутивів. Паралельно вільні гілки BSD продовжили розвиватися як FreeBSD, OpenBSD та NetBSD.</p>

            <h3>Сучасне використання</h3>
            <p>Архітектура Unix досі лежить в основі більшості серверних операційних систем, мережевого обладнання, macOS та мобільної платформи Android.</p>
        </article>

        <aside class="home-sidebar">
            <section class="control-panel">
                <div class="section-header">
                    <h2>Панель керування стилями</h2>
                </div>

                <div class="control-group">
                    <button type="button" class="btn-secondary control-btn" onclick="changeTextColor('red')">Змінити колір тексту на червоний</button>
                    <button type="button" class="btn-secondary control-btn" onclick="toggleBackgroundColor()">Змінити колір фону</button>
                </div>

                <div class="control-field">
                    <label for="font-size-selector">Розмір шрифту</label>
                    <select id="font-size-selector" onchange="changeFontSize()">
                        <option value="16px">16px</option>
                        <option value="18px">18px</option>
                        <option value="20px">20px</option>
                    </select>
                </div>

                <div class="control-field">
                    <label for="width-slider">Ширина блоку</label>
                    <input type="range" id="width-slider" min="300" max="800" value="600" onchange="changeWidth()">
                </div>

                <div class="control-field">
                    <label for="custom-css">Власний CSS</label>
                    <input type="text" id="custom-css" placeholder="Введіть CSS-правила" oninput="applyCustomCSS()">
                </div>
            </section>

            <section class="ip-section">
                <div class="section-header">
                    <h2>Ваша IP-адреса</h2>
                </div>
                <p id="ip-display" class="ip-value">Ваша IP-адреса: {{ $clientIp }}</p>
            </section>
        </aside>
    </section>
</main>
@endsection

@push('scripts')
    <script src="{{ asset('scripts/fetch.js') }}"></script>
@endpush
