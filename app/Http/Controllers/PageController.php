<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function home(Request $request): View
    {
        $systems = [
            ['name' => 'Manjaro', 'url' => 'https://manjaro.org/', 'image' => 'images/OIP (1).jpg'],
            ['name' => 'Ubuntu', 'url' => 'https://ubuntu.com/', 'image' => 'images/OIP (2).jpg'],
            ['name' => 'Arch Linux', 'url' => 'https://archlinux.org/', 'image' => 'images/OIP.jpg'],
            ['name' => 'Debian', 'url' => 'https://www.debian.org/', 'image' => 'images/OIP (3).jpg'],
            ['name' => 'Fedora', 'url' => 'https://fedoraproject.org/', 'image' => 'images/fedora.png'],
            ['name' => 'openSUSE', 'url' => 'https://www.opensuse.org/', 'image' => 'images/opensuse.jpg'],
            ['name' => 'CentOS', 'url' => 'https://www.centos.org/', 'image' => 'images/centos.png'],
            [
                'name' => 'Red Hat Enterprise Linux',
                'url' => 'https://www.redhat.com/en/technologies/linux-platforms/enterprise-linux',
                'image' => 'images/redhat.jpg',
            ],
        ];

        return view('pages.home', [
            'clientIp' => $request->ip() ?? '127.0.0.1',
            'systems' => $systems,
        ]);
    }

    public function about(): View
    {
        return view('pages.about');
    }

    public function login(): View
    {
        return view('pages.login');
    }

    public function loginAttempt(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            [
                'email' => ['required', 'email'],
                'password' => ['required', 'string', 'min:6'],
            ],
            [
                'email.required' => 'Вкажіть електронну пошту.',
                'email.email' => 'Введіть коректну електронну адресу.',
                'password.required' => 'Введіть пароль.',
                'password.string' => 'Пароль має бути рядком.',
                'password.min' => 'Пароль має містити щонайменше 6 символів.',
            ]
        );

        return redirect()
            ->route('login')
            ->with('login_status', 'Дані форми перевірено. Авторизація працює у демонстраційному режимі для ' . $validated['email'] . '.');
    }
}
