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
        Schema::table('payments', function (Blueprint $table) {
            // Add new columns
            $table->unsignedBigInteger('sender_id')->nullable()->after('id');
            $table->unsignedBigInteger('recipient_id')->nullable()->after('sender_id');
            
            // Add foreign key constraints
            $table->foreign('sender_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('recipient_id')->references('id')->on('users')->onDelete('cascade');
            
            // Add indexes for better performance
            $table->index(['sender_id', 'created_at']);
            $table->index(['recipient_id', 'created_at']);
        });

        // Migrate existing data if any
        // This is a placeholder - you may need to handle existing data migration
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            // Remove foreign key constraints
            $table->dropForeign(['sender_id']);
            $table->dropForeign(['recipient_id']);
            
            // Remove indexes
            $table->dropIndex(['sender_id', 'created_at']);
            $table->dropIndex(['recipient_id', 'created_at']);
            
            // Remove columns
            $table->dropColumn(['sender_id', 'recipient_id']);
        });
    }
};
