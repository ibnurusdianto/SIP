<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lending_settings')) {
            Schema::create('lending_settings', function (Blueprint $table): void {
                $table->id();
                $table->unsignedSmallInteger('loan_duration_days')->default(7);
                $table->unsignedSmallInteger('max_active_loans')->default(3);
                $table->decimal('daily_fine_rate', 12, 2)->default(1000.00);
                $table->string('timezone', 50)->default('Asia/Jakarta');
                $table->timestamps();
            });
        } else {
            Schema::table('lending_settings', function (Blueprint $table): void {
                if (! Schema::hasColumn('lending_settings', 'loan_duration_days')) {
                    $table->unsignedSmallInteger('loan_duration_days')->default(7)->after('id');
                }
                if (! Schema::hasColumn('lending_settings', 'max_active_loans')) {
                    $table->unsignedSmallInteger('max_active_loans')->default(3)->after('loan_duration_days');
                }
                if (! Schema::hasColumn('lending_settings', 'timezone')) {
                    $table->string('timezone', 50)->default('Asia/Jakarta')->after('daily_fine_rate');
                }
            });
        }

        if (! Schema::hasTable('loans')) {
            Schema::create('loans', function (Blueprint $table): void {
                $table->id();
                $table->string('loan_code', 50)->unique();
                $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
                $table->datetime('requested_at');
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['member_id', 'requested_at']);
                $table->index('requested_at');
            });
        } else {
            Schema::table('loans', function (Blueprint $table): void {
                if (! Schema::hasColumn('loans', 'loan_code')) {
                    $table->string('loan_code', 50)->nullable()->after('id');
                }
                if (! Schema::hasColumn('loans', 'notes')) {
                    $table->text('notes')->nullable()->after('requested_at');
                }
            });

            $existingLoans = DB::table('loans')->whereNull('loan_code')->orWhere('loan_code', '')->get();
            foreach ($existingLoans as $l) {
                $reqDate = ! empty($l->requested_at) ? date('Ymd', strtotime($l->requested_at)) : date('Ymd');
                $code = sprintf('PJ-%s-%04d', $reqDate, $l->id);
                DB::table('loans')->where('id', $l->id)->update(['loan_code' => $code]);
            }
        }

        if (! Schema::hasTable('loan_items')) {
            Schema::create('loan_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('loan_id')->constrained('loans')->restrictOnDelete();
                $table->foreignId('book_id')->constrained('books')->restrictOnDelete();
                $table->foreignId('book_copy_id')->nullable()->constrained('book_copies')->nullOnDelete();
                $table->string('status', 30)->default('borrowed');
                $table->datetime('borrowed_at')->nullable();
                $table->date('due_on')->nullable();
                $table->datetime('returned_at')->nullable();
                $table->decimal('daily_fine_rate', 12, 2)->nullable();
                $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->datetime('processed_at')->nullable();
                $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['status', 'due_on']);
                $table->index('borrowed_at');
                $table->index('returned_at');
                $table->index(['book_id', 'status']);
            });
        } else {
            Schema::table('loan_items', function (Blueprint $table): void {
                if (! Schema::hasColumn('loan_items', 'book_id')) {
                    $table->unsignedBigInteger('book_id')->nullable()->after('loan_id');
                }
                if (! Schema::hasColumn('loan_items', 'processed_at')) {
                    $table->datetime('processed_at')->nullable()->after('processed_by');
                }
            });

            if (Schema::hasColumn('loan_items', 'book_id') && Schema::hasTable('book_copies')) {
                DB::table('loan_items')
                    ->join('book_copies', 'loan_items.book_copy_id', '=', 'book_copies.id')
                    ->whereNull('loan_items.book_id')
                    ->update(['loan_items.book_id' => DB::raw('book_copies.book_id')]);
            }
        }

        if (! Schema::hasTable('fines')) {
            Schema::create('fines', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('loan_item_id')->unique()->constrained('loan_items')->restrictOnDelete();
                $table->decimal('final_amount', 18, 2)->default(0);
                $table->string('payment_status', 20)->default('unpaid');
                $table->datetime('paid_at')->nullable();
                $table->timestamps();

                $table->index(['payment_status', 'created_at']);
            });
        }
    }

    public function down(): void
    {
    }
};
