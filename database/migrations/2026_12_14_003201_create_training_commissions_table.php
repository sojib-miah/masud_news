<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('training_commissions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('enrollment_id')
                ->constrained('training_accesses')
                ->cascadeOnDelete();

            $table->foreignId('referrer_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->foreignId('buyer_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->decimal('purchase_amount', 10, 2);
            $table->decimal('commission_rate', 5, 2);
            $table->decimal('commission_amount', 10, 2);

            $table->enum('status', ['credited', 'reversed'])
                ->default('credited');

            $table->timestamps();

            // One commission per approved purchase.
            $table->unique('enrollment_id');
            $table->index('referrer_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('training_commissions');
    }
};
