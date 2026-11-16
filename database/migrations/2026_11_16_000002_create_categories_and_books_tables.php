<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('categories')) {
            Schema::create('categories', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 100)->unique();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('books')) {
            Schema::create('books', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
                $table->string('book_code', 50)->unique();
                $table->string('isbn', 30)->nullable()->unique();
                $table->string('title', 255);
                $table->string('author_name', 255);
                $table->string('publisher', 200)->nullable();
                $table->unsignedSmallInteger('publication_year')->nullable();
                $table->string('shelf_location', 100)->nullable();
                $table->text('description')->nullable();
                $table->string('cover_image', 255)->nullable();
                $table->unsignedInteger('total_stock')->default(0);
                $table->boolean('is_active')->default(true);
                $table->softDeletes();
                $table->timestamps();

                $table->index('title');
                $table->index('author_name');
                $table->index('is_active');
            });
        } else {
            Schema::table('books', function (Blueprint $table): void {
                if (! Schema::hasColumn('books', 'book_code')) {
                    $table->string('book_code', 50)->nullable()->after('category_id');
                }
                if (! Schema::hasColumn('books', 'description')) {
                    $table->text('description')->nullable()->after('shelf_location');
                }
                if (! Schema::hasColumn('books', 'cover_image')) {
                    $table->string('cover_image', 255)->nullable()->after('description');
                }
                if (! Schema::hasColumn('books', 'total_stock')) {
                    $table->unsignedInteger('total_stock')->default(0)->after('cover_image');
                }
                if (! Schema::hasColumn('books', 'deleted_at')) {
                    $table->softDeletes();
                }
            });

            $existingBooks = DB::table('books')->whereNull('book_code')->orWhere('book_code', '')->get();
            foreach ($existingBooks as $b) {
                $code = sprintf('BK-%03d', $b->id);
                DB::table('books')->where('id', $b->id)->update(['book_code' => $code]);
            }

            if (Schema::hasTable('book_copies')) {
                $allBooks = DB::table('books')->get();
                foreach ($allBooks as $b) {
                    $copiesCount = DB::table('book_copies')->where('book_id', $b->id)->count();
                    if ($b->total_stock == 0 && $copiesCount > 0) {
                        DB::table('books')->where('id', $b->id)->update(['total_stock' => $copiesCount]);
                    }
                }
            }
        }

        if (! Schema::hasTable('book_copies')) {
            Schema::create('book_copies', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('book_id')->constrained('books')->cascadeOnDelete();
                $table->string('inventory_code', 100)->unique();
                $table->string('inventory_status', 30)->default('circulating');
                $table->timestamps();

                $table->index(['book_id', 'inventory_status']);
            });
        }
    }

    public function down(): void
    {
    }
};
