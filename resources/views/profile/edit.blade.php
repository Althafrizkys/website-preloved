<x-layouts.app title="Edit Profil">
    <nav class="mb-5 flex items-center gap-2 text-[13px] text-[#5b6770] sm:text-[14px]" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="font-medium text-[#00523f] hover:underline">Beranda</a>
        <span aria-hidden="true">›</span>
        <a href="{{ route('profile.me') }}" class="font-medium text-[#00523f] hover:underline">Profil Saya</a>
        <span aria-hidden="true">›</span>
        <span class="font-semibold text-[#1f2933]">Edit Profil</span>
    </nav>

    <section class="mx-auto max-w-[680px] rounded-[28px] border border-[#e1ece6] bg-white p-5 shadow-[0_10px_28px_rgba(0,47,35,0.06)] sm:p-7">
        <div class="mb-6">
            <h1 class="text-[24px] font-extrabold tracking-[-0.02em] text-[#00382a]">Edit Profil</h1>
            <p class="mt-1 text-[14px] text-[#5b6770]">Perbarui informasi yang ingin ditampilkan kepada pengguna lain.</p>
        </div>

        @if ($errors->any())
            <div role="alert" class="mb-5 rounded-[18px] bg-[#fdecec] p-4 text-[14px] font-medium text-[#9b3434]">
                Periksa kembali isian yang ditandai.
            </div>
        @endif

        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="mb-6 flex items-center gap-4">
                <x-avatar :user="$user" size="size-20" text="text-3xl" />
                <div class="min-w-0 flex-1">
                    <label for="profile_photo" class="text-[14px] font-bold text-[#1f2933]">Foto profil</label>
                    <input id="profile_photo" name="profile_photo" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="mt-2 block w-full text-[13px] text-[#3f5249] file:mr-3 file:cursor-pointer file:rounded-full file:border-0 file:bg-[#e4eee9] file:px-4 file:py-2.5 file:font-bold file:text-[#00523f]">
                    <p class="mt-1 text-[12px] text-[#5b6770]">JPG, PNG, atau WEBP · Maks. 2 MB.</p>
                    @error('profile_photo') <p class="mt-1 text-[12px] text-[#a12b2b]">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="space-y-4">
                <div>
                    <label for="name" class="text-[14px] font-bold text-[#1f2933]">Username</label>
                    <input id="name" name="name" type="text" maxlength="255" value="{{ old('name', $user->name) }}" required class="mt-2 block h-12 w-full rounded-full border-2 border-transparent bg-[#e4eee9] px-5 text-[15px] outline-none focus:border-[#00523f] focus:bg-white">
                    @error('name') <p class="mt-1 text-[12px] text-[#a12b2b]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="text-[14px] font-bold text-[#1f2933]">Email kampus</label>
                    <input id="email" type="email" value="{{ $user->email }}" readonly class="mt-2 block h-12 w-full rounded-full border-0 bg-[#f3f8f5] px-5 text-[15px] text-[#5b6770]">
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="campus" class="text-[14px] font-bold text-[#1f2933]">Kampus</label>
                        <input id="campus" type="text" value="{{ $user->campus }}" readonly class="mt-2 block h-12 w-full rounded-full border-0 bg-[#f3f8f5] px-5 text-[15px] text-[#5b6770]">
                    </div>
                    <div>
                        <label for="npm" class="text-[14px] font-bold text-[#1f2933]">NPM / NIM</label>
                        <input id="npm" type="text" value="{{ $user->npm ?: '-' }}" readonly class="mt-2 block h-12 w-full rounded-full border-0 bg-[#f3f8f5] px-5 text-[15px] text-[#5b6770]">
                    </div>
                </div>

                <div>
                    <label for="gender" class="text-[14px] font-bold text-[#1f2933]">Jenis kelamin</label>
                    <select id="gender" name="gender" class="mt-2 block h-12 w-full rounded-full border-2 border-transparent bg-[#e4eee9] px-5 text-[15px] outline-none focus:border-[#00523f] focus:bg-white cursor-pointer">
                        <option value="">Pilih jenis kelamin</option>
                        <option value="Laki-laki" @selected(old('gender', $user->gender) === 'Laki-laki')>Laki-laki</option>
                        <option value="Perempuan" @selected(old('gender', $user->gender) === 'Perempuan')>Perempuan</option>
                    </select>
                    @error('gender') <p class="mt-1 text-[12px] text-[#a12b2b]">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="mt-7 flex flex-wrap justify-end gap-3">
                <a href="{{ route('profile.me') }}" class="inline-flex h-12 items-center justify-center rounded-full bg-[#e4eee9] px-6 text-[15px] font-bold text-[#00523f] transition hover:bg-[#d6e6de]">Batal</a>
                <button type="submit" class="inline-flex h-12 cursor-pointer items-center justify-center rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] px-8 text-[15px] font-extrabold text-white shadow-[0_8px_20px_rgba(0,82,63,0.28)] transition hover:brightness-110">Simpan</button>
            </div>
        </form>
    </section>
</x-layouts.app>
