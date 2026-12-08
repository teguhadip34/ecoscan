
@extends('layouts.app')

@section('title', 'Scan Sampah - EcoScan AI')

@section('header')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="mb-2 inline-flex items-center gap-2 rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                <span class="h-2 w-2 animate-pulse rounded-full bg-green-500"></span>
                EcoScan AI
            </div>

            <h1 class="text-3xl font-extrabold tracking-tight text-white sm:text-4xl">
                Kenali Sampahmu dengan
                <span class="text-emerald-300">AI</span>
            </h1>

            <p class="mt-2 max-w-2xl text-sm text-green-50 sm:text-base">
                Pindai sampah dengan kamera untuk mengetahui jenis dan kategorinya secara otomatis.
            </p>
        </div>
    </div>
@endsection

@section('content')
<div class="grid gap-6 lg:grid-cols-3">

    {{-- AREA SCAN --}}
    <form
        id="scanForm"
        action="{{ route('scan.store') }}"
        method="POST"
        enctype="multipart/form-data"
        class="relative overflow-hidden rounded-3xl border border-green-100 bg-white p-5 shadow-sm sm:p-7 lg:col-span-2"
    >
        @csrf

        {{-- Dekorasi --}}
        <div class="pointer-events-none absolute -right-20 -top-20 h-48 w-48 rounded-full bg-green-100 opacity-60 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-20 -left-20 h-48 w-48 rounded-full bg-emerald-100 opacity-50 blur-3xl"></div>

        {{-- Error Laravel --}}
        @if ($errors->any())
            <div class="relative mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                <p class="font-semibold">⚠️ Terjadi kesalahan</p>
                <p class="mt-1">{{ $errors->first() }}</p>
            </div>
        @endif

        {{-- Judul --}}
        <div class="relative mb-6 text-center">
            <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-green-100 text-2xl">
                ♻️
            </div>

            <h2 class="text-xl font-bold text-gray-900 sm:text-2xl">
                Scan Sampah dengan Kamera
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Kamera memindai otomatis pada 15 FPS. Setelah gerakan besar berhenti selama 4 detik, sampah langsung dianalisis. Gerakan kecil diabaikan.
            </p>
        </div>

        {{-- CAMERA --}}
        <div id="cameraBox" class="relative hidden">

            <div class="mb-3 flex items-center justify-between gap-3 rounded-xl border border-green-100 bg-green-50 p-3">
                <p id="cameraStatus" class="text-sm font-medium text-green-800" aria-live="polite">
                    Menyiapkan kamera otomatis...
                </p>
                <div class="flex shrink-0 gap-2">
                    <button type="button" id="btnRetryCamera" class="hidden rounded-lg bg-green-700 px-3 py-2 text-xs font-semibold text-white">Coba lagi</button>
                    <button type="button" id="btnStopCamera" class="rounded-lg border border-green-200 bg-white px-3 py-2 text-xs font-semibold text-green-800">Matikan kamera</button>
                </div>
            </div>

            <div class="overflow-hidden rounded-2xl bg-black shadow-lg">
                <video
                    id="video"
                    autoplay
                    playsinline
                    muted
                    class="mx-auto max-h-[60vh] w-full object-contain"
                ></video>
            </div>

        </div>

        <canvas id="canvas" class="hidden"></canvas>

        {{-- PREVIEW --}}
        <div id="previewBox" class="relative mt-6 hidden">

            <div class="overflow-hidden rounded-2xl border border-gray-100 bg-gray-50 p-3 shadow-inner">
                <div id="imageWrapper" class="relative mx-auto overflow-hidden rounded-xl">

                    <img
                        id="preview"
                        class="mx-auto max-h-72 w-full object-contain sm:max-h-96"
                        alt="Preview gambar sampah"
                    >

                    {{-- Bounding box YOLO --}}
                    <canvas
                        id="boxOverlay"
                        class="pointer-events-none absolute inset-0 h-full w-full"
                    ></canvas>

                    {{-- Animasi scan --}}
                    <div
                        id="scanLine"
                        class="pointer-events-none absolute left-0 right-0 top-0 hidden h-1 bg-green-400 shadow-[0_0_15px_rgba(74,222,128,0.9)]"
                    ></div>
                </div>
            </div>

            {{-- STATUS AI --}}
            <div
                id="aiStatusBox"
                class="mt-4 rounded-2xl border border-green-100 bg-green-50 p-4"
            >
                <div class="flex items-center gap-3">

                    <div
                        id="aiIcon"
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-green-100"
                    >
                        🤖
                    </div>

                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-medium uppercase tracking-wide text-green-600">
                            Status AI
                        </p>

                        <p
                            id="aiStatus"
                            class="mt-0.5 text-sm font-semibold text-green-900"
                        >
                            Menunggu analisis...
                        </p>
                    </div>

                    <div id="loadingDots" class="hidden">
                        <div class="flex gap-1">
                            <span class="h-2 w-2 animate-bounce rounded-full bg-green-500"></span>
                            <span class="h-2 w-2 animate-bounce rounded-full bg-green-500 [animation-delay:150ms]"></span>
                            <span class="h-2 w-2 animate-bounce rounded-full bg-green-500 [animation-delay:300ms]"></span>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <p class="relative mt-3 text-center text-xs text-gray-400">
            AI akan menganalisis gambar secara otomatis sebelum hasil disimpan.
        </p>
    </form>

    {{-- SIDEBAR TIPS --}}
    <aside class="h-fit space-y-4">

        {{-- Tips --}}
        <div class="rounded-3xl border border-green-100 bg-gradient-to-br from-green-50 to-emerald-50 p-6">

            <div class="mb-5 flex items-center gap-3">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-green-600 text-xl text-white shadow-sm">
                    💡
                </div>

                <div>
                    <p class="font-bold text-green-900">
                        Tips Scanning
                    </p>

                    <p class="text-xs text-green-700">
                        Agar hasil AI lebih akurat
                    </p>
                </div>
            </div>

            <div class="space-y-4">

                <div class="flex gap-3">
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white text-sm shadow-sm">
                        ☀️
                    </div>

                    <div>
                        <p class="text-sm font-semibold text-green-900">
                            Pencahayaan cukup
                        </p>

                        <p class="mt-0.5 text-xs leading-relaxed text-green-700">
                            Hindari foto yang terlalu gelap atau terlalu terang.
                        </p>
                    </div>
                </div>

                <div class="flex gap-3">
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white text-sm shadow-sm">
                        🗑️
                    </div>

                    <div>
                        <p class="text-sm font-semibold text-green-900">
                            Satu jenis sampah
                        </p>

                        <p class="mt-0.5 text-xs leading-relaxed text-green-700">
                            Sebaiknya hanya satu objek sampah dalam satu foto.
                        </p>
                    </div>
                </div>

                <div class="flex gap-3">
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white text-sm shadow-sm">
                        🔎
                    </div>

                    <div>
                        <p class="text-sm font-semibold text-green-900">
                            Objek terlihat jelas
                        </p>

                        <p class="mt-0.5 text-xs leading-relaxed text-green-700">
                            Dekatkan kamera dan pastikan objek tidak tertutup.
                        </p>
                    </div>
                </div>

            </div>
        </div>

        {{-- INFO AI --}}
        <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">

            <div class="mb-3 flex items-center gap-2">
                <span class="text-lg">🤖</span>

                <p class="font-bold text-gray-900">
                    Cara Kerja AI
                </p>
            </div>

            <div class="space-y-3 text-xs text-gray-500">

                <div class="flex items-center gap-3">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-green-100 font-bold text-green-700">
                        1
                    </span>

                    <span>Kamera memantau area pemindaian</span>
                </div>

                <div class="flex items-center gap-3">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-green-100 font-bold text-green-700">
                        2
                    </span>

                    <span>Setelah 4 detik tanpa gerakan besar, satu foto dikirim ke YOLO</span>
                </div>

                <div class="flex items-center gap-3">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-green-100 font-bold text-green-700">
                        3
                    </span>

                    <span>Hasil disimpan dan kamera menyala kembali setelah 10 detik</span>
                </div>

            </div>
        </div>
    </aside>
</div>

{{-- JAVASCRIPT YOLO --}}
<script>
document.addEventListener('DOMContentLoaded', function () {

    // ==========================================
    // ELEMENT HTML
    // ==========================================


    const cameraBox = document.getElementById('cameraBox');
    const video = document.getElementById('video');
    const canvas = document.getElementById('canvas');

    const preview = document.getElementById('preview');
    const previewBox = document.getElementById('previewBox');
    const boxOverlay = document.getElementById('boxOverlay');

    const aiStatus = document.getElementById('aiStatus');
    const aiIcon = document.getElementById('aiIcon');
    const loadingDots = document.getElementById('loadingDots');
    const scanLine = document.getElementById('scanLine');
    const aiStatusBox = document.getElementById('aiStatusBox');

    const btnRetryCamera = document.getElementById('btnRetryCamera');
    const btnStopCamera = document.getElementById('btnStopCamera');
    const cameraStatus = document.getElementById('cameraStatus');

    const scanForm = document.getElementById('scanForm');

    const CAMERA_FPS = 15;
    const MOTION_SAMPLE_INTERVAL = 1000 / CAMERA_FPS;
    const STABILITY_DELAY = 4000;
    const MOTION_REFERENCE_INTERVAL = 300;
    const ENTRY_MOTION_THRESHOLD = 2.5;
    const LARGE_MOTION_THRESHOLD = 14;
    const SIGNIFICANT_PIXEL_CHANGE = 25;
    const ENTRY_CHANGED_AREA = 0.015;
    const LARGE_CHANGED_AREA = 0.15;

    let stream = null;
    let previewObjectUrl = null;
    let motionInterval = null;
    let motionBaseline = null;
    let motionBaselineAt = 0;
    let sceneBaseline = null;
    let motionDetected = false;
    let lastMotionAt = 0;
    let isAutoProcessing = false;
    let isCameraPaused = false;
    let cameraRestartInterval = null;


    // ==========================================
    // STATUS AI
    // ==========================================

    function setStatus(message, icon = '🤖', isError = false) {
        aiStatus.textContent = message;
        aiIcon.textContent = icon;

        if (isError) {
            aiStatusBox.classList.remove(
                'border-green-100',
                'bg-green-50'
            );

            aiStatusBox.classList.add(
                'border-red-200',
                'bg-red-50'
            );

            aiStatus.classList.remove('text-green-900');
            aiStatus.classList.add('text-red-700');
        } else {
            aiStatusBox.classList.remove(
                'border-red-200',
                'bg-red-50'
            );

            aiStatusBox.classList.add(
                'border-green-100',
                'bg-green-50'
            );

            aiStatus.classList.remove('text-red-700');
            aiStatus.classList.add('text-green-900');
        }
    }

    function setCameraStatus(message, isError = false) {
        cameraStatus.textContent = message;
        cameraStatus.classList.toggle('text-red-700', isError);
        cameraStatus.classList.toggle('text-green-800', !isError);
    }

    function categoryForLabel(label) {
        const normalized = String(label || '').trim().toLowerCase();
        const categories = {
            organic: 'Organik',
            'organic waste': 'Organik',
            'food waste': 'Organik',
            food: 'Organik',
            biodegradable: 'Organik',
            compostable: 'Organik',
            inorganic: 'Anorganik',
            'inorganic waste': 'Anorganik',
            recyclable: 'Anorganik',
            plastic: 'Anorganik',
            metal: 'Anorganik',
            glass: 'Anorganik',
            paper: 'Anorganik',
            cardboard: 'Anorganik',
            residual: 'Residu',
            residu: 'Residu',
            residue: 'Residu',
            'general waste': 'Residu',
            'non-recyclable': 'Residu',
            'non recyclable': 'Residu',
            'hazardous waste': 'B3',
            hazardous: 'B3',
            'toxic waste': 'B3',
            battery: 'B3',
            chemical: 'B3',
            b3: 'B3',
            'e-waste': 'B3',
            medical: 'B3'
        };

        return categories[normalized] || null;
    }


    // ==========================================
    // GAMBAR BOUNDING BOX YOLO
    // ==========================================

    function drawBoxes(detections, imageWidth, imageHeight) {

        const ctx = boxOverlay.getContext('2d');

        const width = preview.clientWidth;
        const height = preview.clientHeight;

        const dpr = window.devicePixelRatio || 1;

        boxOverlay.width = Math.round(width * dpr);
        boxOverlay.height = Math.round(height * dpr);

        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

        ctx.clearRect(0, 0, width, height);

        if (!imageWidth || !imageHeight) {
            return;
        }

        // Menghitung skala gambar
        const scale = Math.min(
            width / imageWidth,
            height / imageHeight
        );

        // Posisi gambar di dalam area preview
        const offsetX = (width - imageWidth * scale) / 2;
        const offsetY = (height - imageHeight * scale) / 2;

        detections.forEach(function (item) {

            if (!item.box || item.box.length !== 4) {
                return;
            }

            const [x1, y1, x2, y2] = item.box;

            const x = offsetX + x1 * scale;
            const y = offsetY + y1 * scale;

            const boxWidth = (x2 - x1) * scale;
            const boxHeight = (y2 - y1) * scale;

            const confidence = (
                Number(item.confidence) * 100
            ).toFixed(1);

            const text = `${item.class_name} ${confidence}%`;

            // Kotak deteksi
            ctx.strokeStyle = '#22c55e';
            ctx.lineWidth = 3;

            ctx.strokeRect(
                x,
                y,
                boxWidth,
                boxHeight
            );

            // Label deteksi
            ctx.font = 'bold 13px Arial';

            const textWidth = ctx.measureText(text).width;
            const textHeight = 22;

            const textY = Math.max(0, y - textHeight);

            ctx.fillStyle = '#16a34a';

            ctx.fillRect(
                x,
                textY,
                textWidth + 12,
                textHeight
            );

            ctx.fillStyle = '#ffffff';

            ctx.fillText(
                text,
                x + 6,
                textY + 15
            );
        });
    }


    // ==========================================
    // KAMERA OTOMATIS + DETEKSI GERAK LOKAL
    // ==========================================

    function stopMotionMonitoring() {
        if (motionInterval) {
            window.clearInterval(motionInterval);
            motionInterval = null;
        }

        motionBaseline = null;
        motionBaselineAt = 0;
        motionDetected = false;
    }

    function stopCamera() {
        stopMotionMonitoring();

        if (stream) {
            stream.getTracks().forEach(function (track) {
                track.stop();
            });

            stream = null;
        }

        video.srcObject = null;
        isCameraPaused = true;
        btnStopCamera.textContent = 'Nyalakan kamera';
        btnRetryCamera.classList.remove('hidden');
        setCameraStatus('Kamera mati. Tekan “Nyalakan kamera” untuk melanjutkan.');
    }

    async function openCamera(videoConstraints = {}) {
        try {
            return await navigator.mediaDevices.getUserMedia({
                video: {
                    ...videoConstraints,
                    frameRate: { ideal: CAMERA_FPS, max: CAMERA_FPS }
                },
                audio: false
            });
        } catch (error) {
            if (error.name !== 'OverconstrainedError' || (error.constraint && error.constraint !== 'frameRate')) {
                throw error;
            }

            return navigator.mediaDevices.getUserMedia({
                video: {
                    ...videoConstraints,
                    frameRate: { ideal: CAMERA_FPS }
                },
                audio: false
            });
        }
    }


    async function startCamera() {
        cameraBox.classList.remove('hidden');
        btnRetryCamera.classList.add('hidden');
        btnStopCamera.textContent = 'Matikan kamera';
        setCameraStatus('Mencari kamera DroidCam...');

        btnStopCamera.disabled = true;

        try {
            if (!navigator.mediaDevices?.getUserMedia) {
                throw new Error('Browser tidak mendukung akses kamera. Gunakan HTTPS.');
            }

            // 1. Minta izin kamera terlebih dahulu
            stream = await openCamera();

            // 2. Cari seluruh perangkat kamera
            const devices = await navigator.mediaDevices.enumerateDevices();

            const cameras = devices.filter(
                device => device.kind === 'videoinput'
            );

            console.table(cameras.map(camera => ({
                label: camera.label,
                deviceId: camera.deviceId
            })));

            // 3. Cari kamera DroidCam
            const droidCam = cameras.find(camera =>
                camera.label.toLowerCase().includes('droidcam')
            );

            if (droidCam) {
                const currentTrack = stream.getVideoTracks()[0];
                const currentDeviceId = currentTrack?.getSettings().deviceId;

                // 4. Pastikan menggunakan DroidCam, bukan kamera lain
                if (currentDeviceId !== droidCam.deviceId) {
                    stream.getTracks().forEach(track => track.stop());

                    stream = await openCamera({
                        deviceId: {
                            exact: droidCam.deviceId
                        },
                        width: { ideal: 1280 },
                        height: { ideal: 720 }
                    });
                }

                console.log('Kamera terpilih:', droidCam.label);

            } else {
                // Jika DroidCam tidak ditemukan, gunakan kamera default
                console.warn(
                    'DroidCam tidak ditemukan. Menggunakan kamera default.',
                    cameras
                );
            }

            // 5. Tampilkan video
            video.srcObject = stream;
            video.muted = true;
            video.autoplay = true;
            video.playsInline = true;

            await video.play();

            if (!video.videoWidth || !video.videoHeight) {
                await new Promise((resolve, reject) => {
                    video.addEventListener('loadedmetadata', resolve, {
                        once: true
                    });

                    video.addEventListener('error', reject, {
                        once: true
                    });
                });
            }

            console.log('Resolusi kamera:', video.videoWidth, video.videoHeight);

            isCameraPaused = false;

            setCameraStatus(
                'Kamera aktif. Menunggu sampah masuk ke area pemindaian...'
            );

            // 6. Aktifkan deteksi gerakan
            startMotionMonitoring();

        } catch (error) {
            console.error('Camera Error:', error);

            if (stream) {
                stream.getTracks().forEach(track => track.stop());
                stream = null;
            }

            video.srcObject = null;
            isCameraPaused = true;

            btnRetryCamera.classList.remove('hidden');
            btnStopCamera.textContent = 'Nyalakan kamera';

            setCameraStatus(
                `Kamera gagal dibuka: ${error.name} - ${error.message}`,
                true
            );
        } finally {
            btnStopCamera.disabled = false;
        }
    }


    function readMotionSample() {
        if (!video.videoWidth || !video.videoHeight || video.readyState < 2) {
            return null;
        }

        const width = 96;
        const height = 72;
        canvas.width = width;
        canvas.height = height;
        const context = canvas.getContext('2d', { willReadFrequently: true });
        context.drawImage(video, 0, 0, width, height);
        const pixels = context.getImageData(0, 0, width, height).data;
        const sample = new Uint8Array(width * height);

        for (let index = 0, pixel = 0; index < pixels.length; index += 4, pixel += 1) {
            sample[pixel] = Math.round(
                pixels[index] * 0.299 + pixels[index + 1] * 0.587 + pixels[index + 2] * 0.114
            );
        }

        return sample;
    }

    function measureMotion(sample, baseline) {
        let totalDifference = 0;
        let changedPixels = 0;

        for (let index = 0; index < sample.length; index += 1) {
            const difference = Math.abs(sample[index] - baseline[index]);
            totalDifference += difference;

            if (difference >= SIGNIFICANT_PIXEL_CHANGE) {
                changedPixels += 1;
            }
        }

        return {
            score: totalDifference / sample.length,
            changedArea: changedPixels / sample.length
        };
    }

    function startMotionMonitoring() {
        stopMotionMonitoring();
        setCameraStatus('Kamera aktif. Menunggu sampah masuk ke area pemindaian...');

        motionInterval = window.setInterval(function () {
            if (!stream || isAutoProcessing || isCameraPaused) {
                return;
            }

            const sample = readMotionSample();
            if (!sample) {
                return;
            }

            const now = performance.now();

            if (!motionBaseline) {
                motionBaseline = sample;
                motionBaselineAt = now;
            }

            const movement = measureMotion(sample, motionBaseline);
            if (now - motionBaselineAt >= MOTION_REFERENCE_INTERVAL) {
                motionBaseline = sample;
                motionBaselineAt = now;
            }

            const largeMotion = movement.score >= LARGE_MOTION_THRESHOLD || movement.changedArea >= LARGE_CHANGED_AREA;

            if (!motionDetected) {
                // Bandingkan dengan adegan terakhir, bukan hanya frame sebelumnya, agar objek yang masuk perlahan tidak terlewat.
                const sceneChange = sceneBaseline ? measureMotion(sample, sceneBaseline) : null;
                const entryMotion = !sceneChange || sceneChange.score >= ENTRY_MOTION_THRESHOLD || sceneChange.changedArea >= ENTRY_CHANGED_AREA;

                if (entryMotion) {
                    motionDetected = true;
                    lastMotionAt = now;
                    setCameraStatus('Memeriksa objek. Menunggu hingga tidak ada gerakan besar selama 4 detik...');
                }

                return;
            }

            if (largeMotion) {
                lastMotionAt = now;
                motionBaseline = sample;
                motionBaselineAt = now;
                setCameraStatus('Gerakan besar terdeteksi. Menunggu objek stabil selama 4 detik...');
                return;
            }

            if (now - lastMotionAt >= STABILITY_DELAY) {
                motionDetected = false;
                sceneBaseline = sample;
                captureAndSave();
                return;
            }

            setCameraStatus('Posisi sampah stabil. Gerakan kecil diabaikan, analisis segera dimulai...');
        }, MOTION_SAMPLE_INTERVAL);
    }

    function restartCameraAfterScan() {
        stopCamera();
        btnRetryCamera.classList.add('hidden');
        btnStopCamera.disabled = true;
        setCameraStatus('Scan selesai. Kamera akan menyala kembali dalam 10 detik.');

        const restartAt = performance.now() + 10000;
        cameraRestartInterval = window.setInterval(function () {
            const secondsRemaining = Math.ceil((restartAt - performance.now()) / 1000);

            if (secondsRemaining <= 0) {
                window.clearInterval(cameraRestartInterval);
                cameraRestartInterval = null;
                startCamera();
                return;
            }

            setCameraStatus(`Scan selesai. Kamera akan menyala kembali dalam ${secondsRemaining} detik.`);
        }, 1000);
    }

    async function captureAndSave() {
        if (isAutoProcessing || !video.videoWidth || !video.videoHeight) {
            return;
        }

        isAutoProcessing = true;
        setCameraStatus('Objek stabil 4 detik. Mengambil dan menganalisis foto...');
        setStatus('Mengirim satu foto ke AI untuk dianalisis...', '🤖');
        loadingDots.classList.remove('hidden');
        scanLine.classList.remove('hidden');
        const captureScale = Math.min(1, 1280 / Math.max(video.videoWidth, video.videoHeight));
        canvas.width = Math.round(video.videoWidth * captureScale);
        canvas.height = Math.round(video.videoHeight * captureScale);
        canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);

        try {
            const blob = await new Promise(function (resolve) {
                canvas.toBlob(resolve, 'image/jpeg', 0.82);
            });

            if (!blob) {
                throw new Error('Foto otomatis gagal diambil.');
            }

            const file = new File([blob], 'kamera-otomatis.jpg', { type: 'image/jpeg' });
            const formData = new FormData();
            formData.append('image', file);

            const response = await fetch(scanForm.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value,
                    'Accept': 'application/json'
                },
                body: formData
            });

            const data = await response.json();
            if (response.status === 422 && data.message === 'YOLO tidak menemukan objek sampah pada gambar.') {
                setStatus('Belum ada sampah terdeteksi. Letakkan sampah di depan kamera.');
                setCameraStatus('Kamera aktif. Menunggu sampah masuk ke area pemindaian...');
                return;
            }

            if (!response.ok) {
                throw new Error(data.message || 'Foto gagal dianalisis atau disimpan.');
            }

            if (previewObjectUrl) {
                URL.revokeObjectURL(previewObjectUrl);
            }

            previewObjectUrl = URL.createObjectURL(file);
            previewBox.classList.remove('hidden');
            preview.onload = function () {
                drawBoxes(data.detections || [], data.image_width, data.image_height);
            };
            preview.src = previewObjectUrl;

            const percentage = Number(data.confidence || 0).toFixed(2);
            const category = categoryForLabel(data.label);
            setStatus(
                `${category || 'Jenis belum dikenali'}: ${data.label} (${percentage}%). Hasil tersimpan.`,
                '✅'
            );
            if (stream) {
                restartCameraAfterScan();
            }
        } catch (error) {
            console.error('Automatic scan error:', error);
            const errorMessage = error.message || 'Penyebab tidak diketahui';
            setStatus(`Scan gagal: ${errorMessage}`, '⚠️', true);
            if (stream) {
                setCameraStatus(`Scan gagal: ${errorMessage}. Kamera menunggu gerakan berikutnya.`, true);
            }
        } finally {
            loadingDots.classList.add('hidden');
            scanLine.classList.add('hidden');
            isAutoProcessing = false;
            motionBaseline = null;
            motionBaselineAt = 0;
            motionDetected = false;
        }
    }

    btnStopCamera.addEventListener('click', function () {
        if (stream) {
            stopCamera();
            return;
        }

        sceneBaseline = null;
        startCamera();
    });

    btnRetryCamera.addEventListener('click', function () {
        sceneBaseline = null;
        startCamera();
    });


    // ==========================================
    // BERSIHKAN KAMERA DAN PREVIEW
    // ==========================================

    window.addEventListener('beforeunload', function () {
        window.clearInterval(cameraRestartInterval);

        if (stream) {
            stream.getTracks().forEach(function (track) {
                track.stop();
            });
        }

        if (previewObjectUrl) {
            URL.revokeObjectURL(previewObjectUrl);
        }
    });

    startCamera();

});
</script>
@endsection
