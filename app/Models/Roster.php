<?php

namespace App\Models;

final class Roster
{
    public const SQUAD_SIZE = 9;

    public const PLATOON_SIZE = 27;

    public static function format(int $capacity): string
    {
        return $capacity >= self::PLATOON_SIZE ? 'Взвод' : 'Відділення';
    }

    public static function positions(int $capacity): array
    {
        $teams = $capacity >= self::PLATOON_SIZE
            ? ['alpha' => '1-ше відділення', 'bravo' => '2-ге відділення', 'charlie' => '3-тє відділення']
            : ['alpha' => 'Відділення'];
        $positions = [];
        $teamCount = count($teams);

        foreach ($teams as $key => $name) {
            $teamSize = intdiv($capacity, $teamCount) + (array_search($key, array_keys($teams), true) < $capacity % $teamCount ? 1 : 0);
            foreach ([
                'leader' => ['Командир відділення', 1],
                'medic' => ['Медик', 1],
                'gunner' => ['Кулеметник', 1],
                'rifleman' => ['Стрілець', max(1, $teamSize - 3)],
            ] as $roleKey => [$role, $limit]) {
                $positions[$key.'-'.$roleKey] = ['team' => $name, 'role' => $role, 'limit' => $limit];
            }
        }

        return $positions;
    }

    public static function equivalentPositions(string $key, int $capacity): array
    {
        if ($capacity >= self::PLATOON_SIZE) {
            return [$key];
        }

        return [$key, str_replace('alpha-', 'bravo-', $key), str_replace('alpha-', 'charlie-', $key)];
    }
}
