<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medical_reports', function (Blueprint $table) {
            $table->string('uploaded_by_type', 20)->nullable()->after('description');
            $table->unsignedBigInteger('uploaded_by_id')->nullable()->after('uploaded_by_type');
            $table->index(['uploaded_by_type', 'uploaded_by_id']);
        });
    }

    public function down(): void
    {
        Schema::table('medical_reports', function (Blueprint $table) {
            $table->dropIndex(['uploaded_by_type', 'uploaded_by_id']);
            $table->dropColumn(['uploaded_by_type', 'uploaded_by_id']);
        });
    }
};
