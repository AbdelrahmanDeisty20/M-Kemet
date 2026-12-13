<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            if (! Schema::hasColumn('applications', 'initiated_by')) {
                $table->enum('initiated_by', ['company', 'candidate'])
                    ->default('company')
                    ->after('candidate_profile_id');
            }

            $table->index(['company_id', 'candidate_profile_id'], 'applications_company_candidate_idx');
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropIndex('applications_company_candidate_idx');

            if (Schema::hasColumn('applications', 'initiated_by')) {
                $table->dropColumn('initiated_by');
            }
        });
    }
};
