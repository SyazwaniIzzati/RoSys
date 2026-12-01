
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id('payment_id');

            $table->foreignId('order_id')
                ->constrained('orders', 'order_id')
                ->cascadeOnDelete();

            $table->string('payment_method'); 
            // qr atau cod

            $table->string('payment_type');
            // full_payment, deposit atau balance

            $table->decimal('amount', 10, 2);

            $table->string('payment_status')
                ->default('pending');
            // pending, awaiting_verification,
            // verified, rejected

            $table->string('payment_proof')->nullable();

            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users', 'id')
                ->nullOnDelete();

            $table->timestamp('verified_at')->nullable();

            $table->text('remarks')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
