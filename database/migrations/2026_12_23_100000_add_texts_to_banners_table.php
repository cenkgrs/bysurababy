<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->string('subtitle', 191)->nullable()->after('title');
            $table->string('button', 40)->nullable()->after('subtitle');
            $table->string('text_style', 10)->default('none')->after('button');
        });
    }

    public function down(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->dropColumn(['subtitle', 'button', 'text_style']);
        });
    }
};
