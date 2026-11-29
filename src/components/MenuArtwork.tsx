import React, { useState, useEffect } from 'react';
import { CategoryId } from '../types';

interface MenuArtworkProps {
  itemId?: string;
  image?: string;
  name: string;
  category: CategoryId;
  subGroup?: string;
  cropClass?: string;
  isOutOfStock?: boolean;
  hoverZoom?: boolean;
  compact?: boolean;
  className?: string;
}

type ArtworkKind =
  | 'espresso-black'
  | 'coffee-milk'
  | 'coffee-citrus'
  | 'milkshake-ice'
  | 'tea-choco'
  | 'cold-bottle'
  | 'noodle-pasta'
  | 'egg'
  | 'rice'
  | 'sambal'
  | 'fries-sausage'
  | 'snack-crispy';

function resolveArtworkKind(itemId = '', name = '', category: CategoryId): ArtworkKind {
  const key = `${itemId} ${name}`.toLowerCase();
  if (key.includes('espresso') || key.includes('utikini') || key.includes('black')) {
    return 'espresso-black';
  }
  if (key.includes('coffee lemon')) {
    return 'coffee-citrus';
  }
  if (
    key.includes('cappucino') ||
    key.includes('kopi susu') ||
    key.includes('flat white') ||
    key.includes('latte') ||
    key.includes('magic')
  ) {
    return 'coffee-milk';
  }
  if (key.includes('milk shake') || key.includes('milkshake') || key.includes('ice cream')) {
    return 'milkshake-ice';
  }
  if (key.includes('chocolate') || key.includes('tea')) {
    return 'tea-choco';
  }
  if (key.includes('soft drink') || key.includes('air mineral')) {
    return 'cold-bottle';
  }
  if (key.includes('indomie') || key.includes('spaghetti') || key.includes('kwetiau')) {
    return 'noodle-pasta';
  }
  if (key.includes('egg') || key.includes('telur')) {
    return 'egg';
  }
  if (key.includes('nasi putih')) {
    return 'rice';
  }
  if (key.includes('sambal')) {
    return 'sambal';
  }
  if (key.includes('kentang') || key.includes('sosis')) {
    return 'fries-sausage';
  }
  if (category === 'snack' || key.includes('pisang') || key.includes('gehu')) {
    return 'snack-crispy';
  }
  if (category === 'makanan') {
    return 'noodle-pasta';
  }
  return 'coffee-milk';
}

function getKindMeta(kind: ArtworkKind): {
  typeLabel: string;
  accentBg: string;
  ringColor: string;
} {
  switch (kind) {
    case 'espresso-black':
      return {
        typeLabel: 'Kopi Hitam & Tubruk',
        accentBg: 'radial-gradient(circle at 50% 42%, rgba(250, 204, 21, 0.16), rgba(20, 20, 24, 0.96) 72%)',
        ringColor: 'border-yellow-400/40 bg-yellow-400/10 text-yellow-300',
      };
    case 'coffee-milk':
      return {
        typeLabel: 'Espresso & Susu',
        accentBg: 'radial-gradient(circle at 50% 42%, rgba(253, 224, 71, 0.17), rgba(24, 22, 18, 0.96) 72%)',
        ringColor: 'border-yellow-400/45 bg-yellow-400/15 text-yellow-300',
      };
    case 'coffee-citrus':
      return {
        typeLabel: 'Kopi Citrus Segar',
        accentBg: 'radial-gradient(circle at 50% 42%, rgba(234, 179, 8, 0.18), rgba(18, 22, 18, 0.96) 72%)',
        ringColor: 'border-yellow-400/45 bg-yellow-400/15 text-yellow-300',
      };
    case 'milkshake-ice':
      return {
        typeLabel: 'Milkshake & Ice Cream',
        accentBg: 'radial-gradient(circle at 50% 42%, rgba(56, 189, 248, 0.16), rgba(18, 20, 26, 0.96) 72%)',
        ringColor: 'border-sky-400/40 bg-sky-400/10 text-sky-300',
      };
    case 'tea-choco':
      return {
        typeLabel: 'Minuman Non-Coffee',
        accentBg: 'radial-gradient(circle at 50% 42%, rgba(52, 211, 153, 0.14), rgba(17, 21, 19, 0.96) 72%)',
        ringColor: 'border-emerald-400/40 bg-emerald-400/10 text-emerald-300',
      };
    case 'cold-bottle':
      return {
        typeLabel: 'Minuman Dingin',
        accentBg: 'radial-gradient(circle at 50% 42%, rgba(96, 165, 250, 0.16), rgba(16, 20, 26, 0.96) 72%)',
        ringColor: 'border-sky-400/40 bg-sky-400/10 text-sky-300',
      };
    case 'noodle-pasta':
      return {
        typeLabel: 'Hidangan Mie & Pasta',
        accentBg: 'radial-gradient(circle at 50% 42%, rgba(250, 204, 21, 0.16), rgba(24, 20, 16, 0.96) 72%)',
        ringColor: 'border-yellow-400/45 bg-yellow-400/15 text-yellow-300',
      };
    case 'egg':
    case 'rice':
    case 'sambal':
      return {
        typeLabel: 'Pelengkap Makanan',
        accentBg: 'radial-gradient(circle at 50% 42%, rgba(251, 191, 36, 0.14), rgba(22, 18, 18, 0.96) 72%)',
        ringColor: 'border-yellow-400/35 bg-yellow-400/10 text-yellow-300',
      };
    case 'fries-sausage':
    case 'snack-crispy':
      return {
        typeLabel: 'Snacks & Gorengan',
        accentBg: 'radial-gradient(circle at 50% 42%, rgba(250, 204, 21, 0.17), rgba(24, 21, 15, 0.96) 72%)',
        ringColor: 'border-yellow-400/45 bg-yellow-400/15 text-yellow-300',
      };
  }
}

function IllustrationSvg({ kind, compact }: { kind: ArtworkKind; compact: boolean }) {
  const sizeClass = compact ? 'w-4 h-4' : 'w-8 h-8';
  switch (kind) {
    case 'espresso-black':
      return (
        <svg viewBox="0 0 48 48" fill="none" className={sizeClass} aria-hidden="true">
          <path d="M18 10c0 2.5 2 3 2 5M24 8c0 2.5 2 3 2 5M30 10c0 2.5 2 3 2 5" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" />
          <path d="M11 20h21v9a10.5 10.5 0 0 1-21 0v-9Z" stroke="currentColor" strokeWidth="2.4" fill="currentColor" fillOpacity="0.16" />
          <path d="M32 22h3.5a3.5 3.5 0 0 1 0 7H32" stroke="currentColor" strokeWidth="2.4" strokeLinecap="round" />
          <path d="M9 40h26" stroke="currentColor" strokeWidth="2.4" strokeLinecap="round" />
        </svg>
      );
    case 'coffee-milk':
      return (
        <svg viewBox="0 0 48 48" fill="none" className={sizeClass} aria-hidden="true">
          <path d="M14 14h20l-2.5 24h-15L14 14Z" stroke="currentColor" strokeWidth="2.3" fill="currentColor" fillOpacity="0.14" />
          <path d="M15 22h18" stroke="currentColor" strokeWidth="2" strokeDasharray="2 2" />
          <path d="M16 14c0-3 3.5-5 8-5s8 2 8 5" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" />
          <path d="M26 7l3-3" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" />
        </svg>
      );
    case 'coffee-citrus':
      return (
        <svg viewBox="0 0 48 48" fill="none" className={sizeClass} aria-hidden="true">
          <path d="M14 16h18l-2 23H16l-2-23Z" stroke="currentColor" strokeWidth="2.3" fill="currentColor" fillOpacity="0.14" />
          <circle cx="31" cy="15" r="6" stroke="currentColor" strokeWidth="2.2" fill="currentColor" fillOpacity="0.2" />
          <path d="M25 8l-3 15" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" />
        </svg>
      );
    case 'milkshake-ice':
      return (
        <svg viewBox="0 0 48 48" fill="none" className={sizeClass} aria-hidden="true">
          <path d="M15 19h18l-3 19H18l-3-19Z" stroke="currentColor" strokeWidth="2.3" fill="currentColor" fillOpacity="0.15" />
          <path d="M15 19a9 9 0 0 1 18 0" stroke="currentColor" strokeWidth="2.3" />
          <path d="M27 10l4-5" stroke="currentColor" strokeWidth="2.3" strokeLinecap="round" />
          <path d="M19 41h10" stroke="currentColor" strokeWidth="2.3" strokeLinecap="round" />
        </svg>
      );
    case 'tea-choco':
      return (
        <svg viewBox="0 0 48 48" fill="none" className={sizeClass} aria-hidden="true">
          <path d="M11 19h21v10a10 10 0 0 1-20 0V19Z" stroke="currentColor" strokeWidth="2.3" fill="currentColor" fillOpacity="0.14" />
          <path d="M32 21h3.5a3 3 0 0 1 0 6H32" stroke="currentColor" strokeWidth="2.3" />
          <path d="M22 14c1-3.5 4-5 7-5-1 3.5-3.5 5-7 5Z" stroke="currentColor" strokeWidth="2" fill="currentColor" fillOpacity="0.25" />
          <path d="M10 40h24" stroke="currentColor" strokeWidth="2.3" strokeLinecap="round" />
        </svg>
      );
    case 'cold-bottle':
      return (
        <svg viewBox="0 0 48 48" fill="none" className={sizeClass} aria-hidden="true">
          <path d="M20 8h8v5l3 4v21a2 2 0 0 1-2 2H19a2 2 0 0 1-2-2V17l3-4V8Z" stroke="currentColor" strokeWidth="2.3" fill="currentColor" fillOpacity="0.15" />
          <path d="M18 24h12v7H18v-7Z" stroke="currentColor" strokeWidth="1.8" />
        </svg>
      );
    case 'noodle-pasta':
      return (
        <svg viewBox="0 0 48 48" fill="none" className={sizeClass} aria-hidden="true">
          <path d="M9 24h30a15 15 0 0 1-30 0Z" stroke="currentColor" strokeWidth="2.3" fill="currentColor" fillOpacity="0.15" />
          <path d="M14 24c1-5 4-7 10-7s9 2 10 7" stroke="currentColor" strokeWidth="2.1" />
          <path d="M18 11l14-4M18 15l15-3" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" />
          <path d="M17 40h14" stroke="currentColor" strokeWidth="2.3" strokeLinecap="round" />
        </svg>
      );
    case 'egg':
      return (
        <svg viewBox="0 0 48 48" fill="none" className={sizeClass} aria-hidden="true">
          <path d="M24 9c7 0 12 10.5 12 18a12 12 0 0 1-24 0c0-7.5 5-18 12-18Z" stroke="currentColor" strokeWidth="2.3" fill="currentColor" fillOpacity="0.12" />
          <circle cx="24" cy="28" r="5" stroke="currentColor" strokeWidth="2.1" fill="currentColor" fillOpacity="0.35" />
        </svg>
      );
    case 'rice':
      return (
        <svg viewBox="0 0 48 48" fill="none" className={sizeClass} aria-hidden="true">
          <path d="M10 25h28a14 14 0 0 1-28 0Z" stroke="currentColor" strokeWidth="2.3" fill="currentColor" fillOpacity="0.14" />
          <path d="M12 25c2-6 6.5-9 12-9s10 3 12 9" stroke="currentColor" strokeWidth="2.3" fill="currentColor" fillOpacity="0.22" />
          <path d="M18 40h12" stroke="currentColor" strokeWidth="2.3" strokeLinecap="round" />
        </svg>
      );
    case 'sambal':
      return (
        <svg viewBox="0 0 48 48" fill="none" className={sizeClass} aria-hidden="true">
          <path d="M28 11c3 2 4 6 2 11-2.5 5.5-7.5 9.5-13 10 1-5.5 4.5-11 8.5-14.5 1.5-1.4 2.5-3.8 2.5-6.5Z" stroke="currentColor" strokeWidth="2.3" fill="currentColor" fillOpacity="0.22" />
          <path d="M27 11c1.5-2 3.5-2.5 5-2" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" />
          <path d="M11 36h26" stroke="currentColor" strokeWidth="2.3" strokeLinecap="round" />
        </svg>
      );
    case 'fries-sausage':
      return (
        <svg viewBox="0 0 48 48" fill="none" className={sizeClass} aria-hidden="true">
          <path d="M13 22h22l-3 17H16l-3-17Z" stroke="currentColor" strokeWidth="2.3" fill="currentColor" fillOpacity="0.15" />
          <path d="M16 22V11M21 22V9M26 22V10M31 22V12" stroke="currentColor" strokeWidth="2.6" strokeLinecap="round" />
        </svg>
      );
    case 'snack-crispy':
      return (
        <svg viewBox="0 0 48 48" fill="none" className={sizeClass} aria-hidden="true">
          <ellipse cx="24" cy="31" rx="14" ry="7" stroke="currentColor" strokeWidth="2.2" fill="currentColor" fillOpacity="0.12" />
          <path d="M15 28c2-7 8-12 16-11-2 6-7 11-16 11Z" stroke="currentColor" strokeWidth="2.2" fill="currentColor" fillOpacity="0.24" />
          <path d="M22 25c2-4 7-7 12-6" stroke="currentColor" strokeWidth="2" strokeLinecap="round" />
        </svg>
      );
  }
}

export const MenuArtwork: React.FC<MenuArtworkProps> = ({
  itemId,
  image,
  name,
  category,
  subGroup,
  cropClass = '',
  isOutOfStock = false,
  hoverZoom = false,
  compact = false,
  className = '',
}) => {
  const [hasError, setHasError] = useState(false);

  useEffect(() => {
    setHasError(false);
  }, [image]);

  const showPhoto = Boolean(image && image.trim().length > 0 && !hasError);

  if (showPhoto) {
    return (
      <img
        src={image}
        alt={name}
        onError={() => setHasError(true)}
        loading="lazy"
        className={`w-full h-full object-cover transition-transform duration-500 ${cropClass} ${
          isOutOfStock
            ? 'grayscale brightness-75'
            : hoverZoom
            ? 'group-hover:scale-105'
            : ''
        } ${className}`}
      />
    );
  }

  const kind = resolveArtworkKind(itemId, name, category);
  const meta = getKindMeta(kind);

  return (
    <div
      className={`w-full h-full relative overflow-hidden flex flex-col items-center justify-center text-center select-none bg-[#111114] ${
        isOutOfStock ? 'grayscale opacity-75' : ''
      } ${className}`}
    >
      <div className="absolute inset-0 pointer-events-none" style={{ background: meta.accentBg }} />

      {!compact && (
        <div
          className="absolute inset-0 opacity-[0.06] pointer-events-none"
          style={{
            backgroundImage: 'radial-gradient(#facc15 1px, transparent 1px)',
            backgroundSize: '14px 14px',
          }}
        />
      )}

      <div className={`relative z-10 flex flex-col items-center ${compact ? 'p-1' : 'px-4 py-3'}`}>
        <div
          className={`border flex items-center justify-center shadow-inner ${meta.ringColor} ${
            compact ? 'w-8 h-8 rounded-lg' : 'w-14 h-14 rounded-2xl mb-2'
          }`}
        >
          <IllustrationSvg kind={kind} compact={compact} />
        </div>

        {!compact && (
          <>
            <span className="text-xs font-extrabold text-white font-display line-clamp-1 tracking-wide">
              {name}
            </span>
            <span className="text-[10px] font-semibold text-yellow-400/90 mt-0.5 line-clamp-1">
              {subGroup || meta.typeLabel}
            </span>
          </>
        )}
      </div>
    </div>
  );
};
