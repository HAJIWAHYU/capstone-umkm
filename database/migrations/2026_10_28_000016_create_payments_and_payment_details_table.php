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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_number', 50)->unique()->index();
            $table->date('payment_date')->index();
            $table->foreignId('member_id')->constrained('members')->onDelete('restrict');
            $table->foreignId('processed_by_user_id')->constrained('users')->onDelete('restrict');
            $table->decimal('total_amount', 14, 2);
            $table->string('payment_method', 50)->default('TRANSFER');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained('payments')->onDelete('cascade');
            $table->foreignId('member_daily_earning_id')->constrained('member_daily_earnings')->onDelete('restrict');
            $table->decimal('amount_paid', 14, 2);
            $table->timestamps();

            // Constraint Penting: 1 earning hanya boleh dibayar 1 kali
            $table->unique('member_daily_earning_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_details');
        Schema::dropIfExists('payments');
    }
};
