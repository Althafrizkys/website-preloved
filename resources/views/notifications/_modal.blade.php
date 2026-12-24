@php
    $tabActive = 'flex h-9 flex-1 cursor-pointer items-center justify-center rounded-full bg-white text-[13px] font-bold text-[#00523f] shadow-[0_1px_3px_rgba(0,0,0,0.08)] transition';
    $tabInactive = 'flex h-9 flex-1 cursor-pointer items-center justify-center rounded-full text-[13px] font-bold text-[#3f5249] transition hover:text-[#00523f]';
    $roleChip = 'flex h-8 cursor-pointer items-center rounded-full bg-[#e4eee9] px-3.5 text-[12px] font-bold text-[#1f2933] transition peer-checked:bg-[#00523f] peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-[#00523f]/40';
    $unread = $unreadNotificationCount;
    // Buka sisi yang punya notifikasi terbaru, yang belum dibaca lebih dulu.
    $openRole = $notifications->sortBy([['is_read', 'asc'], ['created_at', 'desc'], ['notification_id', 'desc']])->first()?->role ?? 'penjual';
@endphp

{{-- Popup notifikasi navbar. Layar lebar (lg): dropdown di bawah lonceng (diposisikan notification.js). HP/tablet: lembar dari bawah. --}}
<dialog
    data-notification-dialog
    aria-label="Pusat Notifikasi"
    class="m-0 mt-auto max-h-[85vh] w-full max-w-none md:mx-auto md:max-w-[600px] overflow-hidden rounded-t-[28px] border-0 bg-white p-0 text-[#1f2933] shadow-[0_-12px_40px_rgba(0,47,35,0.25)] backdrop:bg-[#002f23]/45 lg:m-0 lg:max-h-[min(640px,calc(100vh-110px))] lg:w-[400px] lg:rounded-[26px] lg:border lg:border-[#e1ece6] lg:shadow-[0_24px_60px_rgba(0,47,35,0.3)] lg:backdrop:bg-[#002f23]/15"
>
    <div class="flex max-h-[inherit] flex-col p-4">
        <div class="mx-auto mb-3 h-[5px] w-11 rounded-full bg-[#cfe0d7] lg:hidden" aria-hidden="true"></div>

        <div class="flex items-center justify-between gap-3">
            <h2 class="flex items-center gap-2 text-[18px] font-extrabold text-[#00382a]">
                Notifikasi
                <span data-notification-badge class="{{ $unread > 0 ? '' : 'hidden ' }}rounded-full bg-[#dcefe6] px-2 py-0.5 text-[12px] font-extrabold text-[#00523f]">{{ $unread > 9 ? '9+' : $unread }}</span>
            </h2>
            <div class="flex items-center gap-1">
                <button type="button" data-mark-all-read class="h-9 cursor-pointer rounded-full px-3 text-[13px] font-bold text-[#00523f] transition hover:bg-[#e4eee9]">Tandai dibaca</button>
                <button type="button" data-notification-close aria-label="Tutup notifikasi" class="flex size-9 cursor-pointer items-center justify-center rounded-full bg-[#e4eee9] text-[#00523f] transition hover:bg-[#d6e6de]">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        <div class="mt-3 flex rounded-full bg-[#e4eee9] p-1" role="tablist" aria-label="Status notifikasi">
            <button type="button" data-notification-tab="semua" data-active-class="{{ $tabActive }}" data-inactive-class="{{ $tabInactive }}" class="{{ $tabActive }}">Semua</button>
            <button type="button" data-notification-tab="belum_dibaca" data-active-class="{{ $tabActive }}" data-inactive-class="{{ $tabInactive }}" class="{{ $tabInactive }}">Belum dibaca</button>
        </div>

        <fieldset class="mt-2.5 flex gap-1.5">
            <legend class="sr-only">Tampilkan notifikasi sebagai</legend>
            <label class="cursor-pointer">
                <input type="radio" name="modal_notification_role" value="penjual" @checked($openRole === 'penjual') data-notification-role-radio class="peer sr-only">
                <span class="{{ $roleChip }}">Sebagai penjual<span data-role-unread="penjual" class="ml-1.5 hidden h-[18px] min-w-[18px] items-center justify-center rounded-full bg-[#b7f0dc] px-1 text-[11px] font-extrabold text-[#00382a]"></span></span>
            </label>
            <label class="cursor-pointer">
                <input type="radio" name="modal_notification_role" value="pembeli" @checked($openRole === 'pembeli') data-notification-role-radio class="peer sr-only">
                <span class="{{ $roleChip }}">Sebagai pembeli<span data-role-unread="pembeli" class="ml-1.5 hidden h-[18px] min-w-[18px] items-center justify-center rounded-full bg-[#b7f0dc] px-1 text-[11px] font-extrabold text-[#00382a]"></span></span>
            </label>
        </fieldset>

        <div data-notification-list class="-mx-1 mt-3 min-h-0 flex-1 space-y-1.5 overflow-y-auto overscroll-contain px-1">
            @forelse ($notifications as $notification)
                @include('notifications._item', ['notification' => $notification])
            @empty
                <p data-notification-empty-initial class="rounded-[18px] bg-[#f3f8f5] py-9 text-center text-[14px] text-[#5b6770]">Belum ada notifikasi.</p>
            @endforelse

            <p data-notification-empty class="hidden rounded-[18px] bg-[#f3f8f5] py-9 text-center text-[14px] text-[#5b6770]">Tidak ada notifikasi yang sesuai.</p>
        </div>

        <a href="{{ route('notifications.index') }}" class="mt-3 flex h-11 shrink-0 items-center justify-center rounded-full bg-[#e4eee9] text-[14px] font-bold text-[#00523f] transition hover:bg-[#d6e6de]">Lihat semua notifikasi</a>
    </div>
</dialog>
