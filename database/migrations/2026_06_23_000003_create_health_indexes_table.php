<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('health_indexes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reading_id')->constrained()->onDelete('cascade');
            $table->string('device_id');
            $table->float('health_index');
            $table->float('remaining_life');
            $table->enum('condition', ['BAIK', 'WASPADA', 'BURUK']);
            $table->timestamps();

            $table->index('device_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('health_indexes');
    }
};
