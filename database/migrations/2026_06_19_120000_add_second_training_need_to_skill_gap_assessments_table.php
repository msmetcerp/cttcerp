<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skill_gap_assessments', function (Blueprint $table) {
            $table->text('second_training_need')->nullable()->after('training_needs');
        });

        // Legacy rows stored both training-need fields in `training_needs`
        // joined by a single newline. Split on the FIRST newline so the
        // second box keeps everything after it (previously only the first
        // line survived on reload).
        DB::table('skill_gap_assessments')
            ->select('id', 'training_needs')
            ->whereNotNull('training_needs')
            ->orderBy('id')
            ->chunkById(200, function ($rows): void {
                foreach ($rows as $row) {
                    $value = (string) $row->training_needs;

                    if (! str_contains($value, "\n")) {
                        continue;
                    }

                    [$first, $second] = explode("\n", $value, 2);

                    DB::table('skill_gap_assessments')
                        ->where('id', $row->id)
                        ->update([
                            'training_needs' => $first,
                            'second_training_need' => $second,
                        ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('skill_gap_assessments', function (Blueprint $table) {
            $table->dropColumn('second_training_need');
        });
    }
};
