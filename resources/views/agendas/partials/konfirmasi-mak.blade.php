{{-- Konfirmasi sebelum simpan kalau MAK yang dipilih ternyata milik unit lain.
     Pakai: @include('agendas.partials.konfirmasi-mak', ['formId' => 'anggaran-form'])  (form dicari lewat id,
     atau lewat selector CSS di 'formSelector'). Data pemilik dibaca dari data-pemilik di #mak-select. --}}
<script>
    (function () {
        var form = document.querySelector(@js($formSelector ?? ('#' . ($formId ?? 'anggaran-form'))));
        var select = document.getElementById('mak-select');
        if (!form || !select) return;
        var lolos = false;

        form.addEventListener('submit', function (e) {
            if (lolos) return;
            var opt = select.selectedOptions[0];
            var pemilik = opt ? (opt.dataset.pemilik || '') : '';
            if (!pemilik || !select.value || select.value === '__manual__') return;
            e.preventDefault();
            e.stopImmediatePropagation();
            var kirim = e.submitter;
            window.appDialog.confirm({
                judul: 'MAK ini bukan milik unit Anda',
                pesan: 'MAK ' + select.value + ' tercatat milik ' + pemilik + '. Pastikan memang boleh memakai anggaran unit tersebut sebelum menyimpan.',
                varian: 'merah',
                teksOk: 'Ya, tetap simpan'
            }).then(function (ya) {
                if (!ya) return;
                lolos = true;
                if (form.requestSubmit) { form.requestSubmit(kirim || undefined); } else { form.submit(); }
            });
        }, true);
    })();
</script>
