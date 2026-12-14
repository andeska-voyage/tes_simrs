</main>

<footer class="bg-light border-top py-3 mt-5">
    <div class="container text-center text-muted small">
        &copy; <?= date('Y') ?> <?= e(APP_NAME) ?> &middot; Dibangun dengan PHP &amp; MySQL &middot;
        <span class="text-danger-emphasis">Keamanan: PDO Prepared Statement + CSRF + XSS escaping</span>
    </div>
</footer>

<!-- Bootstrap 5 JS bundle (CDN) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(APP_URL) ?>/assets/js/app.js"></script>
<!-- include searching -->
<script type="text/javascript">
	
const pasienList = <?= json_encode($pasien_list, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

const searchPasien = document.getElementById('searchPasien');
const hasilPasien = document.getElementById('hasilPasien');
const pasienId = document.getElementById('pasien_id');
const pasienTerpilih = document.getElementById('pasienTerpilih');

searchPasien.addEventListener('input', function () {
    const keyword = this.value.toLowerCase().trim();

    hasilPasien.innerHTML = '';
    pasienId.value = '';
    pasienTerpilih.textContent = 'Belum ada pasien dipilih.';

    if (keyword.length === 0) {
        hasilPasien.style.display = 'none';
        return;
    }

    const hasil = pasienList.filter(p => {
        return (
            (p.nama_lengkap || '').toLowerCase().includes(keyword) ||
            (p.no_rm || '').toLowerCase().includes(keyword) ||
            (p.nik || '').toLowerCase().includes(keyword)
        );
    });

    if (hasil.length === 0) {
        hasilPasien.innerHTML = `
            <div class="list-group-item text-danger">
                Pasien tidak ditemukan.
            </div>
        `;
    } else {
        hasil.forEach(p => {
            const item = document.createElement('button');

            item.type = 'button';
            item.className = 'list-group-item list-group-item-action';

            item.textContent =
                `${p.nama_lengkap} · RM: ${p.no_rm} · NIK: ${p.nik || '-'}`;

            item.addEventListener('click', function () {
                pasienId.value = p.id;
                searchPasien.value = p.nama_lengkap;
                pasienTerpilih.textContent =
                    `Pasien dipilih: ${p.nama_lengkap} | RM: ${p.no_rm}`;

                hasilPasien.style.display = 'none';
            });

            hasilPasien.appendChild(item);
        });
    }

    hasilPasien.style.display = 'block';
});

</script>

</body>
</html>
