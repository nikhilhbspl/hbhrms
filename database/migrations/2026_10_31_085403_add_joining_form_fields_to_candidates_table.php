<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('candidates', function (Blueprint $table) {
            $table->string('alternate_contact_number', 25)->nullable()->after('mobile');
            $table->string('reference_2_name', 150)->nullable()->after('highest_education');
            $table->text('medical_details')->nullable()->after('reference_2_name');
            $table->string('nominee_name', 150)->nullable()->after('medical_details');
            $table->string('nominee_relationship', 100)->nullable()->after('nominee_name');
            $table->string('nominee_contact_number', 25)->nullable()->after('nominee_relationship');
            $table->text('nominee_address')->nullable()->after('nominee_contact_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('candidates', function (Blueprint $table) {
            $table->dropColumn([
                'alternate_contact_number',
                'reference_2_name',
                'medical_details',
                'nominee_name',
                'nominee_relationship',
                'nominee_contact_number',
                'nominee_address',
            ]);
        });
    }
};
