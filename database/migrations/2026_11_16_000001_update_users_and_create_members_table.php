<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                if (! Schema::hasColumn('users', 'password')) {
                    $table->string('password')->nullable()->after('email');
                }
                if (! Schema::hasColumn('users', 'password_hash')) {
                    $table->string('password_hash')->nullable()->after('password');
                }
                if (! Schema::hasColumn('users', 'role')) {
                    $table->string('role', 20)->default('member')->after('password_hash');
                }
                if (! Schema::hasColumn('users', 'is_active')) {
                    $table->boolean('is_active')->default(true)->after('role');
                }
                if (! Schema::hasColumn('users', 'remember_token')) {
                    $table->rememberToken();
                }
                if (! Schema::hasColumn('users', 'email_verified_at')) {
                    $table->timestamp('email_verified_at')->nullable()->after('email');
                }
            });

            if (Schema::hasColumn('users', 'password') && Schema::hasColumn('users', 'password_hash')) {
                DB::table('users')
                    ->whereNull('password')
                    ->orWhere('password', '')
                    ->update(['password' => DB::raw('password_hash')]);
            }
        }

        if (! Schema::hasTable('members')) {
            Schema::create('members', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->string('membership_number', 50)->unique();
                $table->string('student_number', 50)->unique();
                $table->string('study_program', 150)->nullable();
                $table->string('phone_number', 30)->nullable();
                $table->text('address')->nullable();
                $table->date('joined_on');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
    }
};
