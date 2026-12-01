
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            
            $table->unsignedBigInteger('flower_id')->nullable()->change();
            $table->unsignedBigInteger('customisation_id')->nullable();

            $table->foreign('customisation_id')
                ->references('customisation_id')
                ->on('bouquet_customisation')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropForeign(['customisation_id']);
            $table->dropColumn('customisation_id');
            $table->unsignedBigInteger('flower_id')->nullable(false)->change();
        });
    }
};
