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

    // Inisialisasi logika filter dan aksi notifikasi pada setiap kontainer notifikasi
    // (Bisa di dalam modal dialog atau halaman /notifikasi)
    const contexts = [
        ...dialogs,
        document.querySelector('[data-notification-page]')
    ].filter(Boolean);

    contexts.forEach((context) => {
        let currentTab = 'semua';
        let currentRole = 'penjual';
        let currentType = 'semua';

        const tabButtons = context.querySelectorAll('[data-notification-tab]');
        const roleRadios = context.querySelectorAll('[data-notification-role-radio]');
        const typeButtons = context.querySelectorAll('[data-notification-type-filter]');
        const items = context.querySelectorAll('[data-notification-item]');
        const emptyState = context.querySelector('[data-notification-empty]');
        const emptyInitial = context.querySelector('[data-notification-empty-initial]');

        const applyFilter = () => {
            let visibleCount = 0;

            items.forEach((item) => {
                const itemRole = item.dataset.role || 'penjual';
                const isRead = item.dataset.read === 'true';

                const matchesRole = itemRole === currentRole;
                const matchesTab = currentTab === 'semua' || (!isRead && currentTab === 'belum_dibaca');
                const matchesType = currentType === 'semua' || item.dataset.type === currentType;

                if (matchesRole && matchesTab && matchesType) {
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
            });
        });

        // Filter jenis (Tawaran / Transaksi), hanya ada di halaman notifikasi
        typeButtons.forEach((typeBtn) => {
            typeBtn.addEventListener('click', () => {
                currentType = typeBtn.dataset.notificationTypeFilter;

                typeButtons.forEach((btn) => {
                    const isActive = btn.dataset.notificationTypeFilter === currentType;
                    btn.setAttribute('aria-pressed', String(isActive));
                    btn.className = isActive ? btn.dataset.activeClass : btn.dataset.inactiveClass;
                });

                applyFilter();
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
                }
            });
        });

        // Jalankan filter awal
        applyFilter();
    });

    // Handle mark as read saat klik chat link
    document.querySelectorAll('[data-chat-link]').forEach((link) => {
        link.addEventListener('click', async (e) => {
            const notifId = link.dataset.notificationId;
            const item = link.closest('[data-notification-item]');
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

    function updateBadges(unreadCount) {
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
