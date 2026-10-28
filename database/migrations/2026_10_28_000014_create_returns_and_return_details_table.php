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
        Schema::create('returns', function (Blueprint $table) {
            $table->id();
            $table->string('return_number', 50)->unique()->index();
            $table->date('return_date')->index();
            $table->foreignId('lapak_id')->constrained('lapaks')->onDelete('restrict');
            $table->foreignId('recorded_by_user_id')->constrained('users')->onDelete('restrict');
            $table->string('status', 30)->default('DIAJUKAN_LAPAK')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('return_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('return_id')->constrained('returns')->onDelete('cascade');
            $table->foreignId('consignment_detail_id')->constrained('consignment_details')->onDelete('restrict');
            $table->unsignedInteger('quantity');
            $table->string('reason', 255);
            $table->timestamps();

            $table->index(['return_id', 'consignment_detail_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('return_details');
        Schema::dropIfExists('returns');
    }
};
