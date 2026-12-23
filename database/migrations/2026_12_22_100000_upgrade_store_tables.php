<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * İlk sürümdeki tabloları platform sürümüne taşır: para alanları float yerine decimal olur,
 * kısa metin alanları genişler, zorunlu olmaması gereken alanlar boş geçilebilir.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->after('email');
        });

        Schema::table('admins', function (Blueprint $table) {
            $table->string('email', 150)->change();
            $table->dateTime('email_verified_at')->nullable()->change();
            $table->string('remember_token', 100)->nullable()->change();
        });

        Schema::table('addresses', function (Blueprint $table) {
            $table->string('phone', 20)->change();
            $table->string('zip_no', 11)->nullable()->change();
            $table->string('address', 500)->change();
        });

        Schema::table('billing_informations', function (Blueprint $table) {
            $table->string('phone', 20)->change();
            $table->string('address', 500)->change();
            $table->string('zip_no', 11)->nullable()->change();
            $table->string('firm_name', 150)->nullable()->change();
            $table->index('request_id');
        });

        Schema::table('contacts', function (Blueprint $table) {
            $table->string('email', 150)->change();
            $table->string('phone', 20)->change();
            $table->index('request_id');
        });

        Schema::table('blogs', function (Blueprint $table) {
            $table->string('slug', 191)->change();
            $table->string('title', 191)->change();
            $table->string('description', 500)->nullable()->change();
            $table->longText('text')->nullable()->change();
            $table->string('banner', 191)->nullable()->change();
            $table->integer('status')->default(1)->change();
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->string('name', 100)->change();
            $table->string('slug', 150)->change();
            $table->string('photo', 191)->nullable()->change();
            $table->integer('rating')->default(0)->change();
        });

        Schema::table('sub_categories', function (Blueprint $table) {
            $table->string('name', 100)->change();
            $table->string('slug', 150)->change();
            $table->integer('rating')->default(0)->change();
        });

        Schema::table('prices', function (Blueprint $table) {
            $table->decimal('purchase_price', 12, 2)->default(0)->change();
            $table->decimal('sale_price', 12, 2)->change();
        });
        Schema::table('prices', function (Blueprint $table) {
            $table->decimal('list_price', 12, 2)->nullable()->after('sale_price');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('name', 191)->change();
            $table->integer('sub_category_id')->nullable()->change();
            $table->string('color', 50)->nullable()->change();
            $table->string('gender', 20)->nullable()->change();
            $table->string('age', 50)->nullable()->change();
            $table->string('photo', 191)->nullable()->change();
        });
        Schema::table('products', function (Blueprint $table) {
            $table->string('short_description', 500)->nullable()->after('photo');
            $table->longText('description')->nullable()->after('short_description');
            $table->index(['status', 'parent_id']);
            $table->index('parent_id');
        });

        Schema::table('seo_pages', function (Blueprint $table) {
            $table->string('slug', 150)->change();
            $table->string('title', 191)->nullable()->change();
            $table->string('description', 300)->nullable()->change();
            $table->longText('text')->nullable()->change();
        });

        Schema::table('banners', function (Blueprint $table) {
            $table->string('photo', 191)->change();
        });
        Schema::table('banners', function (Blueprint $table) {
            $table->string('title', 191)->nullable()->after('photo');
            $table->string('link', 500)->nullable()->after('title');
            $table->integer('sort')->default(0)->after('link');
            $table->boolean('status')->default(true)->after('sort');
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->string('photo')->nullable()->change();
            $table->string('comment', 1000)->change();
            $table->integer('status')->default(0)->change();
            $table->integer('st_verified')->default(0)->change();
            $table->integer('st_waiting')->default(1)->change();
            $table->integer('st_denied')->default(0)->change();
            $table->index('product_id');
        });

        Schema::table('cargo_informations', function (Blueprint $table) {
            $table->dateTime('cargo_date')->nullable()->change();
            $table->dateTime('delivery_date')->nullable()->change();
        });
        Schema::table('cargo_informations', function (Blueprint $table) {
            $table->integer('carrier_id')->nullable()->after('request_id');
            $table->string('tracking_no', 100)->nullable()->after('carrier_id');
            $table->index('request_id');
        });

        Schema::table('booking_items', function (Blueprint $table) {
            $table->decimal('total_earning', 12, 2)->default(0)->change();
            $table->decimal('total_price', 12, 2)->change();
        });
        Schema::table('booking_items', function (Blueprint $table) {
            $table->string('product_name', 191)->nullable()->after('product_id');
            $table->string('variant', 120)->nullable()->after('product_name');
            $table->decimal('unit_price', 12, 2)->default(0)->after('quantity');
            $table->integer('refunded_quantity')->default(0)->after('total_price');
            $table->index('request_id');
            $table->index('product_id');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->string('order_no', 20)->change();
            $table->integer('user_id')->nullable()->change();
            $table->integer('address_id')->nullable()->change();
            $table->decimal('cargo_price', 12, 2)->default(0)->change();
            $table->decimal('total_earning', 12, 2)->default(0)->change();
            $table->decimal('total_price', 12, 2)->change();
            $table->dateTime('cargo_date')->nullable()->change();
            $table->dateTime('cancel_date')->nullable()->change();
        });
        Schema::table('bookings', function (Blueprint $table) {
            // total_price ürün toplamıdır; grand_total müşterinin ödediği genel toplamdır.
            $table->decimal('payment_fee', 12, 2)->default(0)->after('cargo_price');
            $table->decimal('grand_total', 12, 2)->default(0)->after('total_price');
            $table->decimal('refunded_total', 12, 2)->default(0)->after('grand_total');
            $table->string('payment_method', 30)->nullable()->after('refunded_total');
            $table->string('payment_status', 30)->default('pending')->after('payment_method');
            $table->dateTime('paid_at')->nullable()->after('payment_status');
            $table->boolean('stock_reserved')->default(false)->after('paid_at');
            $table->string('public_token', 64)->nullable()->after('order_no');
            $table->string('ship_name', 50)->nullable();
            $table->string('ship_surname', 50)->nullable();
            $table->string('ship_phone', 20)->nullable();
            $table->string('ship_city', 50)->nullable();
            $table->string('ship_district', 50)->nullable();
            $table->string('ship_zip_no', 11)->nullable();
            $table->string('ship_address', 500)->nullable();
            $table->string('customer_note', 500)->nullable();
            $table->dateTime('delivered_at')->nullable();
            $table->dateTime('contract_accepted_at')->nullable();
            $table->string('ip', 45)->nullable();
            $table->unique('request_id');
            $table->index(['status', 'created_at']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        // Geri alma desteklenmez: önceki şema para ve metin alanlarında veri kaybettirir.
    }
};
