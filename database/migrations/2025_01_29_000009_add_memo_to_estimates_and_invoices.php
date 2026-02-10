<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('estimates', function (Blueprint $table) {
            $table->text('memo')->nullable()->after('note');
        });
        Schema::table('invoices', function (Blueprint $table) {
            $table->text('memo')->nullable()->after('note');
        });
    }

    public function down(): void
    {
        Schema::table('estimates', function (Blueprint $table) {
            $table->dropColumn('memo');
        });
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('memo');
        });
    }
};
