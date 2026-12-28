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
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campus_id')->constrained('campuses');
            $table->foreignId('student_id')->constrained('students');
            $table->foreignId('fee_structure_id')->nullable()->constrained('fee_structures')->nullOnDelete();
            $table->string('number', 40)->unique();
            $table->string('academic_year', 9);
            $table->unsignedTinyInteger('semester');
            $table->date('issued_on');
            $table->date('due_on')->nullable();
            $table->unsignedBigInteger('total_cents');
            $table->string('status', 20)->default('issued')->index();
            $table->timestamps();

            $table->unique(['student_id', 'fee_structure_id']);
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->string('description', 120);
            $table->unsignedBigInteger('amount_cents');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
    }
};
