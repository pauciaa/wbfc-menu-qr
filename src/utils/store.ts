import { useEffect, useState, useCallback } from 'react';
import {
  DEFAULT_CATEGORIES,
  DEFAULT_MENU_ITEMS,
  DEFAULT_PAPUA_ORIGINS,
} from '../data/menuData';
import { Category, MenuItem, PapuaOrigin } from '../types';

const STORAGE_KEYS = {
  MENU_ITEMS: 'wbfc_menu_items_v3',
  CATEGORIES: 'wbfc_categories_v3',
  PAPUA_ORIGINS: 'wbfc_papua_origins_v3',
  ADMIN_AUTH: 'wbfc_admin_session_v3',
};

const DATA_UPDATED_EVENT = 'wbfc-data-updated';
const AUTH_UPDATED_EVENT = 'wbfc-auth-updated';

export const ADMIN_CREDENTIALS = {
  username: 'admin',
  password: 'wbfc2025',
  displayName: 'Admin WBFC Bandung',
};

function safeReadJson<T>(key: string, fallback: T): T {
  if (typeof window === 'undefined') return fallback;
  try {
    const raw = window.localStorage.getItem(key);
    if (!raw) return fallback;
    const parsed = JSON.parse(raw);
    return parsed as T;
  } catch {
    return fallback;
  }
}

function safeWriteJson<T>(key: string, value: T): void {
  if (typeof window === 'undefined') return;
  try {
    window.localStorage.setItem(key, JSON.stringify(value));
    window.dispatchEvent(new CustomEvent(DATA_UPDATED_EVENT, { detail: { key } }));
  } catch (err) {
    console.error('Gagal menyimpan data ke localStorage:', err);
  }
}

export function getStoredMenuItems(): MenuItem[] {
  const items = safeReadJson<MenuItem[]>(STORAGE_KEYS.MENU_ITEMS, DEFAULT_MENU_ITEMS);
  return Array.isArray(items) && items.length > 0 ? items : DEFAULT_MENU_ITEMS;
}

export function saveMenuItems(items: MenuItem[]): void {
  safeWriteJson(STORAGE_KEYS.MENU_ITEMS, items);
}

export function getStoredCategories(): Category[] {
  const cats = safeReadJson<Category[]>(STORAGE_KEYS.CATEGORIES, DEFAULT_CATEGORIES);
  return Array.isArray(cats) && cats.length > 0 ? cats : DEFAULT_CATEGORIES;
}

export function saveCategories(categories: Category[]): void {
  safeWriteJson(STORAGE_KEYS.CATEGORIES, categories);
}

export function getStoredPapuaOrigins(): PapuaOrigin[] {
  const origins = safeReadJson<PapuaOrigin[]>(STORAGE_KEYS.PAPUA_ORIGINS, DEFAULT_PAPUA_ORIGINS);
  return Array.isArray(origins) && origins.length > 0 ? origins : DEFAULT_PAPUA_ORIGINS;
}

export function savePapuaOrigins(origins: PapuaOrigin[]): void {
  safeWriteJson(STORAGE_KEYS.PAPUA_ORIGINS, origins);
}

export function resetAllCatalogData(): void {
  saveMenuItems(DEFAULT_MENU_ITEMS);
  saveCategories(DEFAULT_CATEGORIES);
  savePapuaOrigins(DEFAULT_PAPUA_ORIGINS);
}

// Auth helpers
export interface AdminSession {
  username: string;
  displayName: string;
  loggedInAt: string;
}

export function getAdminSession(): AdminSession | null {
  if (typeof window === 'undefined') return null;
  try {
    const raw = window.localStorage.getItem(STORAGE_KEYS.ADMIN_AUTH);
    if (!raw) return null;
    return JSON.parse(raw) as AdminSession;
  } catch {
    return null;
  }
}

export function loginAdmin(username: string, password: string): boolean {
  if (
    username.trim().toLowerCase() === ADMIN_CREDENTIALS.username &&
    password === ADMIN_CREDENTIALS.password
  ) {
    const session: AdminSession = {
      username: ADMIN_CREDENTIALS.username,
      displayName: ADMIN_CREDENTIALS.displayName,
      loggedInAt: new Date().toISOString(),
    };
    window.localStorage.setItem(STORAGE_KEYS.ADMIN_AUTH, JSON.stringify(session));
    window.dispatchEvent(new CustomEvent(AUTH_UPDATED_EVENT));
    return true;
  }
  return false;
}

export function logoutAdmin(): void {
  if (typeof window === 'undefined') return;
  window.localStorage.removeItem(STORAGE_KEYS.ADMIN_AUTH);
  window.dispatchEvent(new CustomEvent(AUTH_UPDATED_EVENT));
}

/**
 * React hook for live-synchronized catalog data across tabs and same-tab routes.
 */
export function useWbfcCatalogData() {
  const [menuItems, setMenuItems] = useState<MenuItem[]>(() => getStoredMenuItems());
  const [categories, setCategories] = useState<Category[]>(() => getStoredCategories());
  const [papuaOrigins, setPapuaOrigins] = useState<PapuaOrigin[]>(() => getStoredPapuaOrigins());

  const reload = useCallback(() => {
    setMenuItems(getStoredMenuItems());
    setCategories(getStoredCategories());
    setPapuaOrigins(getStoredPapuaOrigins());
  }, []);

  useEffect(() => {
    const handleStorage = (e: StorageEvent) => {
      if (
        !e.key ||
        e.key === STORAGE_KEYS.MENU_ITEMS ||
        e.key === STORAGE_KEYS.CATEGORIES ||
        e.key === STORAGE_KEYS.PAPUA_ORIGINS
      ) {
        reload();
      }
    };
    const handleCustom = () => reload();

    window.addEventListener('storage', handleStorage);
    window.addEventListener(DATA_UPDATED_EVENT, handleCustom);
    return () => {
      window.removeEventListener('storage', handleStorage);
      window.removeEventListener(DATA_UPDATED_EVENT, handleCustom);
    };
  }, [reload]);

  const updateMenuItems = useCallback((next: MenuItem[]) => {
    saveMenuItems(next);
    setMenuItems(next);
  }, []);

  const updateCategories = useCallback((next: Category[]) => {
    saveCategories(next);
    setCategories(next);
  }, []);

  const updatePapuaOrigins = useCallback((next: PapuaOrigin[]) => {
    savePapuaOrigins(next);
    setPapuaOrigins(next);
  }, []);

  return {
    menuItems,
    categories,
    papuaOrigins,
    updateMenuItems,
    updateCategories,
    updatePapuaOrigins,
    resetAll: () => {
      resetAllCatalogData();
      reload();
    },
  };
}

export function useAdminAuth() {
  const [session, setSession] = useState<AdminSession | null>(() => getAdminSession());

  useEffect(() => {
    const sync = () => setSession(getAdminSession());
    const handleStorage = (e: StorageEvent) => {
      if (!e.key || e.key === STORAGE_KEYS.ADMIN_AUTH) sync();
    };
    window.addEventListener('storage', handleStorage);
    window.addEventListener(AUTH_UPDATED_EVENT, sync);
    return () => {
      window.removeEventListener('storage', handleStorage);
      window.removeEventListener(AUTH_UPDATED_EVENT, sync);
    };
  }, []);

  return {
    session,
    isAuthenticated: !!session,
    login: loginAdmin,
    logout: logoutAdmin,
  };
}
