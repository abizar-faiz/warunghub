# PRD Warunghub

**Product Requirements Document | Versi 1.1 | 2 Oktober 2026**

Status: rancangan MVP untuk pengembangan dan validasi produk.

## 1 Ringkasan produk

Warunghub membantu pengguna menemukan makanan dari warung lokal yang sesuai anggaran dan dapat diantar ke lokasi mereka. Pengguna memilih tujuan, waktu layanan, jumlah orang, serta budget total; sistem menampilkan pilihan makan dengan rincian biaya dan alasan kecocokan, kemudian meneruskan pemesanan ke WhatsApp warung.

Dokumen ini menjadi acuan desain, implementasi, dan pengujian. Nilai utama produk adalah menggabungkan informasi area antar yang spesifik, menu harian yang diperbarui, dan perhitungan total biaya yang dapat dijelaskan.

### Masalah dan tujuan

- Informasi menu, harga, ongkir, dan area antar tersebar. Warunghub menyatukannya dalam direktori terstruktur.
- Harga makanan belum menggambarkan total pengeluaran. Warunghub menghitung biaya menu, ongkir, dan biaya wajib yang diketahui.
- Warung terdekat belum tentu melayani lokasi pengguna. Warunghub mencocokkan tujuan dengan cakupan delivery yang dikonfirmasi admin.
- Menu warung dapat berubah setiap hari. Warunghub menampilkan waktu pembaruan dan membatasi masa berlaku informasi.

### Pengguna utama


| Peran | Kebutuhan |
| --- | --- |
| Pengunjung | Anak kos, mahasiswa, pekerja, dan warga yang ingin mencari makanan serta menghubungi warung tanpa login. |
| Admin | Mengelola data warung, lokasi, menu, tarif, jadwal, publikasi, dan verifikasi ketersediaan harian. |
| Pemilik warung | Mendapatkan calon pelanggan dan memberikan pembaruan kepada admin. Akses pemilik langsung direncanakan setelah MVP. |

### Teknologi dan prinsip implementasi

Laravel sebagai backend; Blade, Tailwind CSS, JavaScript, HTML dan CSS untuk antarmuka; MySQL untuk data. Pencocokan menggunakan aturan bisnis dan perhitungan deterministik. Versi dependency ditetapkan dan dikunci saat implementasi dimulai.

### Perubahan dari versi 1.0

Versi 1.1 menambahkan Makan Sesuai Kantong, Bisa Antar ke Kosku, Lauk Hari Ini, serta alasan rekomendasi sebagai P0. Data ongkir diperinci per area; ketersediaan menu memiliki masa berlaku. Langganan mingguan masuk P1. PDF dan Markdown versi ini memiliki isi yang sama.

## 2 Lingkup dan prioritas rilis


| Prioritas | Cakupan |
| --- | --- |
| P0 wajib MVP | Direktori, pencarian nama, filter kategori/lokasi/jenis delivery, detail warung, menu dan harga, WhatsApp, fitur pembeda REC01-REC04, login admin, dashboard, CRUD dan pengelolaan data pendukung, responsif, pencatatan event dasar. |
| P1 berikutnya | Langganan Makan Mingguan, akses pemilik untuk memperbarui menu sendiri, notifikasi permintaan pembaruan, galeri foto, metode pemesanan tambahan, pengajuan warung, analitik admin lebih rinci. |
| Di luar MVP | Akun pelanggan, checkout, pembayaran, transaksi pesanan, stok real time, pelacakan kurir, ulasan, favorit, pencarian radius GPS, AI generatif, dan penggabungan pesanan lintas warung. |

### Empat fitur pembeda dalam MVP


| ID | Fitur | Hasil bagi pengguna |
| --- | --- | --- |
| REC01 | Makan Sesuai Kantong | Pilihan makan sesuai budget total untuk 1-10 orang dengan rincian biaya. |
| REC02 | Bisa Antar ke Kosku | Pencocokan wilayah atau titik tujuan publik seperti kos, kampus, dan perkantoran. |
| REC03 | Lauk Hari Ini | Ketersediaan harian, status habis, waktu pembaruan, dan batas berlaku informasi. |
| REC04 | Alasan rekomendasi | Penjelasan kecocokan budget, cakupan antar, jadwal, dan pembaruan menu. |

### Batasan kerja yang digunakan

- Pengunjung tidak perlu akun. Admin mengelola semua pembaruan pada MVP, termasuk konfirmasi menu melalui komunikasi dengan pemilik.
- Lokasi dipilih manual. Kos dan kampus menggunakan titik tujuan publik terkurasi, tanpa nomor kamar atau alamat pribadi pelanggan.
- Rekomendasi berlaku untuk hari berjalan pada zona waktu wilayah pilot. Pengguna memilih waktu layanan yang diinginkan; ini bukan janji waktu tiba.
- Setiap rekomendasi berasal dari satu warung, menggunakan satu pola makan yang sama untuk seluruh orang. Kombinasi berbeda per orang dapat dikembangkan kemudian.
- Informasi ketersediaan berasal dari konfirmasi terakhir. Stok tidak dipesan atau dikunci oleh aplikasi dan tetap dikonfirmasi lewat WhatsApp.
- Harga dan biaya tidak diketahui tidak boleh dianggap nol. Kandidat yang masih memerlukan konfirmasi biaya ditampilkan terpisah dari hasil sesuai budget.

## 3 Alur dan halaman produk

### Alur utama pengunjung

Buka beranda → pilih wilayah atau titik tujuan → tentukan waktu layanan hari ini → masukkan budget total dan jumlah orang → lihat pilihan beserta biaya dan alasan → buka detail → klik Tanyakan dan Pesan via WhatsApp → tinjau dan kirim pesan sendiri.

### Contoh skenario utama

Pengguna memiliki budget Rp20.000 untuk satu orang dan memilih Kos Melati pada pukul 12.00. Sistem menemukan paket nasi ayam Rp14.000, ongkir Rp3.000, biaya tambahan terkonfirmasi Rp0, serta minimum pembelian Rp10.000. Total estimasi Rp17.000; sisa budget Rp3.000. Menu diperbarui pukul 10.00 dan berlaku sampai pukul 14.00. Warung melayani tujuan tersebut pada pukul 12.00.

Hasil menampilkan rincian, alasan kecocokan, dan waktu pembaruan. Bila ongkir belum diketahui, hasil masuk kelompok Perlu konfirmasi dan tidak diberi label Sesuai budget.

### Alur alternatif direktori

Pengunjung dapat menelusuri daftar warung dengan nama, kategori, wilayah delivery, dan jenis pengantaran tanpa mengisi budget. Data menu yang belum diperbarui tetap informatif, tetapi diberi label dan tidak dimasukkan ke rekomendasi terverifikasi.

### Alur admin

Login → buat draf warung → lengkapi profil, menu, kategori, lokasi, aturan biaya, serta jadwal → validasi → terbitkan → konfirmasi menu harian → pantau data kedaluwarsa → perbarui atau arsipkan.


| Halaman | Komponen utama |
| --- | --- |
| Beranda | Pencarian, input tujuan, waktu hari ini, budget total, jumlah orang, dan akses direktori. |
| Hasil rekomendasi | Pilihan menu, total estimasi, rincian biaya, alasan, waktu pembaruan, serta kelompok Perlu konfirmasi. |
| Daftar warung | Pencarian, filter, kartu warung, jumlah hasil, pagination, dan keadaan kosong. |
| Detail warung | Profil, menu hari ini, harga, alamat, jadwal operasional dan antar, cakupan, tarif, minimum pesanan, kontak. |
| Login dan dashboard | Autentikasi, ringkasan publikasi, menu habis, dan daftar data harian yang perlu diperbarui. |
| Form admin | Warung, kategori, menu, komponen kombinasi, lokasi, cakupan delivery, biaya, jadwal, dan ketersediaan harian. |

### Navigasi saat tidak ada hasil

Tampilkan alasan yang sesuai: tujuan belum dilayani, jadwal tidak cocok, menu belum diperbarui, minimum pembelian belum terpenuhi, atau total melebihi budget. Sediakan aksi ubah waktu, ubah budget, ganti tujuan, reset filter, atau lihat direktori. Sistem tidak mengubah input pengguna secara diam-diam.

## 4 Kebutuhan dasar pengunjung

### PUB01 Daftar warung

Publik hanya melihat warung terbit dengan delivery aktif. Kartu memuat nama, kategori, alamat singkat, ringkasan area antar, serta foto atau placeholder.

**Kriteria penerimaan:** Draf dan arsip tidak muncul. Daftar maksimal 12 kartu per halaman, diurutkan nama A-Z lalu ID. Urutan rekomendasi berbeda dan mengikuti REC04.

### PUB02 Pencarian dan filter

Pencarian menerima sebagian nama warung, tidak membedakan huruf besar-kecil, dan mengabaikan spasi awal/akhir. Filter kategori, tujuan delivery, serta mandiri/pihak ketiga digabungkan dengan AND.

**Kriteria penerimaan:** Kata kunci dan filter tersimpan di URL, bertahan saat pagination, kembali ke halaman pertama saat berubah, dan dapat direset. Tujuan kos/kampus menggunakan ID titik publik, bukan alamat pribadi.

### PUB03 Detail warung dan menu

Detail memuat profil, kategori, alamat fisik, tujuan delivery, jadwal buka dan antar, kontak, minimum pembelian, tarif, biaya wajib, serta menu aktif dalam rupiah. Status ketersediaan mengikuti REC03.

**Kriteria penerimaan:** Draf, arsip, warung delivery nonaktif, dan slug tidak dikenal tidak dapat diakses publik dan menghasilkan 404. Foto kosong memakai placeholder. Menu nonaktif tersembunyi; status habis atau belum diperbarui terlihat jelas.

### PUB04 Pemesanan melalui WhatsApp

Tombol membuka percakapan ke nomor warung. Dari rekomendasi, teks awal mencakup pilihan menu dan jumlah, tujuan publik, waktu layanan, rincian estimasi, serta permintaan konfirmasi ketersediaan dan biaya.

**Kriteria penerimaan:** Nomor sesuai data admin, teks di-encode, dan pengguna mengirim pesan sendiri. Tidak ada transaksi otomatis. Nomor juga dapat disalin. Sebelum membuka tautan, sistem memeriksa ulang data rekomendasi; perubahan harga/status meminta pengguna meninjau hasil baru.

### PUB05 Keadaan kosong dan kegagalan

Sediakan keadaan hasil kosong, input invalid, kegagalan halaman, menu habis, warung tutup, serta data kedaluwarsa. Jadwal tetap ditampilkan ketika warung tutup.

**Kriteria penerimaan:** Biaya kosong tidak tampil sebagai gratis. Tombol kontak umum tetap tersedia untuk warung publik, dengan instruksi mengonfirmasi jadwal. Kegagalan menyimpan input admin atau memuat rekomendasi menampilkan pesan dan aksi coba lagi tanpa hasil sukses palsu.

### Kebutuhan tampilan hasil

Gunakan label Total estimasi, bukan harga final. Label Sesuai budget hanya muncul jika seluruh syarat REC01-REC03 terpenuhi. Label data terkini mencantumkan waktu pembaruan; tidak memakai istilah real time.

## 5 Makan Sesuai Kantong

### REC01 Rekomendasi berdasarkan budget total

Input wajib: budget total rupiah positif, jumlah orang bilangan bulat 1-10, tujuan delivery, dan waktu layanan hari ini. Budget berlaku untuk seluruh orang dalam satu pemesanan, termasuk biaya wajib yang diketahui.

**Kriteria penerimaan:** Semua kandidat berasal dari satu warung. Tampilkan maksimal tiga pilihan terbaik per warung, kemudian pagination 12 pilihan. Input tidak valid ditolak dengan pesan pada kolom terkait.

### Pembentukan pilihan menu

Setiap orang mendapat satu porsi makan. Kandidat berupa satu paket lengkap yang ditandai untuk satu orang, atau kombinasi satu porsi nasi dan satu porsi lauk yang diizinkan admin. Jumlah masing-masing komponen dikalikan jumlah orang. Menu minuman, camilan, lauk saja, dan porsi berbagi tidak dihitung sebagai makan lengkap kecuali disusun sebagai paket satu orang oleh admin.

Sistem hanya menggabungkan menu dari pasangan nasi-lauk yang diizinkan; tidak menambahkan item agar minimum pesanan terpenuhi secara tersembunyi. Untuk MVP, seluruh orang menerima pilihan yang sama. Ketersediaan seluruh komponen wajib memenuhi REC03; jumlah porsi tetap perlu dikonfirmasi warung.

### Aturan perhitungan

**Subtotal makanan = jumlah orang × harga paket per orang**, atau jumlah orang × (harga nasi + harga lauk). Harga berasal dari data aktif saat perhitungan, tanpa diskon atau voucher dinamis.

**Total estimasi = subtotal makanan + ongkir sekali kirim + (biaya kemasan per orang × jumlah orang) + biaya wajib per pesanan.** Semua nilai disimpan sebagai rupiah bulat nonnegatif; harga menu lebih besar dari nol.

Minimum pembelian dibandingkan dengan subtotal makanan sebelum ongkir dan biaya tambahan. Kandidat sesuai budget hanya jika subtotal memenuhi minimum, seluruh biaya diketahui, dan total estimasi tidak lebih besar dari budget. Tampilkan total, estimasi per orang, serta sisa budget; pembulatan tampilan per orang tidak mengubah total.

### Kondisi biaya belum pasti

Tipe ongkir: gratis, tetap, atau konfirmasi. Nilai Rp0 untuk kemasan/biaya lain hanya sah bila admin menandainya terkonfirmasi tidak ada biaya. Jika ada biaya wajib yang belum diketahui atau aturan tarif tidak berlaku pada tujuan/waktu, jangan memasukkan kandidat dalam hasil Sesuai budget. Bila makanan saja sudah melebihi budget, tampilkan alasan tanpa menyebutnya kandidat sesuai budget.

### Contoh pengujian hitungan


| Kasus | Ekspektasi |
| --- | --- |
| 1 orang: menu 14.000 + ongkir 3.000; biaya lain 0; budget 20.000 | Total 17.000; sisa 3.000; lolos jika minimum dan kondisi lain terpenuhi. |
| 2 orang: menu 14.000/orang + ongkir 3.000 + kemasan 1.000/orang | Total 33.000; budget 30.000 tidak lolos; ongkir dihitung satu kali. |
| Subtotal 14.000, minimum 20.000; budget 30.000 | Tidak lolos minimum meski budget cukup. Tidak menambah menu otomatis. |
| Ongkir belum diketahui atau kemasan belum dikonfirmasi | Masuk Perlu konfirmasi jika makanan masih dalam budget; tanpa label Sesuai budget. |

## 6 Cakupan antar dan menu harian

### REC02 Bisa Antar ke Kosku

Pengunjung memilih wilayah terstandar atau titik tujuan publik terkurasi. Admin menetapkan aturan coverage, jenis delivery, jadwal, minimum pembelian, ongkir, biaya tambahan, dan waktu verifikasi untuk setiap cakupan.

**Kriteria penerimaan:** Pilih satu aturan paling spesifik: titik tujuan, lalu kelurahan, kecamatan, kota/kabupaten. Aturan eksplisit tidak dilayani pada tingkat lebih spesifik mengalahkan aturan wilayah di atasnya. Cegah duplikasi aturan pada warung, tujuan, dan jenis delivery yang sama.

Jika tujuan berada di luar cakupan, sistem menyatakan Belum ada layanan terkonfirmasi. Sistem tidak menebak layanan dari jarak atau kesamaan nama. Bila admin mengaktifkan delivery mandiri dan pihak ketiga, masing-masing menjadi opsi terpisah dengan biaya dan jadwalnya sendiri; ongkir dinamis pihak ketiga wajib berstatus konfirmasi.

### Jadwal operasional dan delivery

Waktu pilihan harus berada dalam irisan jam buka dan jam antar. Gunakan zona waktu warung. Rentang waktu bersifat buka inklusif dan tutup eksklusif; jadwal 22.00-02.00 melewati tengah malam. Jadwal 24 jam ditandai khusus, bukan disimpulkan dari jam buka dan tutup yang sama. Pengecualian tutup tanggal tertentu mengalahkan jadwal mingguan.

MVP menerima waktu mulai sekarang sampai sebelum tengah malam lokal, dengan pilihan interval 30 menit; pilihan sekarang menggunakan waktu aktual. Waktu sudah lewat ditolak. Slot menggambarkan waktu layanan yang diminta, bukan estimasi kedatangan atau reservasi pengantaran.

### REC03 Lauk Hari Ini

Admin mengonfirmasi status tersedia/habis untuk menu dan mencatat confirmed_at, valid_from, valid_until, pelaku, serta sumber konfirmasi pemilik. Pembaruan massal hanya untuk menu yang benar-benar diperiksa.

**Kriteria penerimaan:** Menu eligible jika aktif, berstatus tersedia, dan waktu sekarang serta waktu layanan berada dalam masa berlaku. Pada valid_until persis, informasi sudah kedaluwarsa. Masa berlaku maksimal sampai tengah malam lokal; tidak diperpanjang otomatis ke hari berikutnya.

Menu tanpa konfirmasi yang berlaku berlabel Belum diperbarui; menu yang masih berlaku namun habis berlabel Habis. Informasi lama tetap terlihat sebagai catatan terakhir, tetapi tidak digunakan dalam rekomendasi. Memperbarui harga saja tidak memperbarui waktu konfirmasi stok. Perubahan status harus memengaruhi hasil baru dan pemeriksaan sebelum WhatsApp.

### Verifikasi cakupan dan tarif

Usulan batas berlaku verifikasi aturan delivery adalah 30 hari. Aturan yang belum diverifikasi atau lebih lama dari batas tersebut diberi label Perlu konfirmasi dan tidak menghasilkan rekomendasi terverifikasi. Admin harus memverifikasi kembali seluruh biaya wajib dan area layanan; memperbaiki ejaan tidak mereset waktu verifikasi.

## 7 Penjelasan hasil dan fitur berikutnya

### REC04 Rekomendasi dengan alasan

Setiap hasil sesuai budget menyertakan bukti yang dapat dibaca: selisih budget, tujuan yang dilayani, minimum pembelian terpenuhi, waktu layanan cocok, serta waktu konfirmasi menu dan tarif.

**Kriteria penerimaan:** Alasan berasal dari data yang sama dengan perhitungan. Dilarang menampilkan klaim Terbaik, Terdekat, atau stok pasti tanpa dasar. Kandidat yang gagal syarat tidak diberi skor tinggi untuk menutupi kegagalan tersebut.

### Penyaringan dan urutan

Tahap pertama menyaring status warung, cakupan, jadwal, masa berlaku menu, biaya yang diketahui, minimum pembelian, dan budget. Di dalam kelompok lolos, urutkan total estimasi termurah, lalu waktu konfirmasi menu paling baru, nama warung, dan ID kombinasi sebagai pembeda stabil. Untuk kombinasi beberapa komponen, gunakan waktu konfirmasi komponen paling lama.

Jenis delivery yang dipilih pengguna menjadi filter. Bila semua jenis dipilih, hasil menyebutkan jenis delivery secara jelas; dua jenis pada warung yang sama tidak digabung perhitungan biayanya. Kandidat Perlu konfirmasi muncul dalam kelompok terpisah dengan alasan biaya/data yang belum pasti, bukan dicampur dengan hasil terverifikasi.

### Contoh alasan pada kartu

- Total estimasi Rp17.000, masih Rp3.000 di bawah budget.
- Melayani Kos Melati melalui delivery mandiri; minimum pembelian terpenuhi.
- Jadwal buka dan antar mencakup pukul 12.00 yang dipilih.
- Menu dikonfirmasi pukul 10.00, berlaku sampai 14.00; tarif diverifikasi pada tanggal yang ditampilkan.

### Hasil kosong yang dapat ditindaklanjuti

Jika tidak ada kandidat lolos, tampilkan ringkasan sebab dari pemeriksaan kelayakan. Contoh: Ada warung yang melayani tujuanmu, tetapi menu hari ini belum dikonfirmasi. Arahkan pengguna ke direktori atau kontak umum. Jika hanya budget yang menghalangi, boleh tampilkan total estimasi terendah yang tersedia sebagai opsi dengan label Di atas budget dan persetujuan pengguna untuk mengubah budget.

### P1 Langganan Makan Mingguan

Pengembangan selanjutnya memungkinkan pengguna membandingkan paket warung berdasarkan jumlah hari, porsi, variasi menu, jadwal pengantaran, total biaya, dan ketentuan berhenti. Alur awal berupa informasi paket dan pertanyaan lewat WhatsApp. Pembayaran berkala, reservasi stok, penjadwalan transaksi, serta penagihan otomatis memerlukan PRD lanjutan.

### Dampak terhadap lingkup awal

Pencocokan jadwal, pengecualian tutup, wilayah terkurasi, komponen menu, verifikasi biaya, dan konfirmasi harian menjadi kebutuhan P0 karena menentukan kebenaran rekomendasi. Label buka sekarang sebagai fitur direktori terpisah serta akses pemilik penuh tetap dapat menyusul.

## 8 Kebutuhan admin

### ADM01 Akses admin

Login email/kata sandi, akun disediakan internal, tanpa pendaftaran publik. Setiap halaman dan aksi memeriksa autentikasi serta peran admin.

**Kriteria penerimaan:** Tanpa login diarahkan ke login; nonadmin ditolak; logout mengakhiri sesi. Pembatasan percobaan login dan pesan gagal tidak membocorkan akun.

### ADM02 Dashboard

Tampilkan jumlah warung per status, kategori, menu aktif/habis, menu belum diperbarui, dan aturan delivery yang perlu diverifikasi.

**Kriteria penerimaan:** Angka sesuai data dan setiap pintasan membuka daftar terkait. Tidak menampilkan pendapatan atau transaksi yang tidak dicatat aplikasi.

### ADM03 CRUD warung

Buat draf, ubah, terbitkan, nonaktifkan delivery, arsipkan, pulihkan ke draf, dan hapus permanen warung arsip.

**Kriteria penerimaan:** Validasi publikasi wajib. Arsip langsung hilang dari publik. Hapus permanen meminta konfirmasi nama dan menjelaskan data terkait; penghapusan relasi satu transaksi. Log audit dipertahankan tanpa media/kontak yang dihapus.

### ADM04 CRUD kategori

Nama dan slug unik, tanpa subkategori. Satu warung dapat memiliki beberapa kategori.

**Kriteria penerimaan:** Kategori terpakai tidak dapat dihapus sebelum relasi dipindahkan. Warung terbit harus tetap memiliki minimal satu kategori.

### ADM05 CRUD menu dan kombinasi

Kelola harga, foto, status aktif, jenis menu, ukuran porsi, urutan, penanda paket satu orang, serta pasangan nasi-lauk yang diizinkan.

**Kriteria penerimaan:** Harga lebih dari nol. Komponen satu kombinasi wajib milik warung yang sama. Menu aktif terakhir tidak dapat dihapus/nonaktifkan dari warung terbit tanpa kembali ke draf. Menu nonaktif membatalkan kombinasi terkait.

### ADM06 Validasi dan audit perubahan

Daftar mendukung pencarian/status. Kesalahan form per kolom, input valid tetap tersimpan di form, dan perubahan penting memiliki pelaku/waktu.

**Kriteria penerimaan:** Form lama ditolak jika versi data berubah; relasi tidak tersimpan parsial; perubahan terlihat setelah muat ulang dan membatalkan cache terkait.

### ADM07 Cakupan lokasi dan biaya

Kelola master wilayah, titik publik, aturan layanan/tidak dilayani, metode delivery, jadwal, biaya, dan konfirmasi tarif.

**Kriteria penerimaan:** Aturan duplikat ditolak. Titik terhubung ke satu hierarki wilayah. Lokasi terpakai tidak dihapus sebelum relasi ditangani. Admin dapat mencoba kecocokan tujuan sebelum menerbitkan.

### ADM08 Pembaruan harian

Konfirmasi menu tersedia/habis satu per satu atau massal dengan masa berlaku, sumber konfirmasi, dan aksi perpanjangan secara eksplisit.

**Kriteria penerimaan:** Tanggal/jam tidak valid ditolak; perubahan harga tidak memperbarui confirmed_at. Dashboard memisahkan data habis dari data kedaluwarsa.

## 9 Model data konseptual

Rancangan berikut menetapkan tanggung jawab data dan relasi. Detail migration, index, serta nama kolom final ditentukan pada desain teknis tanpa mengubah aturan produk.


| Entitas | Data dan relasi |
| --- | --- |
| User | Nama, email unik, password hash, peran admin; pelaku konfirmasi dan audit. |
| Warung | Nama, slug unik, deskripsi, alamat, location_id, timezone, WhatsApp, foto, status draf/terbit/arsip, delivery_active, verified_at, version, timestamps. |
| Category | Nama dan slug unik; banyak-ke-banyak ke Warung melalui warung_category. |
| Menu | warung_id, nama, deskripsi, harga rupiah, foto, jenis paket/nasi/lauk/lainnya, ukuran porsi, paket_satu_orang, is_active, sort_order. |
| MealCombination | warung_id dan komponen menu. Berupa paket satu orang atau pasangan satu nasi + satu lauk; unik per susunan komponen; seluruh komponen milik warung yang sama. |
| MenuAvailability | menu_id, status tersedia/habis, valid_from, valid_until, confirmed_at, confirmed_by, sumber konfirmasi. Satu periode aktif tanpa tumpang tindih per menu; histori dipertahankan. |
| Location | Kode unik, nama, tipe wilayah, parent_id; hierarki kota/kabupaten, kecamatan, kelurahan. |
| DeliveryDestination | Nama titik publik, tipe kos/kampus/kantor/lainnya, location_id, status aktif; tanpa kamar atau penghuni. |
| DeliveryRule | warung_id, sasaran wilayah atau titik, jenis delivery, dilayani/tidak, minimum_subtotal, tipe/nominal ongkir, kemasan_per_orang, biaya_per_pesanan, status biaya diketahui, verified_at, verified_by, catatan. |
| OperatingHour | warung_id, hari, jam buka/tutup atau 24 jam/libur. Satu interval per hari pada MVP. |
| DeliveryHour | delivery_rule_id, hari dan jam antar, termasuk interval melewati tengah malam. |
| ScheduleException | Warung atau aturan delivery, tanggal lokal, status tutup atau jam pengganti; prioritas di atas jadwal mingguan. |
| ActivityLog | Admin, aksi, jenis/ID entitas, waktu, versi perubahan; tidak memuat password atau isi pesan WhatsApp. |
| AnalyticsEvent | Nama event, ID sesi anonim, waktu, warung/tujuan publik bila perlu, hasil cocok/tidak dan kode alasan. Tidak menyimpan alamat pribadi atau isi pesan. |

### Relasi utama

Warung memiliki banyak Menu, MealCombination, DeliveryRule, dan jadwal. Menu memiliki histori MenuAvailability. DeliveryRule menarget tepat satu Location atau DeliveryDestination dan memiliki jadwal antar. Titik publik berada dalam hierarki Location. Rekomendasi dihitung dari data tersebut dan bukan entitas pesanan.

### Konsistensi saat pembaruan

Perubahan komponen, harga, jadwal, cakupan, atau ketersediaan harus membatalkan hasil cache terkait. Gunakan versi data pada hasil untuk memeriksa ulang sebelum WhatsApp. Proses pengecekan ulang menghitung total dan kelayakan dari satu snapshot data yang konsisten.

## 10 Aturan publikasi dan kualitas produk

### Syarat warung terbit

Wajib memiliki nama, slug, deskripsi, alamat, wilayah, zona waktu, minimal satu kategori, satu menu aktif berharga valid, nomor WhatsApp valid, delivery aktif, satu aturan cakupan dilayani, serta jadwal operasional dan antar tujuh hari dengan minimal satu irisan layanan. Hari libur ditandai eksplisit. Admin menguji kontak sebelum publikasi.

Warung dapat tetap terbit ketika menu harian belum diperbarui atau tarif perlu konfirmasi. Dalam kondisi itu, direktori menampilkan informasi dengan label yang sesuai; warung hanya masuk hasil rekomendasi terverifikasi jika seluruh kriteria REC01-REC04 terpenuhi. Delivery dinonaktifkan mengembalikan status ke draf dan menghapus akses publik.

### Pengelolaan data

Slug tetap ketika nama berubah. Nomor 08 dinormalisasi ke 628 untuk tautan WhatsApp. Admin memastikan izin penayangan foto/kontak, memeriksa profil minimal setiap 30 hari, dan mengarsipkan kontak tidak valid. Master lokasi memakai nama serta hierarki terstandar; sistem tidak menyimpan detail penghuni kos.


| Area | Kriteria penerimaan |
| --- | --- |
| Responsif | Halaman publik dan admin dapat dipakai pada lebar 360, 768, dan 1440 piksel tanpa scroll horizontal halaman; rincian biaya tetap mudah dibaca. |
| Aksesibilitas | Navigasi keyboard, fokus terlihat, label form, pesan kesalahan terbaca, alt text informatif, dan kontras teks normal minimal 4,5:1. Status tidak hanya dibedakan warna. |
| Performa | Target usulan p95 server daftar/detail/pencarian ≤ 800 ms, rekomendasi ≤ 1,5 detik pada 1.000 warung, 10.000 menu, 20.000 kombinasi, dan 20 pengguna bersamaan di staging. Target LCP ≤ 2,5 detik pada profil mobile yang ditetapkan sebelum UAT. |
| Keamanan | HTTPS, proteksi CSRF, output escaping, validasi server, otorisasi tiap aksi, password hash, pembatasan login. Upload JPG/PNG/WebP maksimal 2 MB dengan pemeriksaan tipe/isi; SVG ditolak. |
| Ketepatan waktu | Timestamp disimpan konsisten dan ditampilkan dalam zona waktu warung. Masa berlaku diperiksa saat permintaan meski scheduler gagal; cache tidak melampaui masa berlaku atau perubahan jadwal terdekat. |
| Pemulihan | Backup database/media harian; usulan retensi 7 hari, kehilangan data maksimal 24 jam, pemulihan 1 hari kerja. Uji restore sebelum rilis. |
| Kompatibilitas | Uji Chrome, Firefox, Edge, Safari versi stabil saat UAT, Chrome Android, dan Safari iOS. Nomor tetap bisa disalin tanpa WhatsApp. |
| Pemeliharaan | Migration, seed pengembangan terpisah, konfigurasi environment, logging tanpa rahasia, panduan instalasi, backup, dan pembaruan data. |

## 11 Pengukuran dan pengujian penerimaan

### Metrik pilot

Target berikut merupakan usulan untuk 30 hari pertama setelah rilis. Baseline, kapasitas admin, dan batas operasional ditinjau setelah pilot satu wilayah.


| Metrik | Definisi atau target awal |
| --- | --- |
| Kelengkapan | 100% warung terbit memenuhi validasi; sedikitnya 20 warung terverifikasi untuk pilot. |
| Menu terkini | Usulan ≥ 80% warung pilot yang sedang buka memiliki minimal satu pilihan makan dengan konfirmasi menu yang berlaku. |
| Keberhasilan tugas | Sedikitnya 8 dari 10 peserta menemukan pilihan sesuai budget/tujuan/waktu dan membuka kontak dalam 2 menit pada skenario dengan data yang mendukung. |
| Rasio kontak | Sesi detail atau rekomendasi dengan klik WhatsApp ÷ seluruh sesi detail atau rekomendasi; usulan ≥ 15%. Klik bukan bukti pesanan berhasil. |
| Hasil kosong | Permintaan rekomendasi valid tanpa kandidat lolos ÷ seluruh permintaan valid; pecah menurut kode alasan untuk evaluasi cakupan dan data. |
| Akurasi biaya | 100% kasus uji hitungan dan klasifikasi biaya diketahui/tidak diketahui lulus sebelum rilis. |

### Event analitik

Catat search_submitted, filter_applied, recommendation_requested, recommendation_shown, no_match, warung_viewed, dan whatsapp_clicked. Gunakan ID sesi anonim, ID warung/titik publik, bucket budget, jumlah orang, dan kode alasan. Jangan mencatat isi pesan, nomor pelanggan, alamat pribadi, atau kata kunci mentah. Usulan retensi 90 hari; akses terbatas admin.

### Skenario UAT wajib

- PUB01-PUB05: cari nama parsial, gabungkan filter, pagination, detail, kontak benar, hasil kosong, 404, foto hilang, dan WhatsApp tanpa kirim otomatis.
- REC01: total sama persis budget lolos; lebih Rp1 tidak lolos; minimum subtotal gagal; biaya kemasan per orang; ongkir sekali; jumlah 0/11 ditolak; ongkir tidak diketahui tidak mendapat label sesuai budget.
- REC02: titik dilayani, di luar cakupan, penolakan titik mengalahkan wilayah, tarif spesifik mengalahkan umum, metode delivery terpisah, serta aturan verifikasi kedaluwarsa.
- REC03: menu tersedia, habis, belum diperbarui, tepat waktu expiry, komponen nasi/lauk kedaluwarsa, pembaruan harga tidak mereset konfirmasi, serta jadwal 22.00-02.00 dan pengecualian tutup.
- REC04: alasan sesuai data, urutan stabil, hasil di atas budget terpisah, waktu lampau ditolak, dan perubahan harga/status sebelum WhatsApp memicu peninjauan ulang.
- ADM01-ADM08: publikasi lengkap/tidak lengkap, otorisasi, logout, upload, kategori terpakai, menu terakhir, hapus arsip, duplikasi area, konflik edit, dan konsistensi pembaruan massal.

## 12 Rencana rilis dan dokumentasi


| Tahap | Hasil dan syarat selesai |
| --- | --- |
| 1 Fondasi | Tetapkan wilayah pilot, wireframe, aturan biaya/porsi/waktu; setup Laravel/MySQL, autentikasi admin, migration dan seed. |
| 2 Data dan admin | CRUD dasar, lokasi publik, cakupan dan biaya, jadwal, kombinasi menu, konfirmasi harian, validasi dan audit. |
| 3 Direktori dan rekomendasi | Alur publik, PUB01-PUB05 dan REC01-REC04, rincian biaya, alasan, revalidasi WhatsApp, tampilan mobile, event dasar. |
| 4 UAT dan pilot | Uji fungsi, akses, performa, pemulihan; isi data terverifikasi; latih admin dan jalankan pilot satu wilayah. |

Durasi dan tanggal peluncuran ditetapkan berdasarkan kapasitas tim serta desain yang disepakati. ID kebutuhan menjadi rujukan tiket implementasi dan bukti pengujian.

### Kriteria siap rilis

Seluruh P0 dan UAT lulus; tidak ada bug kritis/tinggi terbuka; target performa disepakati dan hasil uji dicatat; kontak pilot diuji; data biaya wajib dinyatakan diketahui atau perlu konfirmasi; pemulihan backup berhasil; dokumentasi tersedia; penanggung jawab data harian ditetapkan.

### Risiko dan mitigasi

- Admin kewalahan memperbarui menu: mulai dengan warung dan jam pilot terbatas, sediakan konfirmasi massal, ukur waktu pengelolaan, lalu evaluasi akses pemilik pada P1.
- Harga/stock berubah setelah konfirmasi: masa berlaku, label estimasi, pengecekan ulang sebelum WhatsApp, dan konfirmasi akhir ke warung.
- Area dan tarif tidak akurat: titik publik terkurasi, aturan prioritas eksplisit, riwayat verifikasi, serta pemisahan hasil perlu konfirmasi.
- Kombinasi terlalu banyak: gunakan pasangan yang diizinkan admin, penyaringan awal, index, pagination, dan cache dengan masa berlaku aman.
- Cakupan pilot tipis: batasi wilayah awal dan lengkapi data sebelum promosi; pantau alasan hasil kosong.

### Dokumentasi pengembangan untuk persiapan HKI

Siapkan deskripsi program dan pembeda yang benar-benar diimplementasikan, dokumentasi alur, tangkapan layar versi rilis, panduan penggunaan, kode sumber yang dikembangkan, riwayat versi, nama serta kontribusi pengembang, dan daftar dependency/aset beserta lisensinya. Pisahkan rancangan yang belum dibuat dari kemampuan versi rilis. Dokumen ini tidak menyatakan fitur belum pernah ada atau menjamin hasil permohonan HKI.

### Keputusan sebelum implementasi

Tetapkan wilayah dan zona waktu pilot; daftar titik publik; siapa admin/verifikator; cara memperoleh pembaruan pemilik; biaya wajib yang berlaku; kombinasi dan definisi porsi; batas verifikasi 30 hari; hosting, anggaran, profil uji, serta target metrik. Seluruh nilai usulan pada PRD ini berlaku sebagai dasar rancangan sampai keputusan final dicatat.
