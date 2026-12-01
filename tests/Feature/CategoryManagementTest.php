<?php

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin Perpustakaan',
        'email' => 'admin_kategori@test.com',
        'password' => Hash::make('Admin123!'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->member = User::create([
        'name' => 'Anggota Perpustakaan',
        'email' => 'member_kategori@test.com',
        'password' => Hash::make('Member123!'),
        'role' => 'member',
        'is_active' => true,
    ]);
});

test('admin dapat membuat kategori', function () {
    $this->actingAs($this->admin);

    $response = $this->postJson(route('admin.kategori.store'), [
        'name' => 'Teknologi Informasi',
    ]);

    $response->assertStatus(201)
        ->assertJson([
            'success' => true,
            'message' => 'Kategori berhasil ditambahkan.',
            'data' => [
                'name' => 'Teknologi Informasi',
            ],
        ]);

    $this->assertDatabaseHas('categories', [
        'name' => 'Teknologi Informasi',
    ]);
});

test('nama kosong ditolak', function () {
    $this->actingAs($this->admin);

    $response = $this->postJson(route('admin.kategori.store'), [
        'name' => '',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['name']);
});

test('nama berisi spasi saja ditolak', function () {
    $this->actingAs($this->admin);

    $response = $this->postJson(route('admin.kategori.store'), [
        'name' => '    ',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['name']);
});

test('nama terlalu panjang ditolak', function () {
    $this->actingAs($this->admin);

    $response = $this->postJson(route('admin.kategori.store'), [
        'name' => str_repeat('A', 101),
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['name']);
});

test('kategori duplikat ditolak sesuai normalisasi', function () {
    $this->actingAs($this->admin);

    Category::create(['name' => 'Sains & Teknologi']);

    $responseExact = $this->postJson(route('admin.kategori.store'), [
        'name' => 'Sains & Teknologi',
    ]);

    $responseExact->assertStatus(422)
        ->assertJson([
            'message' => 'Kategori tersebut sudah tersedia. Silakan pilih kategori yang ada.',
        ]);

    $responseCaseAndSpace = $this->postJson(route('admin.kategori.store'), [
        'name' => '   sains & teknologi   ',
    ]);

    $responseCaseAndSpace->assertStatus(422)
        ->assertJson([
            'message' => 'Kategori tersebut sudah tersedia. Silakan pilih kategori yang ada.',
        ]);

    expect(Category::where('name', 'Sains & Teknologi')->count())->toBe(1);
});

test('anggota tidak dapat membuat kategori', function () {
    $this->actingAs($this->member);

    $response = $this->postJson(route('admin.kategori.store'), [
        'name' => 'Kategori Rahasia',
    ]);

    $response->assertStatus(403);
    $this->assertDatabaseMissing('categories', [
        'name' => 'Kategori Rahasia',
    ]);
});

test('tamu tidak dapat membuat kategori', function () {
    $response = $this->postJson(route('admin.kategori.store'), [
        'name' => 'Kategori Tanpa Login',
    ]);

    $response->assertStatus(401);
    $this->assertDatabaseMissing('categories', [
        'name' => 'Kategori Tanpa Login',
    ]);
});

test('respons sukses memuat ID dan nama yang benar', function () {
    $this->actingAs($this->admin);

    $response = $this->postJson(route('admin.kategori.store'), [
        'name' => 'Biografi Tokoh',
    ]);

    $response->assertStatus(201);

    $category = Category::where('name', 'Biografi Tokoh')->first();
    expect($category)->not->toBeNull();

    $response->assertJson([
        'success' => true,
        'data' => [
            'id' => $category->id,
            'name' => 'Biografi Tokoh',
        ],
    ]);
});

test('buku dapat disimpan dengan kategori baru', function () {
    $this->actingAs($this->admin);

    $categoryResponse = $this->postJson(route('admin.kategori.store'), [
        'name' => 'Sastra Klasik',
    ]);
    $categoryResponse->assertStatus(201);
    $categoryId = $categoryResponse->json('data.id');

    $bookResponse = $this->post(route('admin.buku.store'), [
        'book_code' => 'BK-SAT-01',
        'title' => 'Tenggelamnya Kapal Van Der Wijck',
        'author_name' => 'Hamka',
        'category_id' => $categoryId,
        'total_stock' => 3,
        'is_active' => 1,
    ]);

    $bookResponse->assertRedirect(route('admin.buku.index'));

    $book = Book::where('title', 'Tenggelamnya Kapal Van Der Wijck')->first();
    expect($book)->not->toBeNull()
        ->and($book->book_code)->not->toBe('BK-SAT-01')
        ->and($book->category_id)->toBe($categoryId)
        ->and($book->category->name)->toBe('Sastra Klasik');
});

test('ID kategori yang tidak valid ditolak', function () {
    $this->actingAs($this->admin);

    $response = $this->post(route('admin.buku.store'), [
        'book_code' => 'BK-INVALID-CAT',
        'title' => 'Judul Buku Uji',
        'author_name' => 'Penulis Uji',
        'category_id' => 999999,
        'total_stock' => 1,
    ]);

    $response->assertSessionHasErrors(['category_id']);
    $this->assertDatabaseMissing('books', [
        'title' => 'Judul Buku Uji',
    ]);
});

test('validasi buku yang gagal mempertahankan pilihan kategori', function () {
    $this->actingAs($this->admin);

    $category = Category::create(['name' => 'Komik dan Grafis']);

    $response = $this->from(route('admin.buku.create'))->post(route('admin.buku.store'), [
        'book_code' => '',
        'title' => '',
        'author_name' => '',
        'category_id' => $category->id,
        'total_stock' => 1,
    ]);

    $response->assertRedirect(route('admin.buku.create'));
    $response->assertSessionHasErrors(['title', 'author_name']);
    $this->assertEquals($category->id, session('_old_input.category_id'));
});

test('kategori existing tetap digunakan dan tidak diduplikasi', function () {
    $this->actingAs($this->admin);

    $existing = Category::create(['name' => 'Filsafat']);

    $countBefore = Category::count();

    $response = $this->postJson(route('admin.kategori.store'), [
        'name' => 'FILSAFAT',
    ]);

    $response->assertStatus(422)
        ->assertJson([
            'message' => 'Kategori tersebut sudah tersedia. Silakan pilih kategori yang ada.',
            'existing_category' => [
                'id' => $existing->id,
                'name' => 'Filsafat',
            ],
        ]);

    expect(Category::count())->toBe($countBefore);
});

test('admin nonaktif tidak dapat membuat kategori', function () {
    $inactiveAdmin = User::create([
        'name' => 'Admin Nonaktif',
        'email' => 'admin_nonaktif@test.com',
        'password' => Hash::make('Admin123!'),
        'role' => 'admin',
        'is_active' => false,
    ]);

    $this->actingAs($inactiveAdmin);

    $response = $this->postJson(route('admin.kategori.store'), [
        'name' => 'Kategori Terlarang',
    ]);

    $response->assertStatus(403);
    $this->assertDatabaseMissing('categories', [
        'name' => 'Kategori Terlarang',
    ]);
});

test('halaman tambah buku menampilkan tombol dan modal tambah kategori serta placeholder saat belum ada kategori', function () {
    $this->actingAs($this->admin);

    Category::query()->delete();

    $response = $this->get(route('admin.buku.create'));
    $response->assertOk();
    $response->assertSee('Belum ada kategori. Tambahkan kategori terlebih dahulu.');
    $response->assertSee('modalTambahKategori');
    $response->assertSee('btnBukaModalKategori');
    $response->assertSee('Tambah Kategori');
});

test('halaman ubah buku menampilkan tombol dan modal tambah kategori', function () {
    $this->actingAs($this->admin);

    $cat = Category::create(['name' => 'Ensiklopedia']);
    $book = Book::create([
        'book_code' => 'BK-EDIT-01',
        'title' => 'Buku Ensiklopedia Dunia',
        'author_name' => 'Tim Penyusun',
        'category_id' => $cat->id,
        'total_stock' => 1,
    ]);

    $response = $this->get(route('admin.buku.edit', $book->id));
    $response->assertOk();
    $response->assertSee('modalTambahKategori');
    $response->assertSee('btnBukaModalKategori');
    $response->assertSee('Ensiklopedia');
});
