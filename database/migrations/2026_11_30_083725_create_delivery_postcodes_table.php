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
        Schema::create('delivery_postcodes', function (Blueprint $table) {
            $table->id('delivery_postcode_id');

            $table->string('postcode', 10)->unique();

            $table->foreignId('delivery_zone_id')
                ->constrained('delivery_zones', 'delivery_zone_id')
                ->cascadeOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_postcodes');
    }
};
