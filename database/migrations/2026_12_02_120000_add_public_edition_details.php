<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('editions', function (Blueprint $table) {
            $table->string('official_announcement')->nullable();
            $table->text('venue')->nullable();
            $table->text('access_transport')->nullable();
            $table->text('accommodation')->nullable();
            $table->text('organization')->nullable();
            $table->text('contact')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('editions', function (Blueprint $table) {
            $table->dropColumn([
                'official_announcement',
                'venue',
                'access_transport',
                'accommodation',
                'organization',
                'contact',
            ]);
        });
    }
};
