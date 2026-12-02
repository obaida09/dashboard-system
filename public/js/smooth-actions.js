/**
 * محرك العمليات الناعمة الموحّد (Smooth Actions Engine)
 * يشمل:
 * 1. إشعارات Toast ونافذة تأكيد أنيقة.
 * 2. الحذف عبر AJAX لأي <form> أو <button> بكلاس .js-ajax-delete.
 * 3. تحديث حالة حضور الطالب لحظياً (.js-attendance-status) مع تحديث الشارة والإحصائيات.
 * 4. تأكيد الفورمز العادية (.js-confirm-submit) مثل إنهاء المحاضرة.
 */
(function () {
    'use strict';

    function getCsrfToken(formEl) {
        if (formEl) {
            const input = formEl.querySelector('input[name="_token"]');
            if (input && input.value) return input.value;
        }
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    // =========================================================================
    // 1. نظام إشعارات Toast
    // =========================================================================
    function getToastContainer() {
        let container = document.querySelector('.sa-toast-container');
        if (!container) {
            container = document.createElement('div');
            container.className = 'sa-toast-container';
            document.body.appendChild(container);
        }
        return container;
    }

    function showToast(message, type = 'success', duration = 3500) {
        const container = getToastContainer();
        const toast = document.createElement('div');
        toast.className = `sa-toast sa-toast-${type}`;

        const textSpan = document.createElement('span');
        textSpan.textContent = message;

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'sa-toast-close';
        closeBtn.setAttribute('aria-label', 'إغلاق');
        closeBtn.innerHTML = '&times;';

        toast.appendChild(textSpan);
        toast.appendChild(closeBtn);
        container.appendChild(toast);

        requestAnimationFrame(() => toast.classList.add('sa-show'));

        let timer = null;
        const dismiss = () => {
            if (timer) clearTimeout(timer);
            toast.classList.remove('sa-show');
            toast.classList.add('sa-hide');
            setTimeout(() => toast.remove(), 240);
        };

        closeBtn.addEventListener('click', dismiss);
        if (duration > 0) {
            timer = setTimeout(dismiss, duration);
        }
    }

    // =========================================================================
    // 2. نافذة التأكيد الأنيقة (Promise-based Modal)
    // =========================================================================
    function confirmDialog({ title, message, confirmText = 'نعم، احذف', cancelText = 'إلغاء' }) {
        return new Promise((resolve) => {
            const backdrop = document.createElement('div');
            backdrop.className = 'sa-modal-backdrop';
            backdrop.innerHTML = `
                <div class="sa-modal-card" role="dialog" aria-modal="true">
                    <h3 class="sa-modal-title"></h3>
                    <p class="sa-modal-message"></p>
                    <div class="sa-modal-actions">
                        <button type="button" class="sa-btn sa-btn-cancel"></button>
                        <button type="button" class="sa-btn sa-btn-danger"></button>
                    </div>
                </div>
            `;

            backdrop.querySelector('.sa-modal-title').textContent = title;
            backdrop.querySelector('.sa-modal-message').textContent = message;
            const cancelBtn = backdrop.querySelector('.sa-btn-cancel');
            const confirmBtn = backdrop.querySelector('.sa-btn-danger');
            cancelBtn.textContent = cancelText;
            confirmBtn.textContent = confirmText;

            document.body.appendChild(backdrop);
            requestAnimationFrame(() => backdrop.classList.add('sa-open'));
            confirmBtn.focus();

            const cleanup = (result) => {
                document.removeEventListener('keydown', onKeyDown);
                backdrop.classList.remove('sa-open');
                setTimeout(() => {
                    backdrop.remove();
                    resolve(result);
                }, 180);
            };

            const onKeyDown = (e) => {
                if (e.key === 'Escape') cleanup(false);
            };

            cancelBtn.addEventListener('click', () => cleanup(false));
            confirmBtn.addEventListener('click', () => cleanup(true));
            backdrop.addEventListener('click', (e) => {
                if (e.target === backdrop) cleanup(false);
            });
            document.addEventListener('keydown', onKeyDown);
        });
    }

    // =========================================================================
    // 3. إزالة العنصر من الـ DOM وتحديث العداد وحالة الفراغ
    // =========================================================================
    function removeElementSmoothly(targetEl, triggerEl) {
        if (!targetEl) return;
        const tbody = targetEl.tagName === 'TR' ? targetEl.closest('tbody') : null;
        const table = tbody ? tbody.closest('table') : null;

        targetEl.classList.add('sa-removing');
        setTimeout(() => {
            targetEl.remove();

            // تقليل العداد أو عدة عدادات مفصولة بفاصلة (مثال: "#samples-count, #samples-count-near")
            const counterSelector = triggerEl.dataset.counter;
            if (counterSelector) {
                document.querySelectorAll(counterSelector).forEach((el) => {
                    const num = parseInt(el.textContent.replace(/[^\d]/g, ''), 10);
                    if (!Number.isNaN(num) && num > 0) {
                        el.textContent = String(num - 1);
                    }
                });
            }

            // معالجة حالة إفراغ الجدول بالكامل
            if (tbody && tbody.querySelectorAll('tr:not(.sa-empty-row)').length === 0) {
                const emptyText = triggerEl.dataset.emptyText || 'لا توجد بيانات لعرضها حالياً.';
                const colCount = table
                    ? Math.max(1, table.querySelectorAll('thead th').length || 1)
                    : 1;
                const emptyRow = document.createElement('tr');
                emptyRow.className = 'sa-empty-row';
                emptyRow.innerHTML = `<td colspan="${colCount}"></td>`;
                emptyRow.querySelector('td').textContent = emptyText;
                tbody.appendChild(emptyRow);
            }

            // إظهار صندوق الحالة الفارغة للكروت (مثل معرض عينات الوجوه)
            const emptyBoxSelector = triggerEl.dataset.emptyState;
            const listContainerSelector = triggerEl.dataset.listContainer;
            if (emptyBoxSelector && listContainerSelector) {
                const listContainer = document.querySelector(listContainerSelector);
                const emptyBox = document.querySelector(emptyBoxSelector);
                if (listContainer && emptyBox && listContainer.children.length === 0) {
                    emptyBox.style.display = '';
                    emptyBox.classList.remove('d-none', 'hidden');
                }
            }
        }, 280);
    }

    // =========================================================================
    // 4. التنفيذ الموحّد لطلب الحذف (AJAX Delete)
    // =========================================================================
    async function executeAjaxDelete(triggerEl, formEl) {
        if (triggerEl.dataset.saBusy === '1') return;

        const itemName = triggerEl.dataset.itemName || '';
        const title = triggerEl.dataset.confirmTitle || 'تأكيد الحذف';
        const message = triggerEl.dataset.confirmMessage
            || (itemName
                ? `هل أنت متأكد من حذف «${itemName}»؟ لا يمكن التراجع عن هذه العملية.`
                : 'هل أنت متأكد من حذف هذا العنصر؟ لا يمكن التراجع عن هذه العملية.');

        if (triggerEl.dataset.noConfirm !== 'true') {
            const approved = await confirmDialog({
                title,
                message,
                confirmText: triggerEl.dataset.confirmText || 'نعم، احذف',
            });
            if (!approved) return;
        }

        const url = formEl ? formEl.getAttribute('action') : triggerEl.dataset.url;
        if (!url) {
            showToast('تعذر تحديد رابط الحذف.', 'error');
            return;
        }

        const csrfToken = getCsrfToken(formEl);
        const submitBtn = formEl
            ? (formEl.querySelector('button[type="submit"], button:not([type])') || triggerEl)
            : triggerEl;

        const originalHtml = submitBtn.innerHTML;
        triggerEl.dataset.saBusy = '1';
        submitBtn.classList.add('sa-btn-loading');
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="sa-spinner"></span>';

        try {
            const fetchOptions = {
                method: formEl ? 'POST' : (triggerEl.dataset.method || 'DELETE'),
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken,
                },
                credentials: 'same-origin',
            };

            if (formEl) {
                fetchOptions.body = new FormData(formEl);
            }

            const response = await fetch(url, fetchOptions);
            const data = await response.json().catch(() => ({}));

            if (!response.ok || data.success === false) {
                const errMsg = data.message || `تعذر تنفيذ العملية (رمز ${response.status}).`;
                showToast(errMsg, 'error', 4500);
                return;
            }

            const removeSelector = triggerEl.dataset.remove
                || (triggerEl.closest('tr') ? 'tr' : '.js-removable-item');
            const targetEl = triggerEl.closest(removeSelector) || document.querySelector(removeSelector);

            removeElementSmoothly(targetEl, triggerEl);
            showToast(data.message || 'تم الحذف بنجاح.', 'success');

            document.dispatchEvent(new CustomEvent('smooth:deleted', {
                detail: { url, data, trigger: triggerEl, removed: targetEl }
            }));
        } catch (_) {
            showToast('حدث خطأ في الاتصال بالخادم، حاول مجدداً.', 'error', 4500);
        } finally {
            triggerEl.dataset.saBusy = '0';
            submitBtn.classList.remove('sa-btn-loading');
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalHtml;
        }
    }

    document.addEventListener('submit', function (e) {
        const form = e.target.closest('form.js-ajax-delete');
        if (!form) return;
        e.preventDefault();
        executeAjaxDelete(form, form);
    });

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('button.js-ajax-delete, a.js-ajax-delete');
        if (!btn || btn.closest('form.js-ajax-delete')) return;
        e.preventDefault();
        executeAjaxDelete(btn, null);
    });

    // =========================================================================
    // 5. تحديث حالة حضور الطالب لحظياً (.js-attendance-status)
    // =========================================================================
    const STATUS_BADGES = {
        present: {
            text: 'حاضر',
            cls: 'px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200',
        },
        late: {
            text: 'متأخر',
            cls: 'px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200',
        },
        left_early: {
            text: 'مغادرة مبكرة',
            cls: 'px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700',
        },
        excused: {
            text: 'مجاز',
            cls: 'px-3 py-1 rounded-full text-xs font-bold bg-purple-50 text-purple-700 border border-purple-200',
        },
        absent: {
            text: 'غائب',
            cls: 'px-3 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200',
        },
    };

    document.addEventListener('change', async function (e) {
        const select = e.target.closest('select.js-attendance-status');
        if (!select) return;

        const url = select.dataset.url;
        if (!url) return;

        const prevVal = select.dataset.prev || select.value;
        const newVal = select.value;
        select.disabled = true;

        try {
            const res = await fetch(url, {
                method: select.dataset.method || 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': getCsrfToken(null),
                },
                credentials: 'same-origin',
                body: JSON.stringify({ status: newVal }),
            });
            const data = await res.json().catch(() => ({}));

            if (!res.ok || data.success === false) {
                select.value = prevVal;
                showToast(data.message || 'تعذر تحديث حالة الحضور.', 'error', 4000);
                return;
            }

            select.dataset.prev = newVal;

            // تحديث شارة الحالة داخل الصف فوراً
            const row = select.closest('tr');
            const badgeCell = row ? row.querySelector('.js-status-cell') : null;
            const badgeInfo = STATUS_BADGES[newVal];
            if (badgeCell && badgeInfo) {
                badgeCell.innerHTML = `<span class="${badgeInfo.cls}">${badgeInfo.text}</span>`;
            }

            // تحديث الإحصائيات الستة أعلى الصفحة من رد الخادم
            if (data.counts) {
                Object.entries(data.counts).forEach(([key, val]) => {
                    document.querySelectorAll(`[data-stat="${key}"]`).forEach((el) => {
                        el.textContent = String(val);
                    });
                });
            }

            showToast(data.message || 'تم تحديث حالة الحضور.', 'success');
        } catch (_) {
            select.value = prevVal;
            showToast('خطأ في الاتصال بالخادم.', 'error', 4000);
        } finally {
            select.disabled = false;
        }
    });

    // =========================================================================
    // 6. نافذة تأكيد أنيقة للفورمز العادية (مثل إنهاء المحاضرة)
    // =========================================================================
    document.addEventListener('submit', async function (e) {
        const form = e.target.closest('form.js-confirm-submit');
        if (!form || form.dataset.saConfirmed === '1') return;
        e.preventDefault();

        const approved = await confirmDialog({
            title: form.dataset.confirmTitle || 'تأكيد العملية',
            message: form.dataset.confirmMessage || 'هل أنت متأكد من المتابعة؟',
            confirmText: form.dataset.confirmText || 'نعم، متابعة',
        });

        if (approved) {
            form.dataset.saConfirmed = '1';
            form.submit();
        }
    });

    window.SmoothUI = {
        toast: showToast,
        confirm: confirmDialog,
    };

    // =========================================================================
    // 7. تبديل حالة تفعيل الحساب لحظياً (.js-toggle-active)
    // =========================================================================
    document.addEventListener('click', async function (e) {
        const btn = e.target.closest('button.js-toggle-active');
        if (!btn || btn.dataset.saBusy === '1') return;

        const url = btn.dataset.url;
        if (!url) return;

        btn.dataset.saBusy = '1';
        btn.disabled = true;

        try {
            const res = await fetch(url, {
                method: 'PATCH',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': getCsrfToken(null),
                },
                credentials: 'same-origin',
            });
            const data = await res.json().catch(() => ({}));

            if (!res.ok || data.success === false) {
                showToast(data.message || 'تعذر تغيير حالة الحساب.', 'error', 4000);
                return;
            }

            const active = Boolean(data.is_active);
            btn.textContent = active ? 'نشط' : 'معطّل';
            btn.className = 'js-toggle-active px-3 py-1 rounded-full text-xs font-bold border transition cursor-pointer ' + (
                active
                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100'
                    : 'bg-slate-100 text-slate-500 border-slate-200 hover:bg-slate-200'
            );

            showToast(data.message || 'تم تحديث حالة الحساب.', 'success');
        } catch (_) {
            showToast('حدث خطأ في الاتصال بالخادم.', 'error', 4000);
        } finally {
            btn.dataset.saBusy = '0';
            btn.disabled = false;
        }
    });
})();