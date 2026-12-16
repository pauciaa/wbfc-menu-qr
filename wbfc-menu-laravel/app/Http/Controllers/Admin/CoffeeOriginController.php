<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\CoffeeOrigin;
use App\Models\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CoffeeOriginController extends Controller
{
    public function index(Request $request): View
    {
        $selectedCategory = trim((string) $request->query('category', ''));
        $keyword = trim((string) $request->query('q', ''));
        $activeTab = trim((string) $request->query('tab', 'menus'));

        $categories = Category::withCount('menus')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $menus = Menu::with(['category', 'coffeeOrigin'])
            ->search($keyword)
            ->when($selectedCategory !== '', function ($query) use ($selectedCategory): void {
                $query->whereHas('category', fn ($q) => $q->where('slug', $selectedCategory));
            })
            ->join('categories', 'menus.category_id', '=', 'categories.id')
            ->select('menus.*')
            ->orderBy('categories.sort_order')
            ->orderBy('menus.name')
            ->paginate(10)
            ->withQueryString();

        $origins = CoffeeOrigin::withCount('menus')
            ->orderBy('name')
            ->get();

        return view('admin.origins.index', [
            'categories' => $categories,
            'menus' => $menus,
            'origins' => $origins,
            'selectedCategory' => $selectedCategory,
            'keyword' => $keyword,
            'activeTab' => $activeTab,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'region' => ['required', 'string', 'max:150'],
            'tasting_notes' => ['required', 'string', 'max:150'],
            'altitude' => ['required', 'string', 'max:80'],
            'process' => ['required', 'string', 'max:100'],
            'story' => ['required', 'string', 'max:2000'],
        ], [
            'name.required' => 'Nama varian kopi Papua wajib diisi.',
            'region.required' => 'Wilayah asal di Papua wajib diisi.',
            'tasting_notes.required' => 'Tasting notes wajib diisi.',
            'altitude.required' => 'Ketinggian tanam (mdpl) wajib diisi.',
            'process.required' => 'Proses pascapanen wajib diisi.',
            'story.required' => 'Cerita asal biji kopi wajib diisi.',
        ]);

        $origin = CoffeeOrigin::create([
            'name' => $validated['name'],
            'slug' => $this->generateUniqueSlug($validated['name']),
            'region' => $validated['region'],
            'tasting_notes' => $validated['tasting_notes'],
            'altitude' => $validated['altitude'],
            'process' => $validated['process'],
            'story' => $validated['story'],
        ]);

        return redirect()
            ->route('admin.origins.index', ['tab' => 'origins'])
            ->with('success', 'Data asal kopi Papua "' . $origin->name . '" berhasil ditambahkan.');
    }

    public function update(Request $request, CoffeeOrigin $origin): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'region' => ['required', 'string', 'max:150'],
            'tasting_notes' => ['required', 'string', 'max:150'],
            'altitude' => ['required', 'string', 'max:80'],
            'process' => ['required', 'string', 'max:100'],
            'story' => ['required', 'string', 'max:2000'],
        ]);

        $slug = $origin->name === $validated['name']
            ? $origin->slug
            : $this->generateUniqueSlug($validated['name'], $origin->id);

        $origin->update([
            'name' => $validated['name'],
            'slug' => $slug,
            'region' => $validated['region'],
            'tasting_notes' => $validated['tasting_notes'],
            'altitude' => $validated['altitude'],
            'process' => $validated['process'],
            'story' => $validated['story'],
        ]);

        return redirect()
            ->route('admin.origins.index', ['tab' => 'origins'])
            ->with('success', 'Data asal kopi Papua "' . $origin->name . '" berhasil diperbarui.');
    }

    public function destroy(CoffeeOrigin $origin): RedirectResponse
    {
        $name = $origin->name;
        $origin->delete();

        return redirect()
            ->route('admin.origins.index', ['tab' => 'origins'])
            ->with('success', 'Data asal kopi Papua "' . $name . '" berhasil dihapus.');
    }

    protected function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($name) ?: 'origin';
        $slug = $baseSlug;
        $counter = 2;

        while (
            CoffeeOrigin::where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}
