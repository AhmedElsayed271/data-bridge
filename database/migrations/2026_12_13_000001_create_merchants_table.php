<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('merchants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique()->comment('Merchant login identifier');
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('phone')->nullable();
            $table->tinyInteger('status')->default(1)->comment('1->active, 0-> blocked');
            $table->boolean('can_create_products')->default(true);
            $table->boolean('can_edit_products')->default(true);
            $table->boolean('can_delete_products')->default(false);
            $table->boolean('can_upload_images')->default(true);
            $table->rememberToken();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('merchants');
    }
};
