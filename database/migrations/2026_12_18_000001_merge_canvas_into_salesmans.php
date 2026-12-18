<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('salesmans') && ! Schema::hasColumn('salesmans', 'type')) {
            Schema::table('salesmans', function (Blueprint $table) {
                // motoris / canvas. Keduanya menjual dari stok cabang ke toko.
                $table->string('type', 20)->default('motoris')->after('code');
            });
        }

        if (Schema::hasTable('outlets')) {
            Schema::table('outlets', function (Blueprint $table) {
                if (! Schema::hasColumn('outlets', 'kode_area')) {
                    // Singkatan area 3 huruf, dibuat otomatis dan tidak berubah.
                    $table->string('kode_area', 3)->nullable()->unique()->after('name');
                }
                if (! Schema::hasColumn('outlets', 'sales_sequence')) {
                    // Nomor urut terakhir kode sales per cabang (tidak dipakai ulang).
                    $table->unsignedInteger('sales_sequence')->default(0)->after('kode_area');
                }
            });
        }

        Schema::dropIfExists('canvases');
    }

    public function down(): void
    {
        if (! Schema::hasTable('canvases')) {
            Schema::create('canvases', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('code')->nullable();
                $table->string('desc')->nullable();
                $table->text('alamat')->nullable();
                $table->string('no_telp')->nullable();
                $table->unsignedInteger('termin_days')->default(0);
                $table->decimal('credit_limit', 15, 2)->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('outlets')) {
            Schema::table('outlets', function (Blueprint $table) {
                if (Schema::hasColumn('outlets', 'kode_area')) {
                    $table->dropUnique(['kode_area']);
                    $table->dropColumn('kode_area');
                }
                if (Schema::hasColumn('outlets', 'sales_sequence')) {
                    $table->dropColumn('sales_sequence');
                }
            });
        }

        if (Schema::hasTable('salesmans') && Schema::hasColumn('salesmans', 'type')) {
            Schema::table('salesmans', function (Blueprint $table) {
                $table->dropColumn('type');
            });
        }
    }
};
