<div class="rounded-3xl border border-slate-200 bg-slate-50/80 p-5">
    <div class="flex flex-col items-center gap-4 text-center">
        @php
            $mediaDisk = config('cendekia.storage.media_disk', 'public');
            $photoPreviewUrl = null;

            if ($photo) {
                try {
                    $photoPreviewUrl = $photo->temporaryUrl();
                } catch (\Livewire\Features\SupportFileUploads\FileNotPreviewableException) {
                    $photoPreviewUrl = null;
                }
            }

            $photoUrl = $photoPreviewUrl ?: ($existingPhotoPath ? \Illuminate\Support\Facades\Storage::disk($mediaDisk)->url($existingPhotoPath) : null);
        @endphp

        <div class="flex h-32 w-32 items-center justify-center overflow-hidden rounded-[2rem] border border-slate-200 bg-white text-slate-300 shadow-sm">
            @if ($photoUrl)
                <img src="{{ $photoUrl }}" alt="Preview foto guru" class="h-full w-full object-cover">
            @else
                <svg class="h-16 w-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6.75h.008v.008h-.008V6.75Zm-7.5 0h.008v.008H8.25V6.75Zm3.75 10.5c2.487 0 4.5-1.79 4.5-4s-2.013-4-4.5-4-4.5 1.79-4.5 4 2.013 4 4.5 4Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 19.5h16.5A1.5 1.5 0 0 0 21.75 18V6A1.5 1.5 0 0 0 20.25 4.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Z" />
                </svg>
            @endif
        </div>

        <div class="space-y-2">
            <label for="teacher-photo" class="inline-flex cursor-pointer items-center justify-center rounded-2xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                {{ $photoUrl ? 'Ganti Foto' : 'Pilih Foto' }}
            </label>
            <input id="teacher-photo" type="file" wire:model.live="photo" class="hidden" accept=".jpg,.jpeg,.png,.heic,.heif" wire:loading.attr="disabled" wire:target="photo,save,removeCurrentPhoto">
            <p class="text-sm text-slate-500">Maksimum 10MB. Format: jpg, jpeg, png, heic, heif.</p>
            @if ($existingPhotoPath || $photo)
                <x-admin.loading-button type="button" variant="danger" target="removeCurrentPhoto" loading="Menghapus foto..." wire:click="removeCurrentPhoto">
                    Hapus Foto
                </x-admin.loading-button>
            @endif
            @error('photo')
                <p class="text-sm text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>
</div>

<div class="grid gap-5 md:grid-cols-2">
    <div>
        <label for="teacher-institution" class="mb-2 block text-sm font-medium text-slate-700">Instansi <span class="text-rose-500">*</span></label>
        <select id="teacher-institution" wire:model="institutionId" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
            <option value="">Pilih instansi</option>
            @foreach ($institutions as $institution)
                <option value="{{ $institution->id }}">{{ $institution->name }}</option>
            @endforeach
        </select>
        @error('institutionId')
            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="teacher-identity-number" class="mb-2 block text-sm font-medium text-slate-700">No Identitas (NIK)</label>
        <input id="teacher-identity-number" type="text" wire:model="identityNumber" placeholder="No identitas" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
        @error('identityNumber')
            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="teacher-full-name" class="mb-2 block text-sm font-medium text-slate-700">Nama Lengkap <span class="text-rose-500">*</span></label>
        <input id="teacher-full-name" type="text" wire:model="fullName" placeholder="Nama lengkap" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
        @error('fullName')
            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="teacher-start-date" class="mb-2 block text-sm font-medium text-slate-700">Tanggal Mulai Tugas</label>
        <input id="teacher-start-date" type="date" wire:model="startDate" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
        @error('startDate')
            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="teacher-birth-place" class="mb-2 block text-sm font-medium text-slate-700">Tempat Lahir</label>
        <input id="teacher-birth-place" type="text" wire:model="birthPlace" placeholder="Tempat lahir" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
        @error('birthPlace')
            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="teacher-rank-group" class="mb-2 block text-sm font-medium text-slate-700">Pangkat / Golongan</label>
        <select id="teacher-rank-group" wire:model="rankGroupId" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
            <option value="">Pilih pangkat / golongan</option>
            @foreach ($rankGroups as $rankGroup)
                <option value="{{ $rankGroup->id }}">{{ $rankGroup->name }}</option>
            @endforeach
        </select>
        @error('rankGroupId')
            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="teacher-birth-date" class="mb-2 block text-sm font-medium text-slate-700">Tanggal Lahir</label>
        <input id="teacher-birth-date" type="date" wire:model="birthDate" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
        @error('birthDate')
            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="teacher-structural-position" class="mb-2 block text-sm font-medium text-slate-700">Jabatan Struktural</label>
        <input id="teacher-structural-position" type="text" wire:model="structuralPosition" placeholder="Jabatan struktural" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
        @error('structuralPosition')
            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="teacher-gender" class="mb-2 block text-sm font-medium text-slate-700">Jenis Kelamin <span class="text-rose-500">*</span></label>
        <select id="teacher-gender" wire:model="gender" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
            <option value="">Pilih jenis kelamin</option>
            @foreach ($genderOptions as $genderValue => $genderLabel)
                <option value="{{ $genderValue }}">{{ $genderLabel }}</option>
            @endforeach
        </select>
        @error('gender')
            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="teacher-functional-position" class="mb-2 block text-sm font-medium text-slate-700">Jabatan Fungsional</label>
        <input id="teacher-functional-position" type="text" wire:model="functionalPosition" placeholder="Jabatan fungsional" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
        @error('functionalPosition')
            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="md:col-span-2">
        <label for="teacher-address" class="mb-2 block text-sm font-medium text-slate-700">Alamat Lengkap</label>
        <textarea id="teacher-address" wire:model="address" rows="3" placeholder="Alamat lengkap" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
        @error('address')
            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="teacher-education-level" class="mb-2 block text-sm font-medium text-slate-700">Pendidikan</label>
        <select id="teacher-education-level" wire:model="educationLevelId" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
            <option value="">Pilih pendidikan terakhir</option>
            @foreach ($educationLevels as $educationLevel)
                <option value="{{ $educationLevel->id }}">{{ $educationLevel->name }}</option>
            @endforeach
        </select>
        @error('educationLevelId')
            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="teacher-email" class="mb-2 block text-sm font-medium text-slate-700">Email</label>
        <input id="teacher-email" type="email" wire:model="email" placeholder="Email" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
        @error('email')
            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="teacher-nuptk" class="mb-2 block text-sm font-medium text-slate-700">NUPTK</label>
        <input id="teacher-nuptk" type="text" wire:model="nuptk" placeholder="NUPTK" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
        @error('nuptk')
            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="teacher-phone" class="mb-2 block text-sm font-medium text-slate-700">No HP <span class="text-rose-500">*</span></label>
        <input id="teacher-phone" type="text" wire:model="phone" placeholder="No HP" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
        @error('phone')
            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="teacher-type" class="mb-2 block text-sm font-medium text-slate-700">Jenis Guru <span class="text-rose-500">*</span></label>
        <select id="teacher-type" wire:model="teacherTypeId" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
            <option value="">Pilih jenis guru</option>
            @foreach ($teacherTypes as $teacherType)
                <option value="{{ $teacherType->id }}">{{ $teacherType->name }}</option>
            @endforeach
        </select>
        @error('teacherTypeId')
            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="teacher-employee-number" class="mb-2 block text-sm font-medium text-slate-700">No Induk <span class="text-rose-500">*</span></label>
        <input id="teacher-employee-number" type="text" wire:model="employeeNumber" placeholder="No induk" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
        @error('employeeNumber')
            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="teacher-status" class="mb-2 block text-sm font-medium text-slate-700">Status</label>
        <select id="teacher-status" wire:model="status" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
            @foreach ($statusOptions as $statusValue => $statusLabel)
                <option value="{{ $statusValue }}">{{ $statusLabel }}</option>
            @endforeach
        </select>
        @error('status')
            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="md:col-span-2">
        <label for="teacher-card-number" class="mb-2 block text-sm font-medium text-slate-700">Nomor Kartu</label>
        <div class="flex gap-3">
            <input id="teacher-card-number" type="text" wire:model="cardNumber" placeholder="Nomor kartu" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
            <x-admin.loading-button type="button" target="checkCardNumber" loading="Mengecek..." variant="secondary" wire:click="checkCardNumber">
                Cek
            </x-admin.loading-button>
        </div>
        @if ($cardCheckMessage)
            <p @class([
                'mt-2 text-sm',
                'text-emerald-600' => $cardCheckState === 'success',
                'text-amber-600' => $cardCheckState === 'warning',
                'text-rose-600' => $cardCheckState === 'error',
            ])>{{ $cardCheckMessage }}</p>
        @endif
        @error('cardNumber')
            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="md:col-span-2">
        <label for="teacher-card-uid" class="mb-2 block text-sm font-medium text-slate-700">UID Kartu</label>
        <input id="teacher-card-uid" type="text" wire:model="cardUid" placeholder="UID kartu" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
        @error('cardUid')
            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="teacher-card-pin" class="mb-2 block text-sm font-medium text-slate-700">PIN Mobile</label>
        <input id="teacher-card-pin" type="password" inputmode="numeric" wire:model="cardPin" placeholder="Isi untuk membuat/reset PIN" autocomplete="new-password" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
        <p class="mt-2 text-xs text-slate-500">Kosongkan jika tidak ingin mengubah PIN. PIN dipakai login aplikasi mobile guru.</p>
        @error('cardPin')
            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="teacher-card-pin-confirmation" class="mb-2 block text-sm font-medium text-slate-700">Konfirmasi PIN Mobile</label>
        <input id="teacher-card-pin-confirmation" type="password" inputmode="numeric" wire:model="cardPinConfirmation" placeholder="Ulangi PIN mobile" autocomplete="new-password" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
        @error('cardPinConfirmation')
            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>
</div>
