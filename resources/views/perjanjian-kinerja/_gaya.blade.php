{{--
CSS modul Perjanjian Kinerja. Sengaja ditulis sebagai CSS biasa (prefix pk-/pp-),
supaya tampil benar tanpa perlu build ulang Tailwind (npm run build).
--}}
@once
    <style>
        [x-cloak] {
            display: none !important;
        }

        /* ---------- Latar halaman (ikut CSS global --ui-bg) ---------- */
        .pk-halaman {
            background: var(--ui-bg, #f9fafb);
            min-height: 100%;
        }

        /* ---------- Layout 2 kolom: form | preview ---------- */
        .pk-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1.5rem;
            align-items: start;
        }

        @media (min-width: 1180px) {
            .pk-grid {
                grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
            }
        }

        /* ---------- Kartu form ---------- */
        .pk-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 1rem;
            padding: 1.1rem 1.25rem 1.25rem;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
        }

        .pk-card-head {
            display: flex;
            align-items: flex-start;
            gap: .75rem;
            margin-bottom: 1rem;
        }

        .pk-card-head h3 {
            font-size: .95rem;
            font-weight: 600;
            color: #1f2937;
            line-height: 1.3;
        }

        .pk-card-head p {
            font-size: .75rem;
            color: #9ca3af;
            margin-top: .1rem;
        }

        .pk-step {
            flex: none;
            width: 1.75rem;
            height: 1.75rem;
            border-radius: .6rem;
            background: #eff6ff;
            color: #1d4ed8;
            font-size: .8rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .pk-row {
            display: grid;
            gap: .75rem;
            grid-template-columns: minmax(0, 1fr);
        }

        @media (min-width: 640px) {
            .pk-row-2 {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .pk-row-3 {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }

            .pk-span-2 {
                grid-column: span 2 / span 2;
            }
        }

        .pk-field {
            display: block;
            min-width: 0;
        }

        .pk-field>span {
            display: block;
            font-size: .75rem;
            font-weight: 600;
            color: #4b5563;
            margin-bottom: .3rem;
        }

        .pk-field>small {
            display: block;
            font-size: .7rem;
            color: #9ca3af;
            margin-top: .3rem;
        }

        .pk-input {
            width: 100%;
            border: 1px solid #e5e7eb;
            border-radius: .6rem;
            padding: .55rem .75rem;
            font-size: .85rem;
            background: #fff;
            color: #111827;
            outline: none;
            transition: border-color .15s, box-shadow .15s;
            resize: vertical;
        }

        .pk-input:focus {
            border-color: #60a5fa;
            box-shadow: 0 0 0 1px #60a5fa;
        }

        textarea.pk-input {
            line-height: 1.4;
            min-height: 2.4rem;
        }

        .pk-link {
            color: #2563eb;
            font-weight: 500;
            background: none;
            border: 0;
            padding: 0;
            cursor: pointer;
        }

        .pk-link:hover {
            text-decoration: underline;
        }

        /* Para pihak */
        .pk-pihak {
            border: 1px solid #f1f5f9;
            background: #f8fafc;
            border-radius: .8rem;
            padding: .85rem;
            display: grid;
            gap: .65rem;
        }

        .pk-pihak+.pk-pihak {
            margin-top: .75rem;
        }

        .pk-pihak-label {
            display: flex;
            align-items: baseline;
            gap: .5rem;
            font-size: .8rem;
            font-weight: 700;
            color: #1e3a8a;
        }

        .pk-pihak-label em {
            font-style: normal;
            font-weight: 500;
            font-size: .7rem;
            color: #94a3b8;
        }

        /* Ambil dari Master IKU */
        .pk-iku {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: .6rem .9rem;
            margin-bottom: .9rem;
            padding: .7rem .85rem;
            border-radius: .8rem;
            background: #f0f9ff;
            border: 1px solid #e0f2fe;
        }

        .pk-iku-teks {
            min-width: 0;
            flex: 1 1 15rem;
            font-size: .78rem;
            color: #0c4a6e;
        }

        .pk-iku-teks b {
            display: block;
            font-size: .8rem;
        }

        .pk-iku-teks span {
            color: #0369a1;
            opacity: .8;
        }

        .pk-iku-aksi {
            display: flex;
            gap: .4rem;
            align-items: center;
            flex: none;
        }

        .pk-iku-aksi .pk-input {
            width: auto;
            padding-top: .4rem;
            padding-bottom: .4rem;
            font-size: .8rem;
        }

        /* Sasaran & indikator */
        .pk-sasaran {
            border: 1px solid #e5e7eb;
            border-radius: .8rem;
            padding: .75rem;
            background: #fcfdff;
        }

        .pk-sasaran-top {
            display: flex;
            gap: .5rem;
            align-items: flex-start;
        }

        .pk-kode {
            width: 4.6rem !important;
            flex: none;
            text-align: center;
            font-weight: 600;
        }

        .pk-tools {
            display: inline-flex;
            gap: .25rem;
            flex: none;
        }

        .pk-icon {
            width: 1.9rem;
            height: 1.9rem;
            border-radius: .5rem;
            border: 1px solid #e5e7eb;
            background: #fff;
            color: #64748b;
            font-size: .8rem;
            line-height: 1;
            cursor: pointer;
        }

        .pk-icon:hover:not(:disabled) {
            background: #f1f5f9;
            color: #0f172a;
        }

        .pk-icon:disabled {
            opacity: .35;
            cursor: default;
        }

        .pk-icon-del:hover:not(:disabled) {
            background: #fef2f2 !important;
            color: #dc2626 !important;
            border-color: #fecaca;
        }

        .pk-ind-head {
            display: flex;
            gap: .5rem;
            padding: .7rem 0 .3rem;
            font-size: .68rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: #94a3b8;
        }

        .pk-ind,
        .pk-keg {
            display: flex;
            gap: .5rem;
            align-items: flex-start;
        }

        .pk-ind+.pk-ind {
            margin-top: .4rem;
        }

        .pk-ind-no {
            flex: none;
            width: 1.9rem;
            text-align: center;
            font-size: .8rem;
            font-weight: 600;
            color: #64748b;
            padding-top: .55rem;
        }

        .pk-ind-target {
            flex: none;
            width: 6.5rem !important;
        }

        .pk-ind-head .pk-ind-no {
            padding-top: 0;
            font-size: .68rem;
            color: #94a3b8;
        }

        textarea.pk-auto {
            resize: none;
            overflow: hidden;
        }

        .pk-ind-aksi {
            flex: none;
            width: 1.9rem;
        }

        .pk-rp {
            flex: none;
            width: 11rem;
            position: relative;
        }

        .pk-rp span {
            position: absolute;
            left: .7rem;
            top: 50%;
            transform: translateY(-50%);
            font-size: .8rem;
            color: #94a3b8;
            pointer-events: none;
        }

        .pk-rp .pk-input {
            padding-left: 2rem;
            text-align: right;
        }

        .pk-total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: .75rem;
            padding: .6rem .85rem;
            border-radius: .6rem;
            background: #eff6ff;
            font-size: .8rem;
            color: #1e3a8a;
        }

        .pk-add {
            width: 100%;
            border: 1.5px dashed #cbd5e1;
            border-radius: .7rem;
            padding: .55rem;
            font-size: .8rem;
            font-weight: 600;
            color: #2563eb;
            background: #fff;
            cursor: pointer;
            transition: background .15s, border-color .15s;
        }

        .pk-add:hover {
            background: #eff6ff;
            border-color: #93c5fd;
        }

        .pk-add-sm {
            width: auto;
            margin: .55rem 0 0 2.4rem;
            padding: .3rem .8rem;
            font-size: .75rem;
        }

        @media (max-width: 639px) {

            .pk-sasaran-top,
            .pk-keg {
                flex-wrap: wrap;
            }

            .pk-rp {
                width: 100%;
            }

            .pk-ind-target {
                width: 5rem !important;
            }
        }

        /* Tombol */
        .pk-actions {
            display: flex;
            justify-content: flex-end;
            gap: .5rem;
            flex-wrap: wrap;
        }

        .pk-btn {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            border-radius: .7rem;
            padding: .6rem 1.1rem;
            font-size: .85rem;
            font-weight: 600;
            cursor: pointer;
            border: 1px solid transparent;
            transition: background .15s, box-shadow .15s;
            text-decoration: none;
            white-space: nowrap;
        }

        .pk-btn-primary {
            background: #2563eb;
            color: #fff;
            box-shadow: 0 1px 2px rgba(37, 99, 235, .3);
        }

        .pk-btn-primary:hover {
            background: #1d4ed8;
        }

        .pk-btn-ghost {
            background: #fff;
            color: #374151;
            border-color: #e5e7eb;
        }

        .pk-btn-ghost:hover {
            background: #f9fafb;
        }

        .pk-btn-sm {
            padding: .4rem .75rem;
            font-size: .75rem;
            border-radius: .55rem;
        }

        /* ---------- Preview ---------- */
        .pk-preview-col {
            min-width: 0;
        }

        @media (min-width: 1180px) {
            .pk-preview-col {
                position: sticky;
                top: 1rem;
            }
        }

        .pk-preview-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 0 .25rem .75rem;
        }

        .pk-preview-head h3 {
            font-size: .85rem;
            font-weight: 600;
            color: #1f2937;
        }

        .pk-preview-head p {
            font-size: .7rem;
            color: #9ca3af;
            display: flex;
            align-items: center;
            gap: .35rem;
        }

        .pk-dot {
            display: inline-block;
            width: .38rem;
            height: .38rem;
            border-radius: 999px;
            background: #34d399;
        }

        .pk-preview-box {
            background: linear-gradient(180deg, #f3f4f6, #e5e7eb);
            border: 1px solid #e5e7eb;
            border-radius: 1rem;
            padding: .75rem;
            max-height: calc(100vh - 6.5rem);
            overflow-y: auto;
            scrollbar-gutter: stable;
        }

        .pk-stage {
            width: 100%;
            position: relative;
            overflow: hidden;
        }

        .pk-pages {
            width: 794px;
            transform-origin: top left;
        }

        /* Kertas A4 @96dpi, margin sama dengan PDF (40px 60px) */
        .pk-paper {
            background: #fff;
            width: 794px;
            min-height: 1123px;
            padding: 40px 60px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, .12);
            font-family: Arial, sans-serif;
            font-size: 13.5px;
            line-height: 1.45;
            color: #000;
        }

        .pk-paper+.pk-paper {
            margin-top: 18px;
        }

        .pk-paper b,
        .pk-paper .b {
            font-weight: bold;
        }

        .pp-kop {
            width: 100%;
            border-bottom: 4px double #000;
            margin-bottom: 22px;
            border-collapse: collapse;
        }

        .pp-kop td {
            vertical-align: middle;
            padding-bottom: 8px;
        }

        .pp-logo {
            width: 131px;
            padding-left: 30px;
        }

        .pp-logo img {
            width: 105px;
            height: auto;
        }

        .pp-org {
            text-align: center;
            font-weight: bold;
            font-size: 16px;
            line-height: 1.3;
        }

        .pp-alamat {
            text-align: center;
            font-size: 13.5px;
            line-height: 1.45;
        }

        .pp-judul {
            text-align: center;
            font-weight: bold;
            font-size: 14px;
            line-height: 1.4;
            margin-bottom: 18px;
        }

        .pp-par {
            text-align: justify;
            margin: 0 0 14px;
        }

        .pp-pihak {
            border-collapse: collapse;
            margin-bottom: 2px;
        }

        .pp-pihak td {
            vertical-align: top;
            padding: 0 0 1px;
        }

        .pp-pihak td.no {
            width: 32px;
            padding-left: 6px;
        }

        .pp-pihak td.lb {
            width: 62px;
        }

        .pp-pihak td.cl {
            width: 18px;
        }

        .pp-sebut {
            margin-bottom: 16px;
        }

        .pp-ttd {
            width: 100%;
            border-collapse: collapse;
        }

        .pp-ttd td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            padding: 0 8px;
        }

        .pp-ttd td.ruang {
            height: 78px;
        }

        .pp-gap {
            display: inline-block;
            width: 60px;
        }

        .pp-sp {
            display: inline-block;
            width: 4px;
        }

        .pp-lamp-kepala {
            width: 46%;
            margin-left: 54%;
            font-weight: bold;
            line-height: 1.35;
            margin-bottom: 26px;
        }

        .pp-tabel {
            width: 100%;
            border-collapse: collapse;
            font-size: 12.5px;
            margin-bottom: 16px;
        }

        .pp-tabel th,
        .pp-tabel td {
            border: 1px solid #000;
            padding: 5px 6px;
            vertical-align: top;
        }

        .pp-tabel th {
            background: #c6dbf1;
            text-align: center;
            vertical-align: middle;
            font-weight: bold;
        }

        .pp-tabel .c {
            text-align: center;
        }

        .pp-tabel .r {
            text-align: right;
            white-space: nowrap;
        }
    </style>
@endonce