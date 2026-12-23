(function () {
    var countdown = document.querySelector('.grad-countdown');
    if (countdown) {
        var end = Date.now() + Number(countdown.dataset.seconds) * 1000;
        var timer = null;
        var tick = function () {
            var left = Math.max(0, Math.round((end - Date.now()) / 1000));
            var parts = { hari: Math.floor(left / 86400), jam: Math.floor(left / 3600) % 24, menit: Math.floor(left / 60) % 60, detik: left % 60 };
            Object.keys(parts).forEach(function (unit) {
                countdown.querySelector('[data-unit="' + unit + '"]').textContent = parts[unit];
            });
            // Jeda singkat agar jam server pasti sudah melewati jadwal.
            if (left === 0) { clearInterval(timer); setTimeout(function () { location.reload(); }, 1500); }
        };
        timer = setInterval(tick, 1000);
        tick();
    }

    var popup = document.getElementById('graduationPopup');
    if (!popup) return;

    var canvas = popup.querySelector('.grad-fx'), ctx = canvas.getContext('2d');
    var skip = popup.querySelector('[data-grad-skip]');
    var calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
    var timers = [], frame = 0;

    function stop() {
        timers.forEach(clearTimeout); timers = [];
        cancelAnimationFrame(frame);
        ctx.clearRect(0, 0, canvas.width, canvas.height);
    }

    function show() {
        stop();
        popup.classList.remove('is-leaving', 'is-fading', 'is-revealed');
        popup.classList.add('is-open');
        popup.scrollTop = 0;
        skip.hidden = true;
        document.body.style.overflow = 'hidden';
        popup.querySelector('[data-grad-open]').focus();
    }

    function close() {
        stop();
        popup.classList.remove('is-open');
        document.body.style.overflow = '';
    }

    function reveal() {
        timers.forEach(clearTimeout); timers = [];
        skip.hidden = true;
        popup.classList.add('is-revealed');
    }

    // Dicatat saat hasil dibuka, supaya pop-up tidak muncul lagi pada login berikutnya.
    function markSeen() {
        if (!popup.dataset.seenUrl) return;
        fetch(popup.dataset.seenUrl, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': popup.dataset.csrf, 'Accept': 'application/json' },
            credentials: 'same-origin',
            keepalive: true
        }).catch(function () {});
    }

    function open() {
        markSeen();
        if (calm) return reveal();
        if (popup.dataset.type === 'tidak') {
            popup.classList.add('is-leaving', 'is-fading');
            timers.push(setTimeout(reveal, 500));
            return;
        }
        popup.classList.add('is-leaving');
        skip.hidden = false;
        timers.push(setTimeout(celebrate, 650), setTimeout(reveal, 1200));
    }

    function celebrate() {
        var ratio = Math.min(devicePixelRatio || 1, 2);
        var w = innerWidth, h = innerHeight;
        canvas.width = w * ratio; canvas.height = h * ratio;
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
        var colors = ['#facc15', '#22c55e', '#38bdf8', '#f472b6', '#ffffff'];
        var cap = new Image();
        var svg = popup.querySelector('.grad-cap').innerHTML;
        cap.src = 'data:image/svg+xml,' + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 140" width="200" height="140">' + svg + '</svg>');
        // Layar HP: konfeti lebih sedikit agar tidak patah-patah.
        var small = w < 600;
        var pieces = [];
        for (var i = 0; i < (small ? 90 : 190); i++) {
            var angle = -Math.PI / 2 + (Math.random() - .5) * 2.2;
            var speed = 6 + Math.random() * 11;
            pieces.push({
                x: w / 2, y: h * .45, vx: Math.cos(angle) * speed, vy: Math.sin(angle) * speed,
                size: 6 + Math.random() * 7, color: colors[i % colors.length],
                spin: Math.random() * 6, turn: (Math.random() - .5) * .3, cap: i < (small ? 7 : 12)
            });
        }
        var start = performance.now(), last = start;
        (function draw(now) {
            var step = Math.min((now - last) / 16.7, 3) || 0;
            last = now;
            ctx.clearRect(0, 0, w, h);
            pieces.forEach(function (p) {
                p.vy = Math.min(p.vy + .22 * step, 3.5);
                p.vx *= Math.pow(.985, step);
                p.x += p.vx * step; p.y += p.vy * step; p.spin += p.turn * step;
                ctx.save();
                ctx.translate(p.x, p.y);
                ctx.rotate(p.spin * (p.cap ? .4 : 1));
                if (p.cap) { ctx.drawImage(cap, -26, -18, 52, 36); }
                else { ctx.fillStyle = p.color; ctx.fillRect(-p.size / 2, -p.size / 4, p.size, p.size / 2); }
                ctx.restore();
            });
            if (now - start < 6000) frame = requestAnimationFrame(draw);
            else ctx.clearRect(0, 0, w, h);
        })(start);
    }

    popup.querySelector('[data-grad-open]').addEventListener('click', open);
    skip.addEventListener('click', reveal);
    popup.querySelectorAll('[data-grad-close]').forEach(function (button) { button.addEventListener('click', close); });
    document.addEventListener('keydown', function (event) { if (event.key === 'Escape' && popup.classList.contains('is-open')) close(); });
    document.querySelectorAll('[data-grad-replay]').forEach(function (button) { button.addEventListener('click', show); });

    if (popup.dataset.autoOpen === '1') show();
})();
