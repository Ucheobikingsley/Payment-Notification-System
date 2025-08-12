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
            // Add admin field
            $table->boolean('is_admin')->default(false)->after('is_active');
            
            // Add index for admin queries
            $table->index('is_admin');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Remove index
            $table->dropIndex(['is_admin']);
            
            // Remove column
            $table->dropColumn('is_admin');
        });
    }
};
