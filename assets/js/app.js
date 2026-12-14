// ===== JS SIMRS =====

// Auto-dismiss alert setelah 5 detik
document.addEventListener('DOMContentLoaded', function () {
    setTimeout(function () {
        document.querySelectorAll('.alert').forEach(function (el) {
            var alert = bootstrap.Alert.getInstance(el) || new bootstrap.Alert(el);
            alert.close();
        });
    }, 5000);

    // Konfirmasi hapus
    document.querySelectorAll('[data-confirm]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            if (!confirm(this.getAttribute('data-confirm'))) {
                e.preventDefault();
                e.stopPropagation();
            }
        });
    });
});

// Auto refresh layar antrian tiap 15 detik (hanya di halaman antrian)
if (typeof AUTO_REFRESH !== 'undefined' && AUTO_REFRESH) {
    setInterval(function () {
        window.location.reload();
    }, 15000);
}
