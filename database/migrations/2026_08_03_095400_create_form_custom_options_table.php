<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('form_custom_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_id')->constrained('forms')->cascadeOnDelete();
            $table->string('field_key');
            $table->string('source_table');
            $table->string('source_column');
            $table->string('value');
            $table->string('label');
            $table->foreignId('centre_id')->nullable()->constrained('centres')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['form_id', 'field_key', 'value'], 'form_custom_options_unique_value');
            $table->index(['source_table', 'value']);
            $table->index(['centre_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('form_custom_options');
    }
};
