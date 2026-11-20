<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Panduan baku mutu & SOP perawatan (PBI #26). content berisi Markdown.
        Schema::create('guides', function (Blueprint $table) {
            $table->id();
            $table->enum('category', ['baku_mutu', 'sop_perawatan']);
            $table->string('title');
            $table->longText('content');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guides');
    }
};
