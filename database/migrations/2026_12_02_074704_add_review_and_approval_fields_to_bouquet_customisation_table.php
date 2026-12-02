
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bouquet_customisation', function (Blueprint $table) {
            // Admin's reviewed bouquet image
            $table->string('review_image')->nullable();

            // Comments from admin and customer
            $table->text('admin_comment')->nullable();
            $table->text('customer_comment')->nullable();

            // Custom bouquet review workflow
            $table->string('customisation_status')
                ->default('pending_customisation');

            // Review and approval timestamps
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('approved_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('bouquet_customisation', function (Blueprint $table) {
            $table->dropColumn([
                'review_image',
                'admin_comment',
                'customer_comment',
                'customisation_status',
                'reviewed_at',
                'approved_at',
            ]);
        });
    }
};
