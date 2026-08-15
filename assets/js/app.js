/**
 * EWU Smart Parking — Application JS
 */

(function () {
    'use strict';

    // Sidebar toggle (mobile)
    const sidebar = document.getElementById('appSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const toggle = document.getElementById('sidebarToggle');

    function closeSidebar() {
        sidebar?.classList.remove('show');
        overlay?.classList.remove('show');
    }

    toggle?.addEventListener('click', function () {
        sidebar?.classList.toggle('show');
        overlay?.classList.toggle('show');
    });
    overlay?.addEventListener('click', closeSidebar);

    // DataTables default init
    if (window.jQuery && $.fn.DataTable) {
        $.fn.dataTable.ext.errMode = 'none';
        $('.datatable').each(function () {
            const $table = $(this);
            // Skip DataTables initialization if table has a single colspan empty-state row
            if ($table.find('tbody td[colspan]').length > 0) {
                return;
            }
            if (!$.fn.DataTable.isDataTable(this)) {
                $table.DataTable({
                    pageLength: 10,
                    order: [],
                    language: {
                        search: 'Filter:',
                        lengthMenu: 'Show _MENU_ entries',
                    },
                });
            }
        });
    }

    // Confirm delete / destructive actions
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            const msg = el.getAttribute('data-confirm') || 'Are you sure?';
            if (!window.confirm(msg)) {
                e.preventDefault();
            }
        });
    });

    // Auto-dismiss alerts after 5s
    setTimeout(function () {
        document.querySelectorAll('.alert-dismissible').forEach(function (alert) {
            try {
                bootstrap.Alert.getOrCreateInstance(alert).close();
            } catch (err) { /* ignore */ }
        });
    }, 5000);

    // Bootstrap form validation
    document.querySelectorAll('.needs-validation').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });
})();

/**
 * Load available slots via AJAX for booking forms.
 */
function loadAvailableSlots(opts) {
    const {
        date,
        startTime,
        endTime,
        floorId,
        slotType,
        containerId,
        hiddenInputId,
    } = opts;

    const container = document.getElementById(containerId);
    const hidden = document.getElementById(hiddenInputId);
    if (!container || !date || !startTime || !endTime) return;

    container.innerHTML = '<div class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm me-2"></div>Loading slots...</div>';

    const params = new URLSearchParams({
        date: date,
        start_time: startTime,
        end_time: endTime,
    });
    if (floorId) params.set('floor_id', floorId);
    if (slotType) params.set('slot_type', slotType);

    const baseUrl = typeof window.BASE_URL !== 'undefined' ? window.BASE_URL : '';
    fetch(baseUrl + '/ajax/available_slots.php?' + params.toString())
        .then((r) => r.json())
        .then((data) => {
            if (!data.success || !data.slots || !data.slots.length) {
                const msg = (data && data.message) ? data.message : 'No available slots for the selected time.';
                container.innerHTML = `<div class="alert alert-warning mb-0">${msg}</div>`;
                if (hidden) hidden.value = '';
                return;
            }
            let html = '<div class="slot-grid">';
            data.slots.forEach((s) => {
                html += `<div class="slot-tile available" data-slot-id="${s.slot_id}" tabindex="0" role="button">
                    <div class="slot-num">${s.slot_number}</div>
                    <div class="slot-type">${s.floor_name} · ${s.slot_type}</div>
                </div>`;
            });
            html += '</div>';
            container.innerHTML = html;

            container.querySelectorAll('.slot-tile').forEach((tile) => {
                tile.addEventListener('click', function () {
                    container.querySelectorAll('.slot-tile').forEach((t) => t.classList.remove('selected'));
                    tile.classList.add('selected');
                    if (hidden) hidden.value = tile.getAttribute('data-slot-id');
                });
            });
        })
        .catch(() => {
            container.innerHTML = '<div class="alert alert-danger mb-0">Failed to load slots.</div>';
        });
}

window.loadAvailableSlots = loadAvailableSlots;
