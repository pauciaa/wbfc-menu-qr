<?php

namespace App\Providers;

use App\Models\StoreSetting;
use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureMysqlFallback();

        Paginator::useBootstrapFive();

        View::composer('*', function ($view): void {
            $nowWib = Carbon::now('Asia/Jakarta');
            $hour = (int) $nowWib->format('H');
            $isOpen = $hour >= 7 && $hour < 22;

            $cart = session('wbfc_cart', []);
            $cartCount = 0;
            $cartSubtotal = 0;
            foreach ($cart as $item) {
                $qty = (int) ($item['quantity'] ?? 0);
                $cartCount += $qty;
                $cartSubtotal += $qty * (int) ($item['unit_price'] ?? 0);
            }

            $ppn = StoreSetting::ppnConfig();

            $cafeGalleryPhotos = [];
            $cafeDir = public_path('images/Cafe');
            if (File::isDirectory($cafeDir)) {
                $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
                $cafeGalleryPhotos = collect(File::files($cafeDir))
                    ->filter(fn (\SplFileInfo $file) => in_array(strtolower($file->getExtension()), $allowedExt, true))
                    ->sortBy(fn (\SplFileInfo $file) => $file->getFilename())
                    ->map(fn (\SplFileInfo $file) => [
                        'filename' => $file->getFilename(),
                        'path' => 'images/Cafe/' . $file->getFilename(),
                        'url' => asset('images/Cafe/' . $file->getFilename()),
                    ])
                    ->values()
                    ->all();
            }

            $view->with('cafeInfo', [
                'name' => 'Waanal Brothers Food & Coffee',
                'short_name' => 'WB Food & Coffee',
                'address' => 'Jl. Batununggal Indah I No. 66, Bandung',
                'full_address' => 'Jl. Batununggal Indah I No. 66, Mengger, Kec. Bandung Kidul, Kota Bandung, Jawa Barat 40267',
                'operational_days' => 'Senin – Minggu',
                'operational_hours' => '07.00 – 22.00 WIB',
                'phone' => '0889-7116-9095',
                'instagram' => '@wb.foodcoffee',
                'is_open' => $isOpen,
                'status_label' => $isOpen ? 'Buka Sekarang' : 'Tutup Sementara',
                'current_time_wib' => $nowWib->format('H:i') . ' WIB',
            ])->with('cafeGalleryPhotos', $cafeGalleryPhotos)->with('ppnConfig', [
                'enabled' => $ppn['enabled'],
                'rate' => $ppn['rate'],
                'formatted_rate' => StoreSetting::formatRate($ppn['rate']),
            ])->with('cartSummary', [
                'count' => $cartCount,
                'subtotal' => $cartSubtotal,
            ])->with('cartItems', array_values($cart))->with('orderCustomer', session('wbfc_customer', [
                'type' => 'new',
                'name' => '',
                'phone' => '',
                'email' => '',
                'table' => '',
            ]));
        });
    }

    /**
     * Automatically fall back to SQLite when MySQL is configured but not active locally.
     */
    protected function configureMysqlFallback(): void
    {
        if ($this->app->runningUnitTests()) {
            return;
        }

        if (config('database.default') !== 'mysql' || ! filter_var(env('DB_FALLBACK_SQLITE', true), FILTER_VALIDATE_BOOLEAN)) {
            return;
        }

        $host = (string) config('database.connections.mysql.host', '127.0.0.1');
        $port = (int) config('database.connections.mysql.port', 3306);

        $connection = @fsockopen($host, $port, $errno, $errstr, 0.35);

        if ($connection) {
            fclose($connection);
            return;
        }

        $sqlitePath = database_path('database.sqlite');
        if (! file_exists($sqlitePath)) {
            @touch($sqlitePath);
        }

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => $sqlitePath,
        ]);
    }
}
