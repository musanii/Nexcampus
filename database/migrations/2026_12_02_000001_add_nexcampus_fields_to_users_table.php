<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('campus_id')->nullable()->constrained('campuses')->nullOnDelete();
            $table->string('user_type', 20)->default('student')->index();
            $table->string('status', 20)->default('active')->index();
            $table->string('reference_no', 50)->nullable()->unique();
            $table->string('phone', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('campus_id');
            $table->dropIndex(['user_type']);
            $table->dropIndex(['status']);
            $table->dropUnique(['reference_no']);
            $table->dropColumn(['user_type', 'status', 'reference_no', 'phone']);
        });
    }
};
