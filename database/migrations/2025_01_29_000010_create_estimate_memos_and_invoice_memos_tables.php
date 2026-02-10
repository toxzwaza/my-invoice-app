<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estimate_memos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estimate_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('invoice_memos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        // 既存の memo カラムのデータを移行
        if (Schema::hasColumn('estimates', 'memo')) {
            $rows = DB::table('estimates')->whereNotNull('memo')->where('memo', '!=', '')->get(['id', 'memo', 'updated_at']);
            foreach ($rows as $row) {
                DB::table('estimate_memos')->insert([
                    'estimate_id' => $row->id,
                    'body' => $row->memo,
                    'created_at' => $row->updated_at,
                    'updated_at' => $row->updated_at,
                ]);
            }
            Schema::table('estimates', fn (Blueprint $table) => $table->dropColumn('memo'));
        }
        if (Schema::hasColumn('invoices', 'memo')) {
            $rows = DB::table('invoices')->whereNotNull('memo')->where('memo', '!=', '')->get(['id', 'memo', 'updated_at']);
            foreach ($rows as $row) {
                DB::table('invoice_memos')->insert([
                    'invoice_id' => $row->id,
                    'body' => $row->memo,
                    'created_at' => $row->updated_at,
                    'updated_at' => $row->updated_at,
                ]);
            }
            Schema::table('invoices', fn (Blueprint $table) => $table->dropColumn('memo'));
        }
    }

    public function down(): void
    {
        Schema::table('estimates', function (Blueprint $table) {
            $table->text('memo')->nullable()->after('note');
        });
        Schema::table('invoices', function (Blueprint $table) {
            $table->text('memo')->nullable()->after('note');
        });
        Schema::dropIfExists('estimate_memos');
        Schema::dropIfExists('invoice_memos');
    }
};
