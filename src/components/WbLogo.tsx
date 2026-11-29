import React, { useState } from 'react';

interface WbLogoProps {
  size?: 'sm' | 'md' | 'lg';
  showBadgeText?: boolean;
}

export const WbLogo: React.FC<WbLogoProps> = ({
  size = 'md',
  showBadgeText = true,
}) => {
  const [imgError, setImgError] = useState(false);

  const dims =
    size === 'sm'
      ? 'w-9 h-9 rounded-xl'
      : size === 'lg'
      ? 'w-14 h-14 rounded-2xl'
      : 'w-10 h-10 @xl:w-11 @xl:h-11 rounded-xl';

  return (
    <div className="inline-flex items-center gap-2 shrink-0">
      {/* Official WBFC Photo Emblem (/logo.jpg) */}
      <div
        className={`${dims} overflow-hidden border-2 border-yellow-400/70 bg-[#141417] shadow-lg shadow-yellow-400/15 shrink-0`}
      >
        {!imgError ? (
          <img
            src="/logo.jpg"
            alt="Logo Waanal Brothers Food & Coffee"
            onError={() => setImgError(true)}
            className="w-full h-full object-cover"
          />
        ) : (
          <div className="w-full h-full flex items-center justify-center bg-yellow-400 text-zinc-950 font-black text-xs">
            WB
          </div>
        )}
      </div>

      {/* Iconic WB | FOOD & COFFEE Badge matching poster */}
      {showBadgeText && (
        <div className="hidden @lg:inline-flex items-center gap-1.5 px-2 py-1 rounded-lg bg-[#16161a] border border-yellow-400/35 shrink-0">
          <span className="font-black text-sm tracking-tighter text-yellow-400 font-display leading-none">
            WB
          </span>
          <span className="w-px h-4 bg-yellow-400/40" />
          <div className="leading-none text-[8px] font-extrabold tracking-wider uppercase">
            <span className="text-yellow-400 block">FOOD &amp;</span>
            <span className="text-white block">COFFEE</span>
          </div>
        </div>
      )}
    </div>
  );
};
