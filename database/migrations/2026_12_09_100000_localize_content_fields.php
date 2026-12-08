<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Bilingual content fields — Arabic is required (primary), English optional.
// Existing single-language columns become *_ar; nullable *_en is added.
return new class extends Migration
{
    private array $map = [
        'tbljobs' => ['title', 'location', 'description', 'requirements'],
        'projects' => ['title', 'location', 'description'],
        'courses' => ['title', 'summary', 'description', 'outcomes'],
        'lessons' => ['title', 'content'],
        'course_sessions' => ['title', 'location'],
        'course_cohorts' => ['name'],
        'quizzes' => ['title'],
        'quiz_questions' => ['question', 'options'],
    ];

    public function up(): void
    {
        foreach ($this->map as $table => $cols) {
            Schema::table($table, function (Blueprint $t) use ($cols) {
                foreach ($cols as $c) {
                    $t->renameColumn($c, "{$c}_ar");
                }
            });
            Schema::table($table, function (Blueprint $t) use ($cols) {
                foreach ($cols as $c) {
                    $c === 'options'
                        ? $t->json("{$c}_en")->nullable()
                        : $t->text("{$c}_en")->nullable();
                }
            });
            // Existing content is English → seed the _en columns from _ar.
            foreach ($cols as $c) {
                DB::table($table)->update(["{$c}_en" => DB::raw("`{$c}_ar`")]);
            }
        }
    }

    public function down(): void
    {
        foreach ($this->map as $table => $cols) {
            Schema::table($table, function (Blueprint $t) use ($cols) {
                $t->dropColumn(array_map(fn ($c) => "{$c}_en", $cols));
            });
            Schema::table($table, function (Blueprint $t) use ($cols) {
                foreach ($cols as $c) {
                    $t->renameColumn("{$c}_ar", $c);
                }
            });
        }
    }
};
