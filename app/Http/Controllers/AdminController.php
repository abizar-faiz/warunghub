<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Warung;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    private function authorizeAdmin(): void
    {
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Akses ditolak. Halaman ini khusus untuk Administrator.');
        }
    }

    public function index()
    {
        $this->authorizeAdmin();

        // Urutkan agar status 'pending' (menunggu verifikasi) selalu tampil paling atas
        $warungs = Warung::with(['owner', 'categories', 'deliveryRules', 'menus'])
            ->orderByRaw("FIELD(status, 'pending', 'published', 'suspended', 'draft', 'archived')")
            ->latest()
            ->get();

        $categories = Category::withCount('warungs')
            ->orderBy('category_name')
            ->get();

        $stats = [
            'total' => $warungs->count(),
            'pending' => $warungs->where('status', 'pending')->count(),
            'published' => $warungs->where('status', 'published')->count(),
            'suspended' => $warungs->where('status', 'suspended')->count(),
        ];

        return view('admin.dashboard', compact('warungs', 'categories', 'stats'));
    }

    public function approve(Warung $warung)
    {
        $this->authorizeAdmin();

        $warung->update(['status' => 'published']);

        return back()->with('success', "Warung '{$warung->warung_name}' berhasil diverifikasi dan sekarang tampil di publik.");
    }

    public function reject(Warung $warung)
    {
        $this->authorizeAdmin();

        $warung->update(['status' => 'draft']);

        return back()->with('success', "Pengajuan '{$warung->warung_name}' dikembalikan ke status Draf untuk diperbaiki pemilik.");
    }

    public function suspend(Warung $warung)
    {
        $this->authorizeAdmin();

        $warung->update(['status' => 'suspended']);

        return back()->with('success', "Warung '{$warung->warung_name}' berhasil ditangguhkan dan disembunyikan dari publik.");
    }

    public function storeCategory(Request $request)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'category_name' => 'required|string|max:100|unique:categories,category_name',
        ]);

        Category::create($validated);

        return back()->with('success', "Kategori '{$validated['category_name']}' berhasil ditambahkan.");
    }

    public function updateCategory(Request $request, Category $category)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'category_name' => 'required|string|max:100|unique:categories,category_name,' . $category->id,
        ]);

        $category->update($validated);

        return back()->with('success', 'Nama kategori berhasil diperbarui.');
    }

    public function destroyCategory(Category $category)
    {
        $this->authorizeAdmin();

        if ($category->warungs()->count() > 0) {
            return back()->with('error', "Kategori '{$category->category_name}' tidak dapat dihapus karena masih digunakan oleh warung terdaftar.");
        }

        $category->delete();

        return back()->with('success', 'Kategori berhasil dihapus.');
    }
}