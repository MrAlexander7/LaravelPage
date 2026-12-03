@extends('layouts.app')

@section('title', 'Про нас - Unix_system')

@section('content')
<main class="page-container page-narrow">
    <article class="Main">
        <div class="section-header">
            <span class="manual-label">ABOUT(7)</span>
            <h1>Про нас</h1>
        </div>
        <p>Цей сайт створив студент групи КН-23 для вивчення та систематизації матеріалів про операційні системи родини Unix і дистрибутиви Linux.</p>
        <p>Тут зібрано короткий огляд історії Unix, посилання на офіційні сайти популярних дистрибутивів та інтерактивні приклади роботи з браузерним DOM.</p>

        <dl class="spec-list">
            <div>
                <dt>Розділи довідника</dt>
                <dd>Історія створення у Bell Labs, гілки BSD та POSIX, каталог дистрибутивів Linux</dd>
            </div>
            <div>
                <dt>Інтерактивні приклади</dt>
                <dd>Керування стилями сторінки через DOM API, запит IP-адреси та форма зворотного зв'язку</dd>
            </div>
        </dl>
    </article>
</main>
@endsection
