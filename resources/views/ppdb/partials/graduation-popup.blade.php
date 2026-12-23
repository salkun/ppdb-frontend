{{-- Pop-up animasi kelulusan. Hanya disertakan bila hasil boleh dilihat (atau pratinjau admin). --}}
<div class="grad-overlay" id="graduationPopup" role="dialog" aria-modal="true" aria-label="Pengumuman kelulusan"
     data-type="{{ $result['type'] }}" data-auto-open="{{ $autoOpen ? '1' : '0' }}" data-seen-url="{{ $seenUrl }}" data-csrf="{{ csrf_token() }}">
    <div class="grad-stage">
        <div class="grad-intro">
            <svg class="grad-cap" viewBox="0 0 200 140" aria-hidden="true">
                <path d="M52 66v38c0 14 22 24 48 24s48-10 48-24V66l-48 20z" fill="#162a4d"/>
                <path d="M100 14 194 52 100 92 6 52z" fill="#223a66" stroke="#4a6aa5" stroke-width="3" stroke-linejoin="round"/>
                <path d="M100 52 165 66v42" fill="none" stroke="#facc15" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
                <circle cx="100" cy="52" r="7" fill="#facc15"/>
                <path d="M165 102l-9 28h18z" fill="#facc15"/>
            </svg>
            <p>Pengumuman Kelulusan SPMB 2027/2028</p>
            <h2>{{ $result['name'] }}</h2>
            <button type="button" class="grad-open" data-grad-open>Buka Hasil Kelulusan</button>
            <div><button type="button" class="grad-later" data-grad-close>Nanti saja</button></div>
        </div>
        <div class="grad-reveal" aria-live="polite">
            @include('ppdb.partials.graduation-card', ['result' => $result, 'closable' => true])
        </div>
    </div>
    <canvas class="grad-fx" aria-hidden="true"></canvas>
    <button type="button" class="grad-skip" data-grad-skip hidden>Lewati</button>
</div>
