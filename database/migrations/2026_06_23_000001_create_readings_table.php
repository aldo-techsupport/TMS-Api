<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('readings', function (Blueprint $table) {
            $table->id();
            $table->string('device_id');
            $table->timestamp('measured_at');
            $table->float('voltage');
            $table->float('current');
            $table->float('power');
            $table->float('energy');
            $table->float('frequency');
            $table->float('power_factor');
            $table->float('temperature');
            $table->timestamps();

            $table->index('device_id');
            $table->index('measured_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('readings');
    }
};
