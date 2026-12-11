<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit;
use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::withCount('warungs')->orderBy('name')->get();

        return view('admin.kategori.index', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:categories,name'],
        ]);

        $category = Category::create([
            'name' => $validated['name'],
            'slug' => Category::slugify($validated['name']),
        ]);

        Audit::log('category.created', $category);

        return back()->with('success', "Kategori {$category->name} ditambahkan.");
    }

    public function update(Request $request, Category $category)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:categories,name,'.$category->id],
        ]);

        $category->update([
            'name' => $validated['name'],
            'slug' => Category::slugify($validated['name'], $category->id),
        ]);

        Audit::log('category.updated', $category);

        return back()->with('success', 'Kategori diperbarui.');
    }

    public function destroy(Category $category)
    {
        if ($category->warungs()->count() > 0) {
            return back()->with('error', "Kategori {$category->name} masih dipakai warung. Pindahkan relasinya dulu.");
        }

        Audit::log('category.deleted', $category);
        $category->delete();

        return back()->with('success', 'Kategori dihapus.');
    }
}
