<?php
declare(strict_types=1);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>NutriPack — Kebijakan Privasi &amp; Ketentuan Layanan</title>
    <link rel="icon" type="image/jpeg" href="assets/logo.jpg" />
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: "#ecfdf5",
                            100: "#d1fae5",
                            600: "#059669",
                            700: "#047857",
                            900: "#064e3b",
                        },
                    },
                },
            },
        };
    </script>
</head>
<body class="bg-slate-50 text-slate-800 antialiased">
    <header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-slate-200">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <a href="index.php" class="flex items-center gap-2.5 font-bold text-lg text-brand-900">
                <img src="assets/logo.jpg" alt="Logo NutriPack" class="w-8 h-8 rounded-lg object-cover border border-slate-200" />
                <span>NutriPack</span>
            </a>
            <div class="flex items-center gap-3">
                <a href="index.php" class="text-xs sm:text-sm font-medium text-slate-600 hover:text-brand-700">
                    Kembali ke Beranda
                </a>
                <a href="app/index.php" class="rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-semibold px-3.5 py-2 transition">
                    Aplikasi Mobile
                </a>
            </div>
        </div>
    </header>

    <main class="max-w-4xl mx-auto px-4 sm:px-6 py-10 space-y-8">
        <div class="space-y-2">
            <span class="inline-block rounded-full bg-brand-50 text-brand-700 border border-brand-200 px-3 py-1 text-xs font-semibold">
                Tata Kelola Data &amp; Mitigasi Risiko Hukum
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">
                Kebijakan Privasi &amp; Ketentuan Layanan NutriPack
            </h1>
            <p class="text-sm text-slate-600">
                Dokumen kepatuhan operasional NutriPack sebagai Penyelenggara Sistem Elektronik (PSE) Lingkup Privat sesuai UU PDP No. 27 Tahun 2022.
            </p>
        </div>

        <section class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4 shadow-sm">
            <h2 class="text-lg font-bold text-brand-900">1. Kebijakan Privasi (UU PDP No. 27/2022)</h2>
            <ul class="list-disc pl-5 space-y-2 text-sm text-slate-700 leading-relaxed">
                <li><strong>Persetujuan Eksplisit:</strong> Data fisik (usia, berat, tinggi), kondisi kesehatan (diabetes, hipertensi, kolesterol), alergi, dan alamat pengiriman hanya diproses setelah pengguna memberikan persetujuan eksplisit saat pendaftaran.</li>
                <li><strong>Tujuan Penggunaan Data Kesehatan:</strong> Data kesehatan dan profil nutrisi digunakan secara eksklusif untuk perhitungan BMR/TDEE serta algoritma penyaringan dan rekomendasi menu yang aman.</li>
                <li><strong>Enkripsi &amp; Pembatasan Akses Kurir:</strong> Data alamat pelanggan dilindungi di server dan akses kurir terhadap alamat pengiriman dibatasi hanya ketika status pesanan berada pada fase <em>"sedang dikirim"</em>.</li>
                <li><strong>Data Insight Agregat Anonim:</strong> Kerja sama insight tren konsumsi dengan mitra kesehatan/asuransi hanya menggunakan data agregat yang telah dianonimkan sepenuhnya tanpa identitas pribadi pengguna.</li>
            </ul>
        </section>

        <section class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4 shadow-sm">
            <h2 class="text-lg font-bold text-brand-900">2. Syarat &amp; Ketentuan Layanan (Terms of Service)</h2>
            <ul class="list-disc pl-5 space-y-2 text-sm text-slate-700 leading-relaxed">
                <li><strong>Limitation of Liability (Alergi &amp; Reaksi Makanan):</strong> NutriPack menyediakan pelabelan kandungan alergen secara transparan pada setiap menu dan menyaring menu secara otomatis berdasarkan profil alergi yang diisi pengguna. Pelanggan wajib memastikan keakuratan data alergi di profil; NutriPack membatasi tanggung jawab hukum atas reaksi alergi yang timbul akibat ketidaksesuaian pengisian data oleh pengguna atau kondisi medis khusus di luar informasi yang diberikan.</li>
                <li><strong>Klausul Force Majeure:</strong> NutriPack dibebaskan dari tuntutan ganti rugi atas keterlambatan atau kegagalan pengiriman akibat keadaan kahar (<em>force majeure</em>), termasuk cuaca ekstrem, bencana alam, atau penutupan jalan massal.</li>
                <li><strong>Hak Kekayaan Intelektual:</strong> Merek dagang <strong>NutriPack</strong>, logo, serta aset perangkat lunak dilindungi sesuai pendaftaran merek di DJKI (Kelas 43 jasa boga/katering dan Kelas 9 perangkat lunak).</li>
            </ul>
        </section>
    </main>
</body>
</html>
