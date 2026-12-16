<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CafeGalleryController extends Controller
{
    public function index(): View
    {
        $dir = public_path('images/Cafe');
        File::ensureDirectoryExists($dir);

        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
        $photos = collect(File::files($dir))
            ->filter(fn (\SplFileInfo $file) => in_array(strtolower($file->getExtension()), $allowedExt, true))
            ->sortByDesc(fn (\SplFileInfo $file) => $file->getMTime())
            ->map(fn (\SplFileInfo $file) => [
                'filename' => $file->getFilename(),
                'url' => asset('images/Cafe/' . $file->getFilename()),
                'size_kb' => round($file->getSize() / 1024, 1),
                'modified' => date('d M Y H:i', $file->getMTime()),
            ])
            ->values()
            ->all();

        return view('admin.gallery.index', [
            'photos' => $photos,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'photos' => ['required', 'array', 'min:1', 'max:15'],
            'photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'photos.required' => 'Pilih minimal satu foto suasana kafe untuk diunggah.',
            'photos.*.image' => 'Setiap file harus berupa gambar (JPG, PNG, atau WebP).',
            'photos.*.mimes' => 'Format gambar yang didukung: JPG, JPEG, PNG, dan WebP.',
            'photos.*.max' => 'Ukuran maksimal tiap foto adalah 5 MB.',
        ]);

        $dir = public_path('images/Cafe');
        File::ensureDirectoryExists($dir);

        $uploadedCount = 0;
        foreach ($request->file('photos', []) as $file) {
            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $filename = 'cafe-' . now('Asia/Jakarta')->format('Ymd-His') . '-' . Str::lower(Str::random(5)) . '.' . $ext;
            $file->move($dir, $filename);
            $uploadedCount++;
        }

        return redirect()
            ->route('admin.gallery.index')
            ->with('success', $uploadedCount . ' foto suasana kafe berhasil diunggah dan langsung tampil di galeri pelanggan.');
    }

    public function destroy(string $filename): RedirectResponse
    {
        $safeName = basename($filename);
        if ($safeName === '' || $safeName !== $filename || str_contains($safeName, '..')) {
            return redirect()
                ->route('admin.gallery.index')
                ->with('error', 'Nama file foto tidak valid.');
        }

        $targetPath = public_path('images/Cafe' . DIRECTORY_SEPARATOR . $safeName);
        if (! File::exists($targetPath) || ! File::isFile($targetPath)) {
            return redirect()
                ->route('admin.gallery.index')
                ->with('error', 'Foto tidak ditemukan.');
        }

        File::delete($targetPath);

        return redirect()
            ->route('admin.gallery.index')
            ->with('success', 'Foto "' . $safeName . '" berhasil dihapus dari Galeri Kafe.');
    }
}
