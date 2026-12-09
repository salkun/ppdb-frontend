<style>
    /* ========================================================
       A6 TEST CARD — SCREEN STYLES
       ======================================================== */
    .test-card-a6-wrapper {
        display: flex;
        justify-content: center;
        margin: 0 auto 3rem;
    }

    .test-card-a6 {
        width: 100%;
        max-width: 440px; /* Proportional to 105x160mm */
        background: #ffffff;
        border: 1.5px solid var(--lp-surface-container);
        border-radius: 16px;
        box-shadow: 0 12px 36px rgba(0, 43, 90, 0.08), 0 2px 8px rgba(0, 43, 90, 0.04);
        overflow: hidden;
        font-family: var(--font-landing);
        color: var(--lp-on-surface);
        position: relative;
        display: flex;
        flex-direction: column;
        aspect-ratio: 105 / 160; /* 10,5 x 16 cm; tumbuh bila isi lebih panjang */
    }
    .test-card-a6 > .tc-footer { margin-top: auto; }

    /* Kop Surat */
    .tc-header {
        padding: 14px 18px 10px;
        background: #ffffff;
    }

    .tc-brand {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .tc-logo {
        width: 48px;
        height: 48px;
        border-radius: 8px;
        background: transparent;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .tc-logo .material-symbols-outlined {
        font-size: 24px;
    }

    .tc-school-info {
        flex: 1;
        min-width: 0;
    }

    .tc-school-name {
        font-family: var(--font-headline);
        font-size: 15px;
        font-weight: 800;
        color: var(--lp-primary);
        letter-spacing: -0.01em;
        line-height: 1.2;
    }

    .tc-school-sub {
        font-size: 10.5px;
        font-weight: 700;
        color: var(--lp-on-surface);
        letter-spacing: 0.03em;
        margin-top: 1px;
    }

    .tc-school-addr {
        font-size: 9.5px;
        color: var(--lp-outline);
        margin-top: 1px;
        line-height: 1.2;
    }

    /* Accent Bar */
    .tc-accent-bar {
        height: 3px;
        background: linear-gradient(90deg, var(--lp-primary), var(--lp-yellow), var(--lp-green));
    }

    /* Title Ribbon */
    .tc-title-ribbon {
        background: linear-gradient(135deg, var(--lp-primary), var(--lp-primary-dark));
        color: #ffffff;
        padding: 7px 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.04em;
    }

    .tc-title-text {
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.06em;
    }

    .tc-title-reg {
        font-size: 11px;
        opacity: 0.95;
    }

    .tc-title-reg strong {
        color: var(--lp-yellow);
        letter-spacing: 0.04em;
    }

    /* Body */
    .tc-body {
        padding: 14px 18px;
        display: flex;
        gap: 14px;
        align-items: flex-start;
    }

    /* Pas Foto */
    .tc-photo-col {
        flex-shrink: 0;
    }

    .tc-photo-box {
        width: 82px;
        height: 108px; /* Proportional 3x4 */
        border: 1.5px dashed var(--lp-outline);
        border-radius: 8px;
        background: var(--lp-surface-subtle);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        color: var(--lp-outline);
        padding: 4px;
        position: relative;
        box-sizing: border-box;
        overflow: hidden;
    }

    .tc-photo-box.has-photo {
        border: 1.5px solid rgba(0, 90, 180, 0.25);
        background: #f8fafc;
        padding: 0;
    }

    .tc-photo-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        border-radius: 6px;
    }

    .tc-photo-icon {
        font-size: 32px;
        margin-bottom: 2px;
        opacity: 0.6;
    }

    .tc-photo-label {
        font-size: 8.5px;
        font-weight: 700;
        letter-spacing: 0.04em;
        line-height: 1.3;
    }

    /* Data Table */
    .tc-data-col {
        flex: 1;
        min-width: 0;
    }

    .tc-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 11px;
    }

    .tc-table tr {
        border-bottom: 1px dashed var(--lp-surface-container);
    }

    .tc-table tr:last-child {
        border-bottom: none;
    }

    .tc-lbl {
        width: 85px;
        color: var(--lp-on-surface-variant);
        padding: 4px 0;
        font-size: 10.5px;
        vertical-align: top;
        font-weight: 500;
    }

    .tc-sep {
        width: 10px;
        color: var(--lp-outline);
        padding: 4px 2px;
        vertical-align: top;
        text-align: center;
    }

    .tc-val {
        padding: 4px 0;
        color: var(--lp-on-surface);
        vertical-align: top;
        font-size: 11px;
        word-break: break-word;
    }

    .tc-name {
        color: var(--lp-primary);
        font-size: 11.5px;
    }

    .tc-mono {
        font-size: 10px;
        letter-spacing: 0.02em;
    }

    .tc-major {
        color: #0284c7;
    }

    /* Schedule Box */
    .tc-schedule-box {
        margin: 0 18px 12px;
        background: rgba(214, 227, 255, 0.35);
        border: 1px solid rgba(0, 90, 180, 0.15);
        border-radius: 10px;
        padding: 8px 12px;
    }

    .tc-schedule-header {
        font-size: 9.5px;
        font-weight: 800;
        color: var(--lp-primary);
        letter-spacing: 0.05em;
        display: flex;
        align-items: center;
        gap: 4px;
        margin-bottom: 6px;
    }

    .tc-schedule-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 6px;
    }

    .tc-sch-item {
        display: flex;
        flex-direction: column;
    }

    .tc-sch-label {
        font-size: 8px;
        font-weight: 600;
        color: var(--lp-outline);
        letter-spacing: 0.02em;
    }

    .tc-sch-val {
        font-size: 10px;
        font-weight: 700;
        color: var(--lp-on-surface);
        margin-top: 1px;
    }

    /* Footer */
    .tc-footer {
        padding: 10px 18px 14px;
        background: var(--lp-surface-subtle);
        border-top: 1px solid var(--lp-surface-container);
        display: flex;
        justify-content: space-between;
        gap: 12px;
        align-items: flex-end;
    }

    .tc-rules {
        flex: 1;
        min-width: 0;
    }

    .tc-rules-title {
        font-size: 9px;
        font-weight: 800;
        color: var(--lp-on-surface);
        text-transform: uppercase;
        letter-spacing: 0.03em;
        margin-bottom: 3px;
    }

    .tc-rules-list {
        margin: 0;
        padding-left: 12px;
        font-size: 8.5px;
        color: var(--lp-on-surface-variant);
        line-height: 1.45;
    }

    .tc-sign {
        width: 120px;
        text-align: center;
        flex-shrink: 0;
    }

    .tc-sign-date {
        font-size: 8.5px;
        color: var(--lp-outline);
    }

    .tc-sign-role {
        font-size: 9px;
        font-weight: 700;
        color: var(--lp-on-surface);
        margin-top: 1px;
    }

    .tc-sign-space {
        height: 28px;
    }

    .tc-sign-name {
        font-size: 9px;
        font-weight: 800;
        color: var(--lp-on-surface);
        border-top: 1px solid #cbd5e1;
        padding-top: 2px;
    }

    .tc-sign-badge {
        display: inline-block;
        font-size: 7px;
        font-weight: 800;
        color: var(--lp-green);
        background: var(--lp-green-light);
        padding: 1px 5px;
        border-radius: 4px;
        margin-top: 2px;
        letter-spacing: 0.04em;
    }

    /* ========================================================
       A6 PRINT SPECIFICATION (EXACT 105 × 160 MM)
       ======================================================== */
    @media print {
        @page {
            size: 105mm 160mm; /* 10,5 x 16 cm; kata portrait tidak boleh digabung dengan ukuran */
            margin: 4mm;
        }

        html, body {
            width: 105mm !important;
            height: 160mm !important;
            margin: 0 !important;
            padding: 0 !important;
            background: #ffffff !important;
            font-size: 8pt;
        }

        /* Hide all layout elements except test card */
        .db-sidebar,
        .db-topbar,
        .db-mobile-tab-bar,
        .db-page-header,
        .d-print-none,
        header,
        aside,
        nav,
        .offcanvas {
            display: none !important;
        }

        .db-shell {
            display: block !important;
            background: #ffffff !important;
        }

        .db-viewport {
            margin-left: 0 !important;
            padding: 0 !important;
            min-height: auto !important;
        }

        .db-content {
            padding: 0 !important;
            margin: 0 !important;
            max-width: none !important;
        }

        .test-card-a6-wrapper {
            margin: 0 !important;
            padding: 0 !important;
            box-shadow: none !important;
            display: block !important;
        }

        .test-card-a6 {
            width: 97mm !important;
            height: 152mm !important;
            max-height: 152mm !important;
            aspect-ratio: auto !important;
            margin: 0 auto !important;
            border: 1.5px solid #000000 !important;
            border-radius: 4px !important;
            box-shadow: none !important;
            page-break-inside: avoid !important;
            page-break-after: avoid !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .tc-header {
            padding: 3mm 4mm 2mm !important;
        }

        .tc-logo {
            width: 12mm !important;
            height: 12mm !important;
            background: transparent !important;
            box-shadow: none !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .tc-school-name {
            font-size: 10pt !important;
            color: #005ab4 !important;
        }

        .tc-school-sub {
            font-size: 7pt !important;
        }

        .tc-school-addr {
            font-size: 6.5pt !important;
        }

        .tc-title-ribbon {
            background: #005ab4 !important;
            color: #ffffff !important;
            padding: 1.8mm 4mm !important;
            font-size: 7.5pt !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .tc-body {
            padding: 3mm 4mm !important;
            gap: 3mm !important;
        }

        .tc-photo-box {
            width: 25mm !important;
            height: 33mm !important; /* Pas foto 3x4 pada A6 */
            border: 1px dashed #777 !important;
            box-sizing: border-box !important;
        }

        .tc-photo-box.has-photo {
            border: 1px solid #333 !important;
            background: #ffffff !important;
            padding: 0 !important;
            overflow: hidden !important;
        }

        .tc-photo-img {
            width: 100% !important;
            height: 100% !important;
            object-fit: cover !important;
            display: block !important;
            border-radius: 0 !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .tc-photo-icon {
            font-size: 16pt !important;
        }

        .tc-photo-label {
            font-size: 5.5pt !important;
        }

        .tc-table {
            font-size: 7.5pt !important;
        }

        .tc-lbl {
            width: 23mm !important;
            font-size: 7pt !important;
            padding: 1mm 0 !important;
        }

        .tc-val {
            font-size: 7.5pt !important;
            padding: 1mm 0 !important;
        }

        .tc-name {
            font-size: 8pt !important;
            color: #000000 !important;
        }

        .tc-schedule-box {
            margin: 0 4mm 2.5mm !important;
            padding: 2mm 3mm !important;
            background: #f0f4f9 !important;
            border: 1px solid #c8d7ea !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .tc-schedule-header {
            font-size: 6.5pt !important;
            margin-bottom: 1mm !important;
        }

        .tc-sch-label {
            font-size: 5.5pt !important;
        }

        .tc-sch-val {
            font-size: 7pt !important;
        }

        .tc-footer {
            padding: 2.5mm 4mm 3mm !important;
            background: #f9fbfd !important;
            border-top: 1px solid #d2dbe5 !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .tc-rules-title {
            font-size: 6.5pt !important;
        }

        .tc-rules-list {
            font-size: 6pt !important;
            line-height: 1.35 !important;
            padding-left: 3mm !important;
        }

        .tc-sign {
            width: 30mm !important;
        }

        .tc-sign-date {
            font-size: 6pt !important;
        }

        .tc-sign-role {
            font-size: 6.5pt !important;
        }

        .tc-sign-space {
            height: 8mm !important;
        }

        .tc-sign-name {
            font-size: 6.5pt !important;
        }

        .tc-sign-badge {
            font-size: 5pt !important;
        }
    }

    /* Mobile adjustments for screen view */
    @media (max-width: 480px) {
        .test-card-a6 {
            border-radius: 12px;
        }

        .tc-header {
            padding: 12px 14px 8px;
        }

        .tc-body {
            padding: 12px 14px;
            gap: 10px;
        }

        .tc-photo-box {
            width: 72px;
            height: 96px;
        }

        .tc-lbl {
            width: 75px;
            font-size: 9.5px;
        }

        .tc-val {
            font-size: 10px;
        }

        .tc-schedule-box {
            margin: 0 14px 10px;
            padding: 6px 10px;
        }

        .tc-footer {
            padding: 8px 14px 12px;
            flex-direction: column;
            gap: 12px;
            align-items: flex-start;
        }

        .tc-sign {
            width: 100%;
            text-align: right;
        }

        .tc-sign-name {
            display: inline-block;
            min-width: 100px;
        }
    }
    /* Dipadatkan agar seluruh kartu muat dalam A6, termasuk nama atau sekolah yang panjang. */
    @media print {
        .test-card-a6 { line-height: 1.25 !important; }
        .tc-header { padding: 2.5mm 4mm 1.5mm !important; }
        .tc-title-ribbon { flex-direction: column !important; align-items: flex-start !important; gap: 0.5mm; padding: 1.2mm 4mm !important; }
        .tc-title-reg, .tc-title-reg strong { font-size: 6.5pt !important; }
        .tc-body { padding: 2mm 4mm !important; }
        .tc-lbl { width: 18mm !important; }
        .tc-lbl, .tc-sep, .tc-val { padding-top: 0.6mm !important; padding-bottom: 0.6mm !important; }
        .tc-schedule-box { margin-bottom: 2mm !important; padding: 1.5mm 3mm !important; }
        .tc-footer { flex-direction: row !important; align-items: flex-end !important; padding: 2mm 4mm !important; gap: 2mm !important; }
        .tc-sign { width: 28mm !important; text-align: center !important; }
        .tc-sign-space { height: 7mm !important; }
    }
    /* Diperbesar agar kartu 10,5 x 16 cm terisi penuh (layar & PDF). */
    @media screen and (min-width: 481px) {
        .tc-header { padding: 14px 20px 10px; }
        .tc-logo { width: 56px; height: 56px; }
        .tc-school-name { font-size: 17px; }
        .tc-school-sub { font-size: 11.5px; }
        .tc-school-addr { font-size: 10.5px; }
        .tc-title-ribbon { padding: 8px 20px; }
        .tc-title-text, .tc-title-reg, .tc-title-reg strong { font-size: 12.5px; }
        .tc-body { padding: 18px 20px; gap: 14px; }
        .tc-photo-box { width: 90px; height: 120px; }
        .tc-lbl { width: 84px; font-size: 11.5px; padding: 5px 0; }
        .tc-val { font-size: 12.5px; padding: 5px 0; }
        .tc-name { font-size: 13.5px; }
        .tc-schedule-box { margin: 0 20px 16px; padding: 12px 12px; }
        .tc-schedule-header { font-size: 11px; margin-bottom: 8px; }
        .tc-sch-label { font-size: 9.5px; }
        .tc-sch-val { font-size: 11.5px; }
        .tc-footer { padding: 10px 20px 14px; }
        .tc-rules-title { font-size: 11px; margin-bottom: 5px; }
        .tc-rules-list { font-size: 10.5px; line-height: 1.5; padding-left: 16px; }
    }
    @media print {
        .tc-header { padding: 3.5mm 4.5mm 2.5mm !important; }
        .tc-logo { width: 14mm !important; height: 14mm !important; }
        .tc-school-name { font-size: 11.5pt !important; }
        .tc-school-sub { font-size: 8pt !important; }
        .tc-school-addr { font-size: 7.5pt !important; }
        .tc-title-ribbon { padding: 2mm 4.5mm !important; font-size: 8.5pt !important; }
        .tc-title-reg, .tc-title-reg strong { font-size: 7.5pt !important; }
        .tc-body { padding: 3.5mm 4.5mm !important; gap: 3.5mm !important; }
        .tc-photo-box { width: 28mm !important; height: 37mm !important; }
        .tc-lbl { width: 21mm !important; font-size: 8pt !important; padding-top: 1.2mm !important; padding-bottom: 1.2mm !important; }
        .tc-val { font-size: 8.5pt !important; padding-top: 1.2mm !important; padding-bottom: 1.2mm !important; }
        .tc-name { font-size: 9.5pt !important; }
        .tc-schedule-box { margin: 0 4.5mm 3mm !important; padding: 2.5mm 3.5mm !important; }
        .tc-schedule-header { font-size: 7.5pt !important; margin-bottom: 1.5mm !important; }
        .tc-sch-label { font-size: 6.5pt !important; }
        .tc-sch-val { font-size: 8pt !important; }
        .tc-footer { padding: 3mm 4.5mm 3.5mm !important; }
        .tc-rules-title { font-size: 7.5pt !important; }
        .tc-rules-list { font-size: 7pt !important; line-height: 1.45 !important; }
    }
</style>

