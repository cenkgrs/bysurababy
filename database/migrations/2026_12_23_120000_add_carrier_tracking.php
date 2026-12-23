<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('carriers', function (Blueprint $table) {
            $table->string('driver', 30)->nullable()->after('name');
            $table->text('credentials')->nullable()->after('tracking_url');
        });

        Schema::table('cargo_informations', function (Blueprint $table) {
            $table->string('state', 20)->nullable();
            $table->string('state_text', 255)->nullable();
            $table->json('movements')->nullable();
            $table->string('carrier_url', 500)->nullable();
            $table->string('error', 255)->nullable();
            $table->dateTime('checked_at')->nullable()->index();
        });

        // Hazır gelen firmalar kendi servisleriyle eşleşir; bilgiler panelden girilince takip başlar.
        foreach (['Yurtiçi%' => 'yurtici', 'Aras%' => 'aras', 'Sürat%' => 'surat', 'PTT%' => 'ptt', '%MNG%' => 'mng', 'HepsiJet%' => 'hepsijet'] as $name => $driver) {
            DB::table('carriers')->where('name', 'like', $name)->update(['driver' => $driver]);
        }
    }

    public function down(): void
    {
        Schema::table('carriers', fn (Blueprint $table) => $table->dropColumn(['driver', 'credentials']));
        Schema::table('cargo_informations', fn (Blueprint $table) => $table->dropColumn(['state', 'state_text', 'movements', 'carrier_url', 'error', 'checked_at']));
    }
};
