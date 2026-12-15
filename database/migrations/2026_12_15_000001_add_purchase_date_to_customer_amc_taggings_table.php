<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_amc_taggings', function (Blueprint $table) {
            $table->date('purchase_date')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('customer_amc_taggings', function (Blueprint $table) {
            $table->dropColumn('purchase_date');
        });
    }
};
