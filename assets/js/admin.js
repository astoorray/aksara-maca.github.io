/* Aksara Maca — skrip panel petugas */
(() => {
    'use strict';

    class ConfirmForms {
        static init() {
            const forms = document.querySelectorAll('form[data-confirm]');
            if (!forms.length) return;

            const dialog = document.createElement('dialog');
            dialog.className = 'action-confirm-dialog';
            dialog.setAttribute('aria-labelledby', 'action-confirm-title');
            dialog.setAttribute('aria-describedby', 'action-confirm-message');

            const content = document.createElement('div');
            content.className = 'action-confirm-dialog__content';
            const heading = document.createElement('h2');
            heading.id = 'action-confirm-title';
            heading.textContent = 'Konfirmasi tindakan';
            const message = document.createElement('p');
            message.id = 'action-confirm-message';
            const actions = document.createElement('div');
            actions.className = 'action-confirm-dialog__actions';
            const cancel = document.createElement('button');
            cancel.type = 'button';
            cancel.className = 'action-confirm-dialog__cancel';
            cancel.textContent = 'Batal';
            const confirm = document.createElement('button');
            confirm.type = 'button';
            confirm.className = 'action-confirm-dialog__confirm';
            confirm.textContent = 'Ya, lanjutkan';
            actions.append(cancel, confirm);
            content.append(heading, message, actions);
            dialog.append(content);
            document.body.append(dialog);

            cancel.addEventListener('click', () => dialog.close('cancel'));
            confirm.addEventListener('click', () => dialog.close('confirm'));
            dialog.addEventListener('cancel', (event) => {
                event.preventDefault();
                dialog.close('cancel');
            });

            const confirmedForms = new WeakSet();
            const pendingForms = new WeakSet();
            const askForConfirmation = (text) => {
                if (typeof dialog.showModal !== 'function') {
                    return Promise.resolve(window.confirm(text));
                }
                if (dialog.open) return Promise.resolve(false);

                message.textContent = text;
                return new Promise((resolve) => {
                    dialog.addEventListener('close', () => {
                        resolve(dialog.returnValue === 'confirm');
                    }, { once: true });
                    dialog.showModal();
                    cancel.focus();
                });
            };

            forms.forEach((form) => {
                form.addEventListener('submit', (e) => {
                    if (confirmedForms.has(form)) {
                        confirmedForms.delete(form);
                        return;
                    }

                    e.preventDefault();
                    if (pendingForms.has(form)) return;
                    pendingForms.add(form);
                    const submitter = e.submitter;

                    askForConfirmation(form.dataset.confirm || 'Lanjutkan tindakan ini?').then((accepted) => {
                        pendingForms.delete(form);
                        if (!accepted) return;

                        if (typeof form.requestSubmit === 'function') {
                            confirmedForms.add(form);
                            try {
                                if (submitter && submitter.form === form && !submitter.disabled) {
                                    form.requestSubmit(submitter);
                                } else {
                                    form.requestSubmit();
                                }
                            } finally {
                                confirmedForms.delete(form);
                            }
                            return;
                        }
                        form.submit();
                    });
                });
            });
        }
    }

    /** Sidebar mobile */
    class Sidebar {
        static init() {
            const btn = document.getElementById('sidebarToggle');
            const bar = document.getElementById('sidebar');
            document.querySelectorAll('.side-nav-toggle').forEach((toggle) => {
                toggle.addEventListener('click', () => {
                    const group = toggle.closest('.side-nav-group');
                    const shouldOpen = toggle.getAttribute('aria-expanded') !== 'true';
                    if (shouldOpen) {
                        document.querySelectorAll('.side-nav-group').forEach((otherGroup) => {
                            if (otherGroup === group) return;
                            otherGroup.classList.remove('is-open');
                            otherGroup.querySelector('.side-nav-toggle')?.setAttribute('aria-expanded', 'false');
                        });
                    }
                    group.classList.toggle('is-open', shouldOpen);
                    toggle.setAttribute('aria-expanded', String(shouldOpen));
                });
            });
            if (!btn || !bar) return;
            btn.addEventListener('click', () => {
                const open = bar.classList.toggle('open');
                btn.setAttribute('aria-expanded', String(open));
            });
            document.addEventListener('click', (e) => {
                if (bar.classList.contains('open') && !bar.contains(e.target) && e.target !== btn) {
                    bar.classList.remove('open');
                    btn.setAttribute('aria-expanded', 'false');
                }
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && bar.classList.contains('open')) {
                    bar.classList.remove('open');
                    btn.setAttribute('aria-expanded', 'false');
                    btn.focus();
                }
            });
        }
    }

    /** Tampilkan tanggal jatuh tempo pada form peminjaman */
    class DueDate {
        static init() {
            const el = document.querySelector('[data-due-days]');
            if (!el) return;
            const d = new Date();
            d.setDate(d.getDate() + parseInt(el.dataset.dueDays, 10));
            el.textContent = d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
        }
    }

    /** Lookup anggota dan eksemplar untuk transaksi sirkulasi */
    class Circulation {
        static init() {
            const form = document.querySelector('[data-loan-form]');
            if (!form) return;

            const memberInput = form.querySelector('[name="member_identity"]');
            const memberResult = form.querySelector('[data-member-result]');
            const memberCandidates = form.querySelector('[data-member-candidates]');
            const copyInput = form.querySelector('#copy-barcode');
            const copyList = form.querySelector('[data-copy-list]');
            const copyField = form.querySelector('[data-copy-barcodes]');
            const summary = form.querySelector('[data-loan-summary]');
            let member = null;
            let copies = [];

            const showMessage = (node, message, isError = false) => {
                node.textContent = message;
                node.classList.toggle('is-error', isError);
            };

            const showMember = (selected) => {
                member = selected;
                memberInput.value = selected.member_code;
                memberCandidates.replaceChildren();
                const status = selected.eligible ? 'Memenuhi syarat peminjaman.' : selected.message;
                showMessage(memberResult, `${selected.member_code} · ${selected.name} · ${selected.status} · ${selected.member_type}. ${status}`, !selected.eligible);
                Circulation.renderSummary(summary, member, copies.length);
            };

            const renderCopies = () => {
                copyList.replaceChildren();
                copies.forEach((copy, index) => {
                    const item = document.createElement('li');
                    const details = document.createElement('span');
                    const title = document.createElement('strong');
                    const meta = document.createElement('small');
                    const remove = document.createElement('button');
                    title.textContent = copy.title;
                    meta.textContent = `${copy.barcode} · ${copy.author}`;
                    details.append(title, meta);
                    remove.type = 'button';
                    remove.className = 'link-action link-danger';
                    remove.textContent = 'Hapus';
                    remove.setAttribute('aria-label', `Hapus eksemplar ${copy.barcode} dari transaksi`);
                    remove.addEventListener('click', () => {
                        copies.splice(index, 1);
                        copyField.value = copies.map((entry) => entry.barcode).join('\n');
                        renderCopies();
                    });
                    item.append(details, remove);
                    copyList.append(item);
                });
                copyField.value = copies.map((entry) => entry.barcode).join('\n');
                Circulation.renderSummary(summary, member, copies.length);
            };

            const lookupMember = async () => {
                const identity = memberInput.value.trim();
                member = null;
                if (!identity) {
                    showMessage(memberResult, 'Masukkan nomor atau ID anggota terlebih dahulu.', true);
                    Circulation.renderSummary(summary, member, copies.length);
                    return;
                }
                showMessage(memberResult, 'Memeriksa data anggota…');
                try {
                    const response = await fetch(`${form.dataset.memberLookup}&q=${encodeURIComponent(identity)}`, {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                    });
                    const payload = await response.json();
                    if (!response.ok || !payload.found) throw new Error(payload.message || 'Anggota tidak ditemukan.');
                    if (payload.members.length === 1) {
                        showMember(payload.members[0]);
                    } else {
                        memberCandidates.replaceChildren();
                        showMessage(memberResult, 'Beberapa anggota cocok. Pilih nomor anggota yang benar.');
                        payload.members.forEach((candidate) => {
                            const button = document.createElement('button');
                            button.type = 'button';
                            button.className = 'member-candidate';
                            button.textContent = `${candidate.name} · ${candidate.member_code}`;
                            button.addEventListener('click', () => showMember(candidate));
                            memberCandidates.append(button);
                        });
                    }
                } catch (error) {
                    memberCandidates.replaceChildren();
                    showMessage(memberResult, error instanceof Error ? error.message : 'Data anggota gagal diperiksa.', true);
                }
                Circulation.renderSummary(summary, member, copies.length);
            };

            const addCopy = async () => {
                const barcode = copyInput.value.trim();
                if (!barcode) {
                    showMessage(summary, 'Masukkan kode eksemplar terlebih dahulu.', true);
                    return;
                }
                if (copies.some((copy) => copy.barcode === barcode)) {
                    showMessage(summary, `Eksemplar ${barcode} sudah ada dalam transaksi.`, true);
                    return;
                }
                showMessage(summary, `Memeriksa eksemplar ${barcode}…`);
                try {
                    const memberQuery = member ? `&member_id=${encodeURIComponent(member.id)}` : '';
                    const response = await fetch(`${form.dataset.copyLookup}&q=${encodeURIComponent(barcode)}${memberQuery}`, {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                    });
                    const payload = await response.json();
                    if (!response.ok || !payload.found) throw new Error(payload.message || 'Eksemplar tidak ditemukan.');
                    const copy = payload.copy;
                    if (!copy.available) throw new Error(`Eksemplar ${copy.barcode} tidak tersedia untuk dipinjam (status: ${copy.status}).`);
                    copies.push({ barcode: copy.barcode, title: copy.book_title, author: copy.book_author });
                    copyInput.value = '';
                    renderCopies();
                    copyInput.focus();
                } catch (error) {
                    showMessage(summary, error instanceof Error ? error.message : 'Eksemplar gagal diperiksa.', true);
                }
            };

            form.querySelector('[data-find-member]').addEventListener('click', lookupMember);
            memberInput.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    lookupMember();
                }
            });
            memberInput.addEventListener('input', () => {
                member = null;
                memberCandidates.replaceChildren();
                showMessage(memberResult, 'Periksa kembali nomor anggota sebelum menyimpan transaksi.');
                Circulation.renderSummary(summary, member, copies.length);
            });
            form.querySelector('[data-add-copy]').addEventListener('click', addCopy);
            copyInput.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    addCopy();
                }
            });
            copyField.addEventListener('input', () => {
                copies = copyField.value.split(/[\r\n,]+/).map((barcode) => barcode.trim()).filter(Boolean)
                    .map((barcode) => ({ barcode, title: 'Perlu validasi', author: 'akan diperiksa ulang oleh server' }));
                copyList.replaceChildren();
                copies.forEach((copy) => {
                    const item = document.createElement('li');
                    item.textContent = `${copy.barcode} · akan diperiksa ulang oleh server`;
                    copyList.append(item);
                });
                Circulation.renderSummary(summary, member, copies.length);
            });
            form.addEventListener('submit', (event) => {
                const barcodes = copyField.value.split(/[\r\n,]+/).map((barcode) => barcode.trim()).filter(Boolean);
                if (!member || !member.eligible || !barcodes.length || new Set(barcodes).size !== barcodes.length) {
                    event.preventDefault();
                    showMessage(summary, 'Pastikan anggota memenuhi syarat dan setiap eksemplar sudah diperiksa tanpa kode duplikat.', true);
                    return;
                }
                copyField.value = barcodes.join('\n');
            });
            if (memberInput.value.trim()) lookupMember();
            if (copyField.value.trim()) copyField.dispatchEvent(new Event('input'));
        }

        static renderSummary(node, member, copyCount) {
            if (!member) {
                showText(node, 'Pilih anggota dan eksemplar untuk melihat ringkasan transaksi.');
                return;
            }
            if (!member.eligible) {
                showText(node, `${member.name}: transaksi tidak dapat diselesaikan — ${member.message}`, true);
                return;
            }
            const due = new Date();
            due.setDate(due.getDate() + Number(member.loan_days));
            const formattedDate = due.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
            const availableSlots = Math.max(0, Number(member.max_active_loans) - Number(member.active_loans));
            showText(node, `${member.member_code} · ${member.name} · ${copyCount} eksemplar · ${Number(member.loan_days)} hari, jatuh tempo ${formattedDate} · batas ${member.max_active_loans} eksemplar (sisa slot ${availableSlots}).`);
        }
    }

    class MemberCardPrint {
        static init() {
            const button = document.querySelector('[data-print-member-card]');
            if (button) button.addEventListener('click', () => window.print());
        }
    }

    function showText(node, text, isError = false) {
        node.textContent = text;
        node.classList.toggle('is-error', isError);
    }

    /** Cegah kirim ganda */
    class SingleSubmit {
        static init() {
            document.querySelectorAll('form.form').forEach((form) => {
                form.addEventListener('submit', (event) => {
                    if (event.defaultPrevented) return;
                    if (form.dataset.submitting === 'true') {
                        event.preventDefault();
                        return;
                    }
                    form.dataset.submitting = 'true';

                    if (form.dataset.loadingText) {
                        const status = document.createElement('span');
                        status.className = 'form-submit-status';
                        status.setAttribute('role', 'status');
                        status.setAttribute('aria-live', 'polite');
                        status.textContent = form.dataset.loadingText;
                        (form.querySelector('.form-actions') || form).append(status);
                    }

                    form.querySelectorAll('button[type=submit]').forEach((b) => {
                        setTimeout(() => (b.disabled = true), 0);
                    });
                });
            });
        }
    }

    /** Nomor klasifikasi otomatis mengikuti call number, sampai diubah manual */
    class ClassificationSync {
        static init() {
            const call = document.getElementById('callNumber');
            const cls = document.getElementById('classNumber');
            if (!call || !cls) return;
            let synced = cls.value === '' || cls.value === call.value;
            call.addEventListener('input', () => { if (synced) cls.value = call.value; });
            cls.addEventListener('input', () => { synced = cls.value === '' || cls.value === call.value; });
        }
    }

    class BookCopyCount {
        static init() {
            const button = document.querySelector('[data-add-book-copy]');
            const input = document.querySelector('[name="total_copies"]');
            if (!button || !input) return;
            button.addEventListener('click', () => {
                const current = Number.parseInt(input.value, 10);
                const next = Math.max(1, Number.isFinite(current) ? current : 0) + 1;
                if (next > Number(input.max || 9999)) {
                    input.setCustomValidity('Jumlah eksemplar maksimal 9999.');
                    input.reportValidity();
                    return;
                }
                input.setCustomValidity('');
                input.value = String(next);
                input.dispatchEvent(new Event('change', { bubbles: true }));
            });
            input.addEventListener('input', () => input.setCustomValidity(''));
        }
    }

    class BookShelfSync {
        static init() {
            const category = document.querySelector('[name="category_id"]');
            const shelf = document.querySelector('[data-book-shelf-location]');
            const help = document.querySelector('[data-book-shelf-help]');
            if (!category || !shelf) return;

            let previousRack = shelf.readOnly ? shelf.value : '';
            const sync = () => {
                const option = category.selectedOptions[0];
                const rack = option?.dataset.rack || '';
                if (rack) {
                    shelf.value = rack;
                    shelf.readOnly = true;
                    previousRack = rack;
                    if (help) help.textContent = `Otomatis mengikuti kategori; seluruh eksemplar memakai lokasi ${rack}.`;
                    return;
                }

                if (previousRack && shelf.value === previousRack) shelf.value = '';
                previousRack = '';
                shelf.readOnly = false;
                if (help) help.textContent = 'Kategori tanpa rak tetap dapat menggunakan lokasi manual.';
            };

            category.addEventListener('change', sync);
            sync();
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        ClassificationSync.init();
        BookCopyCount.init();
        BookShelfSync.init();
        Circulation.init();
        MemberCardPrint.init();
        ConfirmForms.init();
        Sidebar.init();
        DueDate.init();
        SingleSubmit.init();
    });
})();
