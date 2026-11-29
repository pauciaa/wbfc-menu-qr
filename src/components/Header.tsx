import React, { useEffect, useState } from 'react';
import { Clock, MapPin, Search, ShieldCheck, AtSign } from 'lucide-react';
import { CAFE_INFO } from '../data/menuData';
import { getCafeOperationalStatus } from '../utils/formatters';
import { WbLogo } from './WbLogo';

interface HeaderProps {
  onFocusSearch: () => void;
  onNavigateAdmin: () => void;
}

export const Header: React.FC<HeaderProps> = ({ onFocusSearch, onNavigateAdmin }) => {
  const [status, setStatus] = useState(() => getCafeOperationalStatus());

  useEffect(() => {
    const timer = setInterval(() => {
      setStatus(getCafeOperationalStatus());
    }, 30000);
    return () => clearInterval(timer);
  }, []);

  return (
    <header className="sticky top-0 z-30 w-full bg-[#101013]/95 backdrop-blur-md border-b border-yellow-400/20 transition-all">
      <div className="w-full max-w-6xl mx-auto px-3 @md:px-4 py-2.5 @md:py-3">
        {/* Top Row: WB Logo + Profile Identity + Actions */}
        <div className="flex items-center justify-between gap-2 min-w-0">
          <div className="flex items-center gap-2.5 min-w-0 flex-1">
            <WbLogo size="md" showBadgeText={true} />

            <div className="min-w-0 flex-1">
              <h1 className="text-[13px] @xl:text-base font-extrabold tracking-tight text-white font-display leading-tight truncate">
                {CAFE_INFO.name}
              </h1>
              <div className="flex items-center gap-2 flex-wrap mt-0.5 min-w-0">
                <span className="inline-flex items-center gap-0.5 text-[11px] font-bold text-yellow-400 truncate">
                  <AtSign className="w-3 h-3 shrink-0" />
                  <span>{CAFE_INFO.handle}</span>
                </span>
                <span className="text-zinc-600 text-[10px] hidden @xl:inline">•</span>
                <span className="hidden @xl:inline-flex items-center gap-1 text-[11px] text-zinc-400 truncate">
                  <MapPin className="w-3 h-3 text-yellow-400 shrink-0" />
                  <span className="truncate">{CAFE_INFO.address}</span>
                </span>
              </div>
            </div>
          </div>

          {/* Right Action Buttons */}
          <div className="flex items-center gap-1.5 shrink-0">
            <button
              type="button"
              onClick={onFocusSearch}
              aria-label="Cari Menu"
              className="flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-[#19191e] hover:bg-[#23232a] text-zinc-200 border border-zinc-800 hover:border-yellow-400/40 text-xs font-medium transition-colors"
            >
              <Search className="w-3.5 h-3.5 text-yellow-400" />
              <span className="hidden @2xl:inline">Cari</span>
            </button>

            <button
              type="button"
              onClick={onNavigateAdmin}
              title="Masuk ke Dashboard Admin WBFC"
              className="flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-yellow-400 hover:bg-yellow-300 text-zinc-950 text-xs font-bold transition-colors shadow-sm"
            >
              <ShieldCheck className="w-3.5 h-3.5" />
              <span>Admin</span>
            </button>
          </div>
        </div>

        {/* Address Line on Mobile + Operational Status & Hours Strip */}
        <div className="mt-2 pt-2 border-t border-zinc-800/80 space-y-1">
          <p className="@xl:hidden flex items-center gap-1 text-[10px] text-zinc-400 min-w-0">
            <MapPin className="w-3 h-3 text-yellow-400 shrink-0" />
            <span className="truncate">{CAFE_INFO.address}</span>
          </p>

          <div className="flex flex-wrap items-center justify-between gap-x-2 gap-y-1 text-[10px] @xl:text-[11px]">
            <span
              title={`${status.subLabel} (${status.currentTimeWib})`}
              className={`inline-flex items-center gap-1.5 font-bold px-2 py-0.5 rounded-full border shrink-0 ${
                status.isOpen
                  ? 'bg-emerald-500/15 text-emerald-300 border-emerald-500/40'
                  : 'bg-rose-500/15 text-rose-300 border-rose-500/40'
              }`}
            >
              <span
                className={`w-1.5 h-1.5 rounded-full ${
                  status.isOpen ? 'bg-emerald-400 animate-pulse' : 'bg-rose-400'
                }`}
              />
              <span>{status.label}</span>
            </span>

            <span className="inline-flex items-center gap-1 text-zinc-300 min-w-0 font-medium">
              <Clock className="w-3 h-3 text-yellow-400 shrink-0" />
              <span className="truncate">{CAFE_INFO.operationalLabel}</span>
            </span>
          </div>
        </div>
      </div>
    </header>
  );
};
