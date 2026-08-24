<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('address_transfer_requests', function (Blueprint $table) {
            $table->id(); $table->foreignId('address_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_user_id')->constrained('users')->restrictOnDelete(); $table->foreignId('to_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recipient_phone', 20)->nullable(); $table->string('recipient_email')->nullable();
            $table->string('status', 20)->default('pending')->index(); $table->text('note')->nullable(); $table->text('admin_note')->nullable();
            $table->timestamp('accepted_at')->nullable(); $table->timestamp('approved_at')->nullable(); $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamp('rejected_at')->nullable(); $table->timestamps();
            $table->index(['address_id', 'status']); $table->index(['to_user_id', 'status']);
        });
    }
    public function down(): void { Schema::dropIfExists('address_transfer_requests'); }
};
