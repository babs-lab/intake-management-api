<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('holidays', function ($table) {
            $table->id();
            $table->date('date');
            $table->string('name');
            $table->string('name_en');
            $table->timestamps();

            $table->unique('date');
        });

        $defaultHolidays = [
            ['date' => '2026-01-01', 'name' => 'Nouvel An', 'name_en' => 'New Year'],
            ['date' => '2026-04-13', 'name' => 'Lundi de Pâques', 'name_en' => 'Easter Monday'],
            ['date' => '2026-05-01', 'name' => 'Fête du Travail', 'name_en' => 'Labour Day'],
            ['date' => '2026-05-08', 'name' => 'Victoire 1945', 'name_en' => 'Victory Day'],
            ['date' => '2026-05-19', 'name' => 'Ascension', 'name_en' => 'Ascension Day'],
            ['date' => '2026-06-01', 'name' => 'Pentecôte', 'name_en' => 'Whit Monday'],
            ['date' => '2026-07-14', 'name' => 'Fête Nationale', 'name_en' => 'Bastille Day'],
            ['date' => '2026-08-15', 'name' => 'Assomption', 'name_en' => 'Assumption'],
            ['date' => '2026-11-01', 'name' => 'Toussaint', 'name_en' => 'All Saints Day'],
            ['date' => '2026-11-11', 'name' => 'Armistice 1918', 'name_en' => 'Armistice Day'],
            ['date' => '2026-12-25', 'name' => 'Noël', 'name_en' => 'Christmas'],
            ['date' => '2026-12-26', 'name' => 'Saint Etienne', 'name_en' => 'St. Stephen\'s Day'],
        ];

        foreach ($defaultHolidays as $holiday) {
            DB::table('holidays')->insert(array_merge($holiday, ['created_at' => now(), 'updated_at' => now()]));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('holidays');
    }
};