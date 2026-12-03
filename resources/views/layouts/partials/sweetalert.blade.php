<script>
    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true
    });

    @if (session('success'))
        Toast.fire({
            icon: 'success',
            title: "{{ session('success') }}"
        });
    @endif

    @if (session('error'))
        Swal.fire({
            icon: 'error',
            title: 'Gagal!',
            text: "{{ session('error') }}",
            confirmButtonColor: '#dc3545'
        });
    @endif

    window.konfirmasiHapus = function(formId, namaData = 'Data ini') {
        Swal.fire({
            title: 'Hapus ' + namaData + '?',
            text: "Data yang dihapus tidak dapat dikembalikan!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById(formId).submit();
            }
        });
    };

    window.tesToast = function() {
        Toast.fire({
            icon: 'success',
            title: 'Notifikasi SweetAlert2 berfungsi normal!'
        });
    };

    window.tesFitur = function(namaMenu) {
        Swal.fire({
            icon: 'info',
            title: 'Menu ' + namaMenu,
            text: 'Halaman ini siap kita bangun pada tahap berikutnya.',
            confirmButtonColor: '#2563eb'
        });
    };

    // if (typeof Swal !== 'undefined') {
    //     Swal.fire({
    //         title: 'Keluar dari Aplikasi?',
    //         text: 'Sesi login Anda akan diakhiri.',
    //         icon: 'question',
    //         showCancelButton: true,
    //         confirmButtonColor: '#dc3545',
    //         cancelButtonColor: '#6c757d',
    //         confirmButtonText: 'Ya, Keluar',
    //         cancelButtonText: 'Batal'
    //     }).then((result) => {
    //         if (result.isConfirmed) {
    //             document.getElementById('formLogout').submit();
    //         }
    //     });
    // } else if (confirm('Keluar dari aplikasi?')) {
    //     document.getElementById('formLogout').submit();
    // }
    window.konfirmasiLogout = function() {
        const form = document.getElementById('formLogout');
    }
</script>
