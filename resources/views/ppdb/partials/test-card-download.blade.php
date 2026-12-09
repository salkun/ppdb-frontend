{{-- Unduh kartu tes sebagai PDF 10,5 x 16 cm (satu kartu per halaman). Dirender di browser. --}}
<script>
(function () {
    const LIBS = [
        'https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js',
        'https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js'
    ];
    const load = (src) => new Promise((resolve, reject) => {
        const s = document.createElement('script');
        s.src = src; s.onload = resolve; s.onerror = () => reject(new Error('Gagal memuat ' + src));
        document.head.appendChild(s);
    });

    window.downloadTestCards = async function (btn, filename) {
        const label = btn.innerHTML;
        btn.disabled = true;
        btn.textContent = 'Menyiapkan PDF...';
        try {
            if (!window.html2canvas) await load(LIBS[0]);
            if (!window.jspdf) await load(LIBS[1]);
            if (document.fonts && document.fonts.ready) await document.fonts.ready;

            const W = 105, H = 160, PAD = 4;
            const pdf = new window.jspdf.jsPDF({ unit: 'mm', format: [W, H], orientation: 'portrait' });
            const cards = document.querySelectorAll('.test-card-a6');
            for (let i = 0; i < cards.length; i++) {
                const canvas = await window.html2canvas(cards[i], { scale: 3, useCORS: true, backgroundColor: '#ffffff' });
                const ratio = canvas.height / canvas.width;
                let w = W - PAD * 2, h = w * ratio;
                if (h > H - PAD * 2) { h = H - PAD * 2; w = h / ratio; }
                if (i > 0) pdf.addPage([W, H], 'portrait');
                pdf.addImage(canvas.toDataURL('image/jpeg', 0.95), 'JPEG', (W - w) / 2, PAD, w, h);
            }
            pdf.save(filename || 'kartu-tes.pdf');
        } catch (e) {
            console.error(e);
            alert('Gagal membuat PDF. Periksa koneksi internet lalu coba lagi, atau gunakan tombol Cetak lalu "Save as PDF".');
        } finally {
            btn.disabled = false;
            btn.innerHTML = label;
        }
    };
})();
</script>
