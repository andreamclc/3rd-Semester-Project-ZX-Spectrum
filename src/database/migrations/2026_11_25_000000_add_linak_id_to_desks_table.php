<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('desks', function (Blueprint $table) {
            // id of the desk in the simulator, like "cd:fb:1a:53:fb:e6"
            $table->string('linak_id', 17)->nullable()->unique()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('desks', function (Blueprint $table) {
            $table->dropColumn('linak_id');
        });
    }
};
