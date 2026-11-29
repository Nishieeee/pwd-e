<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE verification_requests DROP CONSTRAINT IF EXISTS verification_requests_type_check');
        DB::statement("ALTER TABLE verification_requests ADD CONSTRAINT verification_requests_type_check CHECK (type IN ('pwd_id', 'medical_certificate', 'both', 'business_permit'))");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE verification_requests DROP CONSTRAINT IF EXISTS verification_requests_type_check');
        DB::statement("ALTER TABLE verification_requests ADD CONSTRAINT verification_requests_type_check CHECK (type IN ('pwd_id', 'business_permit'))");
    }
};
