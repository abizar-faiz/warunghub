<form method="POST" action="{{ route('password.update') }}" class="grid gap-3">
    @csrf
    @method('PUT')

    <div>
        <label class="field-label" for="current_password">Kata sandi saat ini</label>
        <input class="field" id="current_password" name="current_password" type="password" autocomplete="current-password">
        @error('current_password', 'updatePassword')
            <p class="field-error">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="field-label" for="password">Kata sandi baru</label>
        <input class="field" id="password" name="password" type="password" autocomplete="new-password">
        @error('password', 'updatePassword')
            <p class="field-error">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="field-label" for="password_confirmation">Ulangi kata sandi baru</label>
        <input class="field" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password">
        @error('password_confirmation', 'updatePassword')
            <p class="field-error">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex items-center gap-3">
        <button type="submit" class="btn btn-primary">Perbarui kata sandi</button>
        @if(session('status') === 'password-updated')
            <p class="meta" role="status">Kata sandi diperbarui.</p>
        @endif
    </div>
</form>
