<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pdca_reports', function (Blueprint $table) {
            if (! Schema::hasColumn('pdca_reports', 'is_standardized')) {
                $table->boolean('is_standardized')->nullable()->after('new_condition');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pdca_reports', function (Blueprint $table) {
            if (Schema::hasColumn('pdca_reports', 'is_standardized')) {
                $table->dropColumn('is_standardized');
            }
        });
    }
};
