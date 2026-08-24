<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('addresses', function (Blueprint $table) {
            $table->string('address_type', 24)->default('residential')->index();
            $table->string('label', 100)->nullable();
            $table->string('building_name', 160)->nullable();
            $table->string('unit_number', 50)->nullable();
            $table->string('floor_number', 50)->nullable();
            $table->boolean('unit_is_public')->default(false);
            $table->foreignId('superseded_by_address_id')->nullable()->constrained('addresses')->nullOnDelete();
            $table->foreignId('replaces_address_id')->nullable()->constrained('addresses')->nullOnDelete();
            $table->timestamp('archived_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('addresses', function (Blueprint $table) {
            $table->dropForeign(['superseded_by_address_id']); $table->dropForeign(['replaces_address_id']);
            $table->dropColumn(['address_type', 'label', 'building_name', 'unit_number', 'floor_number', 'unit_is_public', 'superseded_by_address_id', 'replaces_address_id', 'archived_at']);
        });
    }
};
