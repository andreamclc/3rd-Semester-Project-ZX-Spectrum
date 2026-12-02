<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('desks', function (Blueprint $table) {
            // from the simulator
            $table->string('status')->nullable()->after('linak_id');
            $table->unsignedInteger('activations')->nullable()->after('status');
            $table->unsignedInteger('sit_stands')->nullable()->after('activations');
        });
    }

    public function down(): void
    {
        Schema::table('desks', function (Blueprint $table) {
            $table->dropColumn(['status', 'activations', 'sit_stands']);
        });
    }
};
