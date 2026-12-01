<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('analytics_events', function (Blueprint $table) {
            $table->id();
            $table->uuid('visitor');
            $table->uuid('visit');
            $table->string('event', 32);
            $table->string('page', 32)->nullable();
            $table->string('product', 120)->nullable();
            $table->string('category', 40)->nullable();
            $table->string('source', 120);
            $table->string('device', 16);
            $table->string('campaign', 80)->nullable();
            $table->unsignedBigInteger('price')->nullable();
            $table->unsignedBigInteger('gold_rate')->nullable();
            $table->unsignedInteger('milligrams')->nullable();
            $table->unsignedBigInteger('order_id')->nullable()->unique();
            $table->timestamp('created_at');
            $table->index(['created_at', 'event']);
            $table->index(['event', 'product', 'created_at'], 'analytics_product_idx');
            $table->index(['visit', 'created_at']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('analytics_events');
    }
};
