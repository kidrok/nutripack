<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

$pdo = getDbConnection();

$b2bSuccess = '';
$b2bError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_type'] ?? '') === 'b2b_inquiry') {
    $companyName = trim((string) ($_POST['company_name'] ?? ''));
    $picName = trim((string) ($_POST['pic_name'] ?? ''));
    $contactEmail = trim((string) ($_POST['contact_email'] ?? ''));
    $contactPhone = trim((string) ($_POST['contact_phone'] ?? ''));
    $estimatedPortions = (int) ($_POST['estimated_portions'] ?? 0);
    $menuOptions = isset($_POST['menu_options']) && is_array($_POST['menu_options'])
        ? array_values(array_map('strval', $_POST['menu_options']))
        : [];
    $notesRaw = trim((string) ($_POST['notes'] ?? ''));

    if ($companyName === '' || $picName === '' || $contactEmail === '' || $contactPhone === '' || $estimatedPortions < 10) {
        $b2bError = 'Lengkapi nama perusahaan, PIC, kontak, dan estimasi porsi harian (minimal 10 porsi).';
    } elseif (!filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
        $b2bError = 'Format email kontak B2B tidak valid.';
    } else {
        $menuNote = !empty($menuOptions) ? 'Opsi Multi-Menu: ' . implode(', ', $menuOptions) . '. ' : '';
        $fullNotes = trim($menuNote . $notesRaw);

        $stmtB2b = $pdo->prepare(
            'INSERT INTO b2b_inquiries (company_name, pic_name, contact_email, contact_phone, estimated_portions, notes)
             VALUES (:company_name, :pic_name, :contact_email, :contact_phone, :estimated_portions, :notes)'
        );
        $stmtB2b->execute([
            'company_name' => $companyName,
            'pic_name' => $picName,
            'contact_email' => $contactEmail,
            'contact_phone' => $contactPhone,
            'estimated_portions' => $estimatedPortions,
            'notes' => $fullNotes !== '' ? $fullNotes : null,
        ]);

        $b2bSuccess = 'Pengajuan kontrak B2B untuk ' . $companyName . ' berhasil dicatat. Tim kemitraan kami akan menghubungi Anda.';
    }
}

$stmt = $pdo->query(
    'SELECT id, code, name, segment, duration_days, meals_per_day, price_idr, description
     FROM packages
     WHERE is_active = 1
     ORDER BY id ASC'
);
$packages = $stmt->fetchAll();
$appUrl = 'app/index.php';

$menuShowcase = [
    [
        'tag' => 'Low Calorie',
        'name' => 'NutriLite',
        'desc' => 'Ayam panggang herb, nasi merah, brokoli, wortel, dan buncis untuk program defisit kalori.',
        'kcal' => '~350 kkal',
        'macros' => 'P 48g • K 35g • L 8g',
        'allergen' => 'Bebas Alergen Utama',
        'image' => 'assets/menu4.jpeg',
    ],
    [
        'tag' => 'High Protein',
        'name' => 'NutriMax',
        'desc' => 'Kombinasi dada ayam, steak daging, quinoa, telur, dan edamame untuk bulking & cutting.',
        'kcal' => '~620 kkal',
        'macros' => 'P 52g • K 48g • L 20g',
        'allergen' => 'Mengandung: Telur',
        'image' => 'assets/menu5.jpeg',
    ],
    [
        'tag' => 'Special Diet',
        'name' => 'NutriCare',
        'desc' => 'Salmon kukus, mashed potato, dan asparagus. Diformulasikan untuk diabetes, hipertensi & diet klinis.',
        'kcal' => '~490 kkal',
        'macros' => 'P 39g • K 42g • L 16g',
        'allergen' => 'Mengandung: Seafood, Susu',
        'image' => 'assets/menu8.jpeg',
    ],
    [
        'tag' => 'Plant-Based',
        'name' => 'NutriVegan',
        'desc' => '100% nabati: tempe panggang wijen, tahu, jamur, nasi merah, dan sayuran segar untuk vegan/vegetarian.',
        'kcal' => '~480 kkal',
        'macros' => 'P 18g • K 33g • L 15g',
        'allergen' => 'Mengandung: Kedelai',
        'image' => 'assets/menu1.jpeg',
    ],
    [
        'tag' => 'Add-On Fungsional',
        'name' => 'NutriDetox Cold-Pressed',
        'desc' => 'Jus sayuran & buah alami tanpa gula tambahan, kaya serat dan Vitamin C.',
        'kcal' => '~110 kkal',
        'macros' => 'Serat 3g • Vit C 45mg',
        'allergen' => 'Bebas Alergen Utama',
        'image' => 'assets/menu2.jpeg',
    ],
    [
        'tag' => 'Add-On Camilan',
        'name' => 'NutriSnack Protein Bar',
        'desc' => 'Camilan sehat rendah gula dan tinggi protein dengan oat, almond, dan cokelat hitam.',
        'kcal' => '~190 kkal',
        'macros' => 'P 18g • Low Sugar',
        'allergen' => 'Mengandung: Kacang, Susu',
        'image' => 'assets/menu3.jpeg',
    ],
];
?>
<!doctype html>
<html lang="id" class="scroll-smooth">
    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title>
            NutriPack — Ahli Gizi Digital dalam Bentuk Makanan Siap Santap
        </title>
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
    <body class="bg-slate-50 text-slate-800 antialiased pb-16 md:pb-0">
        <!-- Navbar Responsif -->
        <header
            class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-slate-200"
        >
            <div
                class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3"
            >
                <a
                    href="#profil"
                    class="flex items-center gap-2.5 font-bold text-xl text-brand-900 shrink-0"
                >
                    <img
                        src="assets/logo.jpg"
                        alt="Logo NutriPack"
                        class="w-9 h-9 rounded-lg object-cover border border-slate-200"
                    />
                    <span>NutriPack</span>
                </a>

                <nav
                    class="hidden md:flex items-center gap-6 text-sm font-medium text-slate-600"
                >
                    <a href="#profil" class="hover:text-brand-700 transition">Profil</a>
                    <a href="#layanan" class="hover:text-brand-700 transition">Layanan</a>
                    <a href="#menu" class="hover:text-brand-700 transition">Menu</a>
                    <a href="#paket" class="hover:text-brand-700 transition">Paket</a>
                    <a href="#b2b" class="hover:text-brand-700 transition">Katering B2B</a>
                    <a href="#kepatuhan" class="hover:text-brand-700 transition">Kualitas &amp; Privasi</a>
                </nav>

                <a
                    href="<?= htmlspecialchars($appUrl, ENT_QUOTES, 'UTF-8') ?>"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-semibold px-3.5 sm:px-4 py-2 transition shadow-sm shrink-0"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <rect x="7" y="2" width="10" height="20" rx="2" ry="2"></rect>
                        <line x1="12" y1="18" x2="12.01" y2="18"></line>
                    </svg>
                    <span>Aplikasi Mobile</span>
                </a>
            </div>
        </header>

        <!-- Hero & Profil Perusahaan -->
        <section id="profil" class="bg-white border-b border-slate-200">
            <div
                class="max-w-6xl mx-auto px-4 sm:px-6 py-12 lg:py-20 grid grid-cols-1 lg:grid-cols-12 gap-10 items-center"
            >
                <div class="lg:col-span-6 space-y-5">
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
                        kondisi kesehatan, alergi, dan komposisi makanan diatur
                        secara personal dan terstandarisasi.
                    </p>

                    <div class="pt-2 flex flex-col sm:flex-row gap-3">
                        <a
                            href="<?= htmlspecialchars($appUrl, ENT_QUOTES, 'UTF-8') ?>"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold px-6 py-3.5 text-sm sm:text-base transition shadow-sm"
                        >
                            Mulai Langganan di Aplikasi
                        </a>
                        <a
                            href="#b2b"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-300 hover:border-brand-600 bg-white text-slate-700 font-semibold px-6 py-3.5 text-sm sm:text-base transition"
                        >
                            Ajukan Kontrak B2B
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-6 space-y-4">
                    <div class="relative rounded-2xl overflow-hidden border border-slate-200 shadow-lg">
                        <img
                            src="assets/menu6.jpeg"
                            alt="Rangkaian Produk Cloud Kitchen NutriPack"
                            class="w-full h-64 sm:h-80 object-cover"
                        />
                        <div class="absolute bottom-0 inset-x-0 bg-gradient-to-t from-slate-900/90 via-slate-900/50 to-transparent p-5 text-white">
                            <p class="text-xs font-semibold uppercase tracking-wider text-brand-100">
                                Produksi Cloud Kitchen Terpusat
                            </p>
                            <p class="text-sm sm:text-base font-bold mt-0.5">
                                NutriLite &bull; NutriMax &bull; NutriCare &bull; NutriVegan &bull; NutriCorp B2B
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div class="bg-brand-900 text-white rounded-xl p-4">
                            <p class="font-bold text-brand-100">1. BMR, TDEE &amp; Alergen</p>
                            <p class="text-slate-200 mt-1">Filter alergen &amp; penyesuaian kalori otomatis di aplikasi.</p>
                        </div>
                        <div class="bg-brand-900 text-white rounded-xl p-4">
                            <p class="font-bold text-brand-100">2. Dapur Tersertifikasi</p>
                            <p class="text-slate-200 mt-1">Standar Laik Higiene Sanitasi &amp; Halal BPJPH terpusat.</p>
                        </div>
                        <div class="bg-brand-900 text-white rounded-xl p-4">
                            <p class="font-bold text-brand-100">3. Kepatuhan UU PDP</p>
                            <p class="text-slate-200 mt-1">Persetujuan eksplisit &amp; pembatasan akses data kurir.</p>
                        </div>
                    </div>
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
                    Layanan &amp; Model Bisnis NutriPack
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
                        opsi multi-menu (reguler, vegetarian, rendah kalori).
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
                        Perhitungan BMR dan TDEE berbasis profil fisik, kondisi
                        kesehatan (diabetes, hipertensi, kolesterol), dan tujuan diet.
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
                        Camilan &amp; Minuman Fungsional
                    </h3>
                    <p class="text-sm text-slate-600">
                        Pilihan tambahan seperti NutriDetox Cold-Pressed Juice dan
                        NutriSnack Protein Bar yang selaras dengan profil nutrisi.
                    </p>
                </div>
            </div>
        </section>

        <!-- Katalog Menu & Add-On (Menggunakan aset gambar public/assets) -->
        <section
            id="menu"
            class="py-14 lg:py-20 bg-white border-y border-slate-200"
        >
            <div class="max-w-6xl mx-auto px-4 sm:px-6">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10">
                    <div>
                        <h2 class="text-2xl sm:text-3xl font-bold text-slate-900">
                            Varian Menu &amp; Add-On Terukur
                        </h2>
                        <p class="text-slate-600 mt-2 text-sm sm:text-base">
                            Setiap menu dilengkapi informasi kalori, makronutrien, dan pelabelan alergen yang transparan.
                        </p>
                    </div>
                    <a
                        href="<?= htmlspecialchars($appUrl, ENT_QUOTES, 'UTF-8') ?>"
                        class="text-sm font-semibold text-brand-700 hover:text-brand-900 underline underline-offset-4 shrink-0"
                    >
                        Filter Alergi di Aplikasi &rarr;
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($menuShowcase as $item): ?>
                        <article class="rounded-2xl border border-slate-200 bg-slate-50 overflow-hidden flex flex-col justify-between hover:border-brand-600 transition shadow-sm">
                            <div>
                                <div class="relative h-52 bg-slate-200">
                                    <img
                                        src="<?= htmlspecialchars($item['image'], ENT_QUOTES, 'UTF-8') ?>"
                                        alt="<?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?>"
                                        class="w-full h-full object-cover"
                                    />
                                    <span class="absolute top-3 left-3 rounded-full bg-brand-900/90 text-white text-[11px] font-bold px-3 py-1">
                                        <?= htmlspecialchars($item['tag'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <span class="absolute top-3 right-3 rounded-full bg-white/95 text-brand-900 text-[11px] font-extrabold px-2.5 py-1 shadow-sm">
                                        <?= htmlspecialchars($item['kcal'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </div>
                                <div class="p-5 space-y-2">
                                    <h3 class="text-lg font-bold text-slate-900">
                                        <?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?>
                                    </h3>
                                    <p class="text-xs font-semibold text-brand-700">
                                        <?= htmlspecialchars($item['macros'], ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                    <p class="text-sm text-slate-600 leading-relaxed">
                                        <?= htmlspecialchars($item['desc'], ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                </div>
                            </div>
                            <div class="px-5 pb-4 pt-2 border-t border-slate-200/80 flex items-center justify-between text-[11px]">
                                <span class="font-semibold text-amber-800 bg-amber-50 border border-amber-200 rounded-md px-2 py-0.5">
                                    <?= htmlspecialchars($item['allergen'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <a href="<?= htmlspecialchars($appUrl, ENT_QUOTES, 'UTF-8') ?>" class="font-bold text-brand-700 hover:underline">
                                    Pesan &rarr;
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Daftar Paket (Dari Database) -->
        <section
            id="paket"
            class="py-14 lg:py-20 bg-slate-50 border-b border-slate-200"
        >
            <div class="max-w-6xl mx-auto px-4 sm:px-6">
                <div
                    class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10"
                >
                    <div>
                        <h2
                            class="text-2xl sm:text-3xl font-bold text-slate-900"
                        >
                            Pilihan Paket Langganan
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
                        class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-6 hover:border-brand-600 transition shadow-sm"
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
                                href="<?= $pkg['segment'] === 'B2B' ? '#b2b' : htmlspecialchars($appUrl, ENT_QUOTES, 'UTF-8') ?>"
                                class="w-full inline-flex items-center justify-center rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-sm font-semibold py-2.5 px-4 transition"
                            >
                                <?= $pkg['segment'] === 'B2B' ? 'Ajukan Penawaran B2B' : 'Mulai Langganan di Aplikasi' ?>
                            </a>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Katering Korporat B2B (NutriCorp + Form Pengajuan) -->
        <section id="b2b" class="py-14 lg:py-20 bg-white border-b border-slate-200">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
                <div class="lg:col-span-6 space-y-5">
                    <span class="inline-block rounded-full bg-brand-50 text-brand-700 border border-brand-200 px-3.5 py-1 text-xs font-semibold">
                        NutriCorp &bull; Jasa Boga Kontrak B2B
                    </span>
                    <h2 class="text-2xl sm:text-3xl font-bold text-slate-900">
                        Katering Harian Terjadwal untuk Kantor &amp; Pabrik
                    </h2>
                    <p class="text-sm sm:text-base text-slate-600 leading-relaxed">
                        Mengatasi keterlambatan pengiriman dan menu tunggal yang kaku. NutriCorp menyediakan pengiriman batch terjadwal sesuai kapasitas dapur pusat serta opsi multi-menu dalam satu kontrak (Reguler, Vegetarian, dan Rendah Kalori).
                    </p>
                    <div class="rounded-2xl overflow-hidden border border-slate-200 shadow-md">
                        <img
                            src="assets/menu7.jpeg"
                            alt="NutriCorp Jasa Boga Kontrak B2B"
                            class="w-full h-64 object-cover"
                        />
                        <div class="p-4 bg-brand-900 text-white text-xs flex flex-wrap items-center justify-between gap-2">
                            <span class="font-semibold">Zonasi Higienitas &amp; Jaminan Halal BPJPH</span>
                            <span class="text-brand-100">~650 kkal &bull; P 32g &bull; K 75g &bull; L 18g</span>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-6 bg-slate-50 rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm">
                    <h3 class="text-lg font-bold text-slate-900 mb-1">
                        Form Pengajuan Kontrak B2B
                    </h3>
                    <p class="text-xs text-slate-500 mb-5">
                        Data tersimpan ke tabel <code>b2b_inquiries</code> untuk ditindaklanjuti tim kemitraan korporat.
                    </p>

                    <?php if ($b2bError !== ''): ?>
                        <div class="mb-4 rounded-xl bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-xs font-medium">
                            <?= htmlspecialchars($b2bError, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($b2bSuccess !== ''): ?>
                        <div class="mb-4 rounded-xl bg-brand-50 border border-brand-200 text-brand-900 px-4 py-3 text-xs font-medium">
                            <?= htmlspecialchars($b2bSuccess, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="index.php#b2b" class="space-y-3.5 text-sm">
                        <input type="hidden" name="form_type" value="b2b_inquiry" />
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Perusahaan / Pabrik</label>
                                <input type="text" name="company_name" required placeholder="PT Maju Sejahtera"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:outline-none focus:border-brand-600" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama PIC</label>
                                <input type="text" name="pic_name" required placeholder="Budi Santoso (HRGA)"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:outline-none focus:border-brand-600" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Email Kontak</label>
                                <input type="email" name="contact_email" required placeholder="hrga@perusahaan.co.id"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:outline-none focus:border-brand-600" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">No. Telepon / WhatsApp</label>
                                <input type="text" name="contact_phone" required placeholder="0812xxxxxxxx"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:outline-none focus:border-brand-600" />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Estimasi Porsi Harian (Min. 10)</label>
                            <input type="number" name="estimated_portions" min="10" value="50" required
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:outline-none focus:border-brand-600" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Opsi Multi-Menu dalam Kontrak</label>
                            <div class="flex flex-wrap gap-2 text-xs">
                                <?php foreach (['Reguler', 'Vegetarian', 'Rendah Kalori'] as $opt): ?>
                                    <label class="inline-flex items-center gap-1.5 bg-white border border-slate-300 px-3 py-1.5 rounded-lg cursor-pointer">
                                        <input type="checkbox" name="menu_options[]" value="<?= $opt ?>" class="text-brand-600 rounded" />
                                        <span><?= $opt ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Lokasi &amp; Jam Makan Siang</label>
                            <textarea name="notes" rows="2" placeholder="Contoh: Kawasan Industri Jababeka, pengiriman pukul 11:30 WIB"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm focus:outline-none focus:border-brand-600"></textarea>
                        </div>

                        <button type="submit"
                            class="w-full rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold py-3 text-sm transition shadow-sm">
                            Kirim Pengajuan Kontrak B2B
                        </button>
                    </form>
                </div>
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
                        Badan Usaha, KBLI &amp; Merek
                    </p>
                    <p class="text-slate-600 mt-1">
                        Beroperasi sebagai PT Biasa dengan KBLI 56290 (jasa
                        boga/katering), KBLI 63122 (platform digital), dan
                        perlindungan merek DJKI Kelas 43 &amp; 9.
                    </p>
                </div>
                <div class="bg-white rounded-xl border border-slate-200 p-5">
                    <p class="font-bold text-slate-900">
                        Kepatuhan UU PDP &amp; Legal
                    </p>
                    <p class="text-slate-600 mt-1">
                        Terdaftar PSE Kominfo dengan persetujuan eksplisit,
                        pembatasan akses kurir, serta klausul alergi &amp;
                        <em>Force Majeure</em>.
                    </p>
                    <a href="legal.php" class="inline-block mt-2 text-xs font-semibold text-brand-700 hover:underline">
                        Baca Kebijakan Privasi &amp; Ketentuan Layanan &rarr;
                    </a>
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer class="bg-slate-900 text-slate-300 py-8 text-sm">
            <div
                class="max-w-6xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-4"
            >
                <div class="flex items-center gap-3">
                    <img src="assets/logo.jpg" alt="Logo NutriPack" class="w-7 h-7 rounded-md object-cover" />
                    <p>
                        &copy; <?= date('Y') ?> NutriPack. Seluruh hak cipta dilindungi.
                    </p>
                </div>
                <div class="flex items-center gap-5">
                    <a href="legal.php" class="text-slate-300 hover:text-white transition">
                        Privasi &amp; Ketentuan
                    </a>
                    <a
                        href="<?= htmlspecialchars($appUrl, ENT_QUOTES, 'UTF-8') ?>"
                        class="text-brand-100 hover:text-white font-semibold transition"
                    >
                        Buka Aplikasi Mobile &rarr;
                    </a>
                </div>
            </div>
        </footer>

        <!-- Sticky Bottom Navigation Bar untuk Perangkat Mobile -->
        <nav class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur border-t border-slate-200 grid grid-cols-5 text-[11px] font-semibold text-slate-600">
            <a href="#profil" class="py-2.5 flex flex-col items-center justify-center hover:text-brand-700">
                <span>Profil</span>
            </a>
            <a href="#menu" class="py-2.5 flex flex-col items-center justify-center hover:text-brand-700">
                <span>Menu</span>
            </a>
            <a href="#paket" class="py-2.5 flex flex-col items-center justify-center hover:text-brand-700">
                <span>Paket</span>
            </a>
            <a href="#b2b" class="py-2.5 flex flex-col items-center justify-center hover:text-brand-700">
                <span>B2B</span>
            </a>
            <a href="<?= htmlspecialchars($appUrl, ENT_QUOTES, 'UTF-8') ?>" class="py-2.5 flex flex-col items-center justify-center bg-brand-600 text-white font-bold">
                <span>Aplikasi</span>
            </a>
        </nav>
    </body>
</html>
