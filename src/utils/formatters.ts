import { CAFE_INFO } from '../data/menuData';
import { MenuItem } from '../types';

export function formatRupiah(amount: number): string {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
  }).format(amount);
}

/**
 * Formats menu item price for card display, handling dual Hot/Iced or variant prices cleanly.
 */
export function formatMenuPriceLabel(item: MenuItem): string {
  if (item.variantPrices && item.variantPrices.length > 1) {
    const prices = item.variantPrices.map((v) => v.price);
    const min = Math.min(...prices);
    const max = Math.max(...prices);
    if (min !== max) {
      return `${formatRupiah(min)} – ${formatRupiah(max)}`;
    }
  }
  if (item.priceHot !== undefined && item.priceIced !== undefined && item.priceHot !== item.priceIced) {
    const min = Math.min(item.priceHot, item.priceIced);
    const max = Math.max(item.priceHot, item.priceIced);
    return `${formatRupiah(min)} – ${formatRupiah(max)}`;
  }
  return formatRupiah(item.price);
}

/**
 * Resolves the price of a menu item given a selected temperature or variant.
 */
export function getPriceForSelection(
  item: MenuItem,
  selectedTemp?: string,
  selectedVariantPrice?: number
): number {
  if (selectedVariantPrice !== undefined) {
    return selectedVariantPrice;
  }
  if (selectedTemp === 'Hot' && item.priceHot !== undefined) {
    return item.priceHot;
  }
  if ((selectedTemp === 'Iced' || selectedTemp === 'Iced (Japanese)') && item.priceIced !== undefined) {
    return item.priceIced;
  }
  return item.price;
}

export interface CafeOperationalStatus {
  isOpen: boolean;
  currentTimeWib: string;
  label: string;
  subLabel: string;
}

/**
 * Computes live open/closed status based on WIB (Asia/Jakarta, 07.00 - 22.00 WIB).
 */
export function getCafeOperationalStatus(date: Date = new Date()): CafeOperationalStatus {
  const formatter = new Intl.DateTimeFormat('en-GB', {
    timeZone: 'Asia/Jakarta',
    hour: '2-digit',
    minute: '2-digit',
    hour12: false,
  });
  const formatted = formatter.format(date); // "HH:MM"
  const [hourStr, minuteStr] = formatted.split(':');
  const hour = parseInt(hourStr, 10);
  const minute = parseInt(minuteStr, 10);
  const totalMinutes = hour * 60 + minute;

  const openMinutes = CAFE_INFO.openHour * 60;
  const closeMinutes = CAFE_INFO.closeHour * 60;
  const isOpen = totalMinutes >= openMinutes && totalMinutes < closeMinutes;

  return {
    isOpen,
    currentTimeWib: `${hourStr}.${minuteStr} WIB`,
    label: isOpen ? 'Buka Sekarang' : 'Tutup Sekarang',
    subLabel: CAFE_INFO.operationalLabel,
  };
}
