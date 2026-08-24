<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->string('digital_address')->unique();
            $table->string('code_suffix', 16);
            $table->string('source_type', 16)->index();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('latitude_key', 20)->index();
            $table->string('longitude_key', 20)->index();
            $table->string('region')->nullable();
            $table->string('district')->nullable();
            $table->string('ward')->nullable();
            $table->string('neighbourhood')->nullable();
            $table->string('road')->nullable();
            $table->string('postcode', 32)->nullable();
            $table->text('display_name')->nullable();
            $table->decimal('gps_accuracy', 8, 2)->nullable();
            $table->string('status', 24)->default('active')->index();
            $table->boolean('verified')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addresses');
    }
};
