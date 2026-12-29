document.addEventListener('DOMContentLoaded', function () {
    var panel     = document.getElementById('panelForm');
    var btnTambah = document.getElementById('btnTambah');
    var btnBatal  = document.getElementById('btnBatal');

    function hariIni() {
        var d = new Date();
        d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
        return d.toISOString().slice(0, 10);
    }

    // Hapus semua tanda/pesan error di form
    function bersihkanGalat(form) {
        form.querySelectorAll('.form-group.error').forEach(function (g) { g.classList.remove('error'); });
        form.querySelectorAll('.pesan-error').forEach(function (p) { p.style.display = 'none'; p.textContent = ''; });
        form.querySelectorAll('[data-unik]').forEach(function (i) { i.removeAttribute('data-dipakai'); });
    }

    // Kosongkan isian form (mode Tambah)
    function kosongkan(form) {
        form.querySelectorAll('input, select, textarea').forEach(function (el) {
            if (el.type === 'hidden' || el.type === 'submit' || el.type === 'button') return;
            if (el.type === 'file') { el.value = ''; return; }
            var def = el.getAttribute('data-default');
            el.value = def === 'today' ? hariIni() : (def !== null ? def : '');
        });
        bersihkanGalat(form);
    }

    // ---------- Panel Tambah / Ubah ----------
    if (panel && btnTambah) {
        var form = panel.querySelector('form');

        btnTambah.addEventListener('click', function (e) {
            e.preventDefault();
            if (form.querySelector('[name=id]').value !== '0') { location.href = this.href; return; } // sedang mode ubah
            kosongkan(form);
            panel.style.display = '';
            var pertama = form.querySelector('input:not([type=hidden]), select, textarea');
            if (pertama) pertama.focus();
        });

        if (btnBatal) {
            btnBatal.addEventListener('click', function (e) {
                e.preventDefault();
                if (form.querySelector('[name=id]').value !== '0') { location.href = this.href; return; }
                kosongkan(form);
                panel.style.display = 'none';
            });
        }

        // Jangan kirim form jika masih ada nama ganda
        form.addEventListener('submit', function (e) {
            var bentrok = form.querySelector('[data-unik][data-dipakai="1"]');
            if (bentrok) {
                e.preventDefault();
                bentrok.focus();
            }
        });
    }

    // ---------- Cek nama ganda langsung saat mengetik ----------
    document.querySelectorAll('input[data-unik]').forEach(function (input) {
        var grup = input.closest('.form-group');
        var form = input.form;
        var pesan = document.createElement('div');
        pesan.className = 'pesan-error';
        pesan.style.display = 'none';
        grup.appendChild(pesan);

        var timer = null;
        var urutan = 0;

        function tampilkan(ada, nilai) {
            if (ada) {
                grup.classList.add('error');
                pesan.textContent = '"' + nilai + '" sudah ada. Gunakan nama lain.';
                pesan.style.display = 'block';
                input.setAttribute('data-dipakai', '1');
            } else {
                grup.classList.remove('error');
                pesan.style.display = 'none';
                pesan.textContent = '';
                input.removeAttribute('data-dipakai');
            }
        }

        function cek() {
            var nilai = input.value.trim();
            var saya = ++urutan;

            if (nilai === '') { tampilkan(false, ''); return; }

            var idEl = form.querySelector('[name=id]');
            var url = 'cek.php?tabel=' + encodeURIComponent(input.getAttribute('data-unik'))
                    + '&nama=' + encodeURIComponent(nilai)
                    + '&id=' + encodeURIComponent(idEl ? idEl.value : '0');

            fetch(url, { credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (saya === urutan) tampilkan(!!d.ada, nilai); // abaikan respons lama
                })
                .catch(function () { /* jika gagal, server tetap memvalidasi saat simpan */ });
        }

        input.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(cek, 250);
        });
        input.addEventListener('blur', cek);
    });

    // ---------- Baris tabel yang bisa diklik ----------
    document.querySelectorAll('tr[data-href]').forEach(function (tr) {
        tr.addEventListener('click', function (e) {
            if (e.target.closest('a, button, form, input, select, textarea, label')) return;
            location.href = tr.getAttribute('data-href');
        });
    });

    // ---------- Pesan sukses hilang sendiri ----------
    document.querySelectorAll('.alert.ok').forEach(function (el) {
        setTimeout(function () { el.style.display = 'none'; }, 6000);
    });
});
