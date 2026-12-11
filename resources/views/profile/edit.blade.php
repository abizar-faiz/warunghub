<x-admin-layout title="Profil admin - Warunghub">
    <header class="pb-6">
        <p class="eyebrow">Akun</p>
        <h1 class="display mt-2 text-3xl">Profil admin</h1>
        <p class="lede mt-2">Ubah nama, email, kata sandi, atau hapus akun. Akun admin disediakan internal, tanpa pendaftaran publik.</p>
    </header>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="panel p-5">
            <h2 class="display text-xl pb-3">Informasi profil</h2>
            <form method="POST" action="{{ route('profile.update') }}" class="grid gap-3">
                @csrf
                @method('PATCH')

                <div>
                    <label class="field-label" for="name">Nama</label>
                    <input class="field" id="name" name="name" value="{{ old('name', $user->name) }}" required autocomplete="name">
                    @error('name')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="field-label" for="email">Email</label>
                    <input class="field" id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="username">
                    @error('email')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <button type="submit" class="btn btn-primary">Simpan profil</button>
                </div>
            </form>
        </section>

        <section class="panel p-5">
            <h2 class="display text-xl pb-3">Ubah kata sandi</h2>
            @include('profile.partials.update-password-form')
        </section>
    </div>

    <section class="panel p-5 mt-6">
        <h2 class="display text-xl pb-3">Hapus akun</h2>
        @include('profile.partials.delete-user-form')
    </section>
</x-admin-layout>
