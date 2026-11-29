import React, { useEffect, useState } from 'react';
import QRCode from 'qrcode';
import { Download, Copy, Check, Printer, QrCode, RefreshCw } from 'lucide-react';
import { CAFE_INFO } from '../data/menuData';

interface QrSpot {
  id: string;
  label: string;
  subLabel: string;
  queryParam: string;
  fileName: string;
}

const QR_SPOTS: QrSpot[] = [
  ...Array.from({ length: 14 }, (_, idx) => {
    const num = String(idx + 1).padStart(2, '0');
    return {
      id: `meja-${num}`,
      label: `MEJA ${num}`,
      subLabel: `Standing Akrilik Meja ${num}`,
      queryParam: `?meja=${num}`,
      fileName: `QR-WBFC-Meja-${num}.png`,
    };
  }),
  {
    id: 'kasir',
    label: 'AREA KASIR',
    subLabel: 'Standing Akrilik Meja Kasir',
    queryParam: '?lokasi=kasir',
    fileName: 'QR-WBFC-Kasir.png',
  },
];

async function buildStandeePngDataUrl(
  spot: QrSpot,
  qrDataUrl: string
): Promise<string> {
  const width = 640;
  const height = 880;
  const canvas = document.createElement('canvas');
  canvas.width = width;
  canvas.height = height;
  const ctx = canvas.getContext('2d');
  if (!ctx) return qrDataUrl;

  ctx.fillStyle = '#111114';
  ctx.fillRect(0, 0, width, height);

  ctx.strokeStyle = '#facc15';
  ctx.lineWidth = 8;
  ctx.strokeRect(20, 20, width - 40, height - 40);

  const loadImage = (src: string) =>
    new Promise<HTMLImageElement>((resolve, reject) => {
      const img = new Image();
      img.crossOrigin = 'anonymous';
      img.onload = () => resolve(img);
      img.onerror = reject;
      img.src = src;
    });

  try {
    const logoImg = await loadImage('/logo.jpg');
    ctx.drawImage(logoImg, width / 2 - 48, 48, 96, 96);
  } catch {
    // skip logo if failed
  }

  ctx.fillStyle = '#ffffff';
  ctx.font = 'bold 26px sans-serif';
  ctx.textAlign = 'center';
  ctx.fillText('WAANAL BROTHERS', width / 2, 178);

  ctx.fillStyle = '#facc15';
  ctx.font = 'bold 18px sans-serif';
  ctx.fillText('FOOD & COFFEE BANDUNG', width / 2, 206);

  const qrBoxSize = 400;
  const qrBoxX = (width - qrBoxSize) / 2;
  const qrBoxY = 232;
  ctx.fillStyle = '#ffffff';
  ctx.fillRect(qrBoxX, qrBoxY, qrBoxSize, qrBoxSize);

  const qrImg = await loadImage(qrDataUrl);
  ctx.drawImage(qrImg, qrBoxX + 20, qrBoxY + 20, qrBoxSize - 40, qrBoxSize - 40);

  ctx.fillStyle = '#facc15';
  ctx.fillRect(140, 662, width - 280, 58);
  ctx.fillStyle = '#111114';
  ctx.font = '900 30px sans-serif';
  ctx.fillText(spot.label, width / 2, 701);

  ctx.fillStyle = '#e4e4e7';
  ctx.font = 'bold 17px sans-serif';
  ctx.fillText('Scan QR untuk Melihat Katalog Menu & Kopi Papua', width / 2, 758);

  ctx.fillStyle = '#a1a1aa';
  ctx.font = '14px sans-serif';
  ctx.fillText(CAFE_INFO.address, width / 2, 792);
  ctx.fillText(CAFE_INFO.operationalLabel, width / 2, 818);

  return canvas.toDataURL('image/png');
}

export const AdminQrGenerator: React.FC = () => {
  const [baseUrl, setBaseUrl] = useState<string>(() =>
    typeof window !== 'undefined' ? window.location.origin : 'https://wbfc-menu.id'
  );
  const [qrMap, setQrMap] = useState<Record<string, string>>({});
  const [copiedId, setCopiedId] = useState<string | null>(null);
  const [downloadingId, setDownloadingId] = useState<string | null>(null);

  useEffect(() => {
    let active = true;
    const cleanBase = baseUrl.replace(/\/+$/, '');

    Promise.all(
      QR_SPOTS.map(async (spot) => {
        const target = `${cleanBase}/${spot.queryParam}`;
        const url = await QRCode.toDataURL(target, {
          width: 360,
          margin: 1,
          color: { dark: '#111114', light: '#FFFFFF' },
        });
        return [spot.id, url] as const;
      })
    ).then((entries) => {
      if (!active) return;
      setQrMap(Object.fromEntries(entries));
    });

    return () => {
      active = false;
    };
  }, [baseUrl]);

  const handleCopy = (spot: QrSpot) => {
    const cleanBase = baseUrl.replace(/\/+$/, '');
    navigator.clipboard.writeText(`${cleanBase}/${spot.queryParam}`);
    setCopiedId(spot.id);
    setTimeout(() => setCopiedId(null), 1800);
  };

  const handleDownloadPng = async (spot: QrSpot) => {
    const rawQr = qrMap[spot.id];
    if (!rawQr) return;
    setDownloadingId(spot.id);
    try {
      const standeeUrl = await buildStandeePngDataUrl(spot, rawQr);
      const link = document.createElement('a');
      link.href = standeeUrl;
      link.download = spot.fileName;
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
    } finally {
      setDownloadingId(null);
    }
  };

  return (
    <div className="space-y-4">
      {/* Controls */}
      <div className="bg-[#151519] border border-yellow-400/20 rounded-2xl p-4 @xl:p-5 flex flex-col @4xl:flex-row @4xl:items-end justify-between gap-4 print:hidden">
        <div className="space-y-2 flex-1 min-w-0">
          <div className="flex items-center gap-2 text-yellow-400 font-bold text-xs @xl:text-sm">
            <QrCode className="w-4 h-4 shrink-0" />
            <span>Generator QR Code Standing Akrilik (Meja 01–14 &amp; Area Kasir)</span>
          </div>
          <p className="text-xs text-zinc-400">
            Setiap QR mengarah ke katalog menu digital WBFC dan siap diunduh sebagai PNG berdesain standing akrilik atau dicetak langsung.
          </p>
          <div className="max-w-lg pt-1">
            <label className="text-[11px] font-semibold text-zinc-400 block mb-1">
              Base URL Katalog
            </label>
            <input
              type="text"
              value={baseUrl}
              onChange={(e) => setBaseUrl(e.target.value)}
              className="w-full px-3 py-2 bg-[#0b0b0d] border border-zinc-800 focus:border-yellow-400 rounded-xl text-xs font-mono text-zinc-200 focus:outline-none"
            />
          </div>
        </div>

        <button
          type="button"
          onClick={() => window.print()}
          className="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-zinc-950 font-extrabold text-xs shadow-lg transition-colors shrink-0"
        >
          <Printer className="w-4 h-4" />
          <span>Cetak Semua (15 Kartu QR)</span>
        </button>
      </div>

      {/* QR Grid */}
      <div className="grid grid-cols-1 @2xl:grid-cols-2 @4xl:grid-cols-3 @5xl:grid-cols-4 gap-4 print:grid-cols-3 print:gap-4">
        {QR_SPOTS.map((spot) => {
          const cleanBase = baseUrl.replace(/\/+$/, '');
          const targetUrl = `${cleanBase}/${spot.queryParam}`;
          const qrSrc = qrMap[spot.id];
          const isKasir = spot.id === 'kasir';

          return (
            <div
              key={spot.id}
              className={`rounded-2xl border p-4 flex flex-col justify-between gap-3 break-inside-avoid transition-all ${
                isKasir
                  ? 'bg-gradient-to-b from-yellow-500/10 to-[#151519] border-yellow-400/55 shadow-lg shadow-yellow-500/5'
                  : 'bg-[#151519] border-zinc-800 hover:border-yellow-400/45'
              }`}
            >
              {/* Printable Standee Preview */}
              <div className="bg-[#0b0b0d] border border-yellow-400/35 rounded-xl p-3.5 text-center space-y-2.5">
                <div className="flex items-center justify-center gap-2">
                  <img
                    src="/logo.jpg"
                    alt="Logo WBFC"
                    className="w-7 h-7 rounded-md object-cover border border-yellow-400/50"
                  />
                  <div className="text-left leading-tight">
                    <span className="text-[10px] font-extrabold text-white block">
                      WAANAL BROTHERS
                    </span>
                    <span className="text-[9px] text-yellow-400 font-bold block">
                      FOOD &amp; COFFEE
                    </span>
                  </div>
                </div>

                <div className="bg-white p-2.5 rounded-xl w-36 h-36 mx-auto flex items-center justify-center shadow-inner">
                  {qrSrc ? (
                    <img
                      src={qrSrc}
                      alt={spot.label}
                      className="w-full h-full object-contain"
                    />
                  ) : (
                    <RefreshCw className="w-6 h-6 text-zinc-400 animate-spin" />
                  )}
                </div>

                <div className="inline-block px-4 py-1 rounded-lg bg-yellow-400 text-zinc-950 font-black text-sm tracking-wide">
                  {spot.label}
                </div>

                <p className="text-[10px] text-zinc-400 leading-snug">
                  Scan untuk Lihat Katalog Menu &amp; Kopi Papua
                </p>
              </div>

              {/* URL + Actions */}
              <div className="space-y-2 print:hidden min-w-0">
                <div className="flex items-center justify-between gap-1.5 px-2.5 py-1.5 rounded-lg bg-[#0b0b0d] border border-zinc-800 text-[10px] font-mono text-zinc-400 min-w-0">
                  <span className="truncate">{targetUrl}</span>
                  <button
                    type="button"
                    onClick={() => handleCopy(spot)}
                    title="Salin URL"
                    className="text-zinc-300 hover:text-yellow-400 shrink-0"
                  >
                    {copiedId === spot.id ? (
                      <Check className="w-3.5 h-3.5 text-emerald-400" />
                    ) : (
                      <Copy className="w-3.5 h-3.5" />
                    )}
                  </button>
                </div>

                <button
                  type="button"
                  disabled={!qrSrc || downloadingId === spot.id}
                  onClick={() => handleDownloadPng(spot)}
                  className="w-full py-2 rounded-xl bg-[#202026] hover:bg-yellow-400 text-yellow-300 hover:text-zinc-950 font-bold text-xs flex items-center justify-center gap-1.5 border border-yellow-400/30 hover:border-yellow-400 transition-colors disabled:opacity-50"
                >
                  <Download className="w-3.5 h-3.5" />
                  <span>
                    {downloadingId === spot.id ? 'Menyiapkan...' : 'Unduh PNG Akrilik'}
                  </span>
                </button>
              </div>
            </div>
          );
        })}
      </div>
    </div>
  );
};
