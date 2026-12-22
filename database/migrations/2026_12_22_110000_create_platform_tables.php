<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->longText('value')->nullable();
            $table->timestamps();
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->integer('product_id')->index();
            $table->string('photo', 191);
            $table->integer('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('carriers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('tracking_url', 500)->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('request_id', 20)->index();
            $table->string('method', 30);
            $table->string('status', 30)->default('pending');
            $table->decimal('amount', 12, 2);
            $table->decimal('paid_amount', 12, 2)->nullable();
            $table->unsignedTinyInteger('installment')->nullable();
            $table->string('token', 191)->nullable()->index();
            $table->string('payment_id', 100)->nullable();
            $table->json('transactions')->nullable();
            $table->string('card', 60)->nullable();
            $table->string('error', 500)->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->string('request_id', 20)->index();
            $table->unsignedBigInteger('return_request_id')->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('method', 30);
            // done: para iade edildi, manual: elle iade bekliyor, processing: gönderiliyor, failed: gönderilemedi
            $table->string('status', 20);
            $table->json('lines')->nullable();
            $table->string('reference', 191)->nullable();
            $table->string('note', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('return_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_id', 20)->index();
            // waiting, approved, completed, rejected
            $table->string('status', 20)->default('waiting');
            $table->string('reason', 100);
            $table->string('description', 1000)->nullable();
            $table->string('admin_note', 1000)->nullable();
            $table->timestamps();
        });

        Schema::create('return_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('return_request_id')->index();
            $table->integer('booking_item_id');
            $table->integer('quantity');
        });

        Schema::create('order_events', function (Blueprint $table) {
            $table->id();
            $table->string('request_id', 20)->index();
            $table->string('text', 500);
            $table->string('actor', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);
            $table->string('name', 100);
            $table->string('email', 150);
            $table->string('phone', 20)->nullable();
            $table->text('message')->nullable();
            $table->dateTime('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('analytics_events', function (Blueprint $table) {
            $table->id();
            $table->date('day');
            $table->string('type', 20);
            $table->string('visitor', 32);
            $table->string('path', 191)->nullable();
            $table->integer('product_id')->nullable();
            $table->string('source', 100)->nullable();
            $table->string('device', 10)->nullable();
            $table->index(['day', 'type']);
        });
    }

    public function down(): void
    {
        foreach (['settings', 'product_images', 'carriers', 'payments', 'refunds', 'return_requests', 'return_items', 'order_events', 'messages', 'analytics_events'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
