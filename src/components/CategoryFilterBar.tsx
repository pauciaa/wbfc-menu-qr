import React, { useRef } from 'react';
import {
  Search,
  X,
  Filter,
  Coffee,
  CupSoda,
  UtensilsCrossed,
  Cookie,
  Compass,
  MapPin,
} from 'lucide-react';
import { Category, CategoryId, PapuaOrigin } from '../types';

interface CategoryFilterBarProps {
  categories: Category[];
  papuaOrigins: PapuaOrigin[];
  selectedCategory: CategoryId;
  onSelectCategory: (category: CategoryId) => void;
  searchQuery: string;
  onSearchChange: (query: string) => void;
  selectedOrigin: string;
  onSelectOrigin: (origin: string) => void;
  selectedTastingNote: string;
  onSelectTastingNote: (note: string) => void;
  searchInputRef: React.RefObject<HTMLInputElement | null>;
  totalResultsCount: number;
}

export const CategoryFilterBar: React.FC<CategoryFilterBarProps> = ({
  categories,
  papuaOrigins,
  selectedCategory,
  onSelectCategory,
  searchQuery,
  onSearchChange,
  selectedOrigin,
  onSelectOrigin,
  selectedTastingNote,
  onSelectTastingNote,
  searchInputRef,
  totalResultsCount,
}) => {
  const scrollContainerRef = useRef<HTMLDivElement>(null);

  const getCategoryIcon = (iconName: string) => {
    switch (iconName) {
      case 'Coffee':
        return <Coffee className="w-3.5 h-3.5 shrink-0" />;
      case 'CupSoda':
        return <CupSoda className="w-3.5 h-3.5 shrink-0" />;
      case 'UtensilsCrossed':
        return <UtensilsCrossed className="w-3.5 h-3.5 shrink-0" />;
      case 'Cookie':
        return <Cookie className="w-3.5 h-3.5 shrink-0" />;
      default:
        return <Compass className="w-3.5 h-3.5 shrink-0" />;
    }
  };

  const uniqueNotes = Array.from(
    new Set(papuaOrigins.map((o) => o.tastingNotes.trim()).filter(Boolean))
  );

  const isFilterActive =
    searchQuery.trim().length > 0 ||
    selectedOrigin !== 'Semua Asal' ||
    selectedTastingNote !== 'Semua Notes';

  const handleResetFilters = () => {
    onSearchChange('');
    onSelectOrigin('Semua Asal');
    onSelectTastingNote('Semua Notes');
  };

  return (
    <div className="sticky top-[106px] @xl:top-[94px] z-20 w-full bg-[#101013]/95 backdrop-blur-md border-b border-yellow-400/15 pt-2.5 pb-2.5 transition-all">
      <div className="w-full max-w-6xl mx-auto px-3 @md:px-4 space-y-2.5 min-w-0">
        {/* Row 1: Search & Papua Origin / Tasting Notes Filters */}
        <div className="flex flex-col @4xl:flex-row gap-2 min-w-0">
          {/* Real-time Search Bar */}
          <div className="relative flex-1 min-w-0">
            <Search className="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-zinc-400 pointer-events-none" />
            <input
              ref={searchInputRef}
              type="text"
              value={searchQuery}
              onChange={(e) => onSearchChange(e.target.value)}
              placeholder="Cari kopi V60, espresso, makanan, snacks..."
              className="w-full pl-9 pr-8 py-2 bg-[#18181c] border border-zinc-800 focus:border-yellow-400 rounded-xl text-xs @xl:text-sm text-zinc-100 placeholder-zinc-500 focus:outline-none transition-colors"
            />
            {searchQuery && (
              <button
                type="button"
                onClick={() => onSearchChange('')}
                className="absolute right-2.5 top-1/2 -translate-y-1/2 text-zinc-400 hover:text-zinc-200 p-0.5"
                title="Hapus pencarian"
              >
                <X className="w-3.5 h-3.5" />
              </button>
            )}
          </div>

          {/* Filters: Stacked cleanly on 390px, 2-col on >=576px, inline on desktop */}
          <div className="grid grid-cols-1 @xl:grid-cols-2 @4xl:flex @4xl:items-center gap-2 min-w-0 shrink-0">
            {/* Filter Asal Biji Kopi Papua */}
            <div className="relative min-w-0 w-full @4xl:w-auto">
              <div className="absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none text-yellow-400">
                <MapPin className="w-3.5 h-3.5" />
              </div>
              <select
                aria-label="Filter Asal Biji Kopi Papua"
                value={selectedOrigin}
                onChange={(e) => {
                  const val = e.target.value;
                  onSelectOrigin(val);
                  if (
                    val !== 'Semua Asal' &&
                    selectedCategory !== 'papua-v60' &&
                    selectedCategory !== 'all'
                  ) {
                    onSelectCategory('papua-v60');
                  }
                }}
                className={`w-full appearance-none pl-8 pr-7 py-2 rounded-xl text-xs font-medium border transition-colors cursor-pointer focus:outline-none truncate ${
                  selectedOrigin !== 'Semua Asal'
                    ? 'bg-yellow-400/15 text-yellow-300 border-yellow-400/50'
                    : 'bg-[#18181c] text-zinc-300 border-zinc-800 hover:border-zinc-700'
                }`}
              >
                <option value="Semua Asal" className="bg-zinc-900 text-zinc-200">
                  Asal Biji Papua (Semua)
                </option>
                {papuaOrigins.map((origin) => (
                  <option key={origin.id} value={origin.id} className="bg-zinc-900 text-zinc-200">
                    Asal: {origin.name}
                  </option>
                ))}
              </select>
              <div className="absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none text-zinc-500 text-[10px]">
                ▼
              </div>
            </div>

            {/* Filter Tasting Notes */}
            <div className="relative min-w-0 w-full @4xl:w-auto">
              <div className="absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none text-yellow-400">
                <Filter className="w-3.5 h-3.5" />
              </div>
              <select
                aria-label="Filter Tasting Notes Kopi Papua"
                value={selectedTastingNote}
                onChange={(e) => {
                  const val = e.target.value;
                  onSelectTastingNote(val);
                  if (
                    val !== 'Semua Notes' &&
                    selectedCategory !== 'papua-v60' &&
                    selectedCategory !== 'all'
                  ) {
                    onSelectCategory('papua-v60');
                  }
                }}
                className={`w-full appearance-none pl-8 pr-7 py-2 rounded-xl text-xs font-medium border transition-colors cursor-pointer focus:outline-none truncate ${
                  selectedTastingNote !== 'Semua Notes'
                    ? 'bg-yellow-400/15 text-yellow-300 border-yellow-400/50'
                    : 'bg-[#18181c] text-zinc-300 border-zinc-800 hover:border-zinc-700'
                }`}
              >
                <option value="Semua Notes" className="bg-zinc-900 text-zinc-200">
                  Tasting Notes (Semua)
                </option>
                {uniqueNotes.map((note) => (
                  <option key={note} value={note} className="bg-zinc-900 text-zinc-200">
                    Notes: {note}
                  </option>
                ))}
              </select>
              <div className="absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none text-zinc-500 text-[10px]">
                ▼
              </div>
            </div>

            {isFilterActive && (
              <button
                type="button"
                onClick={handleResetFilters}
                className="@xl:col-span-2 @4xl:col-span-1 px-3 py-2 text-[11px] font-bold text-yellow-300 hover:text-zinc-950 bg-yellow-400/10 hover:bg-yellow-400 border border-yellow-400/35 rounded-xl transition-colors whitespace-nowrap shrink-0"
                title="Reset semua filter"
              >
                Reset Filter
              </button>
            )}
          </div>
        </div>

        {/* Row 2: Horizontal Scrollable Category Pills */}
        <div className="w-full overflow-hidden">
          <div
            ref={scrollContainerRef}
            className="flex items-center gap-1.5 overflow-x-auto no-scrollbar scroll-smooth py-0.5 snap-x"
          >
            <button
              type="button"
              onClick={() => onSelectCategory('all')}
              className={`snap-start flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium whitespace-nowrap shrink-0 transition-all active:scale-95 ${
                selectedCategory === 'all'
                  ? 'bg-yellow-400 text-zinc-950 font-extrabold shadow-md shadow-yellow-400/20'
                  : 'bg-[#18181c] text-zinc-300 hover:bg-[#23232a] hover:text-white border border-zinc-800'
              }`}
            >
              <Compass className="w-3.5 h-3.5 shrink-0" />
              <span>Semua Menu</span>
            </button>

            {categories.map((cat) => {
              const isActive = selectedCategory === cat.id;
              return (
                <button
                  key={cat.id}
                  type="button"
                  onClick={() => onSelectCategory(cat.id)}
                  className={`snap-start flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium whitespace-nowrap shrink-0 transition-all active:scale-95 ${
                    isActive
                      ? 'bg-yellow-400 text-zinc-950 font-extrabold shadow-md shadow-yellow-400/20'
                      : 'bg-[#18181c] text-zinc-300 hover:bg-[#23232a] hover:text-white border border-zinc-800'
                  }`}
                >
                  {getCategoryIcon(cat.iconName)}
                  <span>{cat.label}</span>
                </button>
              );
            })}
          </div>
        </div>

        {/* Row 3: Result Count & Active Badges */}
        <div className="flex flex-wrap items-center justify-between gap-2 text-[11px] text-zinc-400 px-0.5 min-w-0">
          <div className="flex flex-wrap items-center gap-1.5 min-w-0">
            <span>
              Menampilkan <strong className="text-zinc-100 tabular-nums">{totalResultsCount}</strong> menu
            </span>
            {selectedOrigin !== 'Semua Asal' && (
              <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-yellow-400/20 text-yellow-300 border border-yellow-400/35 text-[10px] max-w-full truncate">
                <span className="truncate">
                  Asal: {papuaOrigins.find((o) => o.id === selectedOrigin)?.name || selectedOrigin}
                </span>
                <button
                  type="button"
                  onClick={() => onSelectOrigin('Semua Asal')}
                  className="hover:text-white shrink-0"
                >
                  <X className="w-2.5 h-2.5" />
                </button>
              </span>
            )}
            {selectedTastingNote !== 'Semua Notes' && (
              <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-yellow-400/20 text-yellow-300 border border-yellow-400/35 text-[10px] max-w-full truncate">
                <span className="truncate">Notes: {selectedTastingNote}</span>
                <button
                  type="button"
                  onClick={() => onSelectTastingNote('Semua Notes')}
                  className="hover:text-white shrink-0"
                >
                  <X className="w-2.5 h-2.5" />
                </button>
              </span>
            )}
          </div>
          <span className="hidden @2xl:inline text-zinc-500">
            Katalog Menu Digital • Pemesanan di Kasir
          </span>
        </div>
      </div>
    </div>
  );
};
