<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $attributes->get('title') ? $attributes->get('title') . ' | ' : '' }}{{ config('app.name', 'Laravel') }}
    </title>

    <meta name="description" content="Deputi 2 - Kementerian Koordinator Bidang Pangan">

    <!-- Link preview (WhatsApp, Telegram, Facebook, dll) -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:title"
        content="{{ $attributes->get('title') ? $attributes->get('title') . ' | ' : '' }}{{ config('app.name') }}">
    <meta property="og:description" content="Deputi 2 - Kementerian Koordinator Bidang Pangan">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('images/og-image.png') }}">
    <meta property="og:image:type" content="image/png">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:locale" content="id_ID">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #eaedfa;
        }

        /* ===== CITY BACKGROUND & LOGIN LAYOUT ===== */
        .city-page {
            /* Tinggi garis tanah skyline (rect 40px dari viewBox 1440x680, preserveAspectRatio slice) */
            --tanah: max(calc(100vw * 40 / 1440), calc(100dvh * 40 / 680));
            min-height: 100vh;
            height: 100vh;
            height: 100dvh;
            display: flex;
            flex-direction: column;
            position: relative;
            overflow: hidden;
            background: #eef2ff;
        }

        /* Brand: versi mobile (di atas skyline) disembunyikan di desktop */
        .city-brand {
            display: none;
        }

        /* Logo di atas kartu (desktop) */
        .city-brand-top {
            display: flex;
            justify-content: center;
            margin-bottom: 14px;
        }

        .city-brand-top img {
            height: 38px;
            width: auto;
            max-width: 100%;
            object-fit: contain;
        }

        .city-bg-scene {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
            pointer-events: none;
            overflow: hidden;
        }

        .city-bg-scene svg {
            width: 100%;
            height: 100%;
            display: block;
        }

        /* Konten Utama */
        .city-main {
            position: relative;
            z-index: 10;
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 16px 16px calc(var(--tanah) + 12px);
            min-height: 0;
            overflow-y: auto; /* cadangan: layar sangat pendek tetap bisa digulir, bukan terpotong */
        }

        /* Kartu form */
        .city-card {
            position: relative;
            overflow: hidden;
            background: #ffffff;
            border: 1px solid rgba(226, 232, 240, 0.9);
            border-radius: 24px;
            box-shadow:
                inset 0 1px 0 rgba(255, 255, 255, 0.9),
                0 0 0 1px rgba(15, 23, 42, 0.04),
                0 28px 56px -20px rgba(30, 64, 175, 0.32),
                0 10px 20px -10px rgba(15, 23, 42, 0.10);
            padding: 26px 28px 24px;
            width: 100%;
            max-width: 372px;
            animation: city-card-masuk .5s cubic-bezier(.32, .72, 0, 1) both;
        }

        /* Garis aksen gradasi di tepi atas kartu */
        .city-card::before {
            content: '';
            position: absolute;
            inset: 0 0 auto 0;
            height: 4px;
            background: linear-gradient(90deg, #1d4ed8, #6366f1 50%, #0ea5e9);
        }

        @keyframes city-card-masuk {
            from { opacity: 0; transform: translateY(12px) scale(.985); }
            to { opacity: 1; transform: none; }
        }

        @media (prefers-reduced-motion: reduce) { .city-card { animation: none; } }

        .city-card-logo {
            display: flex;
            justify-content: center;
            padding-bottom: 16px;
            margin-bottom: 16px;
            border-bottom: 1px solid #eef2f7;
        }

        .city-card-logo img {
            height: 52px;
            width: auto;
            max-width: 100%;
            object-fit: contain;
        }

        .city-card-title {
            font-size: 1.2rem;
            font-weight: 800;
            color: #1a1f36;
            text-align: center;
            margin-bottom: 4px;
            letter-spacing: -0.3px;
        }

        .city-card-sub {
            font-size: 0.82rem;
            color: #6b7280;
            text-align: center;
            margin-bottom: 14px;
        }

        .city-field {
            position: relative;
            margin-bottom: 10px;
        }

        .city-field label {
            display: block;
            font-size: 0.75rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 6px;
            letter-spacing: 0.02em;
        }

        .city-field .field-wrap {
            position: relative;
        }

        .city-field .field-icon {
            position: absolute;
            left: 13px;
            top: 50%;
            transform: translateY(-50%);
            width: 17px;
            height: 17px;
            color: #6b7280;
            pointer-events: none;
        }

        .city-field input {
            width: 100%;
            padding: 10px 40px 10px 40px;
            border: 1px solid #e3e8f0;
            border-radius: 12px;
            font-size: 0.85rem;
            color: #111827;
            background: #f7f9fc;
            outline: none;
            transition: border-color .2s, box-shadow .2s;
        }

        .city-field input:hover {
            border-color: #cfd7e3;
        }

        .city-field input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
            background: #ffffff;
        }

        .city-field input::placeholder {
            color: #9ca3af;
        }

        .city-field .eye-btn {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: #6b7280;
            display: flex;
            align-items: center;
            padding: 0;
        }

        .city-field .eye-btn:hover {
            color: #2563eb;
        }

        .city-error {
            font-size: 0.72rem;
            color: #ef4444;
            margin-top: 4px;
        }

        .city-status {
            font-size: 0.78rem;
            color: #16a34a;
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 8px;
            padding: 8px 12px;
            margin-bottom: 16px;
        }

        .city-btn {
            width: 100%;
            padding: 12px;
            margin-top: 6px;
            border-radius: 12px;
            background: linear-gradient(135deg, #2563eb, #4f46e5);
            color: #ffffff;
            font-size: 0.88rem;
            font-weight: 700;
            border: none;
            cursor: pointer;
            letter-spacing: 0.03em;
            transition: background .2s, transform .15s, box-shadow .2s;
            box-shadow: 0 6px 16px rgba(37, 99, 235, 0.30);
        }

        .city-btn:hover {
            background: linear-gradient(135deg, #1d4ed8, #4338ca);
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.38);
        }

        .city-copy {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            height: var(--tanah);
            z-index: 20;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.72rem;
            font-weight: 500;
            letter-spacing: .01em;
            color: #64748b;
            white-space: nowrap;
            pointer-events: none;
        }

        /* Layar laptop pendek: makin rapat supaya tetap muat tanpa scroll */
        @media (min-width: 641px) and (max-height: 720px) {
            .city-card { padding: 22px 26px 18px; }
            .city-card-logo { padding-bottom: 12px; margin-bottom: 12px; }
            .city-card-logo img { height: 44px; }
            .city-card-title { font-size: 1.3rem; }
            .city-card-sub { margin-bottom: 12px; }
            .city-field { margin-bottom: 9px; }
            .city-field input { padding-top: 9px; padding-bottom: 9px; }
        }

        /* Layar laptop pendek (mis. 1366x768 dengan zoom Windows 125-150%) */
        @media (min-width: 641px) and (max-height: 640px) {
            .city-main { padding-top: 10px; padding-bottom: calc(var(--tanah) + 8px); }
            .city-card { padding: 16px 24px 16px; max-width: 360px; border-radius: 20px; }
            .city-card::before { height: 3px; }
            .city-card-logo { padding-bottom: 10px; margin-bottom: 10px; }
            .city-card-logo img { height: 36px; }
            .city-card-title { font-size: 1.1rem; margin-bottom: 10px; }
            .city-card-sub { display: none; }
            .city-field { margin-bottom: 8px; }
            .city-field label { margin-bottom: 4px; font-size: .72rem; }
            .city-field input, .city-field .ta-select { padding-top: 8px; padding-bottom: 8px; font-size: .82rem; }
            .cap-img { height: 34px; width: 128px; }
            .city-btn { padding: 10px; margin-top: 4px; }
        }

        @media (min-width: 641px) and (max-height: 540px) {
            .city-card-logo { display: none; }
            .city-card { padding-top: 14px; }
        }

        /* ===== MOBILE ===== */
        @media (max-width: 640px) {
            .city-page {
                min-height: 100dvh;
                background: linear-gradient(180deg, #d4e4fb 0%, #e9f1fe 55%, #f4f8ff 100%);
            }

            .city-brand-top {
                display: none;
            }

            /* Brand di atas */
            .city-brand {
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 10px;
                position: relative;
                z-index: 10;
                padding: calc(env(safe-area-inset-top, 0px) + 22px) 16px 0;
                font-size: 1.25rem;
                font-weight: 700;
                color: #1e3a5f;
                letter-spacing: -0.2px;
            }

            .city-brand-logo {
                height: 38px;
                width: auto;
                max-width: 85%;
                object-fit: contain;
            }

            /* Skyline: kecil selebar layar, menempel di atas kartu */
            .city-bg-scene {
                position: relative;
                inset: auto;
                width: 100%;
                height: auto;
                aspect-ratio: 1440 / 680;
                margin-top: auto;
                margin-bottom: -28px;
                z-index: 1;
                max-height: 22dvh;
            }

            .city-bg-scene svg .sky-bg,
            .city-bg-scene svg .ground-strip {
                display: none;
            }

            .city-bg-scene svg * {
                vector-effect: non-scaling-stroke;
                stroke-width: 1px;
            }

            /* Kartu login */
            .city-main {
                flex: none;
                width: 100%;
                padding: 0 16px;
                justify-content: flex-start;
            }

            .city-card-logo img {
                height: 44px;
            }

            .city-card-logo {
                padding-bottom: 12px;
                margin-bottom: 12px;
            }

            .city-card {
                max-width: none;
                padding: 18px 18px 16px;
                border-radius: 22px;
                background: rgba(255, 255, 255, 0.97);
                box-shadow: 0 10px 30px rgba(37, 99, 235, 0.14);
            }

            .city-card-title {
                font-size: 1.35rem;
            }

            .city-card-sub {
                margin-bottom: 12px;
            }

            .city-field {
                margin-bottom: 10px;
            }

            .city-field input {
                padding: 11px 42px;
                font-size: 16px;
                /* cegah auto-zoom di iOS */
            }

            .city-btn {
                padding: 13px;
            }

            /* Footer ikut alur halaman, bukan melayang */
            .city-copy {
                position: static;
                height: auto;
                display: block;
                text-align: center;
                padding: 0 16px calc(env(safe-area-inset-bottom, 0px) + 10px);
                margin: 10px auto 0;
                font-size: .7rem;
                white-space: normal;
                color: #5b6b85;
            }
        }
    </style>
</head>

<body>

    @if ($attributes->get('split'))
        <div class="city-page">
            <div class="city-bg-scene">
                <x-city-skyline />
            </div>
            <div class="city-main">
                <div class="city-card">
                    {{-- Logo di dalam kartu (lebih besar, tidak tertutup langit-langit layar) --}}
                    <div class="city-card-logo">
                        <img src="{{ asset('images/logoheader.png') }}" alt="Kementerian Koordinator Bidang Pangan">
                    </div>
                    {{ $slot }}
                </div>
            </div>
            <div class="city-copy">&copy;2026 Biro Manajemen Kinerja Data dan Informasi</div>
        </div>

    @else
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gray-100">
            <div><a href="/"><x-application-logo class="w-20 h-20 fill-current text-gray-500" /></a></div>
            <div class="w-full sm:max-w-md mt-6 px-6 py-4 bg-white shadow-md overflow-hidden sm:rounded-lg">{{ $slot }}
            </div>
        </div>
    @endif

</body>

</html>