<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->string('loan_code', 50)->unique();
            $table->foreignId('borrower_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('requested_at')->useCurrent();
            $table->date('planned_return_date');
            $table->enum('status', ['menunggu', 'disetujui', 'ditolak', 'berjalan', 'selesai'])->default('menunggu');
            $table->text('approval_notes')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'requested_at']);
            $table->index('planned_return_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
