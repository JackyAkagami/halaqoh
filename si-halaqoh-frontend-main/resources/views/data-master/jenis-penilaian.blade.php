@extends('layouts.app')

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            {{ $editId ? 'Edit Jenis Penilaian' : 'Tambah Jenis Penilaian' }}
                        </h5>
                    </div>
                    <div class="card-body">
                        @if ($editId && !$editData)
                            <div class="alert alert-danger">
                                Data yang ingin Anda edit tidak ditemukan.
                            </div>
                        @endif

                        <form
                            action="{{ $editId ? '/data-master/jenis-penilaian/' . $editId : '/data-master/jenis-penilaian' }}"
                            method="POST">
                            @csrf
                            @if ($editId)
                                @method('PUT')
                            @endif

                            <div class="mb-3">
                                <label for="nama" class="form-label">Nama Penilaian</label>
                                <input type="text" class="form-control @error('nama') is-invalid @enderror"
                                    id="nama" name="nama"
                                    value="{{ old('nama', $editData['nama'] ?? '') }}" required>
                                @error('nama')
                                    <div class="invalid-feedback">
                                        {{ $message }}
                                    </div>
                                @enderror
                                <div class="form-text">Contoh: Kelancaran dan kefasihan</div>
                            </div>

                            <div class="mb-3">
                                <label for="kode" class="form-label">Kode</label>
                                <input type="text" class="form-control @error('kode') is-invalid @enderror"
                                    id="kode" name="kode"
                                    value="{{ old('kode', $editData['kode'] ?? '') }}" required
                                    pattern="[A-Z0-9_]+">
                                @error('kode')
                                    <div class="invalid-feedback">
                                        {{ $message }}
                                    </div>
                                @enderror
                                <div class="form-text">Contoh: TAHSIN_KELANCARAN (huruf besar, tanpa spasi)</div>
                            </div>

                            <div class="mb-3">
                                <label for="max_score" class="form-label">Skor Maksimal</label>
                                <input type="number" class="form-control @error('max_score') is-invalid @enderror"
                                    id="max_score" name="max_score"
                                    value="{{ old('max_score', $editData['max_score'] ?? 100) }}">
                                @error('max_score')
                                    <div class="invalid-feedback">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <div class="d-flex justify-content-end">
                                @if ($editId)
                                    <a href="/data-master/jenis-penilaian" class="btn btn-secondary me-2">Batal</a>
                                @endif
                                <button type="submit" class="btn btn-primary">
                                    {{ $editId ? 'Simpan Perubahan' : 'Simpan' }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Daftar Jenis Penilaian</h5>
                    </div>
                    <div class="card-body">
                        @include('partials.alerts')

                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>No.</th>
                                        <th>Nama Penilaian</th>
                                        <th>Kode</th>
                                        <th>Skor Maks.</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($kategori as $item)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>{{ $item['nama'] }}</td>
                                            <td>
                                                <span class="badge bg-secondary">{{ $item['kode'] }}</span>
                                            </td>
                                            <td>{{ $item['max_score'] }}</td>
                                            <td>
                                                <a href="/data-master/jenis-penilaian?edit={{ $item['id'] }}"
                                                    class="btn btn-sm btn-warning">
                                                    <i class="bi bi-pencil-square"></i> Edit
                                                </a>
                                                <button type="button" class="btn btn-sm btn-danger"
                                                    onclick="document.getElementById('delete-form-{{ $item['id'] }}').submit();">
                                                    <i class="bi bi-trash"></i> Hapus
                                                </button>
                                                <form id="delete-form-{{ $item['id'] }}"
                                                    action="/data-master/jenis-penilaian/{{ $item['id'] }}"
                                                    method="POST" class="d-none">
                                                    @csrf
                                                    @method('DELETE')
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center">
                                                Belum ada data jenis penilaian.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection