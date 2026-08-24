<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('address_correction_requests', function (Blueprint $table) {
            $table->id(); $table->foreignId('address_id')->constrained()->cascadeOnDelete(); $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('correction_type', 32)->index(); $table->text('current_value')->nullable(); $table->text('requested_value')->nullable();
            $table->decimal('requested_latitude', 10, 7)->nullable(); $table->decimal('requested_longitude', 10, 7)->nullable(); $table->unsignedInteger('distance_meters')->nullable();
            $table->text('reason'); $table->string('status', 16)->default('pending')->index(); $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete(); $table->text('review_note')->nullable(); $table->timestamp('reviewed_at')->nullable(); $table->foreignId('replacement_address_id')->nullable()->constrained('addresses')->nullOnDelete(); $table->timestamps();
            $table->index(['address_id', 'status']);
        });
    }
    public function down(): void { Schema::dropIfExists('address_correction_requests'); }
};
