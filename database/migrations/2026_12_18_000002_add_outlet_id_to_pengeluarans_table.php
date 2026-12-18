<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kosong (null) = pengeluaran Pusat.
        Schema::table('pengeluarans', function (Blueprint $table) {
            $table->foreignId('outlet_id')->nullable()->after('kas_id')->constrained('outlets')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pengeluarans', fn (Blueprint $table) => $table->dropConstrainedForeignId('outlet_id'));
    }
};
