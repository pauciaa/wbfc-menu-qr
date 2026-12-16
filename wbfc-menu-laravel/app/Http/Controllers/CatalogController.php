<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\CoffeeOrigin;
use App\Models\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $keyword = trim((string) $request->query('q', ''));
        $selectedCategory = trim((string) $request->query('category', ''));
        $selectedOrigin = trim((string) $request->query('origin', ''));
        $selectedNote = trim((string) $request->query('tasting_note', ''));
        $stockFilter = trim((string) $request->query('stock', 'all'));

        if ($request->boolean('clear_table')) {
            $customer = session('wbfc_customer', []);
            $customer['table'] = '';
            session(['wbfc_customer' => $customer]);
        }

        $activeTable = $this->sanitizeTable($request->query('table'));

        if ($activeTable !== null) {
            $customer = session('wbfc_customer', [
                'type' => 'new',
                'name' => '',
                'phone' => '',
                'email' => '',
                'table' => '',
            ]);
            $customer['table'] = $activeTable;
            session(['wbfc_customer' => $customer]);
        } else {
            $sessionTable = $this->sanitizeTable(session('wbfc_customer.table'));
            $activeTable = $sessionTable;
        }

        $categories = Category::withCount('menus')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $origins = CoffeeOrigin::withCount('menus')
            ->orderBy('name')
            ->get();

        $tastingNotes = $origins
            ->flatMap(fn (CoffeeOrigin $origin) => $origin->tasting_notes_list)
            ->unique(fn (string $note) => mb_strtolower($note))
            ->sort()
            ->values();

        $menusQuery = Menu::with(['category', 'coffeeOrigin'])
            ->search($keyword)
            ->when($selectedCategory !== '', function ($query) use ($selectedCategory): void {
                $query->whereHas('category', fn ($q) => $q->where('slug', $selectedCategory));
            })
            ->when($selectedOrigin !== '', function ($query) use ($selectedOrigin): void {
                $query->whereHas('coffeeOrigin', fn ($q) => $q->where('slug', $selectedOrigin));
            })
            ->when($selectedNote !== '', function ($query) use ($selectedNote): void {
                $query->where(function ($q) use ($selectedNote): void {
                    $q->whereHas('coffeeOrigin', fn ($oq) => $oq->where('tasting_notes', 'like', '%' . $selectedNote . '%'))
                        ->orWhere('menus.tasting_notes', 'like', '%' . $selectedNote . '%');
                });
            })
            ->when($stockFilter === 'available', fn ($query) => $query->where('menus.is_available', true))
            ->join('categories', 'menus.category_id', '=', 'categories.id')
            ->select('menus.*')
            ->orderBy('categories.sort_order')
            ->orderByDesc('menus.is_available')
            ->orderByDesc('menus.is_recommended')
            ->orderBy('menus.name');

        $menus = $menusQuery->get();

        $hasActiveFilter = $keyword !== ''
            || $selectedCategory !== ''
            || $selectedOrigin !== ''
            || $selectedNote !== ''
            || $stockFilter === 'available';

        $cafePhotos = $this->getCafePhotos();

        // Koleksi Menu Bestseller untuk slider/carousel di Hero Welcome Screen
        $bestsellerMenus = Menu::with(['category', 'coffeeOrigin'])
            ->where('is_available', true)
            ->whereNotNull('image_path')
            ->where(function ($q): void {
                $q->where('badge', 'Best Seller')
                    ->orWhere('badge', 'Signature')
                    ->orWhere('is_recommended', true);
            })
            ->orderByRaw("CASE WHEN badge = 'Best Seller' THEN 0 WHEN badge = 'Signature' THEN 1 WHEN is_recommended = 1 THEN 2 ELSE 3 END")
            ->orderBy('id')
            ->take(6)
            ->get();

        if ($bestsellerMenus->isEmpty()) {
            $bestsellerMenus = Menu::with(['category', 'coffeeOrigin'])
                ->where('is_available', true)
                ->take(4)
                ->get();
        }

        return view('catalog.index', [
            'categories' => $categories,
            'origins' => $origins,
            'tastingNotes' => $tastingNotes,
            'menus' => $menus,
            'keyword' => $keyword,
            'selectedCategory' => $selectedCategory,
            'selectedOrigin' => $selectedOrigin,
            'selectedNote' => $selectedNote,
            'stockFilter' => $stockFilter,
            'activeTable' => $activeTable,
            'hasActiveFilter' => $hasActiveFilter,
            'totalMenusCount' => Menu::count(),
            'availableMenusCount' => Menu::where('is_available', true)->count(),
            'cafePhotos' => $cafePhotos,
            'bestsellerMenus' => $bestsellerMenus,
        ]);
    }

    public function tableRedirect(string $table): RedirectResponse
    {
        $sanitized = $this->sanitizeTable($table);

        return redirect()->route('catalog.index', $sanitized ? ['table' => $sanitized] : []);
    }

    public function show(Request $request, Menu $menu): View
    {
        $menu->load(['category', 'coffeeOrigin']);
        if ($request->boolean('clear_table')) {
            $customer = session('wbfc_customer', []);
            $customer['table'] = '';
            session(['wbfc_customer' => $customer]);
        }

        $activeTable = $this->sanitizeTable($request->query('table'));

        if ($activeTable !== null) {
            $customer = session('wbfc_customer', [
                'type' => 'new',
                'name' => '',
                'phone' => '',
                'email' => '',
                'table' => '',
            ]);
            $customer['table'] = $activeTable;
            session(['wbfc_customer' => $customer]);
        } else {
            $sessionTable = $this->sanitizeTable(session('wbfc_customer.table'));
            $activeTable = $sessionTable;
        }

        $relatedMenus = Menu::with(['category', 'coffeeOrigin'])
            ->where('category_id', $menu->category_id)
            ->where('id', '!=', $menu->id)
            ->orderByDesc('is_available')
            ->orderByDesc('is_recommended')
            ->take(4)
            ->get();

        return view('catalog.show', [
            'menu' => $menu,
            'activeTable' => $activeTable,
            'relatedMenus' => $relatedMenus,
        ]);
    }

    /**
     * Ambil daftar foto kafe dari public/images/Cafe/.
     *
     * @return list<string>
     */
    protected function getCafePhotos(): array
    {
        $dir = public_path('images/Cafe');
        if (! File::isDirectory($dir)) {
            return [];
        }

        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
        $files = collect(File::files($dir))
            ->filter(fn (\SplFileInfo $file) => in_array(strtolower($file->getExtension()), $allowedExt, true))
            ->sortBy(fn (\SplFileInfo $file) => $file->getFilename())
            ->map(fn (\SplFileInfo $file) => 'images/Cafe/' . $file->getFilename())
            ->values()
            ->all();

        return $files;
    }

    protected function sanitizeTable(mixed $raw): ?string
    {
        if (! is_scalar($raw)) {
            return null;
        }

        $clean = preg_replace('/[^A-Za-z0-9\-\s]/', '', trim((string) $raw));
        $clean = mb_substr((string) $clean, 0, 20);

        return $clean !== '' ? $clean : null;
    }
}
