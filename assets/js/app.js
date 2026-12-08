/**
 * SmashCourt Frontend Interactivity & UI Helpers
 */
document.addEventListener('DOMContentLoaded', () => {
  // 1. Sidebar Toggle (Desktop collapse + Mobile offcanvas)
  const toggleBtn = document.getElementById('scSidebarToggle');
  const backdrop = document.getElementById('scSidebarBackdrop');

  if (toggleBtn) {
    if (window.innerWidth >= 992 && localStorage.getItem('sc_sidebar_collapsed') === '1') {
      document.body.classList.add('sidebar-collapsed');
    }

    toggleBtn.addEventListener('click', () => {
      if (window.innerWidth < 992) {
        document.body.classList.toggle('sidebar-mobile-open');
      } else {
        document.body.classList.toggle('sidebar-collapsed');
        localStorage.setItem(
          'sc_sidebar_collapsed',
          document.body.classList.contains('sidebar-collapsed') ? '1' : '0'
        );
      }
    });
  }

  if (backdrop) {
    backdrop.addEventListener('click', () => {
      document.body.classList.remove('sidebar-mobile-open');
    });
  }

  // 2. Bootstrap Tooltips
  const tooltipEls = document.querySelectorAll('[data-bs-toggle="tooltip"]');
  tooltipEls.forEach((el) => new bootstrap.Tooltip(el));

  // 3. SweetAlert2 Delete / Action Confirmation
  document.querySelectorAll('.js-confirm-delete').forEach((form) => {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      const title = this.dataset.title || 'Hapus Data?';
      const text = this.dataset.text || 'Data yang dihapus tidak dapat dikembalikan.';
      const confirmText = this.dataset.confirm || 'Ya, Hapus';

      Swal.fire({
        title: title,
        text: text,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#DC2626',
        cancelButtonColor: '#64748B',
        confirmButtonText: confirmText,
        cancelButtonText: 'Batal',
        reverseButtons: true,
      }).then((result) => {
        if (result.isConfirmed) {
          this.submit();
        }
      });
    });
  });

  // 4. Button Loading State on Form Submit
  document.querySelectorAll('form.js-submit-loading').forEach((form) => {
    form.addEventListener('submit', () => {
      const btn = form.querySelector('button[type="submit"]');
      if (btn && !btn.disabled) {
        btn.disabled = true;
        const originalHtml = btn.innerHTML;
        btn.dataset.originalHtml = originalHtml;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span>Memproses...';
      }
    });
  });

  // 5. DataTables Initialization
  if (typeof DataTable !== 'undefined') {
    document.querySelectorAll('.js-datatable').forEach((table) => {
      new DataTable(table, {
        language: {
          search: 'Cari:',
          lengthMenu: 'Tampilkan _MENU_ data',
          info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
          infoEmpty: 'Tidak ada data',
          infoFiltered: '(disaring dari _MAX_ total data)',
          zeroRecords: 'Tidak ditemukan data yang sesuai',
          paginate: {
            first: 'Awal',
            last: 'Akhir',
            next: 'Berikutnya',
            previous: 'Sebelumnya',
          },
        },
        pageLength: 10,
        order: [],
      });
    });
  }

  // 6. Flatpickr Initialization
  if (typeof flatpickr !== 'undefined') {
    document.querySelectorAll('.js-datepicker').forEach((el) => {
      flatpickr(el, {
        dateFormat: 'Y-m-d',
        altInput: true,
        altFormat: 'l, j F Y',
        locale: 'id',
        minDate: el.dataset.minDate || null,
      });
    });
  }

  // 7. Quick Global Search in Topbar
  const globalSearch = document.getElementById('scGlobalSearch');
  if (globalSearch) {
    globalSearch.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') {
        const q = globalSearch.value.trim();
        if (q.length > 0) {
          window.location.href = (window.SC_BASE_URL || '/smashcourt') + '/modules/booking/index.php?q=' + encodeURIComponent(q);
        }
      }
    });
  }
});

/**
 * Helper Toast SweetAlert2
 */
window.scToast = function (type, message) {
  const iconMap = {
    success: 'success',
    error: 'error',
    warning: 'warning',
    info: 'info',
  };
  Swal.fire({
    toast: true,
    position: 'top-end',
    icon: iconMap[type] || 'info',
    title: message,
    showConfirmButton: false,
    timer: 3500,
    timerProgressBar: true,
  });
};

window.formatRupiah = function (num) {
  return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
};

