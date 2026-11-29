import React from 'react';
import { ChevronRight, Thermometer, MapPin, Sparkles } from 'lucide-react';
import { MenuItem, PapuaOrigin } from '../types';
import { formatMenuPriceLabel } from '../utils/formatters';
import { MenuArtwork } from './MenuArtwork';

interface ProductCardProps {
  item: MenuItem;
  originInfo?: PapuaOrigin;
  onSelect: (item: MenuItem) => void;
}

export const ProductCard: React.FC<ProductCardProps> = ({ item, originInfo, onSelect }) => {
  const getBadgeStyle = (badge?: string) => {
    switch (badge) {
      case '100% Kopi Papua':
        return 'bg-yellow-400 text-zinc-950 font-extrabold border border-yellow-300 shadow-sm';
      case 'Best Seller':
        return 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/45';
      case 'Signature':
        return 'bg-yellow-400/20 text-yellow-200 border border-yellow-400/50';
      case 'Non-Coffee':
        return 'bg-sky-500/20 text-sky-300 border border-sky-500/45';
      default:
        return 'bg-zinc-800/90 text-zinc-200 border border-zinc-700';
    }
  };

  const isOutOfStock = !item.isAvailable;
  const tastingNotesDisplay = originInfo
    ? [originInfo.tastingNotes]
    : item.tastingNotes || [];

  const originOverlayLabel =
    item.originBadgeLabel ||
    (originInfo?.name
      ? `Origin: ${originInfo.name}`
      : item.originName
      ? `Origin: ${item.originName}`
      : undefined);

  const regionSummary = originInfo?.region || item.region;

  return (
    <article
      onClick={() => onSelect(item)}
      className={`group relative bg-[#16161a] rounded-2xl overflow-hidden border transition-all duration-300 flex flex-col cursor-pointer active:scale-[0.99] min-w-0 ${
        isOutOfStock
          ? 'border-zinc-800/60 opacity-55 hover:opacity-75'
          : 'border-zinc-800 hover:border-yellow-400/60 hover:-translate-y-0.5 hover:shadow-xl hover:shadow-black/50'
      }`}
    >
      {/* Image / Tailored Vector Artwork Area */}
      <div className="relative aspect-[4/3] w-full bg-[#111114] overflow-hidden">
        <MenuArtwork
          itemId={item.id}
          image={item.image}
          name={item.name}
          category={item.category}
          subGroup={item.subGroup}
          cropClass={item.imageCropClass}
          isOutOfStock={isOutOfStock}
          hoverZoom={true}
        />

        <div className="absolute inset-0 bg-gradient-to-t from-[#121216]/90 via-black/10 to-black/35 pointer-events-none" />

        {/* Top Badges */}
        <div className="absolute top-2.5 left-2.5 right-2.5 flex items-start justify-between gap-1.5 pointer-events-none">
          <div className="flex flex-wrap items-center gap-1 min-w-0">
            {item.badge ? (
              <span
                className={`inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold tracking-wide backdrop-blur-md ${getBadgeStyle(
                  item.badge
                )}`}
              >
                {item.badge === 'Signature' && <Sparkles className="w-2.5 h-2.5" />}
                {item.badge}
              </span>
            ) : (
              item.subGroup && (
                <span className="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-black/75 text-zinc-200 border border-white/10 backdrop-blur-md">
                  {item.subGroup}
                </span>
              )
            )}
          </div>

          {isOutOfStock ? (
            <span className="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-rose-950/95 text-rose-200 border border-rose-500/60 backdrop-blur-md shadow shrink-0">
              Habis
            </span>
          ) : (
            originOverlayLabel && (
              <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-black/80 text-yellow-300 border border-yellow-400/50 backdrop-blur-md shadow shrink-0">
                <MapPin className="w-2.5 h-2.5 text-yellow-400 shrink-0" />
                <span>{originOverlayLabel}</span>
              </span>
            )
          )}
        </div>

        {/* Bottom Overlay: Tasting Notes & Temperature Pills */}
        <div className="absolute bottom-2 left-2.5 right-2.5 flex flex-wrap items-center justify-between gap-1 pointer-events-none">
          <div className="flex flex-wrap gap-1 min-w-0">
            {tastingNotesDisplay.map((note) => (
              <span
                key={note}
                className="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-black/85 text-yellow-300 backdrop-blur-md border border-yellow-400/40 truncate max-w-full"
              >
                Notes: {note}
              </span>
            ))}
          </div>

          {item.temperatureOptions && item.temperatureOptions.length > 0 && (
            <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-medium bg-black/85 text-zinc-200 backdrop-blur-md border border-zinc-700/80 ml-auto shrink-0">
              <Thermometer className="w-2.5 h-2.5 text-yellow-400" />
              {item.temperatureOptions.join(' / ')}
            </span>
          )}
        </div>
      </div>

      {/* Content Area */}
      <div className="p-3.5 flex flex-col flex-1 justify-between gap-3 min-w-0">
        <div className="min-w-0 space-y-1.5">
          <div className="flex items-start justify-between gap-2">
            <h3 className="text-sm font-bold text-white group-hover:text-yellow-400 transition-colors line-clamp-1 font-display tracking-tight">
              {item.name}
            </h3>
            {item.portionLabel && (
              <span className="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-zinc-800/90 border border-zinc-700/70 text-yellow-300 shrink-0">
                {item.portionLabel}
              </span>
            )}
          </div>

          {regionSummary && (
            <p className="text-[11px] font-semibold text-yellow-400/90 flex items-center gap-1 truncate">
              <MapPin className="w-3 h-3 shrink-0" />
              <span className="truncate">{regionSummary}</span>
            </p>
          )}

          <p className="text-xs text-zinc-400 line-clamp-2 leading-relaxed">
            {item.description}
          </p>
        </div>

        {/* Bottom Info Bar: Price + "Lihat Menu" */}
        <div className="flex items-center justify-between gap-2 pt-2.5 border-t border-zinc-800/80 min-w-0">
          <div className="min-w-0">
            <span className="text-[10px] text-zinc-500 uppercase tracking-wider block leading-none mb-1">
              {item.priceHot && item.priceIced && item.priceHot !== item.priceIced
                ? 'Harga Hot / Iced'
                : 'Harga'}
            </span>
            <span
              className={`text-sm font-extrabold tabular-nums block truncate ${
                isOutOfStock ? 'text-zinc-400 line-through' : 'text-yellow-400'
              }`}
            >
              {formatMenuPriceLabel(item)}
            </span>
          </div>

          {isOutOfStock ? (
            <span className="px-2.5 py-1.5 rounded-lg text-[11px] font-bold bg-rose-950/60 text-rose-300 border border-rose-800/50 shrink-0">
              Habis
            </span>
          ) : (
            <span className="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-[11px] font-bold bg-[#222228] group-hover:bg-yellow-400 text-yellow-300 group-hover:text-zinc-950 border border-yellow-400/30 group-hover:border-yellow-400 transition-colors shrink-0">
              <span>Lihat Menu</span>
              <ChevronRight className="w-3.5 h-3.5" />
            </span>
          )}
        </div>
      </div>
    </article>
  );
};
