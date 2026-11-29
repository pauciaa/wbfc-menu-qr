export type CategoryId = 'all' | 'papua-v60' | 'espresso' | 'makanan' | 'snack' | string;

export interface Category {
  id: CategoryId;
  label: string;
  description?: string;
  iconName: string;
}

export interface PapuaOrigin {
  id: string;
  name: string;
  region: string;
  tastingNotes: string;
  altitude: string;
  process: string;
  story: string;
}

export interface VariantPrice {
  label: string;
  price: number;
}

export interface MenuItem {
  id: string;
  name: string;
  category: CategoryId;
  subGroup?: string;
  price: number;
  priceHot?: number;
  priceIced?: number;
  portionLabel?: string;
  description: string;
  composition: string;
  image: string;
  tempImages?: {
    Hot?: string;
    Iced?: string;
  };
  badge?: '100% Kopi Papua' | 'Best Seller' | 'Signature' | 'Non-Coffee' | string;
  isAvailable: boolean;
  isRecommended?: boolean;
  originId?: string;
  originName?: string;
  tastingNotes?: string[];
  story?: string;
  region?: string;
  altitude?: string;
  process?: string;
  defaultTemp?: 'Hot' | 'Iced' | 'Iced (Japanese)';
  temperatureOptions?: ('Hot' | 'Iced' | 'Iced (Japanese)')[];
  flavorOptions?: string[];
  variantPrices?: VariantPrice[];
  originBadgeLabel?: string;
  imageCropClass?: string;
}
