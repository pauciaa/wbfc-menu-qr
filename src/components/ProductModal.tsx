import React, { useState, useEffect } from 'react';
import {
  X,
  MapPin,
  Mountain,
  Info,
  Sparkles,
  Thermometer,
  CheckCircle2,
  AlertTriangle,
  Store,
  Quote,
} from 'lucide-react';
import { Category, MenuItem, PapuaOrigin } from '../types';
import { formatRupiah, getPriceForSelection } from '../utils/formatters';
import { MenuArtwork } from './MenuArtwork';

interface ProductModalProps {
  item: MenuItem | null;
  categories: Category[];
  originInfo?: PapuaOrigin;
  isPhoneFrame?: boolean;
  onClose: () => void;
}

export const ProductModal: React.FC<ProductModalProps> = ({
  item,
  categories,
  originInfo,
  isPhoneFrame = false,
  onClose,
}) => {
  const [selectedTemp, setSelectedTemp] = useState<string | undefined>(undefined);
  const [selectedVariantIdx, setSelectedVariantIdx] = useState<number>(0);

  useEffect(() => {
    if (!item) return;
    const defaultTemp = item.temperatureOptions
      ? item.defaultTemp || item.temperatureOptions[0]
      : undefined;
    setSelectedTemp(defaultTemp);
    setSelectedVariantIdx(0);
  }, [item]);

  if (!item) return null;

  const tempImg =
    selectedTemp && item.tempImages
      ? selectedTemp === 'Hot'
        ? item.tempImages.Hot
        : item.tempImages.Iced
      : undefined;

  const activeImage = tempImg !== undefined ? tempImg : item.image;

  const categoryLabel =
    categories.find((c) => c.id === item.category)?.label || item.category;

  const selectedVariantPrice =
    item.variantPrices && item.variantPrices[selectedVariantIdx]
      ? item.variantPrices[selectedVariantIdx].price
      : undefined;

  const activePrice = getPriceForSelection(item, selectedTemp, selectedVariantPrice);

  const resolvedOriginName = originInfo?.name || item.originName;
  const resolvedRegion = originInfo?.region || item.region;
  const resolvedTastingNotes = originInfo?.tastingNotes
    ? originInfo.tastingNotes.split(',').map((s) => s.trim()).filter(Boolean)
    : item.tastingNotes || [];
  const resolvedAltitude = originInfo?.altitude || item.altitude;
  const resolvedProcess = originInfo?.process || item.process;
  const resolvedStory = originInfo?.story || item.story;

  const showPapuaOriginProfile =
    item.category === 'papua-v60' ||
    !!originInfo ||
    !!(resolvedRegion || resolvedStory || resolvedTastingNotes.length > 0);

  return (
    <div
      className="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-2 sm:p-4 bg-black/80 backdrop-blur-sm"
      onClick={onClose}
    >
      <div
        className={`@container w-full bg-[#151519] border border-yellow-400/30 rounded-2xl max-h-[90vh] flex flex-col shadow-2xl overflow-hidden ${
          isPhoneFrame ? 'max-w-[374px]' : 'max-w-[calc(100vw-1rem)] sm:max-w-xl'
        }`}
        onClick={(e) => e.stopPropagation()}
      >
        {/* Photo / Vector Artwork Header */}
        <div className="relative h-52 @xl:h-64 w-full bg-[#0f0f12] shrink-0 overflow-hidden">
          <MenuArtwork
            itemId={item.id}
            image={activeImage}
            name={item.name}
            category={item.category}
            subGroup={item.subGroup}
            cropClass={item.imageCropClass}
            isOutOfStock={!item.isAvailable}
          />

          <div className="absolute inset-0 bg-gradient-to-t from-[#151519] via-black/20 to-black/50 pointer-events-none" />

          {/* Close Button */}
          <button
            type="button"
            onClick={onClose}
            aria-label="Tutup detail menu"
            className="absolute top-3 right-3 w-8 h-8 rounded-full bg-black/75 hover:bg-black text-white flex items-center justify-center backdrop-blur-md transition-all active:scale-90 border border-white/15"
          >
            <X className="w-4 h-4" />
          </button>

          {/* Top Left Badges */}
          <div className="absolute top-3 left-3 right-12 flex flex-wrap items-center gap-1.5">
            <span className="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-black/75 text-zinc-200 border border-white/15 backdrop-blur-md">
              {categoryLabel}
            </span>
            {item.isAvailable ? (
              <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 backdrop-blur-md">
                <CheckCircle2 className="w-3 h-3" />
                Tersedia
              </span>
            ) : (
              <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-950/90 text-rose-200 border border-rose-500/50 backdrop-blur-md">
                <AlertTriangle className="w-3 h-3" />
                Habis
              </span>
            )}
          </div>

          {/* Bottom Badge & Live Price */}
          <div className="absolute bottom-3 left-3.5 right-3.5 flex items-end justify-between gap-2">
            {item.badge ? (
              <span className="px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-yellow-400 text-zinc-950 shadow-md">
                {item.badge}
              </span>
            ) : (
              <span />
            )}
            <div className="bg-black/85 px-3 py-1.5 rounded-xl backdrop-blur-md border border-yellow-400/45 text-right">
              <span className="text-[10px] text-zinc-400 block leading-none mb-0.5">
                {selectedTemp ? `Harga (${selectedTemp})` : 'Harga'}
              </span>
              <span className="text-base font-extrabold text-yellow-400 tabular-nums">
                {formatRupiah(activePrice)}
              </span>
            </div>
          </div>
        </div>

        {/* Scrollable Content */}
        <div className="p-4 @xl:p-5 overflow-y-auto space-y-4 flex-1 text-zinc-200">
          {/* Title & Description */}
          <div>
            <div className="flex flex-wrap items-center justify-between gap-2">
              <h2 className="text-lg @xl:text-xl font-extrabold text-white font-display">
                {item.name}
              </h2>
              {item.portionLabel && (
                <span className="px-2.5 py-0.5 rounded-lg bg-zinc-800 border border-zinc-700 text-[11px] font-semibold text-yellow-300">
                  {item.portionLabel}
                </span>
              )}
            </div>
            <p className="text-xs @xl:text-sm text-zinc-300 mt-1.5 leading-relaxed">
              {item.description}
            </p>
          </div>

          {!item.isAvailable && (
            <div className="p-3 rounded-xl bg-rose-950/40 border border-rose-500/35 text-xs text-rose-200 flex items-center gap-2">
              <AlertTriangle className="w-4 h-4 text-rose-400 shrink-0" />
              <span>
                Menu ini sedang habis. Silakan pilih menu lain atau tanyakan ketersediaan ke kasir.
              </span>
            </div>
          )}

          {/* Pilihan Penyajian (Hot / Iced) */}
          {item.temperatureOptions && item.temperatureOptions.length > 0 && (
            <div className="space-y-2">
              <div className="flex items-center gap-1.5 text-[11px] font-bold text-zinc-300 uppercase tracking-wider">
                <Thermometer className="w-3.5 h-3.5 text-yellow-400" />
                <span>Pilihan Penyajian (Hot / Iced)</span>
              </div>
              <div className="grid grid-cols-2 gap-2">
                {item.temperatureOptions.map((temp) => {
                  const tempPrice = getPriceForSelection(item, temp, selectedVariantPrice);
                  const isActive = selectedTemp === temp;
                  return (
                    <button
                      key={temp}
                      type="button"
                      onClick={() => setSelectedTemp(temp)}
                      className={`py-2 px-2.5 rounded-xl text-xs font-semibold border flex items-center justify-between gap-1 transition-all ${
                        isActive
                          ? 'bg-yellow-400/15 border-yellow-400 text-yellow-300 font-bold'
                          : 'bg-[#1b1b20] border-zinc-800 text-zinc-300 hover:bg-[#24242b]'
                      }`}
                    >
                      <span className="truncate">{temp}</span>
                      <span className="tabular-nums text-[11px] font-bold shrink-0">
                        {formatRupiah(tempPrice)}
                      </span>
                    </button>
                  );
                })}
              </div>
            </div>
          )}

          {/* Variant Prices */}
          {item.variantPrices && item.variantPrices.length > 0 && (
            <div className="space-y-2">
              <span className="text-[11px] font-bold text-zinc-300 uppercase tracking-wider block">
                Pilihan Paket Harga
              </span>
              <div className="grid grid-cols-2 gap-2">
                {item.variantPrices.map((variant, idx) => (
                  <button
                    key={variant.label}
                    type="button"
                    onClick={() => setSelectedVariantIdx(idx)}
                    className={`py-2 px-2.5 rounded-xl text-xs font-semibold border flex items-center justify-between gap-1 transition-all ${
                      selectedVariantIdx === idx
                        ? 'bg-yellow-400/15 border-yellow-400 text-yellow-300 font-bold'
                        : 'bg-[#1b1b20] border-zinc-800 text-zinc-300 hover:bg-[#24242b]'
                    }`}
                  >
                    <span className="truncate">{variant.label}</span>
                    <span className="tabular-nums font-bold shrink-0">
                      {formatRupiah(variant.price)}
                    </span>
                  </button>
                ))}
              </div>
            </div>
          )}

          {/* Flavor Options Info */}
          {item.flavorOptions && item.flavorOptions.length > 0 && (
            <div className="space-y-1.5">
              <span className="text-[11px] font-bold text-zinc-300 uppercase tracking-wider block">
                Pilihan Varian Tersedia
              </span>
              <div className="flex flex-wrap gap-1.5">
                {item.flavorOptions.map((flav) => (
                  <span
                    key={flav}
                    className="px-2.5 py-1 rounded-lg text-xs font-medium bg-[#1b1b20] border border-zinc-800 text-zinc-200"
                  >
                    {flav}
                  </span>
                ))}
              </div>
            </div>
          )}

          {/* Komposisi */}
          <div className="p-3.5 rounded-xl bg-[#1b1b20] border border-zinc-800 space-y-1.5">
            <div className="flex items-center gap-1.5 text-yellow-300 text-[11px] font-bold uppercase tracking-wider">
              <Info className="w-3.5 h-3.5 text-yellow-400" />
              <span>Deskripsi Komposisi & Penyajian</span>
            </div>
            <p className="text-xs text-zinc-300 leading-relaxed">{item.composition}</p>
          </div>

          {/* PANEL TASTING NOTES & ASAL BIJI KOPI SINGLE ORIGIN PAPUA */}
          {showPapuaOriginProfile && (
            <div className="p-4 rounded-2xl bg-gradient-to-br from-yellow-500/10 via-[#1a1a1f] to-[#131317] border border-yellow-400/40 space-y-3.5 shadow-inner">
              <div className="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-yellow-400/20">
                <div className="flex items-center gap-2 text-yellow-400 text-xs font-extrabold uppercase tracking-wider">
                  <Mountain className="w-4 h-4 shrink-0" />
                  <span>Tasting Notes &amp; Asal Biji Kopi Papua</span>
                </div>
                <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-yellow-400 text-zinc-950">
                  <Sparkles className="w-2.5 h-2.5" />
                  100% Arabika
                </span>
              </div>

              <div className="space-y-2.5">
                {resolvedRegion && (
                  <div className="p-3 rounded-xl bg-black/40 border border-yellow-400/25">
                    <span className="text-[10px] text-yellow-400 font-bold uppercase tracking-wider block mb-1">
                      Wilayah / Kabupaten Asal
                    </span>
                    <div className="flex items-start gap-2 text-xs text-white font-bold">
                      <MapPin className="w-4 h-4 text-yellow-400 shrink-0 mt-0.5" />
                      <span>
                        {resolvedOriginName ? `${resolvedOriginName} — ` : ''}
                        {resolvedRegion}
                      </span>
                    </div>
                  </div>
                )}

                {resolvedTastingNotes.length > 0 && (
                  <div className="space-y-1.5">
                    <span className="text-[10px] text-zinc-400 font-bold uppercase tracking-wider block">
                      Tasting Notes
                    </span>
                    <div className="flex flex-wrap gap-1.5">
                      {resolvedTastingNotes.map((note) => (
                        <span
                          key={note}
                          className="px-3 py-1 rounded-full text-xs font-bold bg-yellow-400/20 text-yellow-200 border border-yellow-400/45"
                        >
                          {note}
                        </span>
                      ))}
                    </div>
                  </div>
                )}

                <div className="grid grid-cols-1 @md:grid-cols-2 gap-2 text-xs">
                  {resolvedAltitude && (
                    <div className="p-2.5 rounded-xl bg-black/35 border border-zinc-800">
                      <span className="text-[10px] text-zinc-400 uppercase tracking-wider block mb-0.5">
                        Ketinggian Tanam
                      </span>
                      <span className="text-zinc-100 font-semibold">{resolvedAltitude}</span>
                    </div>
                  )}

                  {resolvedProcess && (
                    <div className="p-2.5 rounded-xl bg-black/35 border border-zinc-800">
                      <span className="text-[10px] text-zinc-400 uppercase tracking-wider block mb-0.5">
                        Proses Pascapanen
                      </span>
                      <span className="text-zinc-100 font-semibold">{resolvedProcess}</span>
                    </div>
                  )}
                </div>
              </div>

              {resolvedStory && (
                <div className="p-3.5 rounded-xl bg-black/40 border-l-4 border-yellow-400 space-y-1">
                  <div className="flex items-center gap-1.5 text-[10px] text-yellow-400 font-bold uppercase tracking-wider">
                    <Quote className="w-3 h-3" />
                    <span>Cerita Singkat Asal Biji</span>
                  </div>
                  <p className="text-xs text-zinc-200 leading-relaxed">{resolvedStory}</p>
                </div>
              )}
            </div>
          )}
        </div>

        {/* Informational Footer */}
        <div className="p-3.5 @xl:p-4 bg-[#0f0f12] border-t border-yellow-400/15 flex items-center justify-between gap-2 shrink-0">
          <div className="flex items-center gap-2 text-[11px] @xl:text-xs text-zinc-300 min-w-0">
            <Store className="w-4 h-4 text-yellow-400 shrink-0" />
            <span className="truncate">Pemesanan dilakukan di kasir WBFC.</span>
          </div>
          <button
            type="button"
            onClick={onClose}
            className="px-4 py-2 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-zinc-950 font-extrabold text-xs transition-colors shrink-0"
          >
            Tutup
          </button>
        </div>
      </div>
    </div>
  );
};
