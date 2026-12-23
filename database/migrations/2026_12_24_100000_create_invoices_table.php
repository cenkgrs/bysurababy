<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('request_id', 50)->index();
            $table->string('driver', 20);
            $table->string('kind', 20)->nullable();
            // Entegratöre bizim verdiğimiz numara (ETTN); aynı fatura iki kez kesilmesin diye yeniden denemede değişmez.
            $table->uuid('uuid')->unique();
            $table->string('number', 20)->nullable()->index();
            $table->string('state', 20)->index();
            $table->string('error', 500)->nullable();
            $table->decimal('total', 12, 2)->default(0);
            $table->decimal('vat', 12, 2)->default(0);
            // Faturanın gönderildiği andaki içeriği.
            $table->json('data')->nullable();
            $table->string('file')->nullable();
            $table->dateTime('tried_at')->nullable();
            $table->dateTime('issued_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->dateTime('notified_at')->nullable();
            $table->dateTime('market_at')->nullable();
            $table->string('market_error', 500)->nullable();
            // Yapılacak iş varsa (durum sorma, PDF alma, pazaryerine iletme) sıradaki deneme zamanı.
            $table->dateTime('next_at')->nullable()->index();
            $table->unsignedInteger('tries')->default(0);
            $table->timestamps();
        });

        Schema::table('carriers', function (Blueprint $table) {
            $table->string('legal_name', 200)->nullable();
            $table->string('tax_no', 11)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('carriers', fn (Blueprint $table) => $table->dropColumn(['legal_name', 'tax_no']));
        Schema::dropIfExists('invoices');
    }
};
