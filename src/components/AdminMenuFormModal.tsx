import React, { useState, useEffect } from 'react';
import { X, Upload, Check, AlertCircle, RotateCcw } from 'lucide-react';
import { Category, MenuItem, PapuaOrigin } from '../types';
import { MenuArtwork } from './MenuArtwork';

interface AdminMenuFormModalProps {
  isOpen: boolean;
  editingItem: MenuItem | null;
  categories: Category[];
  papuaOrigins: PapuaOrigin[];
  isPhoneFrame?: boolean;
  onClose: () => void;
  onSave: (item: MenuItem) => void;
}

const TEMPERATURE_CHOICES: ('Hot' | 'Iced' | 'Iced (Japanese)')[] = [
  'Hot',
  'Iced',
  'Iced (Japanese)',
];

const BADGE_CHOICES = [
  '',
  '100% Kopi Papua',
  'Best Seller',
  'Signature',
  'Non-Coffee',
];

async function compressImageFileToDataUrl(file: File): Promise<string> {
  return new Promise((resolve, reject) => {
    const reader = new FileReader();
    reader.onerror = () => reject(new Error('Gagal membaca file gambar.'));
    reader.onload = () => {
      const img = new Image();
      img.onerror = () => reject(new Error('File bukan gambar yang valid.'));
      img.onload = () => {
        const maxWidth = 720;
        const scale = img.width > maxWidth ? maxWidth / img.width : 1;
        const width = Math.round(img.width * scale);
        const height = Math.round(img.height * scale);

        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const ctx = canvas.getContext('2d');
        if (!ctx) {
          resolve(reader.result as string);
          return;
        }
        ctx.drawImage(img, 0, 0, width, height);
        resolve(canvas.toDataURL('image/jpeg', 0.82));
      };
      img.src = reader.result as string;
    };
    reader.readAsDataURL(file);
  });
}

export const AdminMenuFormModal: React.FC<AdminMenuFormModalProps> = ({
  isOpen,
  editingItem,
  categories,
  papuaOrigins,
  isPhoneFrame = false,
  onClose,
  onSave,
}) => {
  const [name, setName] = useState('');
  const [category, setCategory] = useState<string>(categories[0]?.id || 'papua-v60');
  const [price, setPrice] = useState<string>('35000');
  const [priceHot, setPriceHot] = useState<string>('');
  const [priceIced, setPriceIced] = useState<string>('');
  const [portionLabel, setPortionLabel] = useState('');
  const [badge, setBadge] = useState('');
  const [image, setImage] = useState('');
  const [description, setDescription] = useState('');
  const [composition, setComposition] = useState('');
  const [isAvailable, setIsAvailable] = useState(true);
  const [temperatureOptions, setTemperatureOptions] = useState<
    ('Hot' | 'Iced' | 'Iced (Japanese)')[]
  >([]);
  const [originId, setOriginId] = useState<string>('');
  const [flavorOptionsText, setFlavorOptionsText] = useState('');
  const [uploadError, setUploadError] = useState('');

  useEffect(() => {
    if (!isOpen) return;
    setUploadError('');
    if (editingItem) {
      setName(editingItem.name);
      setCategory(editingItem.category);
      setPrice(String(editingItem.price));
      setPriceHot(editingItem.priceHot !== undefined ? String(editingItem.priceHot) : '');
      setPriceIced(editingItem.priceIced !== undefined ? String(editingItem.priceIced) : '');
      setPortionLabel(editingItem.portionLabel || '');
      setBadge(editingItem.badge || '');
      setImage(editingItem.image || '');
      setDescription(editingItem.description);
      setComposition(editingItem.composition);
      setIsAvailable(editingItem.isAvailable);
      setTemperatureOptions(editingItem.temperatureOptions || []);
      setOriginId(editingItem.originId || '');
      setFlavorOptionsText((editingItem.flavorOptions || []).join(', '));
    } else {
      setName('');
      setCategory(categories[0]?.id || 'papua-v60');
      setPrice('35000');
      setPriceHot('');
      setPriceIced('');
      setPortionLabel('');
      setBadge('');
      setImage('');
      setDescription('');
      setComposition('');
      setIsAvailable(true);
      setTemperatureOptions([]);
      setOriginId('');
      setFlavorOptionsText('');
    }
  }, [isOpen, editingItem, categories]);

  if (!isOpen) return null;

  const handleFileUpload = async (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (!file) return;
    setUploadError('');
    try {
      const compressed = await compressImageFileToDataUrl(file);
      setImage(compressed);
    } catch (err) {
      setUploadError(err instanceof Error ? err.message : 'Gagal mengunggah gambar.');
    }
  };

  const toggleTempOption = (temp: 'Hot' | 'Iced' | 'Iced (Japanese)') => {
    setTemperatureOptions((prev) =>
      prev.includes(temp) ? prev.filter((t) => t !== temp) : [...prev, temp]
    );
  };

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (!name.trim()) return;

    const basePrice = Math.max(0, Number(price) || 0);
    const parsedHot = priceHot.trim() ? Number(priceHot) : undefined;
    const parsedIced = priceIced.trim() ? Number(priceIced) : undefined;
    const matchedOrigin = papuaOrigins.find((o) => o.id === originId);
    const parsedFlavors = flavorOptionsText
      .split(',')
      .map((s) => s.trim())
      .filter(Boolean);

    const newItem: MenuItem = {
      ...(editingItem || {}),
      id:
        editingItem?.id ||
        `menu-${name
          .toLowerCase()
          .replace(/[^a-z0-9]+/g, '-')
          .replace(/(^-|-$)/g, '')}-${Date.now().toString().slice(-4)}`,
      name: name.trim(),
      category,
      price: basePrice,
      priceHot: parsedHot,
      priceIced: parsedIced,
      portionLabel: portionLabel.trim() || undefined,
      badge: badge || undefined,
      image: image.trim(),
      description: description.trim() || `${name.trim()} khas WBFC Bandung.`,
      composition: composition.trim() || `${name.trim()} diracik sesuai standar WBFC.`,
      isAvailable,
      temperatureOptions: temperatureOptions.length > 0 ? temperatureOptions : undefined,
      defaultTemp: temperatureOptions[0] || undefined,
      flavorOptions: parsedFlavors.length > 0 ? parsedFlavors : undefined,
      originId: matchedOrigin ? matchedOrigin.id : undefined,
      originName: matchedOrigin ? matchedOrigin.name : undefined,
      originBadgeLabel: matchedOrigin ? `Origin: ${matchedOrigin.name}` : editingItem?.originBadgeLabel,
      tastingNotes: matchedOrigin ? [matchedOrigin.tastingNotes] : editingItem?.tastingNotes,
      region: matchedOrigin ? matchedOrigin.region : editingItem?.region,
      altitude: matchedOrigin ? matchedOrigin.altitude : editingItem?.altitude,
      process: matchedOrigin ? matchedOrigin.process : editingItem?.process,
      story: matchedOrigin ? matchedOrigin.story : editingItem?.story,
    };

    onSave(newItem);
  };

  return (
    <div
      className="fixed inset-0 z-50 flex items-center justify-center p-2 sm:p-4 bg-black/80 backdrop-blur-sm"
      onClick={onClose}
    >
      <div
        className={`@container w-full bg-[#151519] border border-yellow-400/30 rounded-2xl shadow-2xl max-h-[92vh] flex flex-col overflow-hidden ${
          isPhoneFrame ? 'max-w-[374px]' : 'max-w-[calc(100vw-1rem)] sm:max-w-2xl'
        }`}
        onClick={(e) => e.stopPropagation()}
      >
        <div className="px-4 @xl:px-5 py-3.5 bg-[#0e0e11] border-b border-yellow-400/20 flex items-center justify-between gap-2">
          <div className="min-w-0">
            <h2 className="text-sm @xl:text-base font-extrabold text-white font-display truncate">
              {editingItem ? `Edit Menu: ${editingItem.name}` : 'Tambah Menu Baru'}
            </h2>
            <p className="text-[11px] text-zinc-400 truncate">
              Perubahan langsung tersinkronisasi ke Katalog Pelanggan
            </p>
          </div>
          <button
            type="button"
            onClick={onClose}
            className="w-8 h-8 rounded-lg bg-zinc-800 hover:bg-zinc-700 text-zinc-400 hover:text-white flex items-center justify-center shrink-0"
          >
            <X className="w-4 h-4" />
          </button>
        </div>

        <form onSubmit={handleSubmit} className="p-4 @xl:p-5 overflow-y-auto space-y-4 text-xs flex-1">
          {/* Upload / Preview Image */}
          <div className="grid grid-cols-1 @xl:grid-cols-3 gap-3.5 items-start bg-[#0e0e11] p-3.5 rounded-xl border border-zinc-800">
            <div className="aspect-[4/3] w-full rounded-xl overflow-hidden border border-yellow-400/25">
              <MenuArtwork
                itemId={editingItem?.id}
                image={image}
                name={name || 'Preview Menu'}
                category={category}
              />
            </div>

            <div className="@xl:col-span-2 space-y-2.5 min-w-0">
              <label className="font-bold text-yellow-300 block">
                Foto Menu (Upload File, Path `/menus/...`, atau Ikon Kategori)
              </label>
              <div className="flex flex-wrap items-center gap-2">
                <label className="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-yellow-400 hover:bg-yellow-300 text-zinc-950 font-extrabold cursor-pointer transition-colors">
                  <Upload className="w-3.5 h-3.5" />
                  <span>Upload / Ganti Foto</span>
                  <input
                    type="file"
                    accept="image/*"
                    onChange={handleFileUpload}
                    className="hidden"
                  />
                </label>
                <button
                  type="button"
                  onClick={() => setImage('')}
                  className="inline-flex items-center gap-1 px-2.5 py-2 rounded-lg bg-zinc-800 hover:bg-zinc-700 text-zinc-300 border border-zinc-700"
                >
                  <RotateCcw className="w-3.5 h-3.5" />
                  <span>Pakai Ilustrasi</span>
                </button>
              </div>
              <input
                type="text"
                value={image.startsWith('data:') ? '(Foto tersimpan dari upload file)' : image}
                onChange={(e) => setImage(e.target.value)}
                readOnly={image.startsWith('data:')}
                placeholder="Kosongkan untuk ilustrasi menu atau isi /menus/..."
                className="w-full px-3 py-2 bg-[#17171c] border border-zinc-800 rounded-lg text-zinc-200 placeholder-zinc-500 focus:outline-none focus:border-yellow-400"
              />
              {uploadError && (
                <p className="text-rose-400 flex items-center gap-1">
                  <AlertCircle className="w-3.5 h-3.5" />
                  <span>{uploadError}</span>
                </p>
              )}
            </div>
          </div>

          <div className="grid grid-cols-1 @xl:grid-cols-2 gap-3">
            <div>
              <label className="font-bold text-zinc-300 block mb-1">Nama Menu *</label>
              <input
                type="text"
                required
                value={name}
                onChange={(e) => setName(e.target.value)}
                placeholder="Contoh: Tolikara V60"
                className="w-full px-3 py-2 bg-[#0e0e11] border border-zinc-800 focus:border-yellow-400 rounded-xl text-white"
              />
            </div>

            <div>
              <label className="font-bold text-zinc-300 block mb-1">Kategori *</label>
              <select
                value={category}
                onChange={(e) => setCategory(e.target.value)}
                className="w-full px-3 py-2 bg-[#0e0e11] border border-zinc-800 focus:border-yellow-400 rounded-xl text-white"
              >
                {categories.map((cat) => (
                  <option key={cat.id} value={cat.id}>
                    {cat.label}
                  </option>
                ))}
              </select>
            </div>
          </div>

          {/* Pricing Row */}
          <div className="grid grid-cols-1 @xl:grid-cols-3 gap-3">
            <div>
              <label className="font-bold text-zinc-300 block mb-1">Harga Utama (Rp) *</label>
              <input
                type="number"
                required
                min={0}
                step={500}
                value={price}
                onChange={(e) => setPrice(e.target.value)}
                className="w-full px-3 py-2 bg-[#0e0e11] border border-zinc-800 focus:border-yellow-400 rounded-xl text-white font-mono"
              />
            </div>
            <div>
              <label className="font-bold text-zinc-300 block mb-1">Harga Hot (Opsional)</label>
              <input
                type="number"
                min={0}
                step={500}
                value={priceHot}
                onChange={(e) => setPriceHot(e.target.value)}
                placeholder="Kosongkan jika sama"
                className="w-full px-3 py-2 bg-[#0e0e11] border border-zinc-800 focus:border-yellow-400 rounded-xl text-white font-mono"
              />
            </div>
            <div>
              <label className="font-bold text-zinc-300 block mb-1">Harga Iced (Opsional)</label>
              <input
                type="number"
                min={0}
                step={500}
                value={priceIced}
                onChange={(e) => setPriceIced(e.target.value)}
                placeholder="Kosongkan jika sama"
                className="w-full px-3 py-2 bg-[#0e0e11] border border-zinc-800 focus:border-yellow-400 rounded-xl text-white font-mono"
              />
            </div>
          </div>

          {/* Papua Origin & Badge & Portion */}
          <div className="grid grid-cols-1 @xl:grid-cols-3 gap-3">
            <div>
              <label className="font-bold text-zinc-300 block mb-1">
                Asal Biji Papua (Khusus V60)
              </label>
              <select
                value={originId}
                onChange={(e) => setOriginId(e.target.value)}
                className="w-full px-3 py-2 bg-[#0e0e11] border border-zinc-800 focus:border-yellow-400 rounded-xl text-white"
              >
                <option value="">-- Bukan V60 Papua --</option>
                {papuaOrigins.map((origin) => (
                  <option key={origin.id} value={origin.id}>
                    {origin.name} ({origin.tastingNotes})
                  </option>
                ))}
              </select>
            </div>

            <div>
              <label className="font-bold text-zinc-300 block mb-1">Badge Label</label>
              <select
                value={badge}
                onChange={(e) => setBadge(e.target.value)}
                className="w-full px-3 py-2 bg-[#0e0e11] border border-zinc-800 focus:border-yellow-400 rounded-xl text-white"
              >
                {BADGE_CHOICES.map((b) => (
                  <option key={b || 'none'} value={b}>
                    {b || '-- Tanpa Badge --'}
                  </option>
                ))}
              </select>
            </div>

            <div>
              <label className="font-bold text-zinc-300 block mb-1">Label Porsi (Opsional)</label>
              <input
                type="text"
                value={portionLabel}
                onChange={(e) => setPortionLabel(e.target.value)}
                placeholder="Misal: Isi 3 pcs"
                className="w-full px-3 py-2 bg-[#0e0e11] border border-zinc-800 focus:border-yellow-400 rounded-xl text-white"
              />
            </div>
          </div>

          {/* Temperature & Flavors */}
          <div className="grid grid-cols-1 @xl:grid-cols-2 gap-3">
            <div>
              <label className="font-bold text-zinc-300 block mb-1.5">Pilihan Penyajian</label>
              <div className="flex flex-wrap gap-1.5">
                {TEMPERATURE_CHOICES.map((temp) => {
                  const active = temperatureOptions.includes(temp);
                  return (
                    <button
                      key={temp}
                      type="button"
                      onClick={() => toggleTempOption(temp)}
                      className={`px-2.5 py-1.5 rounded-lg border font-semibold flex items-center gap-1 transition-colors ${
                        active
                          ? 'bg-yellow-400/20 border-yellow-400 text-yellow-300'
                          : 'bg-[#0e0e11] border-zinc-800 text-zinc-400'
                      }`}
                    >
                      {active && <Check className="w-3 h-3" />}
                      <span>{temp}</span>
                    </button>
                  );
                })}
              </div>
            </div>

            <div>
              <label className="font-bold text-zinc-300 block mb-1">
                Pilihan Varian Rasa (pisahkan koma)
              </label>
              <input
                type="text"
                value={flavorOptionsText}
                onChange={(e) => setFlavorOptionsText(e.target.value)}
                placeholder="Vanilla, Strawberry, Coklat"
                className="w-full px-3 py-2 bg-[#0e0e11] border border-zinc-800 focus:border-yellow-400 rounded-xl text-white"
              />
            </div>
          </div>

          {/* Description & Composition */}
          <div>
            <label className="font-bold text-zinc-300 block mb-1">Deskripsi Singkat</label>
            <textarea
              rows={2}
              value={description}
              onChange={(e) => setDescription(e.target.value)}
              placeholder="Deskripsi menu untuk pelanggan..."
              className="w-full px-3 py-2 bg-[#0e0e11] border border-zinc-800 focus:border-yellow-400 rounded-xl text-white"
            />
          </div>

          <div>
            <label className="font-bold text-zinc-300 block mb-1">Komposisi Bahan</label>
            <textarea
              rows={2}
              value={composition}
              onChange={(e) => setComposition(e.target.value)}
              placeholder="Rincian bahan & cara penyajian..."
              className="w-full px-3 py-2 bg-[#0e0e11] border border-zinc-800 focus:border-yellow-400 rounded-xl text-white"
            />
          </div>

          {/* Availability */}
          <div className="flex items-center justify-between gap-3 p-3 rounded-xl bg-[#0e0e11] border border-zinc-800">
            <div>
              <span className="font-bold text-zinc-200 block">Status Ketersediaan Stok</span>
              <span className="text-[11px] text-zinc-400">
                Jika Habis, menu otomatis diredupkan di katalog pelanggan
              </span>
            </div>
            <button
              type="button"
              onClick={() => setIsAvailable((prev) => !prev)}
              className={`px-3.5 py-1.5 rounded-lg font-bold transition-colors shrink-0 ${
                isAvailable
                  ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/40'
                  : 'bg-rose-500/20 text-rose-300 border border-rose-500/40'
              }`}
            >
              {isAvailable ? 'Tersedia' : 'Habis'}
            </button>
          </div>

          <div className="flex justify-end gap-2 pt-2 border-t border-zinc-800">
            <button
              type="button"
              onClick={onClose}
              className="px-4 py-2 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-zinc-300 font-semibold"
            >
              Batal
            </button>
            <button
              type="submit"
              className="px-5 py-2 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-zinc-950 font-extrabold shadow-lg"
            >
              {editingItem ? 'Simpan Perubahan' : 'Simpan Menu Baru'}
            </button>
          </div>
        </form>
      </div>
    </div>
  );
};
