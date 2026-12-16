/**
 * Multi-Version ISO/IEC 18004 QR Code SVG & PNG Generator (Versions 1-9, EC Level L, up to 230 UTF-8 bytes)
 * Zero external dependencies — works 100% offline for WBFC Order Codes & Table URLs (Meja 01-13).
 */
(function (global) {
    'use strict';

    const FORMAT_L_MASK0 = 0x77c4; // EC Level L (01), Mask 0 (000)

    // [version, size, blocks, dataPerBlock, ecPerBlock, alignmentCenters, versionInfoBits]
    const VERSIONS = [
        { v: 1, size: 21, blocks: 1, dpb: 19, ecpb: 7,  align: [],           vinfo: 0 },
        { v: 2, size: 25, blocks: 1, dpb: 34, ecpb: 10, align: [6, 18],      vinfo: 0 },
        { v: 3, size: 29, blocks: 1, dpb: 55, ecpb: 15, align: [6, 22],      vinfo: 0 },
        { v: 4, size: 33, blocks: 1, dpb: 80, ecpb: 20, align: [6, 26],      vinfo: 0 },
        { v: 5, size: 37, blocks: 1, dpb: 108, ecpb: 26, align: [6, 30],     vinfo: 0 },
        { v: 6, size: 41, blocks: 2, dpb: 68, ecpb: 18, align: [6, 34],      vinfo: 0 },
        { v: 7, size: 45, blocks: 2, dpb: 78, ecpb: 20, align: [6, 22, 38],  vinfo: 0x07c94 },
        { v: 8, size: 49, blocks: 2, dpb: 97, ecpb: 24, align: [6, 24, 42],  vinfo: 0x085bc },
        { v: 9, size: 53, blocks: 2, dpb: 116, ecpb: 30, align: [6, 26, 46], vinfo: 0x09a99 },
    ];

    // GF(256) log/antilog tables (primitive polynomial 0x11d)
    const EXP = new Uint8Array(512);
    const LOG = new Uint8Array(256);
    (function initGF() {
        let x = 1;
        for (let i = 0; i < 255; i++) {
            EXP[i] = x;
            LOG[x] = i;
            x <<= 1;
            if (x & 0x100) x ^= 0x11d;
        }
        for (let i = 255; i < 512; i++) {
            EXP[i] = EXP[i - 255];
        }
    })();

    function gfMul(a, b) {
        if (a === 0 || b === 0) return 0;
        return EXP[LOG[a] + LOG[b]];
    }

    function rsGeneratorPoly(degree) {
        let poly = [1];
        for (let i = 0; i < degree; i++) {
            const next = new Array(poly.length + 1).fill(0);
            for (let j = 0; j < poly.length; j++) {
                next[j] ^= poly[j];
                next[j + 1] ^= gfMul(poly[j], EXP[i]);
            }
            poly = next;
        }
        return poly;
    }

    function computeEC(data, ecCount) {
        const gen = rsGeneratorPoly(ecCount);
        const res = new Uint8Array(data.length + ecCount);
        res.set(data, 0);
        for (let i = 0; i < data.length; i++) {
            const coef = res[i];
            if (coef !== 0) {
                for (let j = 0; j < gen.length; j++) {
                    res[i + j] ^= gfMul(gen[j], coef);
                }
            }
        }
        return Array.from(res.slice(data.length));
    }

    function utf8Bytes(str) {
        if (typeof TextEncoder !== 'undefined') {
            return Array.from(new TextEncoder().encode(String(str)));
        }
        const out = [];
        const s = String(str);
        for (let i = 0; i < s.length; i++) out.push(s.charCodeAt(i) & 0xff);
        return out;
    }

    function selectVersion(byteLen) {
        for (let i = 0; i < VERSIONS.length; i++) {
            const cap = VERSIONS[i].blocks * VERSIONS[i].dpb - 2;
            if (byteLen <= cap) return VERSIONS[i];
        }
        return VERSIONS[VERSIONS.length - 1];
    }

    function encodeInterleaved(bytes, ver) {
        const totalDataCw = ver.blocks * ver.dpb;
        const maxPayload = totalDataCw - 2;
        const payload = bytes.slice(0, maxPayload);

        const bits = [];
        const pushBits = (val, len) => {
            for (let i = len - 1; i >= 0; i--) {
                bits.push((val >> i) & 1);
            }
        };

        pushBits(0b0100, 4); // Byte mode
        pushBits(payload.length, 8);
        for (const b of payload) pushBits(b, 8);

        const maxBits = totalDataCw * 8;
        pushBits(0, Math.min(4, maxBits - bits.length));
        while (bits.length % 8 !== 0) bits.push(0);

        const codewords = [];
        for (let i = 0; i < bits.length; i += 8) {
            let cw = 0;
            for (let j = 0; j < 8; j++) cw = (cw << 1) | bits[i + j];
            codewords.push(cw);
        }

        const padBytes = [0xec, 0x11];
        let p = 0;
        while (codewords.length < totalDataCw) {
            codewords.push(padBytes[p % 2]);
            p++;
        }

        // Split into RS blocks & compute EC per block
        const dataBlocks = [];
        const ecBlocks = [];
        for (let b = 0; b < ver.blocks; b++) {
            const slice = codewords.slice(b * ver.dpb, (b + 1) * ver.dpb);
            dataBlocks.push(slice);
            ecBlocks.push(computeEC(slice, ver.ecpb));
        }

        // Interleave data codewords, then EC codewords
        const interleaved = [];
        for (let i = 0; i < ver.dpb; i++) {
            for (let b = 0; b < ver.blocks; b++) interleaved.push(dataBlocks[b][i]);
        }
        for (let i = 0; i < ver.ecpb; i++) {
            for (let b = 0; b < ver.blocks; b++) interleaved.push(ecBlocks[b][i]);
        }
        return interleaved;
    }

    function buildMatrix(text) {
        const bytes = utf8Bytes(text);
        const ver = selectVersion(bytes.length);
        const SIZE = ver.size;

        const grid = Array.from({ length: SIZE }, () => new Int8Array(SIZE).fill(-1));
        const isFunction = Array.from({ length: SIZE }, () => new Uint8Array(SIZE));

        const setModule = (r, c, val, fn = true) => {
            if (r >= 0 && r < SIZE && c >= 0 && c < SIZE) {
                grid[r][c] = val ? 1 : 0;
                if (fn) isFunction[r][c] = 1;
            }
        };

        // Finder patterns + separators
        const drawFinder = (tr, tc) => {
            for (let r = -1; r <= 7; r++) {
                for (let c = -1; c <= 7; c++) {
                    const rr = tr + r;
                    const cc = tc + c;
                    if (rr < 0 || rr >= SIZE || cc < 0 || cc >= SIZE) continue;
                    const onBorder = r === 0 || r === 6 || c === 0 || c === 6;
                    const inCore = r >= 2 && r <= 4 && c >= 2 && c <= 4;
                    const inSquare = r >= 0 && r <= 6 && c >= 0 && c <= 6;
                    setModule(rr, cc, inSquare && (onBorder || inCore), true);
                }
            }
        };
        drawFinder(0, 0);
        drawFinder(0, SIZE - 7);
        drawFinder(SIZE - 7, 0);

        // Alignment patterns
        for (const r of ver.align) {
            for (const c of ver.align) {
                if (isFunction[r][c]) continue; // skip overlap with finders
                for (let dr = -2; dr <= 2; dr++) {
                    for (let dc = -2; dc <= 2; dc++) {
                        const dist = Math.max(Math.abs(dr), Math.abs(dc));
                        setModule(r + dr, c + dc, dist !== 1, true);
                    }
                }
            }
        }

        // Timing patterns
        for (let i = 8; i < SIZE - 8; i++) {
            setModule(6, i, i % 2 === 0, true);
            setModule(i, 6, i % 2 === 0, true);
        }

        // Reserve format info & dark module
        for (let i = 0; i <= 8; i++) {
            if (i !== 6) {
                isFunction[8][i] = 1;
                isFunction[i][8] = 1;
            }
        }
        for (let i = 0; i < 8; i++) {
            isFunction[8][SIZE - 1 - i] = 1;
            isFunction[SIZE - 1 - i][8] = 1;
        }
        setModule(SIZE - 8, 8, 1, true);

        // Version info bits for Version >= 7
        if (ver.v >= 7 && ver.vinfo) {
            for (let i = 0; i < 18; i++) {
                const bit = (ver.vinfo >> i) & 1;
                const a = Math.floor(i / 3);
                const b = SIZE - 11 + (i % 3);
                setModule(a, b, bit, true);
                setModule(b, a, bit, true);
            }
        }

        // Place data + EC bits in zigzag upward/downward
        const allBytes = encodeInterleaved(bytes, ver);
        const allBits = [];
        for (const b of allBytes) {
            for (let i = 7; i >= 0; i--) allBits.push((b >> i) & 1);
        }

        let bitIdx = 0;
        let upward = true;
        for (let col = SIZE - 1; col >= 1; col -= 2) {
            if (col === 6) col--;
            for (let step = 0; step < SIZE; step++) {
                const row = upward ? SIZE - 1 - step : step;
                for (let dc = 0; dc < 2; dc++) {
                    const c = col - dc;
                    if (!isFunction[row][c]) {
                        const rawBit = bitIdx < allBits.length ? allBits[bitIdx++] : 0;
                        const masked = ((row + c) % 2 === 0) ? (rawBit ^ 1) : rawBit; // Mask 0
                        grid[row][c] = masked;
                    }
                }
            }
            upward = !upward;
        }

        // Format information bits (L, Mask 0)
        const fmtCoords1 = [
            [8, 0], [8, 1], [8, 2], [8, 3], [8, 4], [8, 5], [8, 7], [8, 8],
            [7, 8], [5, 8], [4, 8], [3, 8], [2, 8], [1, 8], [0, 8],
        ];
        const fmtCoords2 = [
            [SIZE - 1, 8], [SIZE - 2, 8], [SIZE - 3, 8], [SIZE - 4, 8], [SIZE - 5, 8], [SIZE - 6, 8], [SIZE - 7, 8],
            [8, SIZE - 8], [8, SIZE - 7], [8, SIZE - 6], [8, SIZE - 5], [8, SIZE - 4], [8, SIZE - 3], [8, SIZE - 2], [8, SIZE - 1],
        ];
        for (let i = 0; i < 15; i++) {
            const bit = (FORMAT_L_MASK0 >> (14 - i)) & 1;
            grid[fmtCoords1[i][0]][fmtCoords1[i][1]] = bit;
            grid[fmtCoords2[i][0]][fmtCoords2[i][1]] = bit;
        }

        return { grid, size: SIZE };
    }

    function createQrSvgString(text) {
        const { grid, size } = buildMatrix(text);
        const quiet = 3;
        const dim = size + quiet * 2;
        let paths = '';
        for (let r = 0; r < size; r++) {
            for (let c = 0; c < size; c++) {
                if (grid[r][c] === 1) {
                    paths += `M${c + quiet},${r + quiet}h1v1h-1z`;
                }
            }
        }
        return (
            `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${dim} ${dim}" width="100%" height="100%" shape-rendering="crispEdges" role="img" aria-label="QR Code ${String(text)}">` +
            `<rect width="${dim}" height="${dim}" fill="#ffffff"/>` +
            `<path d="${paths}" fill="#141416"/>` +
            `</svg>`
        );
    }

    global.createWbfcQrSvgString = createQrSvgString;

    global.renderWbfcQrSvg = function (container, text) {
        if (!container) return;
        container.innerHTML = createQrSvgString(text);
    };

    global.downloadWbfcQrSvg = function (text, filename) {
        const svg = createQrSvgString(text);
        const blob = new Blob([svg], { type: 'image/svg+xml;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename || 'wbfc-qr.svg';
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(() => URL.revokeObjectURL(url), 1000);
    };

    global.downloadWbfcQrPng = function (text, label, filename) {
        const { grid, size } = buildMatrix(text);
        const quiet = 4;
        const scale = 12;
        const qrPx = (size + quiet * 2) * scale;
        const padX = 40;
        const headerH = 92;
        const footerH = 78;
        const canvas = document.createElement('canvas');
        canvas.width = qrPx + padX * 2;
        canvas.height = qrPx + headerH + footerH;
        const ctx = canvas.getContext('2d');
        if (!ctx) return;

        // Card background
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);

        // Top WB yellow accent bar
        ctx.fillStyle = '#f4d012';
        ctx.fillRect(0, 0, canvas.width, 14);

        // Header text
        ctx.fillStyle = '#18181b';
        ctx.font = 'bold 24px "Segoe UI", system-ui, sans-serif';
        ctx.textAlign = 'center';
        ctx.fillText('WB FOOD & COFFEE BANDUNG', canvas.width / 2, 52);

        ctx.fillStyle = '#52525b';
        ctx.font = 'bold 20px "Segoe UI", system-ui, sans-serif';
        ctx.fillText(label || 'SCAN MENU DIGITAL', canvas.width / 2, 82);

        // Draw QR modules
        ctx.fillStyle = '#141416';
        for (let r = 0; r < size; r++) {
            for (let c = 0; c < size; c++) {
                if (grid[r][c] === 1) {
                    ctx.fillRect(
                        padX + (c + quiet) * scale,
                        headerH + (r + quiet) * scale,
                        scale,
                        scale
                    );
                }
            }
        }

        // Footer instruction & URL
        ctx.fillStyle = '#18181b';
        ctx.font = 'bold 17px "Segoe UI", system-ui, sans-serif';
        ctx.fillText('Pindai QR untuk Lihat Menu & Pesan', canvas.width / 2, headerH + qrPx + 30);

        ctx.fillStyle = '#787268';
        ctx.font = '13px "Segoe UI", system-ui, sans-serif';
        const shortUrl = String(text).length > 48 ? String(text).slice(0, 45) + '...' : String(text);
        ctx.fillText(shortUrl, canvas.width / 2, headerH + qrPx + 56);

        const a = document.createElement('a');
        a.href = canvas.toDataURL('image/png');
        a.download = filename || 'wbfc-qr.png';
        document.body.appendChild(a);
        a.click();
        a.remove();
    };
})(window);
