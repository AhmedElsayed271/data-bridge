<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('product_exports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('exported_by')->nullable()->comment('Admin user id');
            $table->integer('rows_count')->default(0);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('product_exports');
    }
};
