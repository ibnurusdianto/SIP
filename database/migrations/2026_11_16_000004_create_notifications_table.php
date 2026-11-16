<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('loan_item_id')->nullable()->constrained('loan_items')->cascadeOnDelete();
                $table->string('type', 30);
                $table->string('title', 200);
                $table->text('message');
                $table->datetime('read_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'read_at', 'created_at']);
                $table->index('loan_item_id');
            });
        } else {
            Schema::table('notifications', function (Blueprint $table): void {
                if (! Schema::hasColumn('notifications', 'updated_at')) {
                    $table->datetime('updated_at')->nullable()->after('created_at');
                }
            });
        }
    }

    public function down(): void
    {
    }
};
