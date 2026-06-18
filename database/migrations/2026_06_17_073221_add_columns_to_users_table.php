<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('employee_id')->unique()->nullable()->after('id');
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete()->after('email');
            $table->string('position')->nullable()->after('department_id');
            $table->string('phone')->nullable()->after('position');
            $table->string('photo')->nullable()->after('phone');
            $table->enum('status', ['active', 'inactive'])->default('active')->after('photo');
        });

        Schema::table('departments', function (Blueprint $table) {
            $table->foreign('manager_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->dropForeign(['manager_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('department_id');
            $table->dropColumn(['employee_id', 'position', 'phone', 'photo', 'status']);
        });
    }
};
