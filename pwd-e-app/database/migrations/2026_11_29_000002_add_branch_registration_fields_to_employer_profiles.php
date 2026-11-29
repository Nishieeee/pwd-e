<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employer_profiles', function (Blueprint $table) {
            $table->boolean('is_branch_office')->default(false)->after('company_type');
            $table->string('branch_name', 150)->nullable()->after('is_branch_office');
            $table->string('headquarters_name', 180)->nullable()->after('branch_name');
        });
    }

    public function down(): void
    {
        Schema::table('employer_profiles', function (Blueprint $table) {
            $table->dropColumn(['is_branch_office', 'branch_name', 'headquarters_name']);
        });
    }
};
