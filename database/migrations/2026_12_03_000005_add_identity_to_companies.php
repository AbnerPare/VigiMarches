<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Identity written on the company's bids: legal form, tax and trade register numbers,
     * contact details, legal representative and bank. The search profile stays in the profile column.
     */
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('legal_name')->nullable()->after('name');
            $table->string('legal_form', 60)->nullable()->after('legal_name');
            $table->string('ifu', 40)->nullable()->after('legal_form');
            $table->string('rccm', 60)->nullable()->after('ifu');
            $table->string('address')->nullable()->after('rccm');
            $table->string('city', 120)->nullable()->after('address');
            $table->string('phone', 40)->nullable()->after('city');
            $table->string('email', 180)->nullable()->after('phone');
            $table->string('website')->nullable()->after('email');
            $table->string('representative_name', 160)->nullable()->after('website');
            $table->string('representative_title', 120)->nullable()->after('representative_name');
            $table->string('bank_name', 160)->nullable()->after('representative_title');
            $table->string('bank_account', 80)->nullable()->after('bank_name');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn([
                'legal_name', 'legal_form', 'ifu', 'rccm', 'address', 'city', 'phone', 'email', 'website',
                'representative_name', 'representative_title', 'bank_name', 'bank_account',
            ]);
        });
    }
};
