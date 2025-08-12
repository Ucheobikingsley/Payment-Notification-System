<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Add customer-related fields
            $table->decimal('balance', 10, 2)->default(0.00)->after('email');
            $table->string('api_key')->nullable()->after('balance');
            $table->boolean('is_active')->default(true)->after('api_key');
            
            // Add index for balance queries
            $table->index('balance');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Remove indexes
            $table->dropIndex(['balance']);
            
            // Remove columns
            $table->dropColumn(['balance', 'api_key', 'is_active']);
        });
    }
};
