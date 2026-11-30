/**
 * Compact ISO/IEC 18004 QR Code SVG Generator (Version 2-L, up to 32 ASCII chars)
 * Zero external dependencies — works 100% offline for WBFC Order Code QR receipts.
 */
(function (global) {
    'use strict';

    const SIZE = 25;
    const DATA_CODEWORDS = 34;
    const EC_CODEWORDS = 10;
    const FORMAT_L_MASK0 = 0x77c4; // EC Level L (01), Mask 0 (000)

    // GF(256) log/antilog tables with primitive polynomial 0x11d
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

    function encodeData(text) {
        const bytes = Array.from(String(text)).map(ch => ch.charCodeAt(0) & 0xff).slice(0, 32);
        const bits = [];
        const pushBits = (val, len) => {
            for (let i = len - 1; i >= 0; i--) {
                bits.push((val >> i) & 1);
            }
        };

        pushBits(0b0100, 4); // Byte mode
        pushBits(bytes.length, 8);
        for (const b of bytes) pushBits(b, 8);

        const maxBits = DATA_CODEWORDS * 8;
        const termLen = Math.min(4, maxBits - bits.length);
        pushBits(0, termLen);
        while (bits.length % 8 !== 0) bits.push(0);

        const codewords = [];
        for (let i = 0; i < bits.length; i += 8) {
            let cw = 0;
            for (let j = 0; j < 8; j++) cw = (cw << 1) | bits[i + j];
            codewords.push(cw);
        }

        const padBytes = [0xec, 0x11];
        let padIdx = 0;
        while (codewords.length < DATA_CODEWORDS) {
            codewords.push(padBytes[padIdx % 2]);
            padIdx++;
        }

        const ec = computeEC(codewords, EC_CODEWORDS);
        return codewords.concat(ec);
    }

    function buildMatrix(text) {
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

        // Alignment pattern at (18, 18) for Version 2
        for (let dr = -2; dr <= 2; dr++) {
            for (let dc = -2; dc <= 2; dc++) {
                const dist = Math.max(Math.abs(dr), Math.abs(dc));
                setModule(18 + dr, 18 + dc, dist !== 1, true);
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
        setModule(SIZE - 8, 8, 1, true); // Dark module (17, 8)

        // Place data + EC bits in zigzag upward/downward
        const allBytes = encodeData(text);
        const allBits = [];
        for (const b of allBytes) {
            for (let i = 7; i >= 0; i--) allBits.push((b >> i) & 1);
        }
        for (let i = 0; i < 7; i++) allBits.push(0); // Version 2 remainder bits

        let bitIdx = 0;
        let upward = true;
        for (let col = SIZE - 1; col >= 1; col -= 2) {
            if (col === 6) col--; // skip timing column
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

        // Write format information bits (L, Mask 0)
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

        return grid;
    }

    global.renderWbfcQrSvg = function (container, text) {
        if (!container) return;
        const matrix = buildMatrix(text);
        const quiet = 2;
        const dim = SIZE + quiet * 2;
        let paths = '';
        for (let r = 0; r < SIZE; r++) {
            for (let c = 0; c < SIZE; c++) {
                if (matrix[r][c] === 1) {
                    paths += `M${c + quiet},${r + quiet}h1v1h-1z`;
                }
            }
        }
        container.innerHTML =
            `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${dim} ${dim}" width="100%" height="100%" shape-rendering="crispEdges" role="img" aria-label="QR Code Pesanan ${String(text)}">` +
            `<rect width="${dim}" height="${dim}" fill="#ffffff"/>` +
            `<path d="${paths}" fill="#111111"/>` +
            `</svg>`;
    };
})(window);
