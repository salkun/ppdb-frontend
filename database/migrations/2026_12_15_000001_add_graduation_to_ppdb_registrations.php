<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ppdb_registrations', function (Blueprint $table) {
            $table->string('graduation_status', 20)->nullable()->index(); // lulus, tidak_lulus
            $table->string('graduation_major', 20)->nullable();           // jurusan penempatan
            $table->string('graduation_chosen_major', 20)->nullable();    // pilihan siswa saat diputuskan
            $table->text('graduation_note')->nullable();
            $table->timestamp('graduation_decided_at')->nullable();
            $table->string('graduation_decided_by', 150)->nullable();
            $table->timestamp('graduation_seen_at')->nullable();
            $table->boolean('graduation_test_override')->default(false);  // ikut tes susulan di luar sistem
        });
    }

    public function down(): void
    {
        Schema::table('ppdb_registrations', function (Blueprint $table) {
            $table->dropIndex(['graduation_status']);
            $table->dropColumn([
                'graduation_status', 'graduation_major', 'graduation_chosen_major', 'graduation_note',
                'graduation_decided_at', 'graduation_decided_by', 'graduation_seen_at', 'graduation_test_override',
            ]);
        });
    }
};
