<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('estimates', function (Blueprint $table) {
            $table->id();
            $table->string('estimate_no')->unique();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->date('issue_date');
            $table->date('valid_until')->nullable();
            $table->string('title')->nullable();
            $table->text('message')->nullable();
            $table->text('note')->nullable();
            $table->unsignedInteger('tax_rate')->default(10);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('estimates');
    }
};
