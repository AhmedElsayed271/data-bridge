<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->nullable()->constrained('merchants')->nullOnDelete();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('name')->nullable();
            $table->decimal('price', 12, 2)->nullable();
            $table->text('description')->nullable();
            $table->integer('quantity')->default(0);
            $table->tinyInteger('status')->default(1)->comment('1->active, 0-> inactive');
            $table->string('created_by_type')->nullable()->comment('user (admin) or merchant');
            $table->unsignedBigInteger('created_by_id')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index('merchant_id');
            $table->index('category_id');
            $table->index('status');
        });
    }

    public function down()
    {
        Schema::dropIfExists('products');
    }
};
