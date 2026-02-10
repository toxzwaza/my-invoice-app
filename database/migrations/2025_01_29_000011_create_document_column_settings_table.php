<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** 全カラムのデフォルト */
    private const DEFAULT_COLUMNS = ['no', 'name', 'description', 'quantity', 'unit', 'unit_price', 'subtotal'];

    /**
     * Run the migrations.
     * 書類毎（見積書・請求書）に表示カラムを設定するためのテーブル。
     */
    public function up(): void
    {
        Schema::create('document_column_settings', function (Blueprint $table) {
            $table->id();
            $table->string('document_type', 32)->unique()->comment('estimate=見積書, invoice=請求書');
            $table->json('visible_columns')->nullable()->comment('表示するカラムのkey配列 no,name,description,quantity,unit,unit_price,subtotal');
            $table->timestamps();
        });

        DB::table('document_column_settings')->insert([
            ['document_type' => 'estimate', 'visible_columns' => json_encode(self::DEFAULT_COLUMNS), 'created_at' => now(), 'updated_at' => now()],
            ['document_type' => 'invoice', 'visible_columns' => json_encode(self::DEFAULT_COLUMNS), 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_column_settings');
    }
};
