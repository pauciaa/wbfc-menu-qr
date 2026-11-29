/**
 * @license
 * SPDX-License-Identifier: Apache-2.0
 */

import React, { useState, useEffect, useRef, useMemo } from 'react';
import {
  Smartphone,
  Monitor,
  Sparkles,
  Coffee,
  MapPin,
  Clock,
  Phone,
  Instagram,
  ShieldCheck,
  AtSign,
} from 'lucide-react';
import { CategoryId, MenuItem } from './types';
import { CAFE_INFO } from './data/menuData';
import { getCafeOperationalStatus } from './utils/formatters';
import { useAdminAuth, useWbfcCatalogData } from './utils/store';
import { Header } from './components/Header';
import { CategoryFilterBar } from './components/CategoryFilterBar';
import { ProductCard } from './components/ProductCard';
import { ProductModal } from './components/ProductModal';
import { AdminLoginPage } from './components/AdminLoginPage';
import { AdminDashboardPage } from './components/AdminDashboardPage';
import { WbLogo } from './components/WbLogo';

type AppRoute = '/' | '/login' | '/admin';

function resolveRoute(pathname: string): AppRoute {
  if (pathname.startsWith('/admin')) return '/admin';
  if (pathname.startsWith('/login')) return '/login';
  return '/';
}

export default function App() {
  const [route, setRoute] = useState<AppRoute>(() =>
    typeof window !== 'undefined' ? resolveRoute(window.location.pathname) : '/'
  );

  const {
    menuItems,
    categories,
    papuaOrigins,
    updateMenuItems,
    updateCategories,
    updatePapuaOrigins,
    resetAll,
  } = useWbfcCatalogData();

  const { session, isAuthenticated, login, logout } = useAdminAuth();

  const [selectedCategory, setSelectedCategory] = useState<CategoryId>('all');
  const [searchQuery, setSearchQuery] = useState<string>('');
  const [selectedOrigin, setSelectedOrigin] = useState<string>('Semua Asal');
  const [selectedTastingNote, setSelectedTastingNote] = useState<string>('Semua Notes');
  const [selectedProduct, setSelectedProduct] = useState<MenuItem | null>(null);
  const [isPhoneFrame, setIsPhoneFrame] = useState(false);

  const [cafeStatus, setCafeStatus] = useState(() => getCafeOperationalStatus());
  const searchInputRef = useRef<HTMLInputElement>(null);

  const navigateTo = (target: AppRoute) => {
    if (typeof window !== 'undefined' && window.location.pathname !== target) {
      window.history.pushState({}, '', target);
    }
    setRoute(target);
    window.scrollTo({ top: 0, behavior: 'smooth' });
  };

  useEffect(() => {
    const onPopState = () => {
      setRoute(resolveRoute(window.location.pathname));
    };
    window.addEventListener('popstate', onPopState);
    return () => window.removeEventListener('popstate', onPopState);
  }, []);

  useEffect(() => {
    if (route === '/admin' && !isAuthenticated) {
      window.history.replaceState({}, '', '/login');
      setRoute('/login');
    } else if (route === '/login' && isAuthenticated) {
      window.history.replaceState({}, '', '/admin');
      setRoute('/admin');
    }
  }, [route, isAuthenticated]);

  useEffect(() => {
    const timer = setInterval(() => {
      setCafeStatus(getCafeOperationalStatus());
    }, 30000);
    return () => clearInterval(timer);
  }, []);

  const originById = useMemo(() => {
    return new Map(papuaOrigins.map((o) => [o.id, o]));
  }, [papuaOrigins]);

  const filteredItems = useMemo(() => {
    return menuItems.filter((item) => {
      if (selectedCategory !== 'all' && item.category !== selectedCategory) {
        return false;
      }

      const originObj = item.originId ? originById.get(item.originId) : undefined;
      const itemNotes = originObj ? [originObj.tastingNotes] : item.tastingNotes || [];

      if (selectedOrigin !== 'Semua Asal') {
        if (item.originId !== selectedOrigin) return false;
      }

      if (selectedTastingNote !== 'Semua Notes') {
        const hasNote = itemNotes.some(
          (n) => n.toLowerCase() === selectedTastingNote.toLowerCase()
        );
        if (!hasNote) return false;
      }

      if (searchQuery.trim().length > 0) {
        const query = searchQuery.toLowerCase().trim();
        const inName = item.name.toLowerCase().includes(query);
        const inDesc = item.description.toLowerCase().includes(query);
        const inComp = item.composition.toLowerCase().includes(query);
        const inOrigin =
          (originObj?.name || item.originName || '').toLowerCase().includes(query) ||
          (originObj?.region || item.region || '').toLowerCase().includes(query);
        const inStory = (originObj?.story || item.story || '').toLowerCase().includes(query);
        const inNotes = itemNotes.some((n) => n.toLowerCase().includes(query));
        if (!inName && !inDesc && !inComp && !inOrigin && !inStory && !inNotes) {
          return false;
        }
      }

      return true;
    });
  }, [menuItems, selectedCategory, selectedOrigin, selectedTastingNote, searchQuery, originById]);

  const isGroupedMode =
    selectedCategory === 'all' &&
    searchQuery.trim().length === 0 &&
    selectedOrigin === 'Semua Asal' &&
    selectedTastingNote === 'Semua Notes';

  const activeModalProduct = useMemo(() => {
    if (!selectedProduct) return null;
    return menuItems.find((m) => m.id === selectedProduct.id) || selectedProduct;
  }, [selectedProduct, menuItems]);

  const renderRouteContent = () => {
    if (route === '/login') {
      return (
        <AdminLoginPage
          onLogin={login}
          onSuccess={() => navigateTo('/admin')}
          onBackToCatalog={() => navigateTo('/')}
        />
      );
    }

    if (route === '/admin') {
      if (!isAuthenticated || !session) {
        return (
          <AdminLoginPage
            onLogin={login}
            onSuccess={() => navigateTo('/admin')}
            onBackToCatalog={() => navigateTo('/')}
          />
        );
      }
      return (
        <AdminDashboardPage
          session={session}
          menuItems={menuItems}
          categories={categories}
          papuaOrigins={papuaOrigins}
          isPhoneFrame={isPhoneFrame}
          onUpdateMenuItems={updateMenuItems}
          onUpdateCategories={updateCategories}
          onUpdatePapuaOrigins={updatePapuaOrigins}
          onResetAll={resetAll}
          onLogout={() => {
            logout();
            navigateTo('/login');
          }}
          onViewCatalog={() => navigateTo('/')}
        />
      );
    }

    return (
      <>
        <Header
          onFocusSearch={() => {
            searchInputRef.current?.focus();
            window.scrollTo({ top: 0, behavior: 'smooth' });
          }}
          onNavigateAdmin={() => navigateTo(isAuthenticated ? '/admin' : '/login')}
        />

        <CategoryFilterBar
          categories={categories}
          papuaOrigins={papuaOrigins}
          selectedCategory={selectedCategory}
          onSelectCategory={(cat) => setSelectedCategory(cat)}
          searchQuery={searchQuery}
          onSearchChange={(q) => setSearchQuery(q)}
          selectedOrigin={selectedOrigin}
          onSelectOrigin={(orig) => setSelectedOrigin(orig)}
          selectedTastingNote={selectedTastingNote}
          onSelectTastingNote={(note) => setSelectedTastingNote(note)}
          searchInputRef={searchInputRef}
          totalResultsCount={filteredItems.length}
        />

        {/* Featured Papua Single Origin Banner */}
        {(selectedCategory === 'papua-v60' || selectedOrigin !== 'Semua Asal') && (
          <section className="px-3 @md:px-4 pt-3">
            <div className="p-3.5 @xl:p-4 rounded-2xl bg-gradient-to-r from-yellow-500/15 via-[#18181d] to-[#131317] border border-yellow-400/35">
              <div className="flex items-center gap-2 text-yellow-400 text-[11px] font-bold uppercase tracking-wider mb-1">
                <Sparkles className="w-3.5 h-3.5 shrink-0" />
                <span>100% Arabika Pedalaman Papua</span>
              </div>
              <h2 className="text-sm @xl:text-base font-extrabold text-white font-display">
                Kopi Manual Brew V60 Single Origin Papua
              </h2>
              <p className="text-xs text-zinc-300 mt-1 leading-relaxed">
                Menghadirkan 6 biji kopi single origin full arabika dari pedalaman Papua: Tolikara, Oksibil, Okbab, Megapura, Tangma, dan Okhika. Klik tombol Lihat Menu untuk mengetahui detail asal biji, tasting notes, dan pilihan Hot atau Iced (Japanese).
              </p>
            </div>
          </section>
        )}

        {/* Menu Grid */}
        <main className="flex-1 px-3 @md:px-4 py-4 pb-12 min-w-0">
          {filteredItems.length === 0 ? (
            <div className="py-16 text-center space-y-3">
              <div className="w-14 h-14 rounded-2xl bg-[#16161a] border border-yellow-400/25 flex items-center justify-center text-yellow-400/80 mx-auto">
                <Coffee className="w-7 h-7" />
              </div>
              <h3 className="text-sm font-bold text-zinc-200">Menu tidak ditemukan</h3>
              <p className="text-xs text-zinc-400 max-w-xs mx-auto">
                Tidak ada menu yang cocok dengan kata kunci, asal biji Papua, atau tasting notes yang dipilih.
              </p>
              <button
                type="button"
                onClick={() => {
                  setSearchQuery('');
                  setSelectedOrigin('Semua Asal');
                  setSelectedTastingNote('Semua Notes');
                  setSelectedCategory('all');
                }}
                className="px-4 py-2 rounded-xl bg-yellow-400 text-zinc-950 font-extrabold text-xs hover:bg-yellow-300 transition-colors"
              >
                Reset Semua Filter
              </button>
            </div>
          ) : isGroupedMode ? (
            <div className="space-y-8">
              {categories.map((cat) => {
                const catItems = filteredItems.filter((item) => item.category === cat.id);
                if (catItems.length === 0) return null;
                return (
                  <section key={cat.id} className="space-y-3">
                    <div className="flex items-end justify-between gap-2 pb-2 border-b border-yellow-400/20">
                      <div className="min-w-0">
                        <div className="flex items-center gap-2">
                          <span className="w-1.5 h-5 rounded-full bg-yellow-400 shrink-0" />
                          <h2 className="text-sm @xl:text-base font-extrabold text-white font-display truncate">
                            {cat.label}
                          </h2>
                          <span className="px-2 py-0.5 rounded-full text-[10px] font-bold bg-yellow-400/15 text-yellow-300 border border-yellow-400/30 shrink-0">
                            {catItems.length}
                          </span>
                        </div>
                        {cat.description && (
                          <p className="text-[11px] text-zinc-400 mt-0.5 pl-3.5 truncate">
                            {cat.description}
                          </p>
                        )}
                      </div>
                    </div>

                    <div className="grid grid-cols-1 @2xl:grid-cols-2 @5xl:grid-cols-3 gap-3.5">
                      {catItems.map((item) => (
                        <ProductCard
                          key={item.id}
                          item={item}
                          originInfo={item.originId ? originById.get(item.originId) : undefined}
                          onSelect={(product) => setSelectedProduct(product)}
                        />
                      ))}
                    </div>
                  </section>
                );
              })}
            </div>
          ) : (
            <div className="grid grid-cols-1 @2xl:grid-cols-2 @5xl:grid-cols-3 gap-3.5">
              {filteredItems.map((item) => (
                <ProductCard
                  key={item.id}
                  item={item}
                  originInfo={item.originId ? originById.get(item.originId) : undefined}
                  onSelect={(product) => setSelectedProduct(product)}
                />
              ))}
            </div>
          )}
        </main>

        {/* Official WBFC Footer */}
        <footer className="px-4 py-7 border-t border-yellow-400/20 bg-[#09090b] text-zinc-400 text-xs">
          <div className="max-w-4xl mx-auto flex flex-col items-center text-center space-y-3">
            <div className="flex flex-col items-center gap-2">
              <WbLogo size="md" showBadgeText={true} />
              <div className="space-y-0.5">
                <span className="font-extrabold text-white uppercase font-display tracking-wide text-sm block">
                  {CAFE_INFO.name}
                </span>
                <span className="inline-flex items-center gap-0.5 text-[11px] font-bold text-yellow-400">
                  <AtSign className="w-3 h-3" />
                  <span>{CAFE_INFO.handle}</span>
                </span>
              </div>
            </div>

            <div className="flex flex-col @xl:flex-row flex-wrap items-center justify-center gap-x-4 gap-y-1.5 text-[11px] text-zinc-300">
              <span className="inline-flex items-center gap-1.5">
                <MapPin className="w-3.5 h-3.5 text-yellow-400 shrink-0" />
                <span>{CAFE_INFO.address}</span>
              </span>
              <span className="inline-flex items-center gap-1.5">
                <Clock className="w-3.5 h-3.5 text-yellow-400 shrink-0" />
                <span>{CAFE_INFO.operationalLabel}</span>
              </span>
            </div>

            <div
              className={`inline-flex items-center gap-2 px-3 py-1 rounded-full border text-[11px] font-bold ${
                cafeStatus.isOpen
                  ? 'bg-emerald-500/10 text-emerald-300 border-emerald-500/35'
                  : 'bg-rose-500/10 text-rose-300 border-rose-500/35'
              }`}
            >
              <span
                className={`w-2 h-2 rounded-full ${
                  cafeStatus.isOpen ? 'bg-emerald-400 animate-pulse' : 'bg-rose-400'
                }`}
              />
              <span>
                Status Kafe: {cafeStatus.label} ({cafeStatus.currentTimeWib})
              </span>
            </div>

            <div className="flex flex-wrap items-center justify-center gap-4 text-[11px] text-zinc-400 pt-1">
              <span className="inline-flex items-center gap-1">
                <Phone className="w-3 h-3 text-yellow-400" />
                <span>{CAFE_INFO.phone}</span>
              </span>
              <span className="inline-flex items-center gap-1">
                <Instagram className="w-3 h-3 text-yellow-400" />
                <span>{CAFE_INFO.instagram}</span>
              </span>
              <button
                type="button"
                onClick={() => navigateTo(isAuthenticated ? '/admin' : '/login')}
                className="inline-flex items-center gap-1 text-zinc-300 hover:text-yellow-400 transition-colors underline underline-offset-2"
              >
                <ShieldCheck className="w-3 h-3 text-yellow-400" />
                <span>Portal Admin</span>
              </button>
            </div>

            <div className="pt-2 text-[10px] text-zinc-500">
              Katalog Menu Digital Kopi Single Origin Papua • Pemesanan Langsung di Kasir
            </div>
          </div>
        </footer>

        <ProductModal
          item={activeModalProduct}
          categories={categories}
          originInfo={
            activeModalProduct?.originId
              ? originById.get(activeModalProduct.originId)
              : undefined
          }
          isPhoneFrame={isPhoneFrame}
          onClose={() => setSelectedProduct(null)}
        />
      </>
    );
  };

  return (
    <div
      className={`min-h-screen bg-[#0b0b0d] text-[#F4F4F5] flex flex-col items-center transition-all ${
        isPhoneFrame ? 'py-4 sm:py-6 bg-[#060607]' : ''
      }`}
    >
      {/* Top Desktop Preview Switcher */}
      <div className="w-full max-w-7xl px-4 py-2 hidden md:flex items-center justify-between text-xs text-zinc-400 border-b border-zinc-800/60 mb-1 print:hidden">
        <div className="flex items-center gap-2">
          <span
            className={`w-2 h-2 rounded-full ${
              cafeStatus.isOpen ? 'bg-emerald-500 animate-pulse' : 'bg-rose-500'
            }`}
          />
          <span>
            {CAFE_INFO.name} (@{CAFE_INFO.handle}) • {cafeStatus.currentTimeWib}
          </span>
        </div>
        <div className="flex items-center gap-2">
          <button
            type="button"
            onClick={() => setIsPhoneFrame(false)}
            className={`flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs transition-colors ${
              !isPhoneFrame ? 'bg-zinc-800 text-white font-bold' : 'text-zinc-400 hover:text-white'
            }`}
          >
            <Monitor className="w-3.5 h-3.5" />
            <span>Responsive Lebar</span>
          </button>
          <button
            type="button"
            onClick={() => setIsPhoneFrame(true)}
            className={`flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs transition-colors ${
              isPhoneFrame
                ? 'bg-yellow-400 text-zinc-950 font-extrabold'
                : 'text-zinc-400 hover:text-white'
            }`}
          >
            <Smartphone className="w-3.5 h-3.5" />
            <span>Simulasi HP Mobile (390px)</span>
          </button>
        </div>
      </div>

      {/* Main @container Shell (Strict 390px width + overflow-x-hidden when simulating phone) */}
      <div
        className={`@container w-full flex-1 flex flex-col bg-[#0b0b0d] transition-all overflow-x-hidden ${
          isPhoneFrame
            ? 'w-[390px] max-w-[390px] rounded-[34px] border-4 border-zinc-800 shadow-2xl shadow-black my-2 min-h-[844px]'
            : route === '/admin'
            ? 'max-w-7xl'
            : 'max-w-6xl'
        }`}
      >
        {renderRouteContent()}
      </div>
    </div>
  );
}
