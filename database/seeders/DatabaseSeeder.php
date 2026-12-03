<?php

namespace Database\Seeders;

use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (User::query()->where('email', 'test@example.com')->doesntExist()) {
            User::factory()->create([
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);
        }

        if (ContactMessage::query()->count() === 0) {
            $messages = [
                [
                    'name' => 'Олена Ковальчук',
                    'email' => 'olena.kovalchuk@example.com',
                    'favorite_distro' => 'Debian',
                    'message' => 'Користуюся Debian Stable на домашньому сервері вже четвертий рік. Оновлення пакетів приходять без сюрпризів, а документація допомагає швидко налаштувати systemd і мережу.',
                    'ip_address' => '127.0.0.1',
                ],
                [
                    'name' => 'Тарас Мельник',
                    'email' => 'taras.melnyk@example.com',
                    'favorite_distro' => 'Arch Linux',
                    'message' => 'На робочому ноутбуці тримаю Arch Linux через свіжі версії компіляторів і зрозумілий pacman. Найбільше виручає Arch Wiki, коли треба розібратися з драйверами Wi-Fi або PipeWire.',
                    'ip_address' => '127.0.0.1',
                ],
                [
                    'name' => 'Ірина Савченко',
                    'email' => 'iryna.savchenko@example.com',
                    'favorite_distro' => 'Fedora',
                    'message' => 'Перейшла на Fedora Workstation після кількох років на Ubuntu. Подобається, що SELinux увімкнений одразу з коробки, а нове ядро добре працює з моїм зовнішнім монітором.',
                    'ip_address' => '127.0.0.1',
                ],
                [
                    'name' => 'Максим Бондар',
                    'email' => 'maksym.bondar@example.com',
                    'favorite_distro' => 'FreeBSD',
                    'message' => 'Вивчаю FreeBSD для файлового сховища на базі ZFS. Утиліта pkg і поділ базової системи та портів роблять адміністрування дуже передбачуваним.',
                    'ip_address' => '127.0.0.1',
                ],
            ];

            foreach ($messages as $payload) {
                ContactMessage::query()->create($payload);
            }
        }
    }
}
