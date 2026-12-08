@extends('admin.layout')

@section('title', 'Pengumuman')
@section('header_title', 'Pengumuman')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">
<style>
    .ql-toolbar.ql-snow {
        border-top-left-radius: 0.5rem;
        border-top-right-radius: 0.5rem;
        border-color: #dee2e6;
        background: #f8fafc;
    }
    .ql-container.ql-snow {
        border-bottom-left-radius: 0.5rem;
        border-bottom-right-radius: 0.5rem;
        border-color: #dee2e6;
        font-family: inherit;
        font-size: 0.95rem;
        min-height: 200px;
    }
    .ql-editor img {
        max-width: 100%;
        height: auto;
        border-radius: 8px;
    }
</style>
@endpush

@php
    $sections = [
        'landing' => [
            'heading' => 'Pop-up Landing Page',
            'desc' => 'Muncul sebagai pop-up saat pengunjung pertama kali membuka website (sebelum login).',
            'icon' => 'public',
        ],
        'dashboard' => [
            'heading' => 'Pengumuman Dashboard Siswa',
            'desc' => 'Tampil di bagian atas dashboard calon siswa dan sebagai pop-up setelah mereka login.',
            'icon' => 'campaign',
        ],
    ];
@endphp

@section('content')
<div class="row justify-content-center">
    <div class="col-xl-9">
        @if($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        @foreach($sections as $scope => $meta)
            @php $data = $announcements[$scope]; $isActive = old('scope') === $scope; @endphp
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-body p-4">
                    <div class="d-flex align-items-start gap-3 mb-4">
                        <span class="material-symbols-outlined text-primary" style="font-size:30px;">{{ $meta['icon'] }}</span>
                        <div>
                            <h5 class="fw-bold text-dark mb-1">{{ $meta['heading'] }}</h5>
                            <p class="text-muted small mb-0">{{ $meta['desc'] }}</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.ppdb.announcement.save') }}" class="announcement-form" data-scope="{{ $scope }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="scope" value="{{ $scope }}">

                        <div class="form-check form-switch mb-4">
                            <input type="hidden" name="enabled" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="enabled_{{ $scope }}" name="enabled" value="1" @checked($isActive ? old('enabled') : $data['enabled'])>
                            <label class="form-check-label fw-semibold" for="enabled_{{ $scope }}">Aktifkan pengumuman ini</label>
                        </div>

                        <div class="mb-3">
                            <label for="title_{{ $scope }}" class="form-label fw-semibold">Judul pengumuman</label>
                            <input type="text" class="form-control" id="title_{{ $scope }}" name="title" maxlength="150" value="{{ $isActive ? old('title') : $data['title'] }}" placeholder="Contoh: Pendaftaran gelombang 1 dibuka">
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold">Isi pengumuman</label>
                            <!-- Hidden input untuk menampung HTML dari Quill -->
                            <input type="hidden" id="message_{{ $scope }}" name="message" value="{{ $isActive ? old('message') : $data['message'] }}">
                            
                            <!-- Editor container -->
                            <div id="editor_{{ $scope }}">
                                {!! $isActive ? old('message') : $data['message'] !!}
                            </div>
                            <div class="form-text mt-2">Mendukung format teks tebal/miring, heading, daftar list, tautan link, dan insert gambar (poster/brosur).</div>
                        </div>

                        <button type="submit" class="btn btn-primary fw-semibold d-inline-flex align-items-center gap-2">
                            <span class="material-symbols-outlined" style="font-size:18px;">save</span>
                            Simpan
                        </button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const toolbarOptions = [
            [{ 'header': [1, 2, 3, false] }],
            ['bold', 'italic', 'underline', 'strike'],
            [{ 'color': [] }, { 'background': [] }],
            [{ 'list': 'ordered' }, { 'list': 'bullet' }],
            [{ 'align': [] }],
            ['link', 'image'],
            ['clean']
        ];

        const scopes = ['landing', 'dashboard'];
        const editors = {};

        scopes.forEach(scope => {
            const container = document.getElementById('editor_' + scope);
            if (!container) return;

            editors[scope] = new Quill('#editor_' + scope, {
                theme: 'snow',
                placeholder: 'Tuliskan informasi pengumuman di sini...',
                modules: {
                    toolbar: toolbarOptions
                }
            });
        });

        // Sync HTML dari editor ke hidden input saat submit form
        document.querySelectorAll('.announcement-form').forEach(form => {
            form.addEventListener('submit', function () {
                const scope = this.getAttribute('data-scope');
                const editor = editors[scope];
                const input = document.getElementById('message_' + scope);

                if (editor && input) {
                    // Jika editor kosong (hanya whitespace / newline bawaan Quill), set empty string
                    const text = editor.getText().trim();
                    if (!text && editor.root.innerHTML === '<p><br></p>') {
                        input.value = '';
                    } else {
                        input.value = editor.root.innerHTML;
                    }
                }
            });
        });
    });
</script>
@endpush
