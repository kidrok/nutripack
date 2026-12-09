<?php
declare(strict_types=1);

session_start();
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once __DIR__ . '/_nav.php';

if (empty($_SESSION['user_id'])) {
    header('Location: index.php?tab=login');
    exit;
}

$pdo = getDbConnection();
$userId = (int) $_SESSION['user_id'];
$userName = (string) ($_SESSION['user_name'] ?? 'Pengguna');

$stmtUser = $pdo->prepare('SELECT delivery_address FROM users WHERE id = :id LIMIT 1');
$stmtUser->execute(['id' => $userId]);
$userRow = $stmtUser->fetch();
$deliveryAddress = trim((string) ($userRow['delivery_address'] ?? ''));
$displayAddress = $deliveryAddress !== '' ? $deliveryAddress : 'Jl. Jend. Sudirman Kav. 52-53, SCBD, Jakarta Selatan (Default Demo)';

$latestPayment = $_SESSION['latest_payment'] ?? null;
$orderCode = $latestPayment['order_code'] ?? 'NP-2026-8841';
$justPaid = isset($_GET['paid']) && $_GET['paid'] === '1';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NutriPack App — Lacak &amp; Privasi GPS</title>
    <link rel="icon" type="image/jpeg" href="../assets/logo.jpg">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#ecfdf5',
                            100: '#d1fae5',
                            600: '#059669',
                            700: '#047857',
                            900: '#064e3b',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        @keyframes courierPulse {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.22); opacity: 0.75; }
        }
        .pulse-ring { animation: courierPulse 1.8s ease-in-out infinite; }
        .custom-map-pin {
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 9999px;
            border: 2.5px solid #ffffff;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.35);
        }
        .leaflet-container { z-index: 10; }
    </style>
</head>
<body class="bg-slate-200 min-h-screen flex justify-center">
    <div class="w-full max-w-[430px] min-h-screen bg-slate-50 flex flex-col justify-between shadow-xl">

        <div>
            <header class="bg-brand-900 text-white px-5 py-4 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <img src="../assets/logo.jpg" alt="Logo NutriPack" class="w-8 h-8 rounded-lg object-cover bg-white">
                    <div>
                        <p class="font-bold text-sm leading-tight">Lacak &amp; Privasi GPS</p>
                        <p class="text-[11px] font-mono text-brand-100">Pesanan #<?= htmlspecialchars((string) $orderCode, ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </div>
                <span class="px-2.5 py-1 rounded-xl bg-brand-700 text-[10px] font-extrabold text-white">
                    SLA &plusmn;15 Mnt
                </span>
            </header>

            <main class="p-4 space-y-3.5">
                <?php if ($justPaid): ?>
                    <div class="rounded-xl bg-brand-50 border border-brand-200 text-brand-900 px-4 py-3 text-xs font-semibold">
                        <i class="fa-solid fa-circle-check text-brand-600 mr-1.5"></i>
                        Pembayaran simulasi berhasil! Pesanan Anda sedang diproses di Cloud Kitchen.
                    </div>
                <?php endif; ?>

                <!-- Peta Interaktif (Leaflet + Google Maps Tiles) -->
                <div class="bg-slate-900 rounded-2xl p-2.5 border border-slate-800 relative overflow-hidden shadow-md">
                    <div class="flex items-center justify-between gap-2 mb-2 px-1">
                        <div class="inline-flex bg-slate-800 p-0.5 rounded-xl border border-slate-700 text-[10px] font-bold">
                            <button type="button" onclick="setMapLayer('roadmap')" id="btn-layer-roadmap" class="px-2.5 py-1 rounded-lg bg-brand-600 text-white transition-all">Peta</button>
                            <button type="button" onclick="setMapLayer('hybrid')" id="btn-layer-hybrid" class="px-2.5 py-1 rounded-lg text-slate-300 hover:text-white transition-all">Satelit</button>
                        </div>
                        <a href="https://www.google.com/maps/dir/-6.2245,106.8265/-6.2254,106.8096/" target="_blank" rel="noopener noreferrer"
                           class="px-2.5 py-1 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-[10px] font-bold text-sky-300 flex items-center gap-1 transition-all">
                            <i class="fa-solid fa-diamond-turn-right"></i> Buka G-Maps
                        </a>
                    </div>

                    <div id="leaflet-map" class="w-full h-52 rounded-xl overflow-hidden bg-slate-800"></div>

                    <div class="mt-2.5 flex items-center justify-between text-[11px] px-1 gap-2">
                        <span id="track-stage-label" class="font-bold text-white truncate">Tahap 1: Diproses Dapur</span>
                        <span id="track-dac-pill" class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-slate-700 text-slate-200 shrink-0">TERKUNCI</span>
                    </div>

                    <div id="map-live-controls" class="hidden mt-2 pt-2 border-t border-slate-800 flex items-center justify-between gap-2 px-1">
                        <div class="flex items-center gap-2 text-[10px] text-slate-300">
                            <span><i class="fa-solid fa-route text-emerald-400 mr-1"></i><strong id="map-dist-left" class="text-white">2,4 km</strong></span>
                            <span>&bull;</span>
                            <span><i class="fa-solid fa-stopwatch text-amber-400 mr-1"></i>ETA <strong id="map-eta-left" class="text-amber-300">12 mnt</strong></span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button" onclick="toggleCourierAnimation()" id="app-btn-play" class="px-2.5 py-1 rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-[10px] font-bold flex items-center gap-1">
                                <i class="fa-solid fa-pause"></i> Pause
                            </button>
                            <button type="button" onclick="toggleSimSpeed()" id="app-btn-speed" class="px-2 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-amber-300 text-[10px] font-bold border border-slate-700">
                                1x
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Kontrol 3 Tahap Simulasi -->
                <div class="grid grid-cols-3 gap-1.5">
                    <button type="button" onclick="setTrackStage(1)" id="tstage-1" class="tstage-btn py-2 px-2 rounded-xl text-[10px] font-bold bg-brand-700 text-white shadow-sm">1. Dapur (QC)</button>
                    <button type="button" onclick="setTrackStage(2)" id="tstage-2" class="tstage-btn py-2 px-2 rounded-xl text-[10px] font-bold bg-white text-slate-600 border border-slate-200">2. Dikirim</button>
                    <button type="button" onclick="setTrackStage(3)" id="tstage-3" class="tstage-btn py-2 px-2 rounded-xl text-[10px] font-bold bg-white text-slate-600 border border-slate-200">3. Selesai</button>
                </div>

                <!-- Kartu Detail Tahap (QC / DAC Kurir / Auto-Locked) -->
                <!-- <div id="track-stage-card" class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm space-y-3"></div> -->

                <!-- Live Privacy Audit Log -->
                <!-- <div class="bg-slate-900 text-slate-300 rounded-2xl p-3.5 space-y-2">
                    <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-wider text-emerald-400">
                        <span><i class="fa-solid fa-terminal mr-1"></i> Live Privacy Audit Log (UU PDP)</span>
                        <span>ISO 27001</span>
                    </div>
                    <div id="privacy-audit-log" class="space-y-1.5 text-[10px] font-mono max-h-28 overflow-y-auto"></div>
                </div> -->
            </main>
        </div>

        <div>
            <footer class="bg-white border-t border-slate-200 px-5 py-2.5 text-center text-[11px] text-slate-500">
                Dynamic Access Control &bull; Enkripsi Alamat Kurir
            </footer>
            <?php renderMobileBottomNav('lacak', true); ?>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
        const USER_ADDRESS = <?= json_encode($displayAddress, JSON_UNESCAPED_UNICODE) ?>;
        const ORDER_CODE = <?= json_encode((string) $orderCode, JSON_UNESCAPED_UNICODE) ?>;
        const JUST_PAID = <?= $justPaid ? 'true' : 'false' ?>;

        const ROUTE_WAYPOINTS = [
            [-6.2245, 106.8265],
            [-6.2240, 106.8252],
            [-6.2236, 106.8234],
            [-6.2238, 106.8212],
            [-6.2242, 106.8190],
            [-6.2246, 106.8168],
            [-6.2249, 106.8145],
            [-6.2252, 106.8122],
            [-6.2254, 106.8096]
        ];

        let leafletMap = null;
        let gmapRoadLayer = null;
        let gmapHybridLayer = null;
        let kitchenMarker = null;
        let destMarker = null;
        let courierMarker = null;
        let privacyCircle = null;
        let remainingLine = null;
        let traversedLine = null;
        let animTimer = null;
        let isPlaying = false;
        let simSpeed = 1;
        let routeProgress = 0;
        let currentStage = 1;
        const auditLogs = [];

        function nowTime() {
            return new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        }

        function addAuditLog(msg) {
            auditLogs.unshift('[' + nowTime() + '] ' + msg);
            if (auditLogs.length > 8) auditLogs.pop();
            const box = document.getElementById('privacy-audit-log');
            if (box) {
                box.innerHTML = auditLogs.map(function (l) {
                    return '<p class="leading-snug">' + l + '</p>';
                }).join('');
            }
        }

        function createDivPin(html, bgClass, size) {
            return L.divIcon({
                className: '',
                html: '<div class="custom-map-pin ' + bgClass + '" style="width:' + size + 'px;height:' + size + 'px;">' + html + '</div>',
                iconSize: [size, size],
                iconAnchor: [size / 2, size / 2]
            });
        }

        function setMapLayer(layerType) {
            const btnRoad = document.getElementById('btn-layer-roadmap');
            const btnHyb = document.getElementById('btn-layer-hybrid');
            btnRoad.className = layerType === 'roadmap'
                ? 'px-2.5 py-1 rounded-lg bg-brand-600 text-white transition-all'
                : 'px-2.5 py-1 rounded-lg text-slate-300 hover:text-white transition-all';
            btnHyb.className = layerType === 'hybrid'
                ? 'px-2.5 py-1 rounded-lg bg-brand-600 text-white transition-all'
                : 'px-2.5 py-1 rounded-lg text-slate-300 hover:text-white transition-all';

            if (leafletMap && gmapRoadLayer && gmapHybridLayer) {
                if (layerType === 'hybrid') {
                    if (leafletMap.hasLayer(gmapRoadLayer)) leafletMap.removeLayer(gmapRoadLayer);
                    if (!leafletMap.hasLayer(gmapHybridLayer)) gmapHybridLayer.addTo(leafletMap);
                } else {
                    if (leafletMap.hasLayer(gmapHybridLayer)) leafletMap.removeLayer(gmapHybridLayer);
                    if (!leafletMap.hasLayer(gmapRoadLayer)) gmapRoadLayer.addTo(leafletMap);
                }
            }
        }

        function initMap() {
            if (leafletMap || typeof L === 'undefined') return;
            leafletMap = L.map('leaflet-map', {
                center: [-6.2247, 106.8180],
                zoom: 14,
                zoomControl: true,
                attributionControl: false
            });

            gmapRoadLayer = L.tileLayer('https://{s}.google.com/vt/lyrs=m&hl=id&x={x}&y={y}&z={z}', {
                maxZoom: 20,
                subdomains: ['mt0', 'mt1', 'mt2', 'mt3']
            }).addTo(leafletMap);

            gmapHybridLayer = L.tileLayer('https://{s}.google.com/vt/lyrs=y&hl=id&x={x}&y={y}&z={z}', {
                maxZoom: 20,
                subdomains: ['mt0', 'mt1', 'mt2', 'mt3']
            });

            kitchenMarker = L.marker(ROUTE_WAYPOINTS[0], {
                icon: createDivPin('<i class="fa-solid fa-kitchen-set text-white text-xs"></i>', 'bg-brand-700', 30)
            }).addTo(leafletMap).bindPopup('<b>Cloud Kitchen NutriPack</b>');

            destMarker = L.marker(ROUTE_WAYPOINTS[ROUTE_WAYPOINTS.length - 1], {
                icon: createDivPin('<i class="fa-solid fa-building text-slate-950 text-xs"></i>', 'bg-amber-400', 30)
            }).addTo(leafletMap).bindPopup('<b>Alamat Tujuan</b>');

            courierMarker = L.marker(ROUTE_WAYPOINTS[0], {
                icon: createDivPin('<i class="fa-solid fa-motorcycle text-white text-xs"></i>', 'bg-emerald-500 pulse-ring', 34),
                zIndexOffset: 500
            }).addTo(leafletMap);

            remainingLine = L.polyline(ROUTE_WAYPOINTS, {
                color: '#475569',
                weight: 4,
                dashArray: '6, 8',
                opacity: 0.9
            }).addTo(leafletMap);

            traversedLine = L.polyline([ROUTE_WAYPOINTS[0]], {
                color: '#059669',
                weight: 5,
                opacity: 0.95
            }).addTo(leafletMap);

            leafletMap.fitBounds(L.latLngBounds(ROUTE_WAYPOINTS), { padding: [22, 22] });
        }

        function stopCourierAnimation() {
            if (animTimer) {
                clearInterval(animTimer);
                animTimer = null;
            }
            isPlaying = false;
            updatePlayButton();
        }

        function updatePlayButton() {
            const btn = document.getElementById('app-btn-play');
            if (btn) {
                btn.innerHTML = isPlaying ? '<i class="fa-solid fa-pause"></i> Pause' : '<i class="fa-solid fa-play"></i> Play';
            }
        }

        function toggleSimSpeed() {
            simSpeed = simSpeed === 1 ? 3 : 1;
            document.getElementById('app-btn-speed').textContent = simSpeed + 'x';
        }

        function toggleCourierAnimation() {
            if (currentStage !== 2) {
                setTrackStage(2);
                return;
            }
            if (isPlaying) {
                stopCourierAnimation();
            } else {
                startCourierAnimation();
            }
        }

        function startCourierAnimation() {
            stopCourierAnimation();
            isPlaying = true;
            updatePlayButton();
            const maxIdx = ROUTE_WAYPOINTS.length - 1;

            animTimer = setInterval(function () {
                routeProgress += 0.04 * simSpeed;
                if (routeProgress >= maxIdx) {
                    routeProgress = maxIdx;
                    stopCourierAnimation();
                    setTrackStage(3);
                    return;
                }
                const idx = Math.floor(routeProgress);
                const frac = routeProgress - idx;
                const p1 = ROUTE_WAYPOINTS[idx];
                const p2 = ROUTE_WAYPOINTS[Math.min(idx + 1, maxIdx)];
                const lat = p1[0] + (p2[0] - p1[0]) * frac;
                const lng = p1[1] + (p2[1] - p1[1]) * frac;

                if (courierMarker) courierMarker.setLatLng([lat, lng]);
                if (traversedLine) {
                    const donePts = ROUTE_WAYPOINTS.slice(0, idx + 1);
                    donePts.push([lat, lng]);
                    traversedLine.setLatLngs(donePts);
                }

                const ratioLeft = Math.max(0, 1 - (routeProgress / maxIdx));
                document.getElementById('map-dist-left').textContent = (2.4 * ratioLeft).toFixed(1).replace('.', ',') + ' km';
                document.getElementById('map-eta-left').textContent = Math.max(1, Math.ceil(12 * ratioLeft)) + ' mnt';
            }, 90);
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function setTrackStage(stage) {
            currentStage = stage;
            stopCourierAnimation();

            document.querySelectorAll('.tstage-btn').forEach(function (b) {
                b.className = 'tstage-btn py-2 px-2 rounded-xl text-[10px] font-bold bg-white text-slate-600 border border-slate-200';
            });
            document.getElementById('tstage-' + stage).className = 'tstage-btn py-2 px-2 rounded-xl text-[10px] font-bold bg-brand-700 text-white shadow-sm';

            const lbl = document.getElementById('track-stage-label');
            const pill = document.getElementById('track-dac-pill');
            const card = document.getElementById('track-stage-card');
            const liveCtrl = document.getElementById('map-live-controls');

            if (privacyCircle && leafletMap) {
                leafletMap.removeLayer(privacyCircle);
                privacyCircle = null;
            }

            if (stage === 1) {
                routeProgress = 0;
                liveCtrl.classList.add('hidden');
                if (leafletMap) {
                    if (!leafletMap.hasLayer(remainingLine)) remainingLine.addTo(leafletMap);
                    if (!leafletMap.hasLayer(traversedLine)) traversedLine.addTo(leafletMap);
                    if (!leafletMap.hasLayer(destMarker)) destMarker.addTo(leafletMap);
                    courierMarker.setLatLng(ROUTE_WAYPOINTS[0]);
                    traversedLine.setLatLngs([ROUTE_WAYPOINTS[0]]);
                    leafletMap.setView(ROUTE_WAYPOINTS[0], 15);
                }

                lbl.textContent = 'Tahap 1: Diproses Dapur (QC 4 Lapis)';
                pill.className = 'px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-slate-700 text-slate-200 shrink-0';
                pill.textContent = 'TERKUNCI';
                card.innerHTML =
                    '<div class="flex items-center justify-between">' +
                        '<h4 class="text-xs font-extrabold text-slate-900">Checklist QC 4 Lapis Cloud Kitchen</h4>' +
                        '<span class="text-[10px] font-bold text-brand-700">4/4 Lolos</span>' +
                    '</div>' +
                    '<ul class="space-y-1.5 text-[11px] text-slate-700">' +
                        '<li><i class="fa-solid fa-circle-check text-brand-600 mr-1.5"></i> Bahan Baku Segar &amp; Sertifikat Halal BPJPH</li>' +
                        '<li><i class="fa-solid fa-circle-check text-brand-600 mr-1.5"></i> Higienitas Koki &amp; Standar Laik Higiene</li>' +
                        '<li><i class="fa-solid fa-circle-check text-brand-600 mr-1.5"></i> Timbangan Gramasi &amp; Segregasi Alergen</li>' +
                        '<li><i class="fa-solid fa-circle-check text-brand-600 mr-1.5"></i> Segel Kemasan &amp; Label Alergen</li>' +
                    '</ul>' +
                    '<div class="p-2.5 rounded-xl bg-slate-100 text-[10px] font-mono text-slate-600">' +
                        'Status Alamat di Kurir: <strong>TERKUNCI (Pre-Dispatch &bull; 0% Akses)</strong>' +
                    '</div>';
                addAuditLog('CLOUD_KITCHEN -> QC 4 lapis selesai. Alamat pelanggan tetap terenkripsi.');

            } else if (stage === 2) {
                routeProgress = 0;
                liveCtrl.classList.remove('hidden');
                if (leafletMap) {
                    if (!leafletMap.hasLayer(remainingLine)) remainingLine.addTo(leafletMap);
                    if (!leafletMap.hasLayer(traversedLine)) traversedLine.addTo(leafletMap);
                    if (!leafletMap.hasLayer(destMarker)) destMarker.addTo(leafletMap);
                    courierMarker.setLatLng(ROUTE_WAYPOINTS[0]);
                    traversedLine.setLatLngs([ROUTE_WAYPOINTS[0]]);
                    leafletMap.fitBounds(L.latLngBounds(ROUTE_WAYPOINTS), { padding: [22, 22] });
                }

                lbl.textContent = 'Tahap 2: Sedang Dikirim (Kurir Budi S.)';
                pill.className = 'px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-500 text-slate-950 shrink-0';
                pill.textContent = 'DAC AKTIF';
                card.innerHTML =
                    '<div class="flex items-center justify-between">' +
                        '<h4 class="text-xs font-extrabold text-slate-900">Kurir Internal: Budi Santoso</h4>' +
                        '<span class="text-[10px] font-bold text-brand-700">Sesi Sarapan / Sore</span>' +
                    '</div>' +
                    '<div class="p-3 rounded-2xl bg-brand-50 border border-brand-200 space-y-1">' +
                        '<p class="text-[10px] font-extrabold uppercase text-brand-800"><i class="fa-solid fa-unlock mr-1"></i> Dynamic Access Control: TERBUKA TEMPORER</p>' +
                        '<p class="text-xs font-bold text-slate-900">' + escapeHtml(USER_ADDRESS) + '</p>' +
                        '<p class="text-[10px] font-mono text-brand-900">Akses kurir hanya aktif selama status "Sedang Dikirim"</p>' +
                    '</div>';
                addAuditLog('DAC_OPEN -> Akses alamat dibuka sementara untuk Kurir Budi S.');
                startCourierAnimation();

            } else {
                routeProgress = ROUTE_WAYPOINTS.length - 1;
                liveCtrl.classList.add('hidden');
                if (leafletMap) {
                    if (leafletMap.hasLayer(remainingLine)) leafletMap.removeLayer(remainingLine);
                    if (leafletMap.hasLayer(traversedLine)) leafletMap.removeLayer(traversedLine);
                    if (leafletMap.hasLayer(destMarker)) leafletMap.removeLayer(destMarker);

                    const endPt = ROUTE_WAYPOINTS[ROUTE_WAYPOINTS.length - 1];
                    courierMarker.setLatLng(endPt);

                    privacyCircle = L.circle(endPt, {
                        color: '#10b981',
                        fillColor: '#064e3b',
                        fillOpacity: 0.32,
                        radius: 260,
                        dashArray: '5, 5'
                    }).addTo(leafletMap).bindPopup('<b>Zona Privasi Terenkripsi (UU PDP)</b><br>Koordinat presisi telah dicabut.');
                    leafletMap.setView(endPt, 15);
                }

                lbl.textContent = 'Tahap 3: Selesai Diantar (Auto-Locked)';
                pill.className = 'px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-500 text-white shrink-0';
                pill.textContent = 'AUTO-LOCKED';
                card.innerHTML =
                    '<div class="p-3 rounded-2xl bg-slate-900 text-white space-y-1.5">' +
                        '<div class="flex items-center justify-between">' +
                            '<p class="text-[10px] font-extrabold uppercase text-emerald-400"><i class="fa-solid fa-lock mr-1"></i> UU PDP No. 27/2022: AUTO-LOCKED</p>' +
                            '<span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 text-[9px] font-bold">0% Akses Kurir</span>' +
                        '</div>' +
                        '<p class="text-xs font-mono font-bold text-emerald-300">***-LOCKED-AES256-***</p>' +
                        '<p class="text-[10px] text-slate-400">Rute presisi dihapus &amp; alamat tujuan dikunci otomatis setelah pengiriman selesai.</p>' +
                    '</div>';
                addAuditLog('DAC_LOCKED -> Pesanan selesai. Akses alamat kurir dicabut otomatis (AES-256).');
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            initMap();
            if (JUST_PAID) {
                addAuditLog('MIDTRANS_SIM -> Pembayaran #' + ORDER_CODE + ' terverifikasi.');
            }
            setTrackStage(1);
        });
    </script>
</body>
</html>
