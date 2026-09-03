<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cms_banners', function (Blueprint $table) {
            $table->string('badge')->nullable()->after('subtitle');
            $table->text('note')->nullable()->after('badge');
            $table->string('media_type')->default('image')->after('note');
            $table->string('video_path')->nullable()->after('image_path');
            $table->string('video_url')->nullable()->after('video_path');
            $table->unsignedSmallInteger('duration')->nullable()->after('video_url');
            $table->string('button_text')->nullable()->after('link_url');
            $table->string('button2_text')->nullable()->after('button_text');
            $table->string('button2_url')->nullable()->after('button2_text');
        });
    }

    public function down(): void
    {
        Schema::table('cms_banners', function (Blueprint $table) {
            $table->dropColumn([
                'badge',
                'note',
                'media_type',
                'video_path',
                'video_url',
                'duration',
                'button_text',
                'button2_text',
                'button2_url',
            ]);
        });
    }
};
