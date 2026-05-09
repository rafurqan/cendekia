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
                <img src="{{ $photoUrl }}" alt="Preview foto siswa" class="h-full w-full object-cover">
            @else
                <svg class="h-16 w-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6.75h.008v.008h-.008V6.75Zm-7.5 0h.008v.008H8.25V6.75Zm3.75 10.5c2.487 0 4.5-1.79 4.5-4s-2.013-4-4.5-4-4.5 1.79-4.5 4 2.013 4 4.5 4Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 19.5h16.5A1.5 1.5 0 0 0 21.75 18V6A1.5 1.5 0 0 0 20.25 4.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Z" />
                </svg>
            @endif
        </div>

        <div class="space-y-2">
            <label for="student-photo" class="inline-flex cursor-pointer items-center justify-center rounded-2xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                {{ $photoUrl ? 'Ganti Foto' : 'Pilih Foto' }}
            </label>
            <input id="student-photo" type="file" wire:model.live="photo" class="hidden" accept=".jpg,.jpeg,.png,.heic,.heif" wire:loading.attr="disabled" wire:target="photo,save,removeCurrentPhoto">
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

<div class="space-y-8">
    <section class="space-y-4">
        <div>
            <h4 class="text-lg font-semibold text-slate-900">Data Diri</h4>
            <p class="mt-1 text-sm text-slate-500">Informasi identitas utama siswa dan penempatan akademiknya.</p>
        </div>

        <div class="grid gap-5 md:grid-cols-2">
            <div>
                <label for="student-institution" class="mb-2 block text-sm font-medium text-slate-700">Instansi <span class="text-rose-500">*</span></label>
                <select id="student-institution" wire:model="institutionId" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Pilih instansi</option>
                    @foreach ($institutions as $institution)
                        <option value="{{ $institution->id }}">{{ $institution->name }}</option>
                    @endforeach
                </select>
                @error('institutionId') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="student-previous-school-name" class="mb-2 block text-sm font-medium text-slate-700">Asal Sekolah</label>
                <input id="student-previous-school-name" type="text" wire:model="previousSchoolName" placeholder="Asal sekolah" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                @error('previousSchoolName') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="student-nisn" class="mb-2 block text-sm font-medium text-slate-700">NISN</label>
                <input id="student-nisn" type="text" wire:model="nisn" placeholder="NISN" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                @error('nisn') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="student-previous-school-npsn" class="mb-2 block text-sm font-medium text-slate-700">NPSN</label>
                <input id="student-previous-school-npsn" type="text" wire:model="previousSchoolNpsn" placeholder="Nomor Pokok Sekolah Nasional" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                @error('previousSchoolNpsn') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="student-full-name" class="mb-2 block text-sm font-medium text-slate-700">Nama Lengkap <span class="text-rose-500">*</span></label>
                <input id="student-full-name" type="text" wire:model="fullName" placeholder="Nama lengkap" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                @error('fullName') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="student-kip-number" class="mb-2 block text-sm font-medium text-slate-700">Nomor KIP</label>
                <input id="student-kip-number" type="text" wire:model="kipNumber" placeholder="Nomor KIP" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                @error('kipNumber') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="student-birth-place" class="mb-2 block text-sm font-medium text-slate-700">Tempat Lahir</label>
                <input id="student-birth-place" type="text" wire:model="birthPlace" placeholder="Tempat lahir" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                @error('birthPlace') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="student-identity-number" class="mb-2 block text-sm font-medium text-slate-700">No Identitas (NIK)</label>
                <input id="student-identity-number" type="text" wire:model="identityNumber" placeholder="No identitas" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                @error('identityNumber') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="student-birth-date" class="mb-2 block text-sm font-medium text-slate-700">Tanggal Lahir</label>
                <input id="student-birth-date" type="date" wire:model="birthDate" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                @error('birthDate') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="student-academic-year" class="mb-2 block text-sm font-medium text-slate-700">Tahun Ajaran <span class="text-rose-500">*</span></label>
                <select id="student-academic-year" wire:model.live="academicYearId" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Pilih tahun ajaran</option>
                    @foreach ($academicYears as $academicYear)
                        <option value="{{ $academicYear->id }}">{{ $academicYear->name }}</option>
                    @endforeach
                </select>
                @error('academicYearId') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="student-gender" class="mb-2 block text-sm font-medium text-slate-700">Jenis Kelamin <span class="text-rose-500">*</span></label>
                <select id="student-gender" wire:model="gender" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Pilih jenis kelamin</option>
                    @foreach ($genderOptions as $genderValue => $genderLabel)
                        <option value="{{ $genderValue }}">{{ $genderLabel }}</option>
                    @endforeach
                </select>
                @error('gender') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="student-grade-level" class="mb-2 block text-sm font-medium text-slate-700">Tingkat <span class="text-rose-500">*</span></label>
                <select id="student-grade-level" wire:model.live="gradeLevelId" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Pilih tingkat</option>
                    @foreach ($gradeLevels as $gradeLevel)
                        <option value="{{ $gradeLevel->id }}">{{ $gradeLevel->name }}</option>
                    @endforeach
                </select>
                @error('gradeLevelId') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div class="md:col-span-2">
                <label for="student-address" class="mb-2 block text-sm font-medium text-slate-700">Alamat Lengkap</label>
                <textarea id="student-address" wire:model="address" rows="3" placeholder="Alamat lengkap" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                @error('address') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="student-classroom" class="mb-2 block text-sm font-medium text-slate-700">Kelas <span class="text-rose-500">*</span></label>
                <select id="student-classroom" wire:model="classroomId" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Pilih kelas</option>
                    @foreach ($classrooms as $classroom)
                        <option value="{{ $classroom->id }}">{{ $classroom->name }}</option>
                    @endforeach
                </select>
                @error('classroomId') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="student-email" class="mb-2 block text-sm font-medium text-slate-700">Email</label>
                <input id="student-email" type="email" wire:model="email" placeholder="Email" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                @error('email') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="student-major" class="mb-2 block text-sm font-medium text-slate-700">Jurusan</label>
                <select id="student-major" wire:model.live="majorId" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Pilih jurusan</option>
                    @foreach ($majors as $major)
                        <option value="{{ $major->id }}">{{ $major->name }}</option>
                    @endforeach
                </select>
                @error('majorId') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="student-phone" class="mb-2 block text-sm font-medium text-slate-700">No HP <span class="text-rose-500">*</span></label>
                <input id="student-phone" type="text" wire:model="phone" placeholder="No HP" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                @error('phone') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="student-dorm-room" class="mb-2 block text-sm font-medium text-slate-700">Kamar</label>
                <select id="student-dorm-room" wire:model="dormRoomId" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Pilih kamar</option>
                    @foreach ($dormRooms as $dormRoom)
                        <option value="{{ $dormRoom->id }}">{{ $dormRoom->name }}</option>
                    @endforeach
                </select>
                @error('dormRoomId') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="student-nis" class="mb-2 block text-sm font-medium text-slate-700">No Induk <span class="text-rose-500">*</span></label>
                <input id="student-nis" type="text" wire:model="nis" placeholder="No induk" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                @error('nis') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div class="md:col-span-2">
                <label for="student-card-number" class="mb-2 block text-sm font-medium text-slate-700">Nomor Kartu</label>
                <div class="flex gap-3">
                    <input id="student-card-number" type="text" wire:model="cardNumber" placeholder="Nomor kartu" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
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
                @error('cardNumber') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div class="md:col-span-2">
                <label for="student-card-uid" class="mb-2 block text-sm font-medium text-slate-700">UID Kartu</label>
                <input id="student-card-uid" type="text" wire:model="cardUid" placeholder="UID kartu" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                @error('cardUid') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="student-card-pin" class="mb-2 block text-sm font-medium text-slate-700">PIN Mobile</label>
                <input id="student-card-pin" type="password" inputmode="numeric" wire:model="cardPin" placeholder="Isi untuk membuat/reset PIN" autocomplete="new-password" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                <p class="mt-2 text-xs text-slate-500">Kosongkan jika tidak ingin mengubah PIN. PIN dipakai login aplikasi mobile siswa.</p>
                @error('cardPin') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="student-card-pin-confirmation" class="mb-2 block text-sm font-medium text-slate-700">Konfirmasi PIN Mobile</label>
                <input id="student-card-pin-confirmation" type="password" inputmode="numeric" wire:model="cardPinConfirmation" placeholder="Ulangi PIN mobile" autocomplete="new-password" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                @error('cardPinConfirmation') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div class="md:col-span-2">
                <label for="student-tag-selector" class="mb-2 block text-sm font-medium text-slate-700">Tag</label>
                <div class="flex gap-3">
                    <select id="student-tag-selector" wire:model="selectedTagId" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Silakan pilih tag</option>
                        @foreach ($availableTags as $tag)
                            <option value="{{ $tag->id }}">{{ $tag->name }}</option>
                        @endforeach
                    </select>
                    <x-admin.loading-button type="button" target="addTag" loading="Menambahkan..." variant="secondary" wire:click="addTag">
                        Tambah
                    </x-admin.loading-button>
                </div>

                <div class="mt-3 flex flex-wrap gap-2">
                    @forelse ($selectedTags as $tag)
                        <span class="inline-flex items-center gap-2 rounded-full bg-slate-100 px-3 py-1.5 text-sm font-medium text-slate-700">
                            {{ $tag->name }}
                            <button type="button" wire:click="removeTag('{{ $tag->id }}')" class="text-slate-400 transition hover:text-slate-700">
                                ×
                            </button>
                        </span>
                    @empty
                        <p class="text-sm text-slate-400">Belum ada tag yang dipilih.</p>
                    @endforelse
                </div>
                @error('selectedTagIds') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                @error('selectedTagIds.*') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    <section class="space-y-4">
        <div>
            <h4 class="text-lg font-semibold text-slate-900">Data Orang Tua</h4>
            <p class="mt-1 text-sm text-slate-500">Minimal isi data ayah dan ibu bila tersedia. Data ini disimpan sebagai relasi ke profil orang tua.</p>
        </div>

        <div class="grid gap-5 md:grid-cols-2">
            <div>
                <label for="student-father-name" class="mb-2 block text-sm font-medium text-slate-700">Nama Ayah</label>
                <input id="student-father-name" type="text" wire:model="fatherName" placeholder="Nama ayah" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                @error('fatherName') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="student-mother-name" class="mb-2 block text-sm font-medium text-slate-700">Nama Ibu</label>
                <input id="student-mother-name" type="text" wire:model="motherName" placeholder="Nama ibu" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                @error('motherName') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="student-father-identity-number" class="mb-2 block text-sm font-medium text-slate-700">NIK Ayah</label>
                <input id="student-father-identity-number" type="text" wire:model="fatherIdentityNumber" placeholder="NIK ayah" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                @error('fatherIdentityNumber') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="student-mother-identity-number" class="mb-2 block text-sm font-medium text-slate-700">NIK Ibu</label>
                <input id="student-mother-identity-number" type="text" wire:model="motherIdentityNumber" placeholder="NIK ibu" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                @error('motherIdentityNumber') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="student-father-occupation" class="mb-2 block text-sm font-medium text-slate-700">Pekerjaan Ayah</label>
                <select id="student-father-occupation" wire:model="fatherOccupationId" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Pilih pekerjaan ayah</option>
                    @foreach ($occupations as $occupation)
                        <option value="{{ $occupation->id }}">{{ $occupation->name }}</option>
                    @endforeach
                </select>
                @error('fatherOccupationId') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="student-mother-occupation" class="mb-2 block text-sm font-medium text-slate-700">Pekerjaan Ibu</label>
                <select id="student-mother-occupation" wire:model="motherOccupationId" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">Pilih pekerjaan ibu</option>
                    @foreach ($occupations as $occupation)
                        <option value="{{ $occupation->id }}">{{ $occupation->name }}</option>
                    @endforeach
                </select>
                @error('motherOccupationId') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="student-father-phone" class="mb-2 block text-sm font-medium text-slate-700">No HP Ayah</label>
                <input id="student-father-phone" type="text" wire:model="fatherPhone" placeholder="No HP ayah" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                @error('fatherPhone') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="student-mother-phone" class="mb-2 block text-sm font-medium text-slate-700">No HP Ibu</label>
                <input id="student-mother-phone" type="text" wire:model="motherPhone" placeholder="No HP ibu" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                @error('motherPhone') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>
</div>
