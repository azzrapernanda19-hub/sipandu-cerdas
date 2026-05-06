/**
 * SIPANDU CERDAS - Frontend JS
 */
(function () {
    'use strict';

    // Sidebar toggle (mobile)
    document.addEventListener('click', function (e) {
        const trigger = e.target.closest('[data-toggle-sidebar]');
        if (trigger) {
            document.querySelector('.app-shell')?.classList.toggle('sidebar-open');
        } else if (e.target.closest('.app-shell.sidebar-open') === null
            && document.querySelector('.app-shell.sidebar-open')) {
            // klik di luar -> tutup overlay
            const shell = document.querySelector('.app-shell.sidebar-open');
            if (e.target === shell) shell.classList.remove('sidebar-open');
        }
    });

    // Init DataTables on tables with class "datatable"
    document.addEventListener('DOMContentLoaded', function () {
        if (window.jQuery && window.jQuery.fn.DataTable) {
            window.jQuery('table.datatable').each(function () {
                if (window.jQuery.fn.DataTable.isDataTable(this)) return;
                window.jQuery(this).DataTable({
                    pageLength: 10,
                    lengthMenu: [10, 25, 50, 100],
                    language: {
                        search: 'Cari:',
                        lengthMenu: 'Tampil _MENU_ data',
                        info: 'Menampilkan _START_-_END_ dari _TOTAL_ data',
                        infoEmpty: 'Tidak ada data',
                        infoFiltered: '(disaring dari _MAX_ data)',
                        zeroRecords: 'Tidak ditemukan data yang cocok',
                        paginate: { previous: 'Sebelumnya', next: 'Berikutnya' },
                    },
                });
            });
        }

        // Auto-update persentase ketika kondisi sarpras berubah
        document.querySelectorAll('select[data-kondisi-target]').forEach(function (select) {
            const targetId = select.dataset.kondisiTarget;
            const target = document.getElementById(targetId);
            if (!target) return;
            const map = {
                baik: 0,
                rusak_ringan: 30,
                rusak_sedang: 60,
                rusak_berat: 90,
            };
            const update = function () {
                target.value = (map[select.value] ?? 0) + '%';
            };
            select.addEventListener('change', update);
            update();
        });

        // Konfirmasi delete
        document.querySelectorAll('form[data-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                if (!confirm(form.dataset.confirm || 'Yakin ingin melanjutkan?')) {
                    e.preventDefault();
                }
            });
        });
    });
})();
