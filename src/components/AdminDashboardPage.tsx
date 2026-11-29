import React, { useState, useMemo } from 'react';
import {
  Plus,
  Search,
  Edit3,
  Trash2,
  LogOut,
  ExternalLink,
  Package,
  CheckCircle2,
  AlertTriangle,
  Coffee,
  Layers,
  Mountain,
  QrCode,
  RotateCcw,
  Save,
  X,
  AtSign,
} from 'lucide-react';
import { CAFE_INFO } from '../data/menuData';
import { Category, MenuItem, PapuaOrigin } from '../types';
import { formatMenuPriceLabel } from '../utils/formatters';
import { AdminSession } from '../utils/store';
import { AdminMenuFormModal } from './AdminMenuFormModal';
import { AdminQrGenerator } from './AdminQrGenerator';
import { MenuArtwork } from './MenuArtwork';
import { WbLogo } from './WbLogo';

type AdminTab = 'menus' | 'categories' | 'origins' | 'qr';

interface AdminDashboardPageProps {
  session: AdminSession;
  menuItems: MenuItem[];
  categories: Category[];
  papuaOrigins: PapuaOrigin[];
  isPhoneFrame?: boolean;
  onUpdateMenuItems: (items: MenuItem[]) => void;
  onUpdateCategories: (categories: Category[]) => void;
  onUpdatePapuaOrigins: (origins: PapuaOrigin[]) => void;
  onResetAll: () => void;
  onLogout: () => void;
  onViewCatalog: () => void;
}

export const AdminDashboardPage: React.FC<AdminDashboardPageProps> = ({
  session,
  menuItems,
  categories,
  papuaOrigins,
  isPhoneFrame = false,
  onUpdateMenuItems,
  onUpdateCategories,
  onUpdatePapuaOrigins,
  onResetAll,
  onLogout,
  onViewCatalog,
}) => {
  const [activeTab, setActiveTab] = useState<AdminTab>('menus');
  const [search, setSearch] = useState('');
  const [categoryFilter, setCategoryFilter] = useState<string>('all');
  const [stockFilter, setStockFilter] = useState<'all' | 'available' | 'out'>('all');

  const [isMenuModalOpen, setIsMenuModalOpen] = useState(false);
  const [editingMenu, setEditingMenu] = useState<MenuItem | null>(null);
  const [deleteTarget, setDeleteTarget] = useState<MenuItem | null>(null);

  const [editingCat, setEditingCat] = useState<Category | null>(null);
  const [newCatLabel, setNewCatLabel] = useState('');
  const [newCatDesc, setNewCatDesc] = useState('');

  const [editingOrigin, setEditingOrigin] = useState<PapuaOrigin | null>(null);
  const [isOriginFormOpen, setIsOriginFormOpen] = useState(false);
  const [originForm, setOriginForm] = useState<PapuaOrigin>({
    id: '',
    name: '',
    region: '',
    tastingNotes: '',
    altitude: '',
    process: '',
    story: '',
  });
  const [deleteOriginTarget, setDeleteOriginTarget] = useState<PapuaOrigin | null>(null);

  const [toast, setToast] = useState<string>('');
  const showToast = (msg: string) => {
    setToast(msg);
    setTimeout(() => setToast(''), 3000);
  };

  // Summary Stats (4 cards)
  const totalMenuCount = menuItems.length;
  const availableCount = menuItems.filter((m) => m.isAvailable).length;
  const outOfStockCount = totalMenuCount - availableCount;
  const papuaVariantCount = menuItems.filter((m) => m.category === 'papua-v60').length;

  const filteredMenus = useMemo(() => {
    return menuItems.filter((item) => {
      if (categoryFilter !== 'all' && item.category !== categoryFilter) return false;
      if (stockFilter === 'available' && !item.isAvailable) return false;
      if (stockFilter === 'out' && item.isAvailable) return false;
      if (search.trim()) {
        const q = search.toLowerCase().trim();
        const inName = item.name.toLowerCase().includes(q);
        const inDesc = item.description.toLowerCase().includes(q);
        const inOrigin = item.originName?.toLowerCase().includes(q);
        return inName || inDesc || !!inOrigin;
      }
      return true;
    });
  }, [menuItems, categoryFilter, stockFilter, search]);

  const handleToggleStock = (itemId: string) => {
    const updated = menuItems.map((item) =>
      item.id === itemId ? { ...item, isAvailable: !item.isAvailable } : item
    );
    onUpdateMenuItems(updated);
    const target = updated.find((i) => i.id === itemId);
    if (target) {
      showToast(
        `Stok "${target.name}" diubah menjadi ${target.isAvailable ? 'Tersedia' : 'Habis'}.`
      );
    }
  };

  const handleSaveMenu = (savedItem: MenuItem) => {
    const exists = menuItems.some((m) => m.id === savedItem.id);
    const next = exists
      ? menuItems.map((m) => (m.id === savedItem.id ? savedItem : m))
      : [savedItem, ...menuItems];
    onUpdateMenuItems(next);
    setIsMenuModalOpen(false);
    setEditingMenu(null);
    showToast(
      exists ? `Menu "${savedItem.name}" diperbarui.` : `Menu "${savedItem.name}" ditambahkan.`
    );
  };

  const handleConfirmDeleteMenu = () => {
    if (!deleteTarget) return;
    onUpdateMenuItems(menuItems.filter((m) => m.id !== deleteTarget.id));
    showToast(`Menu "${deleteTarget.name}" dihapus.`);
    setDeleteTarget(null);
  };

  const handleSaveCategory = (e: React.FormEvent) => {
    e.preventDefault();
    if (!editingCat) return;
    const next = categories.map((c) => (c.id === editingCat.id ? editingCat : c));
    onUpdateCategories(next);
    setEditingCat(null);
    showToast(`Kategori "${editingCat.label}" disimpan.`);
  };

  const handleAddCategory = (e: React.FormEvent) => {
    e.preventDefault();
    if (!newCatLabel.trim()) return;
    const id = newCatLabel
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/(^-|-$)/g, '');
    if (categories.some((c) => c.id === id)) {
      showToast('ID kategori sudah ada.');
      return;
    }
    onUpdateCategories([
      ...categories,
      {
        id,
        label: newCatLabel.trim(),
        description: newCatDesc.trim() || undefined,
        iconName: 'Coffee',
      },
    ]);
    setNewCatLabel('');
    setNewCatDesc('');
    showToast(`Kategori "${newCatLabel.trim()}" ditambahkan.`);
  };

  const openOriginModal = (origin?: PapuaOrigin) => {
    if (origin) {
      setEditingOrigin(origin);
      setOriginForm({ ...origin });
    } else {
      setEditingOrigin(null);
      setOriginForm({
        id: '',
        name: '',
        region: '',
        tastingNotes: '',
        altitude: '1.800 – 2.100 mdpl',
        process: 'Full Washed',
        story: '',
      });
    }
    setIsOriginFormOpen(true);
  };

  const handleSaveOrigin = (e: React.FormEvent) => {
    e.preventDefault();
    if (!originForm.name.trim()) return;
    const finalOrigin: PapuaOrigin = {
      ...originForm,
      id:
        editingOrigin?.id ||
        originForm.name
          .toLowerCase()
          .replace(/[^a-z0-9]+/g, '-')
          .replace(/(^-|-$)/g, ''),
      name: originForm.name.trim(),
      region: originForm.region.trim(),
      tastingNotes: originForm.tastingNotes.trim(),
      altitude: originForm.altitude.trim(),
      process: originForm.process.trim(),
      story: originForm.story.trim(),
    };

    const nextOrigins = editingOrigin
      ? papuaOrigins.map((o) => (o.id === editingOrigin.id ? finalOrigin : o))
      : [...papuaOrigins, finalOrigin];
    onUpdatePapuaOrigins(nextOrigins);

    const syncedMenus = menuItems.map((m) =>
      m.originId === finalOrigin.id
        ? {
            ...m,
            originName: finalOrigin.name,
            originBadgeLabel: `Origin: ${finalOrigin.name}`,
            region: finalOrigin.region,
            tastingNotes: [finalOrigin.tastingNotes],
            altitude: finalOrigin.altitude,
            process: finalOrigin.process,
            story: finalOrigin.story,
          }
        : m
    );
    onUpdateMenuItems(syncedMenus);

    setIsOriginFormOpen(false);
    setEditingOrigin(null);
    showToast(`Data Asal Biji "${finalOrigin.name}" berhasil disimpan.`);
  };

  const handleConfirmDeleteOrigin = () => {
    if (!deleteOriginTarget) return;
    onUpdatePapuaOrigins(papuaOrigins.filter((o) => o.id !== deleteOriginTarget.id));
    showToast(`Asal Biji "${deleteOriginTarget.name}" dihapus.`);
    setDeleteOriginTarget(null);
  };

  return (
    <div className="w-full flex-1 bg-[#0b0b0d] text-zinc-100 flex flex-col min-w-0">
      {/* Top Admin Header */}
      <header className="sticky top-0 z-30 bg-[#101013]/95 backdrop-blur-md border-b border-yellow-400/20 print:hidden">
        <div className="w-full max-w-7xl mx-auto px-3 @xl:px-5 py-3 flex flex-col @2xl:flex-row @2xl:items-center justify-between gap-3">
          <div className="flex items-center gap-3 min-w-0">
            <WbLogo size="md" showBadgeText={true} />
            <div className="min-w-0">
              <div className="flex items-center gap-2 flex-wrap">
                <h1 className="text-sm @xl:text-lg font-extrabold text-white font-display truncate">
                  Dashboard Admin WBFC
                </h1>
                <span className="px-2 py-0.5 rounded-full text-[10px] font-bold bg-yellow-400/15 text-yellow-300 border border-yellow-400/35 shrink-0">
                  {session.displayName}
                </span>
              </div>
              <div className="flex items-center gap-2 text-[10px] @xl:text-[11px] text-zinc-400 mt-0.5 truncate">
                <span className="inline-flex items-center gap-0.5 text-yellow-400 font-semibold shrink-0">
                  <AtSign className="w-3 h-3" />
                  {CAFE_INFO.handle}
                </span>
                <span>•</span>
                <span className="truncate">{CAFE_INFO.address}</span>
              </div>
            </div>
          </div>

          <div className="flex flex-wrap items-center gap-1.5 shrink-0">
            <button
              type="button"
              onClick={onViewCatalog}
              className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#19191e] hover:bg-[#23232a] text-zinc-100 border border-zinc-800 hover:border-yellow-400/40 text-xs font-semibold transition-colors"
            >
              <ExternalLink className="w-3.5 h-3.5 text-yellow-400" />
              <span>Lihat Katalog</span>
            </button>

            <button
              type="button"
              onClick={() => {
                if (
                  window.confirm(
                    'Reset seluruh data menu, kategori, dan asal kopi Papua kembali ke data asli PDF?'
                  )
                ) {
                  onResetAll();
                  showToast('Data dikembalikan ke data asli LIST MENU WB COFFEE.pdf.');
                }
              }}
              title="Reset ke Data PDF Asli"
              className="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-[#19191e] hover:bg-[#23232a] text-zinc-400 hover:text-white border border-zinc-800 text-xs font-medium transition-colors"
            >
              <RotateCcw className="w-3.5 h-3.5" />
              <span className="hidden @xl:inline">Reset</span>
            </button>

            <button
              type="button"
              onClick={onLogout}
              className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-rose-950/60 hover:bg-rose-900/70 text-rose-200 border border-rose-500/40 text-xs font-bold transition-colors"
            >
              <LogOut className="w-3.5 h-3.5" />
              <span>Logout</span>
            </button>
          </div>
        </div>
      </header>

      <main className="flex-1 w-full max-w-7xl mx-auto px-3 @xl:px-5 py-5 space-y-5 min-w-0">
        {/* Welcome Banner Strip */}
        <section className="rounded-2xl bg-gradient-to-r from-yellow-400/15 via-[#17171c] to-[#141418] border border-yellow-400/30 p-4 @xl:p-5 flex flex-col @3xl:flex-row @3xl:items-center justify-between gap-3 print:hidden">
          <div className="space-y-1 min-w-0">
            <span className="text-[10px] font-extrabold uppercase tracking-widest text-yellow-400 block">
              Manajemen Katalog Digital • {CAFE_INFO.operationalLabel}
            </span>
            <h2 className="text-base @xl:text-lg font-extrabold text-white font-display">
              {CAFE_INFO.name}
            </h2>
            <p className="text-xs text-zinc-300">
              Kelola daftar menu, harga Hot/Iced, ketersediaan stok, asal biji Kopi Papua, dan QR Meja 01–14 + Kasir secara real-time.
            </p>
          </div>

          <button
            type="button"
            onClick={() => {
              setActiveTab('menus');
              setEditingMenu(null);
              setIsMenuModalOpen(true);
            }}
            className="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-zinc-950 font-extrabold text-xs shadow-lg shadow-yellow-400/20 transition-all shrink-0"
          >
            <Plus className="w-4 h-4 stroke-[2.5]" />
            <span>Tambah Menu Baru</span>
          </button>
        </section>

        {/* Toast */}
        {toast && (
          <div className="p-3 rounded-xl bg-emerald-950/80 border border-emerald-500/40 text-emerald-200 text-xs font-semibold flex items-center gap-2 print:hidden">
            <CheckCircle2 className="w-4 h-4 text-emerald-400 shrink-0" />
            <span>{toast}</span>
          </div>
        )}

        {/* 1. Four Elevated Stat Cards */}
        <section className="grid grid-cols-2 @4xl:grid-cols-4 gap-3 @xl:gap-4 print:hidden">
          <div className="relative overflow-hidden bg-[#151519] border border-zinc-800 hover:border-yellow-400/40 rounded-2xl p-4 transition-colors">
            <div className="h-1 w-full bg-yellow-400 absolute top-0 left-0 right-0" />
            <div className="flex items-center justify-between gap-2">
              <div className="min-w-0">
                <span className="text-[10px] @xl:text-xs font-bold text-zinc-400 uppercase tracking-wider block truncate">
                  Total Menu
                </span>
                <p className="text-2xl @xl:text-3xl font-extrabold text-white mt-1 tabular-nums">
                  {totalMenuCount}
                </p>
                <span className="text-[10px] text-zinc-500 block truncate">Item terdaftar</span>
              </div>
              <div className="w-10 h-10 @xl:w-11 @xl:h-11 rounded-xl bg-yellow-400/15 border border-yellow-400/35 text-yellow-400 flex items-center justify-center shrink-0">
                <Package className="w-5 h-5" />
              </div>
            </div>
          </div>

          <div className="relative overflow-hidden bg-[#151519] border border-zinc-800 hover:border-emerald-400/40 rounded-2xl p-4 transition-colors">
            <div className="h-1 w-full bg-emerald-400 absolute top-0 left-0 right-0" />
            <div className="flex items-center justify-between gap-2">
              <div className="min-w-0">
                <span className="text-[10px] @xl:text-xs font-bold text-emerald-300 uppercase tracking-wider block truncate">
                  Menu Tersedia
                </span>
                <p className="text-2xl @xl:text-3xl font-extrabold text-emerald-400 mt-1 tabular-nums">
                  {availableCount}
                </p>
                <span className="text-[10px] text-zinc-400 block truncate">Aktif di katalog</span>
              </div>
              <div className="w-10 h-10 @xl:w-11 @xl:h-11 rounded-xl bg-emerald-500/15 border border-emerald-500/35 text-emerald-400 flex items-center justify-center shrink-0">
                <CheckCircle2 className="w-5 h-5" />
              </div>
            </div>
          </div>

          <div className="relative overflow-hidden bg-[#151519] border border-zinc-800 hover:border-rose-400/40 rounded-2xl p-4 transition-colors">
            <div className="h-1 w-full bg-rose-500 absolute top-0 left-0 right-0" />
            <div className="flex items-center justify-between gap-2">
              <div className="min-w-0">
                <span className="text-[10px] @xl:text-xs font-bold text-rose-300 uppercase tracking-wider block truncate">
                  Menu Habis
                </span>
                <p className="text-2xl @xl:text-3xl font-extrabold text-rose-400 mt-1 tabular-nums">
                  {outOfStockCount}
                </p>
                <span className="text-[10px] text-zinc-400 block truncate">Label Habis</span>
              </div>
              <div className="w-10 h-10 @xl:w-11 @xl:h-11 rounded-xl bg-rose-500/15 border border-rose-500/35 text-rose-400 flex items-center justify-center shrink-0">
                <AlertTriangle className="w-5 h-5" />
              </div>
            </div>
          </div>

          <div className="relative overflow-hidden bg-[#151519] border border-zinc-800 hover:border-yellow-400/50 rounded-2xl p-4 transition-colors">
            <div className="h-1 w-full bg-gradient-to-r from-yellow-400 to-yellow-200 absolute top-0 left-0 right-0" />
            <div className="flex items-center justify-between gap-2">
              <div className="min-w-0">
                <span className="text-[10px] @xl:text-xs font-bold text-yellow-300 uppercase tracking-wider block truncate">
                  Varian Kopi Papua
                </span>
                <p className="text-2xl @xl:text-3xl font-extrabold text-yellow-400 mt-1 tabular-nums">
                  {papuaVariantCount}
                </p>
                <span className="text-[10px] text-zinc-400 block truncate">
                  {papuaOrigins.length} asal single origin
                </span>
              </div>
              <div className="w-10 h-10 @xl:w-11 @xl:h-11 rounded-xl bg-yellow-400/20 border border-yellow-400/45 text-yellow-300 flex items-center justify-center shrink-0">
                <Mountain className="w-5 h-5" />
              </div>
            </div>
          </div>
        </section>

        {/* 2. Modern Segmented Pill Tabs */}
        <div className="w-full overflow-hidden print:hidden">
          <nav className="inline-flex max-w-full items-center gap-1.5 overflow-x-auto no-scrollbar bg-[#141418] p-1.5 rounded-2xl border border-zinc-800">
            <button
              type="button"
              onClick={() => setActiveTab('menus')}
              className={`flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold whitespace-nowrap shrink-0 transition-all ${
                activeTab === 'menus'
                  ? 'bg-yellow-400 text-zinc-950 shadow-md shadow-yellow-400/20'
                  : 'text-zinc-400 hover:text-white hover:bg-zinc-800/60'
              }`}
            >
              <Coffee className="w-3.5 h-3.5" />
              <span>Daftar Menu &amp; Stok</span>
            </button>

            <button
              type="button"
              onClick={() => setActiveTab('categories')}
              className={`flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold whitespace-nowrap shrink-0 transition-all ${
                activeTab === 'categories'
                  ? 'bg-yellow-400 text-zinc-950 shadow-md shadow-yellow-400/20'
                  : 'text-zinc-400 hover:text-white hover:bg-zinc-800/60'
              }`}
            >
              <Layers className="w-3.5 h-3.5" />
              <span>Kategori ({categories.length})</span>
            </button>

            <button
              type="button"
              onClick={() => setActiveTab('origins')}
              className={`flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold whitespace-nowrap shrink-0 transition-all ${
                activeTab === 'origins'
                  ? 'bg-yellow-400 text-zinc-950 shadow-md shadow-yellow-400/20'
                  : 'text-zinc-400 hover:text-white hover:bg-zinc-800/60'
              }`}
            >
              <Mountain className="w-3.5 h-3.5" />
              <span>Asal Biji Papua ({papuaOrigins.length})</span>
            </button>

            <button
              type="button"
              onClick={() => setActiveTab('qr')}
              className={`flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold whitespace-nowrap shrink-0 transition-all ${
                activeTab === 'qr'
                  ? 'bg-yellow-400 text-zinc-950 shadow-md shadow-yellow-400/20'
                  : 'text-zinc-400 hover:text-white hover:bg-zinc-800/60'
              }`}
            >
              <QrCode className="w-3.5 h-3.5" />
              <span>QR Meja (01–14) &amp; Kasir</span>
            </button>
          </nav>
        </div>

        {/* ==================== TAB 1: DAFTAR MENU & STOK ==================== */}
        {activeTab === 'menus' && (
          <section className="space-y-4">
            {/* Search & Quick Filter Bar */}
            <div className="bg-[#151519] border border-zinc-800 rounded-2xl p-3.5 @xl:p-4 space-y-3">
              <div className="flex flex-col @4xl:flex-row @4xl:items-center justify-between gap-2.5">
                <div className="relative flex-1 @4xl:max-w-md min-w-0">
                  <Search className="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-zinc-500" />
                  <input
                    type="text"
                    value={search}
                    onChange={(e) => setSearch(e.target.value)}
                    placeholder="Cari nama menu atau asal kopi Papua..."
                    className="w-full pl-9 pr-3 py-2 bg-[#0b0b0d] border border-zinc-800 focus:border-yellow-400 rounded-xl text-xs text-white placeholder-zinc-500 focus:outline-none"
                  />
                </div>

                <div className="flex flex-wrap items-center gap-2">
                  <div className="inline-flex bg-[#0b0b0d] p-1 rounded-xl border border-zinc-800 text-[11px]">
                    {(['all', 'available', 'out'] as const).map((st) => (
                      <button
                        key={st}
                        type="button"
                        onClick={() => setStockFilter(st)}
                        className={`px-2.5 py-1 rounded-lg font-bold transition-colors ${
                          stockFilter === st
                            ? 'bg-yellow-400 text-zinc-950'
                            : 'text-zinc-400 hover:text-white'
                        }`}
                      >
                        {st === 'all' ? 'Semua' : st === 'available' ? 'Tersedia' : 'Habis'}
                      </button>
                    ))}
                  </div>

                  <button
                    type="button"
                    onClick={() => {
                      setEditingMenu(null);
                      setIsMenuModalOpen(true);
                    }}
                    className="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-zinc-950 font-extrabold text-xs transition-colors shrink-0"
                  >
                    <Plus className="w-4 h-4" />
                    <span>Tambah Menu</span>
                  </button>
                </div>
              </div>

              {/* Quick Category Pills */}
              <div className="flex items-center gap-1.5 overflow-x-auto no-scrollbar pt-1">
                <button
                  type="button"
                  onClick={() => setCategoryFilter('all')}
                  className={`px-3 py-1 rounded-lg text-[11px] font-bold whitespace-nowrap shrink-0 transition-colors ${
                    categoryFilter === 'all'
                      ? 'bg-yellow-400/20 text-yellow-300 border border-yellow-400/50'
                      : 'bg-[#0b0b0d] text-zinc-400 border border-zinc-800 hover:text-white'
                  }`}
                >
                  Semua ({menuItems.length})
                </button>
                {categories.map((cat) => {
                  const count = menuItems.filter((m) => m.category === cat.id).length;
                  return (
                    <button
                      key={cat.id}
                      type="button"
                      onClick={() => setCategoryFilter(cat.id)}
                      className={`px-3 py-1 rounded-lg text-[11px] font-bold whitespace-nowrap shrink-0 transition-colors ${
                        categoryFilter === cat.id
                          ? 'bg-yellow-400/20 text-yellow-300 border border-yellow-400/50'
                          : 'bg-[#0b0b0d] text-zinc-400 border border-zinc-800 hover:text-white'
                      }`}
                    >
                      {cat.label} ({count})
                    </button>
                  );
                })}
              </div>
            </div>

            {/* Mobile Cards (390px / < 768px) */}
            <div className="space-y-2.5 @3xl:hidden">
              {filteredMenus.length === 0 ? (
                <div className="bg-[#151519] border border-zinc-800 rounded-2xl p-8 text-center text-xs text-zinc-500">
                  Tidak ada menu yang cocok dengan pencarian/filter.
                </div>
              ) : (
                filteredMenus.map((item) => {
                  const catName =
                    categories.find((c) => c.id === item.category)?.label || item.category;
                  return (
                    <div
                      key={item.id}
                      className={`bg-[#151519] border rounded-2xl p-3.5 space-y-3 ${
                        item.isAvailable ? 'border-zinc-800' : 'border-rose-500/35 bg-rose-950/10'
                      }`}
                    >
                      <div className="flex items-start gap-3 min-w-0">
                        <div className="w-16 h-14 rounded-xl overflow-hidden border border-yellow-400/25 shrink-0">
                          <MenuArtwork
                            itemId={item.id}
                            image={item.image}
                            name={item.name}
                            category={item.category}
                            compact={true}
                            isOutOfStock={!item.isAvailable}
                          />
                        </div>
                        <div className="min-w-0 flex-1">
                          <div className="flex items-start justify-between gap-2">
                            <h3 className="text-sm font-bold text-white truncate">{item.name}</h3>
                            <span className="text-xs font-extrabold text-yellow-400 tabular-nums shrink-0">
                              {formatMenuPriceLabel(item)}
                            </span>
                          </div>
                          <div className="flex flex-wrap items-center gap-1.5 mt-1">
                            <span className="px-2 py-0.5 rounded-md bg-[#0b0b0d] border border-zinc-800 text-zinc-300 text-[10px] font-medium">
                              {catName}
                            </span>
                            {item.originName && (
                              <span className="px-2 py-0.5 rounded-md bg-yellow-400/15 text-yellow-300 text-[10px] font-semibold">
                                {item.originName}
                              </span>
                            )}
                          </div>
                        </div>
                      </div>

                      <div className="flex items-center justify-between pt-2.5 border-t border-zinc-800/80 gap-2">
                        <div className="inline-flex items-center gap-2">
                          <button
                            type="button"
                            role="switch"
                            aria-checked={item.isAvailable}
                            aria-label={`Toggle stok ${item.name}`}
                            onClick={() => handleToggleStock(item.id)}
                            className={`relative inline-flex h-6 w-11 items-center rounded-full transition-colors ${
                              item.isAvailable ? 'bg-emerald-500' : 'bg-rose-600'
                            }`}
                          >
                            <span
                              className={`inline-block h-4 w-4 transform rounded-full bg-white transition-transform ${
                                item.isAvailable ? 'translate-x-6' : 'translate-x-1'
                              }`}
                            />
                          </button>
                          <span
                            className={`text-xs font-bold ${
                              item.isAvailable ? 'text-emerald-400' : 'text-rose-400'
                            }`}
                          >
                            {item.isAvailable ? 'Tersedia' : 'Habis'}
                          </span>
                        </div>

                        <div className="flex items-center gap-1.5">
                          <button
                            type="button"
                            onClick={() => {
                              setEditingMenu(item);
                              setIsMenuModalOpen(true);
                            }}
                            className="px-2.5 py-1.5 rounded-lg bg-[#202026] hover:bg-yellow-400 text-yellow-300 hover:text-zinc-950 border border-yellow-400/25 text-xs font-semibold inline-flex items-center gap-1 transition-colors"
                          >
                            <Edit3 className="w-3.5 h-3.5" />
                            <span>Edit</span>
                          </button>
                          <button
                            type="button"
                            onClick={() => setDeleteTarget(item)}
                            className="px-2.5 py-1.5 rounded-lg bg-rose-950/50 hover:bg-rose-900/70 text-rose-300 border border-rose-500/30 text-xs font-semibold inline-flex items-center gap-1 transition-colors"
                          >
                            <Trash2 className="w-3.5 h-3.5" />
                            <span>Hapus</span>
                          </button>
                        </div>
                      </div>
                    </div>
                  );
                })
              )}
            </div>

            {/* Desktop Table (>= 768px) */}
            <div className="hidden @3xl:block bg-[#151519] border border-zinc-800 rounded-2xl overflow-hidden shadow-xl">
              <div className="overflow-x-auto">
                <table className="w-full text-left text-xs">
                  <thead className="bg-[#0e0e11] text-yellow-400 uppercase tracking-wider border-b border-zinc-800">
                    <tr>
                      <th className="py-3.5 px-4">Menu &amp; Visual</th>
                      <th className="py-3.5 px-4">Kategori</th>
                      <th className="py-3.5 px-4">Penyajian &amp; Asal</th>
                      <th className="py-3.5 px-4">Harga</th>
                      <th className="py-3.5 px-4 text-center">Status Stok</th>
                      <th className="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-zinc-800/80">
                    {filteredMenus.length === 0 ? (
                      <tr>
                        <td colSpan={6} className="py-10 text-center text-zinc-500">
                          Tidak ada menu yang cocok dengan pencarian/filter.
                        </td>
                      </tr>
                    ) : (
                      filteredMenus.map((item) => {
                        const catName =
                          categories.find((c) => c.id === item.category)?.label || item.category;
                        return (
                          <tr
                            key={item.id}
                            className={`hover:bg-[#1d1d23] transition-colors ${
                              !item.isAvailable ? 'bg-rose-950/15' : ''
                            }`}
                          >
                            <td className="py-3 px-4">
                              <div className="flex items-center gap-3">
                                <div className="w-13 h-11 rounded-xl overflow-hidden border border-yellow-400/25 shrink-0">
                                  <MenuArtwork
                                    itemId={item.id}
                                    image={item.image}
                                    name={item.name}
                                    category={item.category}
                                    compact={true}
                                    isOutOfStock={!item.isAvailable}
                                  />
                                </div>
                                <div>
                                  <div className="font-bold text-white flex items-center gap-1.5">
                                    <span>{item.name}</span>
                                    {item.portionLabel && (
                                      <span className="text-[10px] px-1.5 py-0.5 rounded bg-zinc-800 text-yellow-300 font-medium">
                                        {item.portionLabel}
                                      </span>
                                    )}
                                  </div>
                                  {item.badge && (
                                    <span className="text-[10px] text-yellow-400 font-semibold">
                                      {item.badge}
                                    </span>
                                  )}
                                </div>
                              </div>
                            </td>

                            <td className="py-3 px-4">
                              <span className="px-2.5 py-1 rounded-full bg-[#0b0b0d] border border-zinc-800 text-zinc-200 text-[11px] font-medium">
                                {catName}
                              </span>
                            </td>

                            <td className="py-3 px-4 text-zinc-400">
                              <div className="space-y-1">
                                {item.temperatureOptions && (
                                  <span className="block text-zinc-300">
                                    {item.temperatureOptions.join(' / ')}
                                  </span>
                                )}
                                {item.originName && (
                                  <span className="inline-block px-2 py-0.5 rounded bg-yellow-400/15 text-yellow-300 border border-yellow-400/35 text-[10px] font-semibold">
                                    Papua: {item.originName}
                                  </span>
                                )}
                                {!item.temperatureOptions && !item.originName && (
                                  <span className="text-zinc-500">-</span>
                                )}
                              </div>
                            </td>

                            <td className="py-3 px-4 font-extrabold text-yellow-400 tabular-nums whitespace-nowrap">
                              {formatMenuPriceLabel(item)}
                            </td>

                            <td className="py-3 px-4 text-center">
                              <div className="inline-flex items-center gap-2">
                                <button
                                  type="button"
                                  role="switch"
                                  aria-checked={item.isAvailable}
                                  aria-label={`Toggle stok ${item.name}`}
                                  onClick={() => handleToggleStock(item.id)}
                                  className={`relative inline-flex h-6 w-11 items-center rounded-full transition-colors focus:outline-none ${
                                    item.isAvailable ? 'bg-emerald-500' : 'bg-rose-600'
                                  }`}
                                >
                                  <span
                                    className={`inline-block h-4 w-4 transform rounded-full bg-white transition-transform ${
                                      item.isAvailable ? 'translate-x-6' : 'translate-x-1'
                                    }`}
                                  />
                                </button>
                                <span
                                  className={`text-[11px] font-bold min-w-[56px] text-left ${
                                    item.isAvailable ? 'text-emerald-400' : 'text-rose-400'
                                  }`}
                                >
                                  {item.isAvailable ? 'Tersedia' : 'Habis'}
                                </span>
                              </div>
                            </td>

                            <td className="py-3 px-4 text-right whitespace-nowrap">
                              <div className="inline-flex items-center gap-1.5">
                                <button
                                  type="button"
                                  onClick={() => {
                                    setEditingMenu(item);
                                    setIsMenuModalOpen(true);
                                  }}
                                  className="px-2.5 py-1.5 rounded-lg bg-[#202026] hover:bg-yellow-400 text-yellow-300 hover:text-zinc-950 border border-yellow-400/30 inline-flex items-center gap-1 font-semibold transition-colors"
                                >
                                  <Edit3 className="w-3.5 h-3.5" />
                                  <span>Edit</span>
                                </button>
                                <button
                                  type="button"
                                  onClick={() => setDeleteTarget(item)}
                                  className="px-2.5 py-1.5 rounded-lg bg-rose-950/50 hover:bg-rose-900/70 text-rose-300 border border-rose-500/30 inline-flex items-center gap-1 font-semibold transition-colors"
                                >
                                  <Trash2 className="w-3.5 h-3.5" />
                                  <span>Hapus</span>
                                </button>
                              </div>
                            </td>
                          </tr>
                        );
                      })
                    )}
                  </tbody>
                </table>
              </div>
            </div>
          </section>
        )}

        {/* ==================== TAB 2: DATA KATEGORI ==================== */}
        {activeTab === 'categories' && (
          <section className="grid grid-cols-1 @4xl:grid-cols-3 gap-4">
            <div className="@4xl:col-span-2 space-y-3">
              {categories.map((cat) => {
                const itemCount = menuItems.filter((m) => m.category === cat.id).length;
                const isEditingThis = editingCat?.id === cat.id;

                return (
                  <div
                    key={cat.id}
                    className="bg-[#151519] border border-zinc-800 hover:border-yellow-400/30 rounded-2xl p-4 space-y-3 transition-colors"
                  >
                    {isEditingThis && editingCat ? (
                      <form onSubmit={handleSaveCategory} className="space-y-3 text-xs">
                        <div className="grid grid-cols-1 @xl:grid-cols-2 gap-3">
                          <div>
                            <label className="font-bold text-zinc-400 block mb-1">
                              Nama Kategori
                            </label>
                            <input
                              type="text"
                              required
                              value={editingCat.label}
                              onChange={(e) =>
                                setEditingCat({ ...editingCat, label: e.target.value })
                              }
                              className="w-full px-3 py-2 bg-[#0b0b0d] border border-zinc-800 focus:border-yellow-400 rounded-xl text-white"
                            />
                          </div>
                          <div>
                            <label className="font-bold text-zinc-400 block mb-1">
                              Deskripsi Kategori
                            </label>
                            <input
                              type="text"
                              value={editingCat.description || ''}
                              onChange={(e) =>
                                setEditingCat({ ...editingCat, description: e.target.value })
                              }
                              className="w-full px-3 py-2 bg-[#0b0b0d] border border-zinc-800 focus:border-yellow-400 rounded-xl text-white"
                            />
                          </div>
                        </div>
                        <div className="flex justify-end gap-2">
                          <button
                            type="button"
                            onClick={() => setEditingCat(null)}
                            className="px-3 py-1.5 rounded-lg bg-zinc-800 text-zinc-300"
                          >
                            Batal
                          </button>
                          <button
                            type="submit"
                            className="px-3 py-1.5 rounded-lg bg-yellow-400 text-zinc-950 font-extrabold inline-flex items-center gap-1"
                          >
                            <Save className="w-3.5 h-3.5" />
                            <span>Simpan</span>
                          </button>
                        </div>
                      </form>
                    ) : (
                      <div className="flex flex-col @xl:flex-row @xl:items-start justify-between gap-3">
                        <div className="min-w-0">
                          <div className="flex flex-wrap items-center gap-2">
                            <h3 className="text-sm font-bold text-white">{cat.label}</h3>
                            <span className="px-2 py-0.5 rounded-full text-[10px] font-bold bg-yellow-400/15 text-yellow-300 border border-yellow-400/35">
                              {itemCount} Menu
                            </span>
                          </div>
                          <p className="text-xs text-zinc-400 mt-1">
                            {cat.description || 'Tidak ada deskripsi kategori.'}
                          </p>
                          <span className="text-[10px] font-mono text-zinc-500 mt-1 block">
                            ID: {cat.id}
                          </span>
                        </div>

                        <div className="flex items-center gap-1.5 shrink-0">
                          <button
                            type="button"
                            onClick={() => setEditingCat({ ...cat })}
                            className="px-3 py-1.5 rounded-lg bg-[#202026] hover:bg-yellow-400 text-yellow-300 hover:text-zinc-950 border border-yellow-400/25 text-xs font-semibold inline-flex items-center gap-1 transition-colors"
                          >
                            <Edit3 className="w-3.5 h-3.5" />
                            <span>Edit</span>
                          </button>
                          {itemCount === 0 && (
                            <button
                              type="button"
                              onClick={() => {
                                onUpdateCategories(categories.filter((c) => c.id !== cat.id));
                                showToast(`Kategori "${cat.label}" dihapus.`);
                              }}
                              className="px-2.5 py-1.5 rounded-lg bg-rose-950/50 text-rose-300 border border-rose-500/30 text-xs"
                            >
                              <Trash2 className="w-3.5 h-3.5" />
                            </button>
                          )}
                        </div>
                      </div>
                    )}
                  </div>
                );
              })}
            </div>

            <div className="bg-[#151519] border border-yellow-400/25 rounded-2xl p-4 h-fit space-y-3 text-xs">
              <h3 className="text-sm font-bold text-yellow-400">Tambah Kategori Baru</h3>
              <p className="text-zinc-400">
                Katalog utama WBFC menggunakan 4 kategori resmi. Tambahkan hanya bila ada kelompok menu baru.
              </p>
              <form onSubmit={handleAddCategory} className="space-y-3">
                <div>
                  <label className="font-bold text-zinc-300 block mb-1">Nama Kategori</label>
                  <input
                    type="text"
                    required
                    value={newCatLabel}
                    onChange={(e) => setNewCatLabel(e.target.value)}
                    placeholder="Nama kategori..."
                    className="w-full px-3 py-2 bg-[#0b0b0d] border border-zinc-800 rounded-xl text-white"
                  />
                </div>
                <div>
                  <label className="font-bold text-zinc-300 block mb-1">Deskripsi</label>
                  <input
                    type="text"
                    value={newCatDesc}
                    onChange={(e) => setNewCatDesc(e.target.value)}
                    placeholder="Keterangan singkat..."
                    className="w-full px-3 py-2 bg-[#0b0b0d] border border-zinc-800 rounded-xl text-white"
                  />
                </div>
                <button
                  type="submit"
                  className="w-full py-2.5 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-zinc-950 font-extrabold"
                >
                  + Tambah Kategori
                </button>
              </form>
            </div>
          </section>
        )}

        {/* ==================== TAB 3: ASAL BIJI KOPI PAPUA ==================== */}
        {activeTab === 'origins' && (
          <section className="space-y-4">
            <div className="bg-[#151519] border border-yellow-400/25 rounded-2xl p-4 flex flex-col @2xl:flex-row @2xl:items-center justify-between gap-3">
              <div>
                <h2 className="text-sm font-bold text-white">
                  Data Asal Biji Kopi Single Origin Papua &amp; Tasting Notes
                </h2>
                <p className="text-xs text-zinc-400 mt-0.5">
                  Perubahan wilayah asal, tasting notes, dan cerita asal biji langsung memperbarui filter dan modal detail V60.
                </p>
              </div>
              <button
                type="button"
                onClick={() => openOriginModal()}
                className="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-zinc-950 font-extrabold text-xs shrink-0"
              >
                <Plus className="w-4 h-4" />
                <span>Tambah Asal Biji</span>
              </button>
            </div>

            <div className="grid grid-cols-1 @3xl:grid-cols-2 gap-4">
              {papuaOrigins.map((origin) => (
                <div
                  key={origin.id}
                  className="bg-[#151519] border border-zinc-800 hover:border-yellow-400/35 rounded-2xl p-4 space-y-3 flex flex-col justify-between transition-colors"
                >
                  <div className="space-y-2.5">
                    <div className="flex flex-wrap items-start justify-between gap-2">
                      <div>
                        <h3 className="text-base font-extrabold text-white font-display">
                          {origin.name}
                        </h3>
                        <p className="text-xs text-zinc-400">{origin.region}</p>
                      </div>
                      <span className="px-2.5 py-1 rounded-full text-[11px] font-bold bg-yellow-400/15 text-yellow-300 border border-yellow-400/40 shrink-0">
                        Notes: {origin.tastingNotes}
                      </span>
                    </div>

                    <div className="flex flex-wrap gap-2 text-[11px] text-zinc-300">
                      <span className="px-2.5 py-0.5 rounded-lg bg-[#0b0b0d] border border-zinc-800">
                        Elevasi: {origin.altitude}
                      </span>
                      <span className="px-2.5 py-0.5 rounded-lg bg-[#0b0b0d] border border-zinc-800">
                        Proses: {origin.process}
                      </span>
                    </div>

                    <p className="text-xs text-zinc-300 leading-relaxed">{origin.story}</p>
                  </div>

                  <div className="flex justify-end gap-2 pt-2.5 border-t border-zinc-800/80">
                    <button
                      type="button"
                      onClick={() => openOriginModal(origin)}
                      className="px-3 py-1.5 rounded-lg bg-[#202026] hover:bg-yellow-400 text-yellow-300 hover:text-zinc-950 border border-yellow-400/30 text-xs font-semibold inline-flex items-center gap-1 transition-colors"
                    >
                      <Edit3 className="w-3.5 h-3.5" />
                      <span>Edit Asal Biji</span>
                    </button>
                    <button
                      type="button"
                      onClick={() => setDeleteOriginTarget(origin)}
                      className="px-3 py-1.5 rounded-lg bg-rose-950/50 hover:bg-rose-900/70 text-rose-300 border border-rose-500/30 text-xs font-semibold inline-flex items-center gap-1 transition-colors"
                    >
                      <Trash2 className="w-3.5 h-3.5" />
                      <span>Hapus</span>
                    </button>
                  </div>
                </div>
              ))}
            </div>
          </section>
        )}

        {/* ==================== TAB 4: GENERATOR QR MEJA (01-14) & KASIR ==================== */}
        {activeTab === 'qr' && <AdminQrGenerator />}
      </main>

      {/* Menu Form Modal */}
      <AdminMenuFormModal
        isOpen={isMenuModalOpen}
        editingItem={editingMenu}
        categories={categories}
        papuaOrigins={papuaOrigins}
        isPhoneFrame={isPhoneFrame}
        onClose={() => {
          setIsMenuModalOpen(false);
          setEditingMenu(null);
        }}
        onSave={handleSaveMenu}
      />

      {/* Delete Menu Confirmation Modal */}
      {deleteTarget && (
        <div
          className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm"
          onClick={() => setDeleteTarget(null)}
        >
          <div
            className={`w-full bg-[#151519] border border-yellow-400/30 rounded-2xl p-5 space-y-4 shadow-2xl ${
              isPhoneFrame ? 'max-w-[360px]' : 'max-w-sm'
            }`}
            onClick={(e) => e.stopPropagation()}
          >
            <h3 className="text-base font-bold text-white">Konfirmasi Hapus Menu</h3>
            <p className="text-xs text-zinc-300 leading-relaxed">
              Apakah Anda yakin ingin menghapus menu{' '}
              <strong className="text-yellow-400">{deleteTarget.name}</strong> dari katalog WBFC?
            </p>
            <div className="flex justify-end gap-2">
              <button
                type="button"
                onClick={() => setDeleteTarget(null)}
                className="px-4 py-2 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-zinc-300 text-xs font-semibold"
              >
                Batal
              </button>
              <button
                type="button"
                onClick={handleConfirmDeleteMenu}
                className="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold"
              >
                Ya, Hapus Menu
              </button>
            </div>
          </div>
        </div>
      )}

      {/* Papua Origin Edit/Add Modal */}
      {isOriginFormOpen && (
        <div
          className="fixed inset-0 z-50 flex items-center justify-center p-2 sm:p-4 bg-black/80 backdrop-blur-sm"
          onClick={() => setIsOriginFormOpen(false)}
        >
          <div
            className={`@container w-full bg-[#151519] border border-yellow-400/30 rounded-2xl shadow-2xl overflow-hidden max-h-[90vh] flex flex-col ${
              isPhoneFrame ? 'max-w-[374px]' : 'max-w-[calc(100vw-1rem)] sm:max-w-lg'
            }`}
            onClick={(e) => e.stopPropagation()}
          >
            <div className="px-4 @xl:px-5 py-3.5 bg-[#0e0e11] border-b border-yellow-400/20 flex items-center justify-between">
              <h3 className="text-sm font-bold text-white truncate">
                {editingOrigin
                  ? `Edit Asal Biji Kopi: ${editingOrigin.name}`
                  : 'Tambah Asal Biji Kopi Papua'}
              </h3>
              <button
                type="button"
                onClick={() => setIsOriginFormOpen(false)}
                className="text-zinc-400 hover:text-white"
              >
                <X className="w-4 h-4" />
              </button>
            </div>

            <form onSubmit={handleSaveOrigin} className="p-4 @xl:p-5 space-y-3 text-xs overflow-y-auto">
              <div className="grid grid-cols-1 @xl:grid-cols-2 gap-3">
                <div>
                  <label className="font-bold text-zinc-300 block mb-1">Nama Asal Biji *</label>
                  <input
                    type="text"
                    required
                    value={originForm.name}
                    onChange={(e) => setOriginForm({ ...originForm, name: e.target.value })}
                    placeholder="Contoh: Tolikara"
                    className="w-full px-3 py-2 bg-[#0b0b0d] border border-zinc-800 rounded-xl text-white"
                  />
                </div>
                <div>
                  <label className="font-bold text-zinc-300 block mb-1">Tasting Notes *</label>
                  <input
                    type="text"
                    required
                    value={originForm.tastingNotes}
                    onChange={(e) =>
                      setOriginForm({ ...originForm, tastingNotes: e.target.value })
                    }
                    placeholder="Contoh: Caramel"
                    className="w-full px-3 py-2 bg-[#0b0b0d] border border-zinc-800 rounded-xl text-white"
                  />
                </div>
              </div>

              <div>
                <label className="font-bold text-zinc-300 block mb-1">
                  Wilayah / Kabupaten Asal *
                </label>
                <input
                  type="text"
                  required
                  value={originForm.region}
                  onChange={(e) => setOriginForm({ ...originForm, region: e.target.value })}
                  placeholder="Kabupaten Tolikara, Papua Pegunungan"
                  className="w-full px-3 py-2 bg-[#0b0b0d] border border-zinc-800 rounded-xl text-white"
                />
              </div>

              <div className="grid grid-cols-1 @xl:grid-cols-2 gap-3">
                <div>
                  <label className="font-bold text-zinc-300 block mb-1">Elevasi</label>
                  <input
                    type="text"
                    value={originForm.altitude}
                    onChange={(e) => setOriginForm({ ...originForm, altitude: e.target.value })}
                    className="w-full px-3 py-2 bg-[#0b0b0d] border border-zinc-800 rounded-xl text-white"
                  />
                </div>
                <div>
                  <label className="font-bold text-zinc-300 block mb-1">Proses Pascapanen</label>
                  <input
                    type="text"
                    value={originForm.process}
                    onChange={(e) => setOriginForm({ ...originForm, process: e.target.value })}
                    className="w-full px-3 py-2 bg-[#0b0b0d] border border-zinc-800 rounded-xl text-white"
                  />
                </div>
              </div>

              <div>
                <label className="font-bold text-zinc-300 block mb-1">
                  Cerita Singkat Asal Biji *
                </label>
                <textarea
                  rows={3}
                  required
                  value={originForm.story}
                  onChange={(e) => setOriginForm({ ...originForm, story: e.target.value })}
                  className="w-full px-3 py-2 bg-[#0b0b0d] border border-zinc-800 rounded-xl text-white"
                />
              </div>

              <div className="flex justify-end gap-2 pt-2">
                <button
                  type="button"
                  onClick={() => setIsOriginFormOpen(false)}
                  className="px-4 py-2 rounded-xl bg-zinc-800 text-zinc-300 font-semibold"
                >
                  Batal
                </button>
                <button
                  type="submit"
                  className="px-5 py-2 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-zinc-950 font-extrabold"
                >
                  Simpan Data Asal Biji
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* Delete Papua Origin Confirmation */}
      {deleteOriginTarget && (
        <div
          className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm"
          onClick={() => setDeleteOriginTarget(null)}
        >
          <div
            className={`w-full bg-[#151519] border border-yellow-400/30 rounded-2xl p-5 space-y-4 ${
              isPhoneFrame ? 'max-w-[360px]' : 'max-w-sm'
            }`}
            onClick={(e) => e.stopPropagation()}
          >
            <h3 className="text-base font-bold text-white">Hapus Asal Biji Papua</h3>
            <p className="text-xs text-zinc-300">
              Hapus data asal biji{' '}
              <strong className="text-yellow-400">{deleteOriginTarget.name}</strong>?
            </p>
            <div className="flex justify-end gap-2">
              <button
                type="button"
                onClick={() => setDeleteOriginTarget(null)}
                className="px-4 py-2 rounded-xl bg-zinc-800 text-zinc-300 text-xs font-semibold"
              >
                Batal
              </button>
              <button
                type="button"
                onClick={handleConfirmDeleteOrigin}
                className="px-4 py-2 rounded-xl bg-rose-600 text-white text-xs font-bold"
              >
                Hapus
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
};
