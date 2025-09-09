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
    {Schema::create('savings', function (Blueprint $table) {
    $table->id();
    $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
    $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

    // Plan details
    $table->string('plan_name');
    $table->enum('plan_type', ['fixed','flexible','periodic']); 
    // fixed = locked until maturity, flexible = withdraw anytime, periodic = daily/weekly/monthly

    $table->decimal('target_amount', 12, 2)->nullable();
    $table->decimal('balance', 12, 2)->default(0);

    // Contribution settings
    $table->enum('frequency', ['daily','weekly','monthly','indefinite'])->default('monthly');
    $table->decimal('contribution_amount', 12, 2)->nullable();

    // Plan status
    $table->enum('status', ['active','paused','closed'])->default('active');
    $table->date('start_date')->nullable();
    $table->date('end_date')->nullable();

    // Rules
    $table->boolean('allow_pause')->default(true);
    $table->decimal('penalty_fee', 12, 2)->default(0); // if pausing early

    $table->timestamps();
});

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('savings');
    }
};
