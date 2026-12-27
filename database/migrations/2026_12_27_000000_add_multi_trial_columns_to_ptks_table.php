<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ptks', function (Blueprint $table) {
            $after = 'action_corrective';
            foreach ([
                'action_corrective_2',
                'action_corrective_3',
                'action_corrective_4',
                'action_corrective_5',
            ] as $col) {
                if (! Schema::hasColumn('ptks', $col)) {
                    $table->longText($col)->nullable()->after($after);
                }
                $after = $col;
            }
        });
    }

    public function down(): void
    {
        Schema::table('ptks', function (Blueprint $table) {
            $cols = array_filter([
                'action_corrective_2',
                'action_corrective_3',
                'action_corrective_4',
                'action_corrective_5',
            ], fn (string $col) => Schema::hasColumn('ptks', $col));

            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
