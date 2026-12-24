import { playAnimation, slideIn } from './animations';

document.addEventListener('DOMContentLoaded', () => {
    const dialogs = document.querySelectorAll('[data-notification-dialog]');
    const triggers = document.querySelectorAll('[data-notification-trigger]');

    // Sinkronisasi auto-open jika ada parameter ?notifikasi=open di URL
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('notifikasi') === 'open' && dialogs.length > 0) {
        dialogs[0].showModal();
    }

    // Layar lebar (≥1024px, saat lonceng tampil di navbar): popup di bawah lonceng. HP/tablet: lembar dari bawah (diatur CSS).
    const placeDialog = (dialog, trigger) => {
        const rect = trigger?.getBoundingClientRect();
        const visible = rect && rect.width > 0 && rect.height > 0;

        if (window.innerWidth < 1024 || !visible) {
            dialog.style.removeProperty('top');
            dialog.style.removeProperty('left');
            dialog.style.removeProperty('bottom');
            return;
        }

        const width = dialog.offsetWidth || 400;
        const left = Math.min(
            Math.max(16, rect.left + rect.width / 2 - width + 72),
            window.innerWidth - width - 16,
        );
        dialog.style.top = `${Math.round(rect.bottom + 12)}px`;
        dialog.style.left = `${Math.round(left)}px`;
        dialog.style.bottom = 'auto';
    };

    triggers.forEach((trigger) => {
        trigger.addEventListener('click', () => {
            dialogs.forEach((dialog) => {
                if (!dialog.open) {
                    dialog.showModal();
                }
                placeDialog(dialog, trigger);
            });
        });
    });

    window.addEventListener('resize', () => {
        dialogs.forEach((dialog) => {
            if (dialog.open) {
                const trigger = [...triggers].find((t) => t.getBoundingClientRect().width > 0);
                placeDialog(dialog, trigger);
            }
        });
    });

    document.querySelectorAll('[data-notification-close]').forEach((button) => {
        button.addEventListener('click', () => {
            const dialog = button.closest('dialog');
            if (dialog) {
                dialog.close();
            }
        });
    });

    dialogs.forEach((dialog) => {
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dialog.close();
            }
        });
    });

    // Filter popup notifikasi. Halaman /notifikasi difilter di server.
    const contexts = [...dialogs];
    const refreshers = [];

    contexts.forEach((context) => {
        let currentTab = 'semua';

        const tabButtons = context.querySelectorAll('[data-notification-tab]');
        const roleRadios = context.querySelectorAll('[data-notification-role-radio]');
        const list = context.querySelector('[data-notification-list]');
        // Pilihan awal ditentukan server (notifications/_modal.blade.php).
        let currentRole = [...roleRadios].find((radio) => radio.checked)?.value ?? 'penjual';

        const applyFilter = () => {
            const emptyState = context.querySelector('[data-notification-empty]');
            const emptyInitial = context.querySelector('[data-notification-empty-initial]');
            let visibleCount = 0;

            // Angka di tombol peran, supaya notifikasi di sisi yang tidak sedang dibuka tetap ketahuan.
            context.querySelectorAll('[data-role-unread]').forEach((badge) => {
                const unread = context.querySelectorAll(`[data-notification-item][data-role="${badge.dataset.roleUnread}"][data-read="false"]`).length;
                badge.textContent = unread > 9 ? '9+' : String(unread);
                badge.classList.toggle('hidden', unread === 0);
                badge.classList.toggle('flex', unread > 0);
            });

            context.querySelectorAll('[data-notification-item]').forEach((item) => {
                const itemRole = item.dataset.role || 'penjual';
                const isRead = item.dataset.read === 'true';

                const matchesRole = itemRole === currentRole;
                const matchesTab = currentTab === 'semua' || (!isRead && currentTab === 'belum_dibaca');

                if (matchesRole && matchesTab) {
                    item.classList.remove('hidden');
                    visibleCount++;
                } else {
                    item.classList.add('hidden');
                }
            });

            if (emptyInitial) {
                emptyInitial.classList.add('hidden');
            }

            if (emptyState) {
                if (visibleCount === 0) {
                    emptyState.classList.remove('hidden');
                } else {
                    emptyState.classList.add('hidden');
                }
            }
        };

        // Tab Switcher
        tabButtons.forEach((tabBtn) => {
            tabBtn.addEventListener('click', () => {
                currentTab = tabBtn.dataset.notificationTab;

                tabButtons.forEach((btn) => {
                    const isActive = btn.dataset.notificationTab === currentTab;
                    btn.setAttribute('aria-pressed', String(isActive));
                    // Tombol boleh membawa class sendiri; kalau tidak ada, pakai gaya popup.
                    if (isActive) {
                        btn.className = btn.dataset.activeClass || 'flex-1 rounded-full py-1.5 text-center font-semibold bg-white text-[#00523f] shadow-sm transition';
                    } else {
                        btn.className = btn.dataset.inactiveClass || 'flex-1 rounded-full py-1.5 text-center font-medium text-[#5c6f68] hover:text-[#00523f] transition';
                    }
                });

                applyFilter();
                slideIn(list, currentTab === 'semua' ? -1 : 1);
            });
        });

        // Role Radio Switcher
        roleRadios.forEach((radio) => {
            radio.addEventListener('change', () => {
                if (radio.checked) {
                    currentRole = radio.value;

                    // Update UI custom radio
                    context.querySelectorAll('[data-radio-dot]').forEach((dot) => {
                        if (dot.dataset.radioDot === currentRole) {
                            dot.className = 'size-2 rounded-full bg-[#00523f] transition';
                            dot.parentElement.className = 'flex size-4 items-center justify-center rounded-full border-2 border-[#00523f] transition';
                        } else {
                            dot.className = 'size-2 rounded-full bg-transparent transition';
                            dot.parentElement.className = 'flex size-4 items-center justify-center rounded-full border-2 border-[#cbd5e1] transition';
                        }
                    });

                    context.querySelectorAll('[data-radio-label]').forEach((label) => {
                        if (label.dataset.radioLabel === currentRole) {
                            label.className = 'font-semibold text-[#00523f] transition';
                        } else {
                            label.className = 'text-[#526170] transition';
                        }
                    });

                    applyFilter();
                    slideIn(list, currentRole === 'penjual' ? -1 : 1);
                }
            });
        });

        // Jalankan filter awal
        applyFilter();

        // Isi popup diganti saat ada notifikasi baru. Popup yang sedang dibuka tetap di sisi yang dipilih.
        refreshers.push((page) => {
            const freshList = page.querySelector('[data-notification-dialog] [data-notification-list]');
            const freshRole = page.querySelector('[data-notification-dialog] [data-notification-role-radio]:checked')?.value;
            if (!freshList) return;

            list.replaceChildren(...freshList.childNodes);
            if (!context.open && freshRole) {
                currentRole = freshRole;
                roleRadios.forEach((radio) => { radio.checked = radio.value === freshRole; });
            }
            applyFilter();
        });
    });

    // Handle mark as read saat klik chat link
    document.addEventListener('click', async (event) => {
        const link = event.target instanceof Element ? event.target.closest('[data-chat-link]') : null;
        const notifId = link?.dataset.notificationId;
        const item = link?.closest('[data-notification-item]');
        if (!notifId || !item || item.dataset.read === 'true') {
            return;
        }

        try {
            if (window.axios) {
                const response = await window.axios.patch(`/notifikasi/${notifId}/baca`);
                item.dataset.read = 'true';
                const dot = item.querySelector('[data-unread-dot]');
                if (dot) dot.remove();

                updateBadges(response.data?.unread_count);
            }
        } catch (err) {
            console.error('Gagal menandai notifikasi dibaca', err);
        }
    });

    // Handle Tandai Semua Dibaca
    document.querySelectorAll('[data-mark-all-read]').forEach((button) => {
        button.addEventListener('click', async () => {
            try {
                if (window.axios) {
                    const response = await window.axios.post('/notifikasi/baca-semua');
                    document.querySelectorAll('[data-notification-item]').forEach((item) => {
                        item.dataset.read = 'true';
                        const dot = item.querySelector('[data-unread-dot]');
                        if (dot) dot.remove();
                    });

                    updateBadges(response.data?.unread_count ?? 0);

                    // Re-filter context yang aktif
                    contexts.forEach((c) => {
                        const activeTabBtn = c.querySelector('[data-notification-tab="semua"]');
                        if (activeTabBtn) activeTabBtn.click();
                    });
                }
            } catch (err) {
                console.error('Gagal menandai semua dibaca', err);
            }
        });
    });

    let knownCount = Number(document.querySelector('[data-notification-badge]')?.dataset.count ?? 0);

    // Angka dari pengecekan berkala di chat-badge.js.
    window.addEventListener('seklov:notifikasi', async (event) => {
        const count = Number(event.detail);
        const increased = count > knownCount;
        updateBadges(count);
        if (!increased) return;

        document.querySelectorAll('[data-notification-badge]').forEach((badge) => playAnimation(badge, 'animasi-pantul'));
        try {
            const { data } = await window.axios.get('/notifikasi', { headers: { Accept: 'text/html', 'X-Requested-Full-Page': '1' } });
            const page = new DOMParser().parseFromString(data, 'text/html');
            refreshers.forEach((refresh) => refresh(page));
        } catch (error) {
            console.error('Gagal memuat notifikasi baru', error);
        }
    });

    function updateBadges(unreadCount) {
        knownCount = Number(unreadCount ?? 0);
        document.querySelectorAll('[data-notification-badge]').forEach((badge) => {
            const count = Number(unreadCount ?? 0);
            if (count > 0) {
                badge.textContent = count > 9 ? '9+' : String(count);
                badge.classList.remove('hidden');
            } else {
                badge.textContent = '0';
                badge.classList.add('hidden');
            }
        });
    }
});
