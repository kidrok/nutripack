<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

$pdo = getDbConnection();

$stmt = $pdo->query( 'SELECT id, code, name, segment, duration_days,
meals_per_day, price_idr, description FROM packages WHERE is_active = 1 ORDER BY
id ASC' ); $packages = $stmt->fetchAll(); $appUrl = 'app/index.php'; ?>
<!doctype html>
<html lang="id" class="scroll-smooth">
    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title>
            NutriPack — Ahli Gizi Digital dalam Bentuk Makanan Siap Santap
        </title>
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
        <!-- Navbar Responsif -->
        <header
            class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-slate-200"
        >
            <div
                class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between"
            >
                <a
                    href="#profil"
                    class="flex items-center gap-2.5 font-bold text-xl text-brand-900"
                >
                    <span
                        class="w-8 h-8 rounded-lg bg-brand-600 text-white flex items-center justify-center text-sm font-extrabold"
                        >N</span
                    >
                    <span>NutriPack</span>
                </a>

                <nav
                    class="hidden md:flex items-center gap-7 text-sm font-medium text-slate-600"
                >
                    <a href="#profil" class="hover:text-brand-700 transition"
                        >Profil</a
                    >
                    <a href="#layanan" class="hover:text-brand-700 transition"
                        >Layanan</a
                    >
                    <a href="#paket" class="hover:text-brand-700 transition"
                        >Paket</a
                    >
                    <a href="#kepatuhan" class="hover:text-brand-700 transition"
                        >Kualitas &amp; Privasi</a
                    >
                </nav>

                <a
                    href="<?= htmlspecialchars($appUrl, ENT_QUOTES, 'UTF-8') ?>"
                    class="inline-flex items-center justify-center rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-sm font-semibold px-4 py-2 transition shadow-sm"
                >
                    Buka Aplikasi Mobile
                </a>
            </div>
        </header>

        <!-- Hero & Profil Perusahaan -->
        <section id="profil" class="bg-white border-b border-slate-200">
            <div
                class="max-w-6xl mx-auto px-4 sm:px-6 py-14 lg:py-20 grid grid-cols-1 lg:grid-cols-12 gap-10 items-center"
            >
                <div class="lg:col-span-7 space-y-5">
                    <span
                        class="inline-block rounded-full bg-brand-50 text-brand-700 border border-brand-200 px-3.5 py-1 text-xs font-semibold tracking-wide"
                    >
                        Cloud Kitchen Gizi Terukur &amp; Personalisasi
                    </span>
                    <h1
                        class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-slate-900 leading-tight"
                    >
                        Ahli Gizi Digital dalam Bentuk Makanan Siap Santap
                    </h1>
                    <p
                        class="text-base sm:text-lg text-slate-600 leading-relaxed"
                    >
                        <strong>NutriPack</strong> adalah bisnis
                        <em>cloud kitchen</em> berbasis langganan yang
                        menyediakan paket makanan bernutrisi terukur untuk
                        konsumen individu (<strong>B2C</strong>) serta katering
                        harian kantor dan pabrik (<strong>B2B</strong>). Melalui
                        aplikasi mobile, kebutuhan kalori (BMR &amp; TDEE),
                        alergi, dan komposisi makanan diatur secara personal dan
                        terstandarisasi.
                    </p>

                    <div class="pt-2 flex flex-col sm:flex-row gap-3">
                        <a
                            href="<?= htmlspecialchars($appUrl, ENT_QUOTES, 'UTF-8') ?>"
                            class="inline-flex items-center justify-center rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold px-6 py-3.5 text-sm sm:text-base transition shadow-sm"
                        >
                            Mulai Langganan di Aplikasi
                        </a>
                        <a
                            href="#paket"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-300 hover:border-slate-400 bg-white text-slate-700 font-semibold px-6 py-3.5 text-sm sm:text-base transition"
                        >
                            Lihat Pilihan Paket
                        </a>
                    </div>
                </div>

                <div
                    class="lg:col-span-5 bg-brand-900 text-white rounded-2xl p-6 sm:p-8 space-y-5 shadow-md"
                >
                    <h2 class="text-lg font-bold text-brand-100">
                        Mengapa NutriPack Berbeda?
                    </h2>
                    <ul class="space-y-4 text-sm text-slate-100">
                        <li class="flex gap-3">
                            <span
                                class="mt-0.5 h-5 w-5 rounded-full bg-brand-600 flex items-center justify-center text-xs font-bold shrink-0"
                                >1</span
                            >
                            <div>
                                <p class="font-semibold text-white">
                                    Personalisasi BMR, TDEE &amp; Alergen
                                </p>
                                <p class="text-brand-100/80 text-xs mt-0.5">
                                    Komposisi menu menyesuaikan kebutuhan kalori
                                    harian dan menyaring bahan pemicu alergi.
                                </p>
                            </div>
                        </li>
                        <li class="flex gap-3">
                            <span
                                class="mt-0.5 h-5 w-5 rounded-full bg-brand-600 flex items-center justify-center text-xs font-bold shrink-0"
                                >2</span
                            >
                            <div>
                                <p class="font-semibold text-white">
                                    Produksi Cloud Kitchen Terpusat
                                </p>
                                <p class="text-brand-100/80 text-xs mt-0.5">
                                    Resep terstandarisasi dengan jalur terpisah
                                    untuk pesanan B2C dan pengiriman terjadwal
                                    B2B.
                                </p>
                            </div>
                        </li>
                        <li class="flex gap-3">
                            <span
                                class="mt-0.5 h-5 w-5 rounded-full bg-brand-600 flex items-center justify-center text-xs font-bold shrink-0"
                                >3</span
                            >
                            <div>
                                <p class="font-semibold text-white">
                                    Tata Kelola Data Sesuai UU PDP
                                </p>
                                <p class="text-brand-100/80 text-xs mt-0.5">
                                    Persetujuan eksplisit pengguna serta
                                    pembatasan akses data alamat saat pengiriman
                                    berlangsung.
                                </p>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </section>

        <!-- Layanan yang Disediakan -->
        <section
            id="layanan"
            class="py-14 lg:py-20 max-w-6xl mx-auto px-4 sm:px-6"
        >
            <div class="max-w-2xl mb-10">
                <h2 class="text-2xl sm:text-3xl font-bold text-slate-900">
                    Layanan NutriPack
                </h2>
                <p class="text-slate-600 mt-2 text-sm sm:text-base">
                    Dirancang untuk memenuhi kebutuhan makan sehat individu
                    maupun pasokan katering rutin skala perusahaan.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <div
                    class="bg-white rounded-xl border border-slate-200 p-6 space-y-2"
                >
                    <span
                        class="text-xs font-bold uppercase tracking-wider text-brand-700"
                        >B2C Subscription</span
                    >
                    <h3 class="text-lg font-bold text-slate-900">
                        Langganan Individu
                    </h3>
                    <p class="text-sm text-slate-600">
                        Paket makanan sehat harian, mingguan, atau bulanan
                        dengan komposisi makro dan alergen yang dapat
                        disesuaikan di aplikasi.
                    </p>
                </div>

                <div
                    class="bg-white rounded-xl border border-slate-200 p-6 space-y-2"
                >
                    <span
                        class="text-xs font-bold uppercase tracking-wider text-brand-700"
                        >B2B Contract</span
                    >
                    <h3 class="text-lg font-bold text-slate-900">
                        Katering Kantor &amp; Pabrik
                    </h3>
                    <p class="text-sm text-slate-600">
                        Pasokan makan siang massal terjadwal tepat waktu dengan
                        opsi multi-menu untuk mendukung produktivitas dan
                        kesejahteraan karyawan.
                    </p>
                </div>

                <div
                    class="bg-white rounded-xl border border-slate-200 p-6 space-y-2"
                >
                    <span
                        class="text-xs font-bold uppercase tracking-wider text-brand-700"
                        >Personal Nutrition</span
                    >
                    <h3 class="text-lg font-bold text-slate-900">
                        Konsultasi &amp; Target Gizi
                    </h3>
                    <p class="text-sm text-slate-600">
                        Perhitungan BMR dan TDEE berbasis profil fisik dan
                        tujuan diet untuk membantu menjaga berat badan maupun
                        kondisi tertentu.
                    </p>
                </div>

                <div
                    class="bg-white rounded-xl border border-slate-200 p-6 space-y-2"
                >
                    <span
                        class="text-xs font-bold uppercase tracking-wider text-brand-700"
                        >Add-On Sehat</span
                    >
                    <h3 class="text-lg font-bold text-slate-900">
                        Camilan &amp; Produk Pendukung
                    </h3>
                    <p class="text-sm text-slate-600">
                        Pilihan tambahan camilan sehat dan minuman fungsional
                        yang selaras dengan profil nutrisi pelanggan.
                    </p>
                </div>
            </div>
        </section>

        <!-- Daftar Paket (Dari Database) -->
        <section
            id="paket"
            class="py-14 lg:py-20 bg-white border-y border-slate-200"
        >
            <div class="max-w-6xl mx-auto px-4 sm:px-6">
                <div
                    class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10"
                >
                    <div>
                        <h2
                            class="text-2xl sm:text-3xl font-bold text-slate-900"
                        >
                            Pilihan Paket
                        </h2>
                        <p class="text-slate-600 mt-2 text-sm sm:text-base">
                            Daftar paket aktif dari sistem NutriPack. Pemilihan
                            paket, pengisian data BMR/TDEE, dan pengaturan
                            komposisi makanan dilakukan langsung di aplikasi
                            mobile.
                        </p>
                    </div>
                    <a
                        href="<?= htmlspecialchars($appUrl, ENT_QUOTES, 'UTF-8') ?>"
                        class="text-sm font-semibold text-brand-700 hover:text-brand-900 underline underline-offset-4 shrink-0"
                    >
                        Masuk ke Aplikasi untuk Memilih &rarr;
                    </a>
                </div>

                <?php if (empty($packages)): ?>
                <div
                    class="rounded-xl border border-amber-200 bg-amber-50 p-6 text-sm text-amber-900"
                >
                    Belum ada data paket aktif di database
                    <code>nutripack_db</code>. Jalankan skrip
                    <code>database/nutripack_db.sql</code> terlebih dahulu.
                </div>
                <?php else: ?>
                <div
                    class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6"
                >
                    <?php foreach ($packages as $pkg): ?>
                    <article
                        class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-slate-50 p-6 hover:border-brand-600 transition"
                    >
                        <div class="space-y-3">
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <span
                                    class="inline-block rounded-md bg-brand-100 text-brand-900 text-xs font-bold px-2.5 py-1"
                                >
                                    <?= htmlspecialchars((string)
                                    $pkg['segment'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <span
                                    class="text-xs font-medium text-slate-500"
                                >
                                    <?= (int) $pkg['duration_days'] ?> Hari
                                    &bull; <?= (int) $pkg['meals_per_day'] ?>x
                                    Makan/Hari
                                </span>
                            </div>

                            <h3 class="text-lg font-bold text-slate-900">
                                <?= htmlspecialchars((string) $pkg['name'],
                                ENT_QUOTES, 'UTF-8') ?>
                            </h3>

                            <p class="text-2xl font-extrabold text-brand-700">
                                Rp <?= number_format((int) $pkg['price_idr'], 0,
                                ',', '.') ?> <?php if ($pkg['segment'] ===
                                'B2B'): ?>
                                <span class="text-xs font-normal text-slate-500"
                                    >/ porsi</span
                                >
                                <?php endif; ?>
                            </p>

                            <p class="text-sm text-slate-600 leading-relaxed">
                                <?= htmlspecialchars((string)
                                $pkg['description'], ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        </div>

                        <div class="mt-6 pt-4 border-t border-slate-200">
                            <a
                                href="<?= htmlspecialchars($appUrl, ENT_QUOTES, 'UTF-8') ?>"
                                class="w-full inline-flex items-center justify-center rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-sm font-semibold py-2.5 px-4 transition"
                            >
                                Mulai Langganan di Aplikasi
                            </a>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Sertifikasi, Legalitas & Privasi -->
        <section
            id="kepatuhan"
            class="py-14 lg:py-16 max-w-6xl mx-auto px-4 sm:px-6"
        >
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 text-sm">
                <div class="bg-white rounded-xl border border-slate-200 p-5">
                    <p class="font-bold text-slate-900">
                        Higiene &amp; Kehalalan
                    </p>
                    <p class="text-slate-600 mt-1">
                        Komitmen standar Laik Higiene Sanitasi Jasaboga dan
                        Sertifikasi Halal BPJPH pada dapur produksi terpusat.
                    </p>
                </div>
                <div class="bg-white rounded-xl border border-slate-200 p-5">
                    <p class="font-bold text-slate-900">
                        Badan Usaha &amp; KBLI
                    </p>
                    <p class="text-slate-600 mt-1">
                        Beroperasi sebagai PT dengan payung aktivitas jasa
                        boga/katering (KBLI 56290) dan platform digital
                        komersial (KBLI 63122).
                    </p>
                </div>
                <div class="bg-white rounded-xl border border-slate-200 p-5">
                    <p class="font-bold text-slate-900">
                        Kepatuhan UU PDP &amp; PSE
                    </p>
                    <p class="text-slate-600 mt-1">
                        Data profil kesehatan dan alamat diproses dengan
                        persetujuan eksplisit serta kontrol akses yang terukur.
                    </p>
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer class="bg-slate-900 text-slate-300 py-8 text-sm">
            <div
                class="max-w-6xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-4"
            >
                <p>
                    &copy; <?= date('Y') ?> NutriPack. Seluruh hak cipta
                    dilindungi.
                </p>
                <a
                    href="<?= htmlspecialchars($appUrl, ENT_QUOTES, 'UTF-8') ?>"
                    class="text-brand-100 hover:text-white font-semibold transition"
                >
                    Lanjut ke Aplikasi Mobile NutriPack &rarr;
                </a>
            </div>
        </footer>
    </body>
</html>
