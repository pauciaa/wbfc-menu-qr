<section class="panel-card" id="generator-qr-meja" style="margin-top: 22px;">
    <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; flex-wrap: wrap; margin-bottom: 14px;">
        <div>
            <h2 style="margin: 0 0 4px; font-size: 1.12rem; font-weight: 800;">
                Generator QR Code Visual — 13 Meja Pelanggan (Meja 01 – Meja 13)
            </h2>
            <p class="form-hint" style="margin: 0;">
                Otomatis membuat QR Code siap cetak &amp; unduh untuk 13 meja WBFC. Ubah <strong>Base URL / IP Lokal</strong> di bawah agar QR Code langsung dapat dipindai dari HP pada jaringan Wi-Fi lokal maupun domain produksi.
            </p>
        </div>

        <div class="no-print" style="display: flex; gap: 8px; flex-wrap: wrap;">
            <button type="button" id="btn-print-all-qr" class="btn btn-dark btn-sm">
                &#128424; Print Semua 13 Meja
            </button>
        </div>
    </div>

    <div class="no-print" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: end; padding: 14px; border-radius: 14px; background: var(--bg-surface-2); border: 1px solid var(--border-subtle);">
        <div style="flex: 1; min-width: 240px;">
            <label for="qr-base-url-input" class="form-label">Base URL / IP Lokal (Opsional)</label>
            <input
                id="qr-base-url-input"
                type="url"
                class="input-control"
                value="{{ request()->getSchemeAndHttpHost() }}"
                placeholder="Contoh: http://192.168.1.15:8000 atau https://menu.wbfcbandung.id"
            >
            <div class="form-hint">
                Default mengikuti host aktif. Untuk uji coba dari HP di Wi-Fi yang sama, jalankan <code>php artisan serve --host=0.0.0.0 --port=8000</code> lalu masukkan IP komputer Anda (mis. <code>http://192.168.1.15:8000</code>).
            </div>
        </div>
        <button type="button" id="btn-apply-qr-base" class="btn btn-primary" style="height: 41px;">
            Perbarui 13 QR Code
        </button>
    </div>

    <div class="qr-tables-grid" id="qr-tables-grid">
        @for($tableNum = 1; $tableNum <= 13; $tableNum++)
            @php
                $padded = str_pad((string) $tableNum, 2, '0', STR_PAD_LEFT);
            @endphp
            <div class="qr-table-card" data-table-num="{{ $padded }}">
                <div style="font-size: 0.7rem; font-weight: 800; letter-spacing: 0.06em; color: var(--accent-text); text-transform: uppercase;">
                    WB Food &amp; Coffee
                </div>
                <div style="font-size: 1.05rem; font-weight: 900; color: var(--text-primary); margin-top: 2px;">
                    Meja {{ $padded }}
                </div>

                <div class="qr-table-canvas" id="qr-canvas-table-{{ $padded }}"></div>

                <div class="qr-table-url" id="qr-url-table-{{ $padded }}"></div>

                <div class="qr-table-actions no-print">
                    <button type="button" class="btn btn-primary btn-sm" data-download-png="{{ $padded }}" style="padding: 5px 9px; font-size: 0.72rem;">
                        PNG
                    </button>
                    <button type="button" class="btn btn-outline btn-sm" data-download-svg="{{ $padded }}" style="padding: 5px 9px; font-size: 0.72rem;">
                        SVG
                    </button>
                    <button type="button" class="btn btn-secondary btn-sm" data-print-single="{{ $padded }}" style="padding: 5px 9px; font-size: 0.72rem;">
                        Print
                    </button>
                    <a href="{{ request()->getSchemeAndHttpHost() . '/meja/' . $padded }}" target="_blank" class="btn btn-secondary btn-sm" data-open-table="{{ $padded }}" style="padding: 5px 9px; font-size: 0.72rem;">
                        Buka
                    </a>
                </div>
            </div>
        @endfor
    </div>
</section>

@push('scripts')
<script src="{{ asset('js/wbfc-qr.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const baseInput = document.getElementById('qr-base-url-input');
    const applyBtn = document.getElementById('btn-apply-qr-base');
    const printAllBtn = document.getElementById('btn-print-all-qr');
    const cards = document.querySelectorAll('#qr-tables-grid .qr-table-card');

    if (!baseInput || !cards.length) return;

    // Default mengikuti window.location.origin (tidak hardcode 127.0.0.1)
    if (window.location && window.location.origin) {
        baseInput.value = window.location.origin;
    }

    function normalizedBase() {
        let raw = (baseInput.value || window.location.origin || '').trim();
        raw = raw.replace(/\/+$/, '');
        if (raw && !/^https?:\/\//i.test(raw)) {
            raw = 'http://' + raw;
        }
        return raw || window.location.origin;
    }

    function tableUrl(num) {
        return normalizedBase() + '/meja/' + num;
    }

    function renderAllTables() {
        cards.forEach(function (card) {
            const num = card.dataset.tableNum;
            const url = tableUrl(num);
            const canvasEl = document.getElementById('qr-canvas-table-' + num);
            const urlEl = document.getElementById('qr-url-table-' + num);
            const openLink = card.querySelector('[data-open-table="' + num + '"]');

            if (canvasEl && typeof window.renderWbfcQrSvg === 'function') {
                window.renderWbfcQrSvg(canvasEl, url);
            }
            if (urlEl) {
                urlEl.textContent = url;
            }
            if (openLink) {
                openLink.href = url;
            }
        });
    }

    renderAllTables();

    if (applyBtn) {
        applyBtn.addEventListener('click', renderAllTables);
    }

    baseInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            renderAllTables();
        }
    });

    document.querySelectorAll('[data-download-png]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const num = btn.dataset.downloadPng;
            if (typeof window.downloadWbfcQrPng === 'function') {
                window.downloadWbfcQrPng(tableUrl(num), 'MEJA ' + num, 'WBFC-Meja-' + num + '.png');
            }
        });
    });

    document.querySelectorAll('[data-download-svg]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const num = btn.dataset.downloadSvg;
            if (typeof window.downloadWbfcQrSvg === 'function') {
                window.downloadWbfcQrSvg(tableUrl(num), 'WBFC-Meja-' + num + '.svg');
            }
        });
    });

    document.querySelectorAll('[data-print-single]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const num = btn.dataset.printSingle;
            const url = tableUrl(num);
            const svg = typeof window.createWbfcQrSvgString === 'function' ? window.createWbfcQrSvgString(url) : '';
            const win = window.open('', '_blank', 'width=460,height=600');
            if (!win) {
                window.print();
                return;
            }
            win.document.write(
                '<!DOCTYPE html><html><head><title>Print QR Meja ' + num + ' — WBFC</title>' +
                '<style>body{font-family:Segoe UI,system-ui,sans-serif;text-align:center;padding:28px;margin:0;background:#fff;color:#18181b;}' +
                '.card{max-width:340px;margin:0 auto;border:2px solid #18181b;border-top:10px solid #f4d012;border-radius:18px;padding:24px;}' +
                '.qr{width:240px;height:240px;margin:16px auto;}</style></head><body>' +
                '<div class="card"><div style="font-weight:900;font-size:18px;">WAANAL BROTHERS FOOD &amp; COFFEE</div>' +
                '<div style="font-size:13px;color:#52525b;margin-top:4px;">Jl. Batununggal Indah I No. 66, Bandung</div>' +
                '<div style="margin-top:14px;display:inline-block;background:#f4d012;padding:5px 18px;border-radius:999px;font-weight:900;font-size:18px;">MEJA ' + num + '</div>' +
                '<div class="qr">' + svg + '</div>' +
                '<div style="font-weight:700;font-size:14px;">Pindai QR untuk Lihat Menu &amp; Pesan</div>' +
                '<div style="font-size:11px;color:#787268;margin-top:6px;word-break:break-all;">' + url + '</div></div>' +
                '<script>window.onload=function(){window.print();};<\/script></body></html>'
            );
            win.document.close();
        });
    });

    if (printAllBtn) {
        printAllBtn.addEventListener('click', function () {
            window.print();
        });
    }
});
</script>
@endpush
