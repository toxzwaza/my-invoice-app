<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 見積・請求の各書類（estimate_id / invoice_id）単位で表示カラムを JSON で保持する。
     */
    public function up(): void
    {
        Schema::dropIfExists('document_column_settings');

        Schema::table('estimates', function (Blueprint $table) {
            $table->json('visible_columns')->nullable()->after('pdf_path')->comment('表示する明細カラムのkey配列');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->json('visible_columns')->nullable()->after('pdf_path')->comment('表示する明細カラムのkey配列');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('estimates', function (Blueprint $table) {
            $table->dropColumn('visible_columns');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('visible_columns');
        });

        // document_column_settings の再作成は元マイグレーションに任せる
        Schema::create('document_column_settings', function (Blueprint $table) {
            $table->id();
            $table->string('document_type', 32)->unique();
            $table->json('visible_columns')->nullable();
            $table->timestamps();
        });
    }
};
