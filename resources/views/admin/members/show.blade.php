@extends('layouts.admin')

@section('title', 'Detail Anggota')
@section('page_title', 'Profil Anggota: ' . $member->user->name)
@section('page_subtitle', 'Informasi akun mahasiswa, riwayat peminjaman, dan status denda')

@section('breadcrumbs')
  <li class="breadcrumb-item"><a href="{{ route('admin.anggota.index') }}" class="text-decoration-none">Anggota</a></li>
  <li class="breadcrumb-item active" aria-current="page">Detail</li>
@endsection

@section('content')
  <div class="row g-4">
    <div class="col-12 col-md-4">
      <div class="card border-0 shadow-sm text-center p-4 mb-4">
        @if ($member->user->profile_photo_url)
          <img src="{{ $member->user->profile_photo_url }}" alt="Foto profil {{ $member->user->name }}" class="rounded-circle shadow-sm mx-auto mb-3" style="width: 72px; height: 72px; object-fit: cover;" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';" />
          <div class="rounded-circle bg-primary text-white align-items-center justify-content-center mx-auto mb-3 shadow-sm" style="width: 72px; height: 72px; font-size: 28px; font-weight: bold; display: none;">
            {{ $member->user->initial }}
          </div>
        @else
          <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mx-auto mb-3 shadow-sm" style="width: 72px; height: 72px; font-size: 28px; font-weight: bold;">
            {{ $member->user->initial }}
          </div>
        @endif
        <h2 class="fs-5 fw-bold mb-1">{{ $member->user->name }}</h2>
        <p class="text-secondary small mb-2">{{ $member->user->email }}</p>
        <div class="d-flex justify-content-center gap-2 mb-3">
          @if ($member->user->is_active)
            <span class="badge text-bg-success">Akun Aktif</span>
          @else
            <span class="badge text-bg-secondary">Akun Nonaktif</span>
          @endif
          @if ($member->trashed())
            <span class="badge text-bg-dark">Diarsipkan</span>
          @endif
          <span class="badge text-bg-info text-dark">Mahasiswa</span>
        </div>

        <div class="d-grid gap-2">
          @if ($member->trashed())
            <form action="{{ route('admin.anggota.restore', $member->id) }}" method="POST">
              @csrf
              <button type="submit" class="btn btn-primary btn-sm w-100">
                <i class="bi bi-arrow-counterclockwise me-1"></i> Pulihkan Anggota
              </button>
            </form>
          @else
            <a href="{{ route('admin.anggota.edit', $member->id) }}" class="btn btn-outline-primary btn-sm">
              <i class="bi bi-pencil me-1"></i> Ubah Profil Anggota
            </a>
          @endif
        </div>
      </div>

      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent py-3">
          <h3 class="card-title fs-6 fw-bold mb-0">Informasi Keanggotaan</h3>
        </div>
        <div class="card-body p-0">
          <ul class="list-group list-group-flush small">
            <li class="list-group-item d-flex justify-content-between py-2">
              <span class="text-secondary">NIM:</span>
              <span class="fw-semibold font-monospace">{{ $member->student_number }}</span>
            </li>
            <li class="list-group-item d-flex justify-content-between py-2">
              <span class="text-secondary">No. Anggota:</span>
              <span class="font-monospace">{{ $member->membership_number }}</span>
            </li>
            <li class="list-group-item d-flex justify-content-between py-2">
              <span class="text-secondary">Program Studi:</span>
              <span>{{ $member->study_program ?? '—' }}</span>
            </li>
            <li class="list-group-item d-flex justify-content-between py-2">
              <span class="text-secondary">No. Telepon:</span>
              <span>{{ $member->phone_number ?? '—' }}</span>
            </li>
            <li class="list-group-item d-flex justify-content-between py-2">
              <span class="text-secondary">Tanggal Bergabung:</span>
              <span>{{ $member->joined_on ? $member->joined_on->format('d/m/Y') : '—' }}</span>
            </li>
            <li class="list-group-item py-2">
              <div class="text-secondary mb-1">Alamat:</div>
              <div>{{ $member->address ?? '—' }}</div>
            </li>
          </ul>
        </div>
      </div>
    </div>

    <div class="col-12 col-md-8">
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-transparent py-3">
          <h3 class="card-title fs-5 fw-bold mb-0">Riwayat Peminjaman Buku</h3>
        </div>
        <div class="card-body p-0">
          @if ($loanItems->isNotEmpty())
            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                  <tr>
                    <th scope="col" class="text-center" style="width: 50px;">#</th>
                    <th scope="col">Kode Transaksi</th>
                    <th scope="col">Judul Buku</th>
                    <th scope="col">Tgl Pinjam</th>
                    <th scope="col">Jatuh Tempo</th>
                    <th scope="col">Tgl Kembali</th>
                    <th scope="col">Status</th>
                    <th scope="col">Denda</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach ($loanItems as $index => $item)
                    <tr>
                      <td class="text-center text-secondary small">{{ $loanItems->firstItem() + $index }}</td>
                      <td class="font-monospace small">{{ $item->loan->loan_code }}</td>
                      <td>
                        <div class="fw-semibold">{{ $item->book->title ?? '—' }}</div>
                        <div class="text-secondary small">{{ $item->book->book_code ?? '' }}</div>
                      </td>
                      <td class="small">{{ $item->borrowed_at ? $item->borrowed_at->format('d/m/Y') : '—' }}</td>
                      <td class="small">{{ $item->due_on ? $item->due_on->format('d/m/Y') : '—' }}</td>
                      <td class="small">{{ $item->returned_at ? $item->returned_at->format('d/m/Y') : '—' }}</td>
                      <td>
                        @if ($item->status === 'returned')
                          <span class="badge text-bg-success">Dikembalikan</span>
                        @elseif ($item->is_overdue)
                          <span class="badge text-bg-danger">Terlambat ({{ $item->days_late }} hari)</span>
                        @else
                          <span class="badge text-bg-primary">Dipinjam</span>
                        @endif
                      </td>
                      <td>
                        @php
                          $fine = $item->calculated_fine;
                        @endphp
                        @if ($fine > 0)
                          <span class="text-danger fw-bold">Rp {{ number_format($fine, 0, ',', '.') }}</span>
                        @else
                          <span class="text-secondary small">Rp 0</span>
                        @endif
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>

            <div class="p-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
              <div class="text-secondary small">
                Menampilkan {{ $loanItems->firstItem() ?? 0 }} - {{ $loanItems->lastItem() ?? 0 }} dari {{ $loanItems->total() }} riwayat transaksi
              </div>
              {{ $loanItems->links('pagination::bootstrap-5') }}
            </div>
          @else
            <div class="py-5 text-center text-secondary">
              <i class="bi bi-clock-history fs-2 mb-2 d-block"></i>
              <p class="mb-0">Anggota ini belum pernah melakukan transaksi peminjaman buku.</p>
            </div>
          @endif
        </div>
      </div>
    </div>
  </div>
@endsection
