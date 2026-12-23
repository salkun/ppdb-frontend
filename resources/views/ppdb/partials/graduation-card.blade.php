<div class="grad-scroll" data-type="{{ $result['type'] }}">
    <div class="grad-rod"></div>
    <div class="grad-paper">
        <div class="grad-paper-inner">
            <div class="grad-school">SMPS2 Al-Muhajirin · SPMB 2027/2028</div>
            <h2 class="grad-headline">{{ $result['passed'] ? 'Selamat, ' . $result['first_name'] . '!' : 'Terima kasih, ' . $result['first_name'] }}</h2>
            <p class="grad-sub">{{ $result['passed'] ? '' : 'Setelah seleksi, ' }}{{ $result['name'] }} dinyatakan</p>
            <div><span class="grad-stamp">{{ $result['passed'] ? 'LULUS' : 'BELUM LULUS' }}</span></div>
            @if($result['type'] === 'sesuai')
                <div class="grad-major">Diterima di jurusan pilihan Anda<strong>{{ $result['placement_label'] }}</strong></div>
            @elseif($result['type'] === 'alih')
                <div class="grad-major">Pilihan awal: <s>{{ $result['chosen_label'] }}</s><br>Penempatan Anda<strong>{{ $result['placement_label'] }}</strong></div>
            @endif
            @if($result['message'] !== '' || $result['note'] !== '')
                <div class="grad-note">
                    @if($result['message'] !== '')<p>{{ $result['message'] }}</p>@endif
                    @if($result['note'] !== '')<p><strong>Catatan panitia:</strong> {{ $result['note'] }}</p>@endif
                </div>
            @endif
            @if($closable ?? false)
                <div><button type="button" class="grad-btn" data-grad-close>Tutup</button></div>
            @endif
        </div>
    </div>
    <div class="grad-rod"></div>
</div>
