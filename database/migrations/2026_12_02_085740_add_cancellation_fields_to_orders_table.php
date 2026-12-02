<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('cancellation_status')
                ->default('none');

            $table->text('cancellation_reason')
                ->nullable();

            $table->text('cancellation_admin_comment')
                ->nullable();

            $table->timestamp('cancellation_requested_at')
                ->nullable();

            $table->timestamp('cancellation_decided_at')
                ->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'cancellation_status',
                'cancellation_reason',
                'cancellation_admin_comment',
                'cancellation_requested_at',
                'cancellation_decided_at',
            ]);
        });
    }
};