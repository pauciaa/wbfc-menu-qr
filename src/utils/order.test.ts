import test from 'node:test';
import assert from 'node:assert/strict';
import {
  formatRupiah,
  formatMenuPriceLabel,
  getPriceForSelection,
  getCafeOperationalStatus,
} from './formatters';
import { DEFAULT_CATEGORIES, DEFAULT_MENU_ITEMS, DEFAULT_PAPUA_ORIGINS } from '../data/menuData';
import { MenuItem } from '../types';

test('formatRupiah formats IDR correctly', () => {
  const result = formatRupiah(35000);
  assert.ok(result.includes('35.000'));
});

test('formatMenuPriceLabel formats single and dual Hot/Iced prices accurately', () => {
  const singleItem: MenuItem = {
    id: 'v60-tolikara',
    name: 'Tolikara V60',
    category: 'papua-v60',
    price: 35000,
    priceHot: 35000,
    priceIced: 35000,
    description: 'Caramel',
    composition: 'Single origin',
    image: '/menus/V60 POUR OVER.webp',
    isAvailable: true,
  };
  assert.ok(formatMenuPriceLabel(singleItem).includes('35.000'));

  const dualItem: MenuItem = {
    ...singleItem,
    id: 'latte',
    name: 'Latte',
    category: 'espresso',
    price: 29000,
    priceHot: 29000,
    priceIced: 30000,
  };
  const label = formatMenuPriceLabel(dualItem);
  assert.ok(label.includes('29.000'));
  assert.ok(label.includes('30.000'));
});

test('getPriceForSelection resolves Hot vs Iced prices correctly', () => {
  const magic = DEFAULT_MENU_ITEMS.find((m) => m.id === 'magic');
  assert.ok(magic);
  assert.equal(getPriceForSelection(magic, 'Iced'), 27000);
  assert.equal(getPriceForSelection(magic, 'Hot'), 33000);
});

test('getCafeOperationalStatus respects 07.00 - 22.00 WIB schedule', () => {
  // 10:00 WIB -> 03:00 UTC
  const openTime = new Date('2026-11-29T03:00:00Z');
  assert.equal(getCafeOperationalStatus(openTime).isOpen, true);

  // 22:30 WIB -> 15:30 UTC
  const closedTime = new Date('2026-11-29T15:30:00Z');
  assert.equal(getCafeOperationalStatus(closedTime).isOpen, false);
});

test('catalog structure has exact 4 main categories and 6 Papua origins', () => {
  assert.equal(DEFAULT_CATEGORIES.length, 4);
  assert.equal(DEFAULT_PAPUA_ORIGINS.length, 6);
});
