/**
 * OpsDeck Helpdesk - Client JS
 * Zero inline onclick handlers — 100% declarative data-* event delegation
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Auto-dismiss flash alerts after 5s
    const flash = document.getElementById('flash-alert');
    if (flash) {
        setTimeout(() => {
            flash.style.opacity = '0';
            flash.style.transition = 'opacity 0.25s ease';
            setTimeout(() => flash.remove(), 260);
        }, 5000);
    }

    // 2. Close buttons for flash alerts
    document.querySelectorAll('[data-dismiss-alert]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = btn.closest('.alert');
            if (target) target.remove();
        });
    });

    // 3. Mobile Sidebar Drawer
    const shell = document.getElementById('app-shell');
    const toggleBtn = document.querySelector('[data-sidebar-toggle]');
    const backdrop = document.querySelector('[data-sidebar-backdrop]');
    if (shell && toggleBtn) {
        toggleBtn.addEventListener('click', () => shell.classList.toggle('sidebar-open'));
    }
    if (shell && backdrop) {
        backdrop.addEventListener('click', () => shell.classList.remove('sidebar-open'));
    }

    // 4. Generic Modal Open / Close
    document.addEventListener('click', (e) => {
        const openTrigger = e.target.closest('[data-modal-open]');
        if (openTrigger) {
            const id = openTrigger.getAttribute('data-modal-open');
            const modal = id ? document.getElementById(id) : null;
            if (modal) modal.classList.remove('hidden');
            return;
        }

        const closeTrigger = e.target.closest('[data-modal-close]');
        if (closeTrigger) {
            const modal = closeTrigger.closest('.modal-backdrop');
            if (modal) modal.classList.add('hidden');
            return;
        }

        if (e.target.classList && e.target.classList.contains('modal-backdrop')) {
            e.target.classList.add('hidden');
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-backdrop:not(.hidden)').forEach((m) => m.classList.add('hidden'));
            if (shell) shell.classList.remove('sidebar-open');
        }
    });

    // 5. Declarative Edit / Action Modal Population (XSS-safe via dataset)
    document.addEventListener('click', (e) => {
        const assignBtn = e.target.closest('[data-assign-ticket]');
        if (assignBtn) {
            const modal = document.getElementById('assign-modal');
            const form = document.getElementById('assign-form');
            if (modal && form) {
                const base = assignBtn.dataset.actionUrl || '';
                form.setAttribute('action', base);
                const titleEl = document.getElementById('assign-ticket-title');
                if (titleEl) titleEl.textContent = `#${assignBtn.dataset.ticketId || ''} — ${assignBtn.dataset.ticketTitle || ''}`;
                const techSel = document.getElementById('assign-tech-id');
                if (techSel) techSel.value = assignBtn.dataset.techId || '';
                const prioSel = document.getElementById('assign-priority');
                if (prioSel) prioSel.value = assignBtn.dataset.priority || 'normal';
                modal.classList.remove('hidden');
            }
            return;
        }

        const rejectBtn = e.target.closest('[data-reject-ticket]');
        if (rejectBtn) {
            const modal = document.getElementById('reject-modal');
            const form = document.getElementById('reject-form');
            if (modal && form) {
                form.setAttribute('action', rejectBtn.dataset.actionUrl || '');
                const label = document.getElementById('reject-ticket-label');
                if (label) label.textContent = `#${rejectBtn.dataset.ticketId || ''}`;
                modal.classList.remove('hidden');
            }
            return;
        }

        const editUserBtn = e.target.closest('[data-edit-user]');
        if (editUserBtn) {
            const modal = document.getElementById('edit-user-modal');
            const form = document.getElementById('edit-user-form');
            if (modal && form) {
                form.setAttribute('action', editUserBtn.dataset.actionUrl || '');
                document.getElementById('edit-user-name').value = editUserBtn.dataset.name || '';
                document.getElementById('edit-user-email').value = editUserBtn.dataset.email || '';
                document.getElementById('edit-user-role').value = editUserBtn.dataset.role || 'user';
                const pw = document.getElementById('edit-user-password');
                if (pw) pw.value = '';
                modal.classList.remove('hidden');
            }
            return;
        }

        const editCatBtn = e.target.closest('[data-edit-category]');
        if (editCatBtn) {
            const modal = document.getElementById('edit-cat-modal');
            const form = document.getElementById('edit-cat-form');
            if (modal && form) {
                form.setAttribute('action', editCatBtn.dataset.actionUrl || '');
                document.getElementById('edit-cat-name').value = editCatBtn.dataset.name || '';
                document.getElementById('edit-cat-desc').value = editCatBtn.dataset.description || '';
                modal.classList.remove('hidden');
            }
            return;
        }

        const editPartBtn = e.target.closest('[data-edit-part]');
        if (editPartBtn) {
            const modal = document.getElementById('edit-part-modal');
            const form = document.getElementById('edit-part-form');
            if (modal && form) {
                form.setAttribute('action', editPartBtn.dataset.actionUrl || '');
                document.getElementById('edit-part-code').value = editPartBtn.dataset.code || '';
                document.getElementById('edit-part-name').value = editPartBtn.dataset.name || '';
                document.getElementById('edit-part-stock').value = editPartBtn.dataset.stock || '0';
                document.getElementById('edit-part-price').value = editPartBtn.dataset.price || '0';
                modal.classList.remove('hidden');
            }
            return;
        }

        const rejectPartBtn = e.target.closest('[data-reject-part]');
        if (rejectPartBtn) {
            const modal = document.getElementById('reject-part-modal');
            const form = document.getElementById('reject-part-form');
            if (modal && form) {
                form.setAttribute('action', rejectPartBtn.dataset.actionUrl || '');
                modal.classList.remove('hidden');
            }
            return;
        }
    });

    // 6. Confirmation dialogs on destructive forms
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            const message = form.getAttribute('data-confirm') || 'ยืนยันการดำเนินการนี้หรือไม่?';
            if (!window.confirm(message)) {
                e.preventDefault();
            }
        });
    });

    // 7. Password visibility toggle
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const inputId = btn.getAttribute('data-toggle-password');
            const input = inputId ? document.getElementById(inputId) : null;
            if (!input) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.textContent = isHidden ? 'ซ่อน' : 'แสดง';
        });
    });

    // 8. Instant Search & Filter Tabs (User & Technician dashboards)
    document.querySelectorAll('[data-filter-group]').forEach((group) => {
        const groupName = group.getAttribute('data-filter-group');
        const items = Array.from(document.querySelectorAll(`[data-filter-item="${groupName}"]`));
        const tabs = Array.from(group.querySelectorAll('[data-filter]'));
        const searchInput = document.querySelector(`[data-filter-search="${groupName}"]`);
        const countEl = document.querySelector(`[data-filter-count="${groupName}"]`);

        let activeFilter = 'all';

        const applyFilter = () => {
            const keyword = (searchInput?.value || '').trim().toLowerCase();
            let visible = 0;

            items.forEach((item) => {
                const status = item.dataset.status || '';
                const overdue = item.dataset.overdue === '1';
                const text = (item.dataset.search || item.textContent || '').toLowerCase();

                let matchTab = true;
                if (activeFilter === 'active') {
                    matchTab = ['pending_approval', 'approved', 'assigned', 'en_route', 'in_progress', 'waiting_parts'].includes(status);
                } else if (activeFilter === 'tech_active') {
                    matchTab = ['assigned', 'en_route', 'in_progress'].includes(status);
                } else if (activeFilter === 'overdue') {
                    matchTab = overdue;
                } else if (activeFilter !== 'all') {
                    matchTab = status === activeFilter;
                }

                const matchSearch = keyword === '' || text.includes(keyword);
                const show = matchTab && matchSearch;
                item.classList.toggle('hidden', !show);
                if (show) visible++;
            });

            if (countEl) countEl.textContent = String(visible);
        };

        tabs.forEach((tab) => {
            tab.addEventListener('click', () => {
                activeFilter = tab.getAttribute('data-filter') || 'all';
                tabs.forEach((t) => t.classList.toggle('active', t === tab));
                applyFilter();
            });
        });

        if (searchInput) {
            searchInput.addEventListener('input', applyFilter);
        }
    });

    // 9. Interactive Star Rating Widget
    const starBtns = Array.from(document.querySelectorAll('[data-star-value]'));
    const scoreInput = document.getElementById('rating-score-input');
    if (starBtns.length > 0 && scoreInput) {
        const paintStars = (score) => {
            starBtns.forEach((btn) => {
                const val = Number(btn.dataset.starValue || 0);
                btn.classList.toggle('is-active', val <= score);
            });
        };
        paintStars(Number(scoreInput.value || 5));
        starBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                const val = Number(btn.dataset.starValue || 5);
                scoreInput.value = String(val);
                paintStars(val);
            });
        });
    }

    // 10. File Upload Dropzone Preview
    const dropzone = document.getElementById('dropzone');
    const fileInput = document.getElementById('file-input');
    const preview = document.getElementById('file-preview');
    if (dropzone && fileInput) {
        const updatePreview = (files) => {
            if (!preview) return;
            if (files && files.length > 0) {
                const f = files[0];
                preview.textContent = `${f.name} (${(f.size / 1024).toFixed(1)} KB)`;
                preview.classList.remove('hidden');
            } else {
                preview.classList.add('hidden');
                preview.textContent = '';
            }
        };

        dropzone.addEventListener('click', () => fileInput.click());
        fileInput.addEventListener('change', () => updatePreview(fileInput.files));
        dropzone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropzone.classList.add('is-dragover');
        });
        dropzone.addEventListener('dragleave', () => dropzone.classList.remove('is-dragover'));
        dropzone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropzone.classList.remove('is-dragover');
            if (e.dataTransfer?.files?.length) {
                fileInput.files = e.dataTransfer.files;
                updatePreview(fileInput.files);
            }
        });
    }
});

/**
 * CSRF-aware Fetch API helper
 */
async function fetchApi(url, options = {}) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
        || document.querySelector('input[name="_csrf"]')?.value;

    const headers = {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
        ...(options.headers || {}),
    };

    const response = await fetch(url, { ...options, headers });
    const data = await response.json();

    if (!response.ok) {
        throw new Error(data.error || 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์');
    }

    return data;
}
