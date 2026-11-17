<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('problems', function (Blueprint $table) {
            $table->string('difficulty')->default('facile');
        });

        DB::table('problems')->where('slug', 'plus-grande-de-trois-valeurs')->update(['difficulty' => 'moyen']);
        DB::table('problems')->where('slug', 'compter-notes-superieures')->update(['difficulty' => 'difficile']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('problems', function (Blueprint $table) {
            $table->dropColumn('difficulty');
        });
    }
};
