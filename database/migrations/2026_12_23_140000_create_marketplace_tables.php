<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('barcode', 40)->nullable()->after('code')->index();
            $table->string('brand', 100)->nullable()->after('name');
            $table->unsignedTinyInteger('vat_rate')->nullable();
        });

        Schema::create('marketplaces', function (Blueprint $table) {
            $table->id();
            $table->string('driver', 30)->unique();
            $table->text('credentials')->nullable();
            $table->json('options')->nullable();
            $table->boolean('active')->default(false);
            // Bu andan önceki siparişler alınmaz; stokları zaten elle düşülmüştür.
            $table->dateTime('orders_from')->nullable();
            $table->dateTime('orders_at')->nullable();
            $table->dateTime('synced_at')->nullable();
            $table->string('error', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('marketplace_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marketplace_id')->constrained()->cascadeOnDelete();
            $table->integer('category_id');
            $table->integer('sub_category_id')->default(0);
            $table->string('remote_id', 30);
            $table->string('remote_name', 300);
            $table->json('rules')->nullable();
            $table->timestamps();
            $table->unique(['marketplace_id', 'category_id', 'sub_category_id'], 'marketplace_category_unique');
        });

        Schema::create('marketplace_listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marketplace_id')->constrained()->cascadeOnDelete();
            $table->integer('product_id')->index();
            $table->string('sku', 100);
            $table->string('barcode', 40)->nullable();
            $table->boolean('enabled')->default(true);
            $table->string('state', 20)->default('new');
            $table->string('message', 1000)->nullable();
            // Pazaryerine en son bildirilen değerler; ürünle farkı varsa yeniden gönderilir.
            $table->integer('sent_stock')->nullable();
            $table->decimal('sent_price', 12, 2)->nullable();
            $table->decimal('sent_list', 12, 2)->nullable();
            $table->boolean('sent_open')->nullable();
            $table->dateTime('checked_at')->nullable();
            $table->dateTime('retry_at')->nullable();
            $table->timestamps();
            $table->unique(['marketplace_id', 'product_id']);
            $table->index(['marketplace_id', 'sku']);
            $table->index(['marketplace_id', 'state']);
        });

        Schema::create('marketplace_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marketplace_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);
            $table->string('remote_id', 150);
            $table->json('listings');
            $table->timestamps();
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedBigInteger('marketplace_id')->nullable();
            $table->string('marketplace_order', 40)->nullable()->index();
            $table->string('marketplace_package', 40)->nullable();
            $table->unique(['marketplace_id', 'marketplace_package']);
        });

        Schema::table('booking_items', function (Blueprint $table) {
            // Pazaryerinden gelen satır bizde karşılığı olmayan bir ürün olabilir.
            $table->integer('product_id')->nullable()->change();
            $table->string('marketplace_line', 40)->nullable();
            // Stok yetmediği için eksik düşülen satırda, iptalde yalnızca düşülen adet geri eklenir.
            $table->integer('stock_taken')->nullable();
        });

        Schema::table('cargo_informations', fn (Blueprint $table) => $table->string('carrier_name', 100)->nullable());

        Schema::table('return_requests', function (Blueprint $table) {
            $table->string('marketplace_claim', 60)->nullable()->index();
            $table->json('marketplace_items')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('return_requests', fn (Blueprint $table) => $table->dropColumn(['marketplace_claim', 'marketplace_items']));
        Schema::table('cargo_informations', fn (Blueprint $table) => $table->dropColumn('carrier_name'));
        Schema::table('booking_items', fn (Blueprint $table) => $table->dropColumn(['marketplace_line', 'stock_taken']));
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropUnique(['marketplace_id', 'marketplace_package']);
            $table->dropColumn(['marketplace_id', 'marketplace_order', 'marketplace_package']);
        });
        Schema::dropIfExists('marketplace_tasks');
        Schema::dropIfExists('marketplace_listings');
        Schema::dropIfExists('marketplace_categories');
        Schema::dropIfExists('marketplaces');
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['barcode', 'brand', 'vat_rate']));
    }
};
