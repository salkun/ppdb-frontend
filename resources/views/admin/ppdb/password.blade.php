@extends('admin.layout')

@section('title', 'Ganti Password')
@section('header_title', 'Ganti Password Admin')

@section('content')
<div class="card border-0 shadow-sm rounded-3" style="max-width:520px;">
    <div class="card-body p-4">
        <p class="small text-muted">Mengganti password untuk akun <strong>{{ session('admin_user.username', 'Administrator') }}</strong>.</p>

        <form method="POST" action="{{ route('admin.password.update') }}">
            @csrf
            @method('PUT')
            @foreach(['current_password' => ['Password lama', 'current-password'], 'password' => ['Password baru (minimal 8 karakter)', 'new-password'], 'password_confirmation' => ['Ulangi password baru', 'new-password']] as $field => [$label, $autocomplete])
                <div class="mb-3">
                    <label class="form-label small fw-semibold" for="{{ $field }}">{{ $label }}</label>
                    <input type="password" class="form-control @error($field) is-invalid @enderror" id="{{ $field }}" name="{{ $field }}" autocomplete="{{ $autocomplete }}" required>
                    @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            @endforeach
            <button type="submit" class="btn btn-primary fw-semibold">Simpan Password</button>
        </form>
    </div>
</div>
@endsection
