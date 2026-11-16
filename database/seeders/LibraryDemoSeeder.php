<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Fine;
use App\Models\LendingSetting;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Member;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class LibraryDemoSeeder extends Seeder
{
    public function run(): void
    {
        LendingSetting::firstOrCreate(
            ['id' => 1],
            [
                'loan_duration_days' => 7,
                'max_active_loans' => 3,
                'daily_fine_rate' => 1000,
                'timezone' => 'Asia/Jakarta',
            ]
        );

        $adminEmail = env('ADMIN_EMAIL', 'hasna@sip.test');
        $adminPassword = env('ADMIN_PASSWORD', 'AdminHasna123!');
        $hashedAdminPassword = Hash::make($adminPassword);

        $admin = User::firstOrCreate(
            ['email' => $adminEmail],
            [
                'name' => 'Hasna Putri Ramadhani',
                'password' => $hashedAdminPassword,
                'password_hash' => $hashedAdminPassword,
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        $catRPL = Category::firstOrCreate(['name' => 'Rekayasa Perangkat Lunak']);
        $catDB = Category::firstOrCreate(['name' => 'Basis Data & Sistem Informasi']);
        $catNet = Category::firstOrCreate(['name' => 'Jaringan & Keamanan Siber']);
        $catAI = Category::firstOrCreate(['name' => 'Sains Data & Kecerdasan Buatan']);

        $booksData = [
            [
                'book_code' => 'BK-001',
                'title' => 'Pemrograman Web Modern dengan Laravel & Tailwind CSS',
                'author_name' => 'Hasna Putri Ramadhani',
                'category_id' => $catRPL->id,
                'isbn' => '978-602-0001-01-1',
                'publisher' => 'Informatika Press',
                'publication_year' => 2024,
                'shelf_location' => 'Rak A-01',
                'total_stock' => 5,
                'is_active' => true,
                'description' => 'Panduan komprehensif merancang dan membangun aplikasi web berskala produksi menggunakan framework Laravel dan Tailwind CSS.',
            ],
            [
                'book_code' => 'BK-002',
                'title' => 'Perancangan Basis Data Relasional & Optimasi Kueri',
                'author_name' => 'Dr. Bambang Sudarsono',
                'category_id' => $catDB->id,
                'isbn' => '978-602-0002-02-2',
                'publisher' => 'Pustaka Sains Tekno',
                'publication_year' => 2023,
                'shelf_location' => 'Rak B-02',
                'total_stock' => 4,
                'is_active' => true,
                'description' => 'Konsep normalisasi, pemodelan data tingkat lanjut, indexing, serta strategi penguncian transaksi konkurensi pada basis data.',
            ],
            [
                'book_code' => 'BK-003',
                'title' => 'Struktur Data dan Algoritma Pemrograman',
                'author_name' => 'Rina Wijaya, M.Kom.',
                'category_id' => $catRPL->id,
                'isbn' => '978-602-0003-03-3',
                'publisher' => 'Graha Cendekia',
                'publication_year' => 2022,
                'shelf_location' => 'Rak A-02',
                'total_stock' => 3,
                'is_active' => true,
                'description' => 'Pendalaman algoritma pencarian, pengurutan, struktur tree, graph, dan analisis kompleksitas waktu Big-O.',
            ],
            [
                'book_code' => 'BK-004',
                'title' => 'Fundamental Keamanan Jaringan & Ethical Hacking',
                'author_name' => 'Ahmad Fauzi, S.T.',
                'category_id' => $catNet->id,
                'isbn' => '978-602-0004-04-4',
                'publisher' => 'Cyber Tech ID',
                'publication_year' => 2023,
                'shelf_location' => 'Rak C-01',
                'total_stock' => 3,
                'is_active' => true,
                'description' => 'Teknik mitigasi kerentanan, firewall platform, protokol kriptografi modern, dan pemindaian penetrasi keamanan.',
            ],
            [
                'book_code' => 'BK-005',
                'title' => 'Dasar-Dasar Machine Learning & Data Analytics',
                'author_name' => 'Citra Maharani, Ph.D.',
                'category_id' => $catAI->id,
                'isbn' => '978-602-0005-05-5',
                'publisher' => 'Media Komputindo',
                'publication_year' => 2024,
                'shelf_location' => 'Rak D-03',
                'total_stock' => 2,
                'is_active' => true,
                'description' => 'Pengantar pembelajaran mesin supervised dan unsupervised, pipeline analisis data, dan evaluasi akurasi model prediktif.',
            ],
        ];

        $books = [];
        foreach ($booksData as $data) {
            $book = Book::firstOrCreate(['book_code' => $data['book_code']], $data);
            $books[$data['book_code']] = $book;

            for ($i = 1; $i <= $book->total_stock; $i++) {
                BookCopy::firstOrCreate(
                    [
                        'book_id' => $book->id,
                        'inventory_code' => sprintf('%s-%03d', $book->book_code, $i),
                    ],
                    [
                        'inventory_status' => 'circulating',
                    ]
                );
            }
        }

        $membersData = [
            [
                'name' => 'Andi Pratama',
                'email' => 'andi@mahasiswa.test',
                'password' => 'Mahasiswa123!',
                'student_number' => '2024001',
                'study_program' => 'Sistem Informasi',
                'phone_number' => '081234567890',
                'address' => 'Jl. Boulevard Kampus No. 12, Yogyakarta',
            ],
            [
                'name' => 'Budi Santoso',
                'email' => 'budi@mahasiswa.test',
                'password' => 'Mahasiswa123!',
                'student_number' => '2024002',
                'study_program' => 'Teknologi Informasi',
                'phone_number' => '081234567891',
                'address' => 'Jl. Kaliurang KM 5, Sleman',
            ],
            [
                'name' => 'Siti Rahmawati',
                'email' => 'siti@mahasiswa.test',
                'password' => 'Mahasiswa123!',
                'student_number' => '2024003',
                'study_program' => 'Informatika',
                'phone_number' => '081234567892',
                'address' => 'Jl. Gejayan No. 45, Yogyakarta',
            ],
        ];

        $members = [];
        foreach ($membersData as $mData) {
            $hashedPass = Hash::make($mData['password']);
            $user = User::firstOrCreate(
                ['email' => $mData['email']],
                [
                    'name' => $mData['name'],
                    'password' => $hashedPass,
                    'password_hash' => $hashedPass,
                    'role' => 'member',
                    'is_active' => true,
                ]
            );

            $member = Member::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'membership_number' => $mData['student_number'],
                    'student_number' => $mData['student_number'],
                    'study_program' => $mData['study_program'],
                    'phone_number' => $mData['phone_number'],
                    'address' => $mData['address'],
                    'joined_on' => Carbon::now()->subMonths(3)->toDateString(),
                ]
            );

            $members[$mData['student_number']] = $member;
        }

        $now = Carbon::now('Asia/Jakarta');

        $loan1 = Loan::firstOrCreate(
            ['loan_code' => 'PJ-DEMO-0001'],
            [
                'member_id' => $members['2024001']->id,
                'requested_at' => $now->copy()->subDays(2),
                'notes' => 'Peminjaman demo: aktif tepat waktu',
            ]
        );

        if (! LoanItem::where('loan_id', $loan1->id)->exists()) {
            LoanItem::create([
                'loan_id' => $loan1->id,
                'book_id' => $books['BK-001']->id,
                'book_copy_id' => $books['BK-001']->copies()->first()?->id,
                'status' => 'borrowed',
                'processed_by' => $admin->id,
                'processed_at' => $now->copy()->subDays(2),
                'borrowed_at' => $now->copy()->subDays(2),
                'due_on' => $now->copy()->addDays(5)->toDateString(),
                'daily_fine_rate' => 1000,
            ]);
        }

        $loan2 = Loan::firstOrCreate(
            ['loan_code' => 'PJ-DEMO-0002'],
            [
                'member_id' => $members['2024002']->id,
                'requested_at' => $now->copy()->subDays(10),
                'notes' => 'Peminjaman demo: aktif terlambat 3 hari',
            ]
        );

        if (! LoanItem::where('loan_id', $loan2->id)->exists()) {
            LoanItem::create([
                'loan_id' => $loan2->id,
                'book_id' => $books['BK-002']->id,
                'book_copy_id' => $books['BK-002']->copies()->first()?->id,
                'status' => 'borrowed',
                'processed_by' => $admin->id,
                'processed_at' => $now->copy()->subDays(10),
                'borrowed_at' => $now->copy()->subDays(10),
                'due_on' => $now->copy()->subDays(3)->toDateString(),
                'daily_fine_rate' => 1000,
            ]);
        }

        $loan3 = Loan::firstOrCreate(
            ['loan_code' => 'PJ-DEMO-0003'],
            [
                'member_id' => $members['2024003']->id,
                'requested_at' => $now->copy()->subDays(14),
                'notes' => 'Peminjaman demo: selesai tepat waktu',
            ]
        );

        $item3 = LoanItem::where('loan_id', $loan3->id)->first();
        if (! $item3) {
            $item3 = LoanItem::create([
                'loan_id' => $loan3->id,
                'book_id' => $books['BK-003']->id,
                'book_copy_id' => $books['BK-003']->copies()->first()?->id,
                'status' => 'returned',
                'processed_by' => $admin->id,
                'processed_at' => $now->copy()->subDays(14),
                'borrowed_at' => $now->copy()->subDays(14),
                'due_on' => $now->copy()->subDays(7)->toDateString(),
                'returned_at' => $now->copy()->subDays(8),
                'daily_fine_rate' => 1000,
                'received_by' => $admin->id,
            ]);
        }

        if ($item3 && ! Fine::where('loan_item_id', $item3->id)->exists()) {
            Fine::create([
                'loan_item_id' => $item3->id,
                'final_amount' => 0,
                'payment_status' => 'paid',
                'paid_at' => $now->copy()->subDays(8),
            ]);
        }

        $loan4 = Loan::firstOrCreate(
            ['loan_code' => 'PJ-DEMO-0004'],
            [
                'member_id' => $members['2024001']->id,
                'requested_at' => $now->copy()->subDays(20),
                'notes' => 'Peminjaman demo: selesai terlambat 2 hari',
            ]
        );

        $item4 = LoanItem::where('loan_id', $loan4->id)->first();
        if (! $item4) {
            $item4 = LoanItem::create([
                'loan_id' => $loan4->id,
                'book_id' => $books['BK-004']->id,
                'book_copy_id' => $books['BK-004']->copies()->first()?->id,
                'status' => 'returned',
                'processed_by' => $admin->id,
                'processed_at' => $now->copy()->subDays(20),
                'borrowed_at' => $now->copy()->subDays(20),
                'due_on' => $now->copy()->subDays(13)->toDateString(),
                'returned_at' => $now->copy()->subDays(11),
                'daily_fine_rate' => 1000,
                'received_by' => $admin->id,
            ]);
        }

        if ($item4 && ! Fine::where('loan_item_id', $item4->id)->exists()) {
            Fine::create([
                'loan_item_id' => $item4->id,
                'final_amount' => 2000,
                'payment_status' => 'unpaid',
                'paid_at' => null,
            ]);
        }
    }
}
