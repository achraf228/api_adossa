<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('edition_id')->constrained()->restrictOnDelete();
            $table->string('tracking_code', 26)->unique();
            $table->string('full_name');
            $table->date('birth_date');
            $table->string('city');
            $table->string('neighborhood')->nullable();
            $table->string('phone', 30)->index();
            $table->string('photo')->nullable();
            $table->boolean('public_display_consent')->default(false);
            $table->timestamp('consent_at')->nullable();
            $table->string('status', 20)->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['edition_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidates');
    }
};
