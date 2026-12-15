const themeKey = 'warunghub-theme';

function preferredTheme() {
    const stored = window.localStorage.getItem(themeKey);
    if (stored === 'light' || stored === 'dark') {
        return stored;
    }

    return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
}

function applyTheme(theme) {
    document.documentElement.dataset.theme = theme;
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.setAttribute('aria-pressed', theme === 'dark' ? 'true' : 'false');
        button.setAttribute('aria-label', theme === 'dark' ? 'Aktifkan tema terang' : 'Aktifkan tema gelap');
        button.setAttribute('title', theme === 'dark' ? 'Tema terang' : 'Tema gelap');
    });
}

applyTheme(preferredTheme());

document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-theme-toggle]');
    if (!toggle) {
        return;
    }

    const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    window.localStorage.setItem(themeKey, next);
    applyTheme(next);
});

const signupLink = document.querySelector('[data-signup-link]');
if (signupLink) {
    signupLink.addEventListener('click', (event) => {
        if (!window.confirm('Pendaftaran akun pemilik masih tahap berikutnya. Halaman ini khusus admin internal. Buka login admin?')) {
            event.preventDefault();
        }
    });
}

function setGpsStatus(scope, message, tone = 'info') {
    const status = scope.querySelector('[data-gps-status]');

    if (!status) {
        return;
    }

    status.textContent = message;
    status.style.color = tone === 'bad' ? 'var(--bad)' : tone === 'ok' ? 'var(--ok)' : 'var(--ink-soft)';
}

function withGps(scope, callback) {
    const button = scope.querySelector('[data-gps-button]');

    if (!navigator.geolocation) {
        setGpsStatus(scope, 'Peramban ini tidak mendukung GPS. Coba peramban lain yang punya layanan lokasi.', 'bad');
        return;
    }

    if (button) {
        button.disabled = true;
    }

    setGpsStatus(scope, 'Membaca lokasi perangkat...');

    navigator.geolocation.getCurrentPosition(
        function (position) {
            const parameters = {
                lat: position.coords.latitude.toFixed(8),
                lng: position.coords.longitude.toFixed(8),
            };

            scope.querySelectorAll('[data-gps-keep]').forEach(function (field) {
                if (field.value) {
                    parameters[field.dataset.gpsKeep] = field.value;
                }
            });

            callback(parameters);
        },
        function (error) {
            if (button) {
                button.disabled = false;
            }

            const message = error && error.code === error.PERMISSION_DENIED
                ? 'Izin lokasi ditolak. Warunghub memakai GPS untuk memilih titik antar, jadi hasil tidak bisa ditampilkan tanpa izin lokasi.'
                : 'Lokasi perangkat tidak terbaca. Pastikan GPS aktif lalu coba lagi.';

            setGpsStatus(scope, message, 'bad');
        },
        { enableHighAccuracy: true, timeout: 10000 }
    );
}

function navigateWithGps(baseUrl, parameters) {
    const url = new URL(baseUrl);
    Object.keys(parameters).forEach(function (key) {
        const value = parameters[key];
        if (value !== null && value !== undefined && value !== '') {
            url.searchParams.set(key, value);
        }
    });
    window.location.href = url.toString();
}

document.querySelectorAll('[data-gps-scope="navigate"]').forEach(function (scope) {
    const button = scope.querySelector('[data-gps-button]');

    if (!button) {
        return;
    }

    button.addEventListener('click', function () {
        withGps(scope, function (parameters) {
            const form = scope.closest('form');

            if (form) {
                form.querySelectorAll('input[name], select[name]').forEach(function (field) {
                    if (field.value !== '' && ! (field.name in parameters)) {
                        parameters[field.name] = field.value;
                    }
                });
            }

            if (form?.id === 'form-rekomendasi') {
                parameters.draft = '1';
            }
            const directory = document.getElementById('directory-search');
            if (directory) {
                navigateWithGps(directory.action, {...Object.fromEntries(new FormData(directory)), ...parameters});
                return;
            }
            navigateWithGps(scope.dataset.gpsUrl || window.location.href, parameters);
        });
    });
});

document.querySelectorAll('[data-gps-scope="form"]').forEach(function (scope) {
    const button = scope.querySelector('[data-gps-button]');
    const form = scope.closest('form') || scope.querySelector('form');

    if (!button || !form) {
        return;
    }

    button.addEventListener('click', function () {
        withGps(scope, function (parameters) {
            form.querySelectorAll('input[name="lat"], input[name="lng"]').forEach(function (input) {
                const value = parameters[input.name];
                if (typeof value === 'string') {
                    input.value = value;
                }
            });
            form.submit();
        });
    });
});
