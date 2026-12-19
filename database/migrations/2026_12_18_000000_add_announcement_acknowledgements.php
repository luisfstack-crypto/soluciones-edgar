<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            // Null preserves the severity of legacy banners through their existing type.
            $table->enum('category', ['outage', 'delay', 'maintenance', 'info'])->nullable();
            $table->integer('priority')->default(0);
            $table->boolean('requires_acknowledgement')->default(true);
        });

        Schema::create('banner_acknowledgements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('announcement_hash', 64);
            $table->timestamp('acknowledged_at');
            $table->timestamps();
            $table->unique(['user_id', 'announcement_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banner_acknowledgements');
        Schema::table('banners', function (Blueprint $table) {
            $table->dropColumn(['category', 'priority', 'requires_acknowledgement']);
        });
    }
};
