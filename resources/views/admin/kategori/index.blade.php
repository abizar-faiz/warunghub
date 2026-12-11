<x-admin-layout title="Kategori - Admin Warunghub">
    <header class="pb-6">
        <p class="eyebrow">Data master</p>
        <h1 class="display mt-2 text-3xl">Kategori</h1>
        <p class="lede mt-2">Satu warung bisa memiliki beberapa kategori. Kategori yang masih terpakai tidak bisa dihapus sebelum relasinya dipindahkan.</p>
    </header>

    <form method="POST" action="{{ route('admin.category.store') }}" class="panel p-4" aria-label="Tambah kategori">
        @csrf
        <div class="grid gap-3 sm:grid-cols-[1fr_auto]">
            <div>
                <label class="field-label" for="name">Nama kategori baru</label>
                <input class="field" id="name" name="name" required maxlength="100">
            </div>
            <div class="flex items-end">
                <button type="submit" class="btn btn-primary">Tambah</button>
            </div>
        </div>
    </form>

    <ul class="mt-6 card-grid fixed-2">
        @foreach($categories as $category)
            <li>
                <form method="POST" action="{{ route('admin.category.update', $category) }}" class="flex flex-wrap items-end gap-2">
                    @csrf
                    @method('PATCH')
                    <div class="grow">
                        <label class="field-label" for="name-{{ $category->id }}">Nama</label>
                        <input class="field" id="name-{{ $category->id }}" name="name" value="{{ $category->name }}" required maxlength="100">
                    </div>
                    <button type="submit" class="btn btn-ghost">Simpan</button>
                </form>

                <div class="mt-3 flex items-center justify-between gap-2">
                    <p class="meta">{{ $category->warungs_count }} warung memakai kategori ini</p>
                    <form method="POST" action="{{ route('admin.category.destroy', $category) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-quiet" @disabled($category->warungs_count > 0)>Hapus</button>
                    </form>
                </div>
            </li>
        @endforeach
    </ul>
</x-admin-layout>
