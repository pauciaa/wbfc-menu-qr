<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\CoffeeOrigin;
use App\Models\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('admin.dashboard');
    }

    public function create(): View
    {
        return view('admin.menus.form', [
            'menu' => new Menu(['is_available' => true]),
            'categories' => Category::orderBy('sort_order')->orderBy('name')->get(),
            'origins' => CoffeeOrigin::orderBy('name')->get(),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateMenu($request);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('menus', 'public');
        }

        $menu = Menu::create([
            'category_id' => $validated['category_id'],
            'coffee_origin_id' => $validated['coffee_origin_id'] ?: null,
            'name' => $validated['name'],
            'slug' => $this->generateUniqueSlug($validated['name']),
            'sub_group' => $validated['sub_group'] ?? null,
            'badge' => $validated['badge'] ?? null,
            'price' => (int) $validated['price'],
            'price_hot' => isset($validated['price_hot']) && $validated['price_hot'] !== '' ? (int) $validated['price_hot'] : null,
            'price_iced' => isset($validated['price_iced']) && $validated['price_iced'] !== '' ? (int) $validated['price_iced'] : null,
            'serving_options' => $this->parseCsvOptions($validated['serving_options_text'] ?? null),
            'flavor_options' => $this->parseCsvOptions($validated['flavor_options_text'] ?? null),
            'portion_label' => $validated['portion_label'] ?? null,
            'description' => $validated['description'],
            'composition' => $validated['composition'] ?? null,
            'story' => $validated['story'] ?? null,
            'tasting_notes' => $validated['tasting_notes'] ?? null,
            'serving_recommendation' => $validated['serving_recommendation'] ?? null,
            'image_path' => $imagePath,
            'is_available' => $request->boolean('is_available'),
            'is_recommended' => $request->boolean('is_recommended'),
        ]);

        return redirect()
            ->route('admin.dashboard')
            ->with('success', 'Menu "' . $menu->name . '" berhasil ditambahkan ke katalog.');
    }

    public function edit(Menu $menu): View
    {
        return view('admin.menus.form', [
            'menu' => $menu,
            'categories' => Category::orderBy('sort_order')->orderBy('name')->get(),
            'origins' => CoffeeOrigin::orderBy('name')->get(),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Menu $menu): RedirectResponse
    {
        $validated = $this->validateMenu($request);

        $imagePath = $menu->image_path;

        if ($request->boolean('remove_image') && $imagePath) {
            $this->deleteImageIfUnused($imagePath, $menu->id);
            $imagePath = null;
        }

        if ($request->hasFile('image')) {
            if ($imagePath) {
                $this->deleteImageIfUnused($imagePath, $menu->id);
            }
            $imagePath = $request->file('image')->store('menus', 'public');
        }

        $slug = $menu->name === $validated['name']
            ? $menu->slug
            : $this->generateUniqueSlug($validated['name'], $menu->id);

        $menu->update([
            'category_id' => $validated['category_id'],
            'coffee_origin_id' => $validated['coffee_origin_id'] ?: null,
            'name' => $validated['name'],
            'slug' => $slug,
            'sub_group' => $validated['sub_group'] ?? null,
            'badge' => $validated['badge'] ?? null,
            'price' => (int) $validated['price'],
            'price_hot' => isset($validated['price_hot']) && $validated['price_hot'] !== '' ? (int) $validated['price_hot'] : null,
            'price_iced' => isset($validated['price_iced']) && $validated['price_iced'] !== '' ? (int) $validated['price_iced'] : null,
            'serving_options' => $this->parseCsvOptions($validated['serving_options_text'] ?? null),
            'flavor_options' => $this->parseCsvOptions($validated['flavor_options_text'] ?? null),
            'portion_label' => $validated['portion_label'] ?? null,
            'description' => $validated['description'],
            'composition' => $validated['composition'] ?? null,
            'story' => $validated['story'] ?? null,
            'tasting_notes' => $validated['tasting_notes'] ?? null,
            'serving_recommendation' => $validated['serving_recommendation'] ?? null,
            'image_path' => $imagePath,
            'is_available' => $request->boolean('is_available'),
            'is_recommended' => $request->boolean('is_recommended'),
        ]);

        return redirect()
            ->route('admin.dashboard')
            ->with('success', 'Perubahan menu "' . $menu->name . '" berhasil disimpan.');
    }

    public function destroy(Menu $menu): RedirectResponse
    {
        $menuName = $menu->name;

        if ($menu->image_path) {
            $this->deleteImageIfUnused($menu->image_path, $menu->id);
        }

        $menu->delete();

        return redirect()
            ->route('admin.dashboard')
            ->with('success', 'Menu "' . $menuName . '" berhasil dihapus.');
    }

    public function toggleAvailability(Menu $menu): RedirectResponse
    {
        $menu->is_available = ! $menu->is_available;
        $menu->save();

        $statusLabel = $menu->is_available ? 'Tersedia' : 'Habis';

        return back()->with('success', 'Status stok "' . $menu->name . '" berhasil diubah menjadi ' . $statusLabel . '.');
    }

    public function updateNarrative(Request $request, Menu $menu): RedirectResponse
    {
        $validated = $request->validate([
            'description' => ['required', 'string', 'max:2000'],
            'composition' => ['nullable', 'string', 'max:2000'],
            'story' => ['nullable', 'string', 'max:2500'],
            'tasting_notes' => ['nullable', 'string', 'max:255'],
            'serving_recommendation' => ['nullable', 'string', 'max:1000'],
        ], [
            'description.required' => 'Deskripsi menu wajib diisi.',
        ]);

        $menu->update([
            'description' => $validated['description'],
            'composition' => $validated['composition'] ?? null,
            'story' => $validated['story'] ?? null,
            'tasting_notes' => $validated['tasting_notes'] ?? null,
            'serving_recommendation' => $validated['serving_recommendation'] ?? null,
        ]);

        return back()->with('success', 'Detail & narasi menu "' . $menu->name . '" berhasil diperbarui.');
    }

    protected function validateMenu(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category_id' => ['required', 'exists:categories,id'],
            'coffee_origin_id' => ['nullable', 'exists:coffee_origins,id'],
            'sub_group' => ['nullable', 'string', 'max:100'],
            'badge' => ['nullable', 'string', 'max:60'],
            'price' => ['required', 'integer', 'min:0', 'max:10000000'],
            'price_hot' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'price_iced' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'serving_options_text' => ['nullable', 'string', 'max:255'],
            'flavor_options_text' => ['nullable', 'string', 'max:255'],
            'portion_label' => ['nullable', 'string', 'max:50'],
            'description' => ['required', 'string', 'max:2000'],
            'composition' => ['nullable', 'string', 'max:2000'],
            'story' => ['nullable', 'string', 'max:2500'],
            'tasting_notes' => ['nullable', 'string', 'max:255'],
            'serving_recommendation' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'name.required' => 'Nama menu wajib diisi.',
            'category_id.required' => 'Kategori menu wajib dipilih.',
            'price.required' => 'Harga utama wajib diisi.',
            'description.required' => 'Deskripsi menu wajib diisi.',
            'image.image' => 'File foto harus berupa gambar (JPG, PNG, atau WebP).',
            'image.max' => 'Ukuran foto maksimal 2 MB.',
        ]);
    }

    protected function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($name);
        if ($baseSlug === '') {
            $baseSlug = 'menu';
        }

        $slug = $baseSlug;
        $counter = 2;

        while (
            Menu::where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * @return list<string>|null
     */
    protected function parseCsvOptions(?string $raw): ?array
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        $items = array_values(array_filter(array_map('trim', explode(',', $raw))));

        return count($items) > 0 ? $items : null;
    }

    protected function deleteImageIfUnused(string $imagePath, int $currentMenuId): void
    {
        $isUsedElsewhere = Menu::where('image_path', $imagePath)
            ->where('id', '!=', $currentMenuId)
            ->exists();

        if (! $isUsedElsewhere && Storage::disk('public')->exists($imagePath)) {
            Storage::disk('public')->delete($imagePath);
        }
    }
}
