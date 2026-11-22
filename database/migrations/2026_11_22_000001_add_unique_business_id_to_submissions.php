<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $duplicates = DB::table('business_submissions')
            ->select('business_id', DB::raw('COUNT(*) as total'))
            ->whereNotNull('business_id')
            ->groupBy('business_id')
            ->having('total', '>', 1)
            ->get();

        if ($duplicates->isNotEmpty()) {
            throw new RuntimeException(
                'Tidak bisa menambah index unik business_id: masih ada '
                .$duplicates->count().' usaha yang dirujuk lebih dari satu pengajuan.'
            );
        }

        Schema::table('business_submissions', function (Blueprint $table) {
            $table->unique('business_id', 'business_submissions_business_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('business_submissions', function (Blueprint $table) {
            $table->dropUnique('business_submissions_business_id_unique');
        });
    }
};
