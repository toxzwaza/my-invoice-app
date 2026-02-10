<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('estimates', function (Blueprint $table) {
            $table->string('status', 20)->default('draft')->after('tax_rate');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->string('status', 20)->default('draft')->after('tax_rate');
        });
    }

    public function down()
    {
        Schema::table('estimates', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
