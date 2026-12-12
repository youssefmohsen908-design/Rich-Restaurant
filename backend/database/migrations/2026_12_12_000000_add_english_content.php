<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Optional English text for the menu content. Shown when the site is in English;
 * the Arabic text is always the fallback when the English text is empty.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $t) {
            $t->string('name_en', 100)->nullable()->after('name');
            $t->text('description_en')->nullable()->after('description');
        });
        Schema::table('products', function (Blueprint $t) {
            $t->string('name_en', 150)->nullable()->after('name');
            $t->text('description_en')->nullable()->after('description');
        });
        Schema::table('banners', function (Blueprint $t) {
            $t->string('title_en', 150)->nullable()->after('title');
            $t->string('subtitle_en', 255)->nullable()->after('subtitle');
        });
        Schema::table('order_items', function (Blueprint $t) {
            $t->string('product_name_en', 150)->nullable()->after('product_name');
        });
    }

    public function down(): void
    {
        Schema::table('categories', fn (Blueprint $t) => $t->dropColumn(['name_en', 'description_en']));
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn(['name_en', 'description_en']));
        Schema::table('banners', fn (Blueprint $t) => $t->dropColumn(['title_en', 'subtitle_en']));
        Schema::table('order_items', fn (Blueprint $t) => $t->dropColumn(['product_name_en']));
    }
};
