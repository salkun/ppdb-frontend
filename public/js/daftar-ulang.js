(function () {
    // Peringatkan bila ada ceklis yang belum disimpan.
    const form = document.getElementById('checklistForm');
    let dirty = false;
    form.addEventListener('change', () => dirty = true);
    form.addEventListener('submit', () => dirty = false);
    window.addEventListener('beforeunload', event => {
        if (dirty) event.preventDefault();
    });

    if (typeof Chart === 'undefined') return;

    const data = JSON.parse(document.getElementById('reregistrationCharts').textContent);
    const scope = document.getElementById('chartScope');
    const colors = ['#005ab4', '#10b981', '#f59e0b', '#8b5cf6', '#ec4899', '#0284c7', '#0d9488', '#e11d48', '#84cc16', '#6366f1', '#94a3b8'];
    const charts = new Map();

    // Grafik sekolah: 10 terbanyak, sisanya digabung.
    const topSchools = rows => rows.length <= 10
        ? rows
        : rows.slice(0, 10).concat([['Lainnya', rows.slice(10).reduce((sum, row) => sum + row[1], 0)]]);

    const totalInCenter = total => ({
        id: 'totalInCenter',
        afterDatasetsDraw(chart) {
            const arc = chart.getDatasetMeta(0).data[0];
            if (!arc) return;
            const ctx = chart.ctx;
            ctx.save();
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillStyle = '#0f172a';
            ctx.font = '700 24px "Plus Jakarta Sans", system-ui, sans-serif';
            ctx.fillText(total, arc.x, arc.y - 7);
            ctx.fillStyle = '#64748b';
            ctx.font = '12px "Plus Jakarta Sans", system-ui, sans-serif';
            ctx.fillText('siswa', arc.x, arc.y + 13);
            ctx.restore();
        },
    });

    function draw(card) {
        const key = card.dataset.chart;
        const all = data[scope.value][key];
        const rows = key === 'school' ? topSchools(all) : all;
        const total = rows.reduce((sum, row) => sum + row[1], 0);
        const text = row => `${row[0]}: ${row[1]} (${total ? Math.round(row[1] / total * 100) : 0}%)`;
        const isBar = card.dataset.type === 'bar';
        const box = card.querySelector('.chart-box');

        charts.get(key)?.destroy();
        box.hidden = !total;
        card.querySelector('.chart-empty').hidden = !!total;

        if (key === 'school') {
            document.getElementById('schoolList').replaceChildren(...all.map(row => {
                const item = document.createElement('li');
                item.className = 'list-group-item px-0';
                item.textContent = text(row);
                return item;
            }));
        }
        if (!total) return;

        // Beri ruang per sekolah agar label tidak berimpitan.
        box.style.height = (isBar ? Math.max(180, rows.length * 30 + 40) : 220) + 'px';

        charts.set(key, new Chart(box.querySelector('canvas'), {
            type: card.dataset.type,
            data: {
                labels: rows.map(text),
                datasets: [{
                    data: rows.map(row => row[1]),
                    // Batang asal sekolah satu warna: yang dibandingkan hanya jumlahnya.
                    backgroundColor: isBar && key === 'school' ? colors[0] : rows.map((_, i) => colors[i % colors.length]),
                    maxBarThickness: 18,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: isBar ? 'y' : 'x',
                cutout: '65%',
                plugins: {
                    legend: { display: !isBar, position: box.clientWidth < 420 ? 'bottom' : 'right', labels: { boxWidth: 12 } },
                    tooltip: { callbacks: { title: () => '', label: context => ' ' + context.label } },
                },
                scales: isBar ? { x: { beginAtZero: true, ticks: { precision: 0 } }, y: { grid: { display: false } } } : {},
            },
            plugins: isBar ? [] : [totalInCenter(total)],
        }));
    }

    const cards = document.querySelectorAll('[data-chart]');
    cards.forEach(card => {
        card.querySelectorAll('button[data-type]').forEach(button => button.addEventListener('click', () => {
            card.dataset.type = button.dataset.type;
            card.querySelectorAll('button[data-type]').forEach(other => other.classList.toggle('active', other === button));
            draw(card);
        }));
    });
    // Digambar saat tab dibuka, karena ukurannya baru diketahui setelah terlihat.
    const drawAll = () => cards.forEach(draw);
    document.getElementById('chartsTab').addEventListener('shown.bs.tab', drawAll);
    scope.addEventListener('change', drawAll);
})();
