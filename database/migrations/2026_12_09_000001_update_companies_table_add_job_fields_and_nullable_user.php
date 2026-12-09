<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
            $table->dropColumn('commercial_register_number');
            $table->foreignId('profession_id')
                ->nullable()
                ->after('industry')
                ->constrained('professions')
                ->nullOnDelete();
            $table->decimal('salary', 10, 2)
                ->nullable()
                ->after('profession_id');
            $table->unsignedInteger('age')
                ->nullable()
                ->after('salary');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropForeign(['profession_id']);
            $table->dropColumn(['profession_id', 'salary', 'age']);
            $table->string('commercial_register_number')->nullable()->after('company_name');
            $table->foreignId('user_id')->nullable(false)->change();
        });
    }
};
