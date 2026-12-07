<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('landowner_permissions', function (Blueprint $table): void {
            $table->string('landowner_email')->nullable()->change();
            $table->string('share_code', 32)->nullable()->unique();
            $table->string('requested_contact_email')->nullable();
            $table->json('agreement')->nullable();
            $table->unsignedInteger('agreement_version')->default(1);
        });
    }

    public function down(): void
    {
        Schema::table('landowner_permissions', function (Blueprint $table): void {
            $table->dropUnique(['share_code']);
            $table->dropColumn(['share_code', 'requested_contact_email', 'agreement', 'agreement_version']);
        });
    }
};
