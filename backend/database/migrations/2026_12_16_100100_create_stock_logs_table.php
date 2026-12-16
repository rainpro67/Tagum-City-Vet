<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Stock movement log. Written when an animal is completed and a medicine is used.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('stock_logs')) {
            return;
        }

        Schema::create('stock_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('stock_item_id')->nullable()->index();
            $table->unsignedBigInteger('stock_batch_id')->nullable()->index();
            $table->string('action', 30);
            $table->integer('quantity_change')->default(0);
            $table->string('animal_details')->nullable();
            $table->string('owner_name')->nullable();
            $table->string('given_by')->nullable();
            $table->string('reason')->nullable();
            $table->timestamp('logged_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_logs');
    }
};