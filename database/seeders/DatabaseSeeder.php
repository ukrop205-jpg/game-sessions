<?php

namespace Database\Seeders;

use App\Models\{Booking, Category, GameSession, Roster, User};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\{DB, Hash};

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            return;
        }

        DB::transaction(function () {
            $games = collect(['Squad', 'Arma 3', 'WARNO'])->map(function ($name) {
                $category = Category::where('name', $name)->first() ?? new Category;
                $category->name = $name;
                $category->save();

                return $category;
            });

            $users = collect([
                ['Адміністратор', 'admin@example.test', true],
                ['Олена', 'olena@example.test', false],
                ['Максим', 'maksym@example.test', false],
            ])->map(function ($account) {
                [$name, $email, $isAdmin] = $account;
                $user = User::where('email', $email)->first();

                if ($user) {
                    return $user;
                }

                $user = new User;
                $user->name = $name;
                $user->email = $email;
                $user->is_admin = $isAdmin;
                $user->password = Hash::make('DemoSessions2026!');
                $user->save();

                return $user;
            });

            $titles = [
                'Вечір для новачків', 'Кооперативна зустріч', 'Печерна експедиція',
                'Суботній збір', 'Спільна місія', 'Пошук ресурсів',
                'Вечір спільноти', 'Знайомство з грою', 'Зустріч шахтарів',
                'Недільна гра', 'Спільний сценарій', 'Кришталева печера',
                'Зустріч вихідного дня', 'Нова кампанія', 'Місія спільноти',
            ];

            foreach ($titles as $index => $title) {
                $session = GameSession::firstOrCreate(['title' => $title], [
                    'category_id' => $games[$index % 3]->id,
                    'description' => 'Демонстраційна ігрова зустріч. Приєднуйтеся до команди в зазначений час.',
                    'starts_at' => today()->addDays($index + 1)->setTime(19, 0),
                    'capacity' => $index % 2 === 0 ? Roster::SQUAD_SIZE : Roster::PLATOON_SIZE,
                    'status' => $index < 12 ? 'published' : ($index === 14 ? 'archived' : 'draft'),
                ]);

                if ($index >= 6) {
                    continue;
                }

                foreach ($users->slice(1) as $user) {
                    if ($session->bookings()->where('user_id', $user->id)->exists()) {
                        continue;
                    }

                    $booking = new Booking;
                    $booking->user()->associate($user);
                    $booking->roster_position = $user->email === 'olena@example.test' ? 'alpha-medic' : 'alpha-gunner';
                    $booking->cancelled_at = $index === 5 ? now() : null;
                    $session->bookings()->save($booking);
                }
            }
        });
    }
}
