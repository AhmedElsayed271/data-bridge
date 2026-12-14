<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('product_translations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->string('locale')->index();
            $table->string('name')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'locale']);
            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
        });

        // Move legacy name/description values into translations for both locales.
        foreach (DB::table('products')->get() as $product) {
            if ($product->name === null && $product->description === null) {
                continue;
            }

            foreach (['en', 'ar'] as $locale) {
                DB::table('product_translations')->insert([
                    'product_id' => $product->id,
                    'locale' => $locale,
                    'name' => $product->name,
                    'description' => $product->description,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['name', 'description']);
        });
    }

    public function down()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('name')->nullable();
            $table->text('description')->nullable();
        });

        Schema::dropIfExists('product_translations');
    }
};
