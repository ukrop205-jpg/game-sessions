<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $oldId = DB::table('categories')->where('name', 'Deep Rock Galactic')->value('id');
            $warnoId = DB::table('categories')->where('name', 'WARNO')->value('id');

            if ($oldId && $warnoId) {
                DB::table('game_sessions')->where('category_id', $oldId)->update(['category_id' => $warnoId]);
                DB::table('categories')->where('id', $oldId)->delete();
            } elseif ($oldId) {
                DB::table('categories')->where('id', $oldId)->update(['name' => 'WARNO']);
            }

            $squads = [
                'Вечір для новачків', 'Печерна експедиція', 'Спільна місія',
                'Вечір спільноти', 'Зустріч шахтарів', 'Спільний сценарій',
                'Зустріч вихідного дня', 'Місія спільноти',
            ];
            $platoons = [
                'Кооперативна зустріч', 'Суботній збір', 'Пошук ресурсів',
                'Знайомство з грою', 'Недільна гра', 'Кришталева печера', 'Нова кампанія',
            ];

            DB::table('game_sessions')->whereIn('title', $squads)->whereIn('capacity', [2, 8])->update(['capacity' => 9]);
            DB::table('game_sessions')->whereIn('title', $platoons)->where('capacity', 8)->update(['capacity' => 27]);
        });
    }

    public function down(): void
    {
        // Keep session capacities and category assignments selected by administrators.
    }
};
