@extends('layouts.app')

@section('title', 'Pengaturan')
@section('page-title', 'Pengaturan')

@section('content')
@php $v = fn (string $key, $default = '') => old($key, $settings[$key] ?? $default); @endphp

<form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" novalidate>
    @csrf @method('PUT')

    <div class="row g-4">
        <div class="col-12">
            @php
                $logoUrl    = \App\Support\Branding::logoUrl();
                $faviconUrl = \App\Support\Branding::faviconUrl();
            @endphp
            <div class="card">
                <div class="card-header fw-semibold">Logo dan favicon</div>
                <div class="card-body">
                    <div class="row g-4">

                        {{-- LOGO --}}
                        <div class="col-lg-6">
                            <label for="logo" class="form-label fw-semibold">Logo</label>
                            <div class="d-flex gap-3 align-items-start">
                                <div class="pk-upload-preview" id="logoPreview">
                                    @if ($logoUrl)<img src="{{ $logoUrl }}" alt="Logo saat ini">@else<span class="pk-mark">P</span>@endif
                                </div>
                                <div class="flex-grow-1">
                                    <input type="file" name="logo" id="logo" accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp"
                                           class="form-control @error('logo') is-invalid @enderror">
                                    @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    <div class="small mt-1" id="logoMsg" aria-live="polite"></div>
                                </div>
                            </div>
                            <ul class="small pk-muted mt-2 mb-2 ps-3">
                                <li>Format: <b>PNG, JPG, atau WebP</b></li>
                                <li>Ukuran file: <b>maksimal 1 MB</b></li>
                                <li>Dimensi: <b>minimal 128 x 128 px</b>. Disarankan <b>512 x 512 px</b> (persegi) atau logo memanjang dengan tinggi minimal 128 px</li>
                                <li>Gunakan PNG dengan latar transparan agar rapi di latar putih maupun gelap</li>
                            </ul>
                            <input type="hidden" name="logo_show_name" value="0">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" role="switch" id="logo_show_name" name="logo_show_name" value="1"
                                       @checked(old('logo_show_name', \App\Support\Branding::showName()))>
                                <label class="form-check-label" for="logo_show_name">Tampilkan nama aplikasi di samping logo</label>
                            </div>
                            @if ($logoUrl)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="remove_logo" name="remove_logo" value="1">
                                    <label class="form-check-label" for="remove_logo">Hapus logo dan kembali ke lambang "P"</label>
                                </div>
                            @endif
                        </div>

                        {{-- FAVICON --}}
                        <div class="col-lg-6">
                            <label for="favicon" class="form-label fw-semibold">Favicon <span class="fw-normal pk-muted">(ikon di tab browser)</span></label>
                            <div class="d-flex gap-3 align-items-start">
                                <div class="pk-upload-preview" id="faviconPreview">
                                    @if ($faviconUrl)<img src="{{ $faviconUrl }}" alt="Favicon saat ini">@else<span class="pk-mark">P</span>@endif
                                </div>
                                <div class="flex-grow-1">
                                    <input type="file" name="favicon" id="favicon" accept=".png,.ico,image/png,image/x-icon,image/vnd.microsoft.icon"
                                           class="form-control @error('favicon') is-invalid @enderror">
                                    @error('favicon')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    <div class="small mt-1" id="faviconMsg" aria-live="polite"></div>
                                </div>
                            </div>
                            <ul class="small pk-muted mt-2 mb-2 ps-3">
                                <li>Format: <b>PNG atau ICO</b></li>
                                <li>Ukuran file: <b>maksimal 512 KB</b></li>
                                <li>Dimensi: <b>harus persegi</b> (lebar sama dengan tinggi), <b>minimal 32 x 32 px</b>. Disarankan <b>512 x 512 px</b> PNG</li>
                                <li>Gambar yang sederhana dan tebal lebih jelas saat diperkecil</li>
                            </ul>
                            @if ($faviconUrl)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="remove_favicon" name="remove_favicon" value="1">
                                    <label class="form-check-label" for="remove_favicon">Hapus favicon dan kembali ke ikon bawaan</label>
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="alert alert-light border small mt-4 mb-0">
                        Setelah menyimpan, favicon baru mungkin baru terlihat setelah halaman dimuat ulang (Ctrl+F5) karena browser menyimpannya di cache.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mt-0">
        <div class="col-xl-6">
            <div class="card mb-4">
                <div class="card-header fw-semibold">Identitas aplikasi</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="app_name" class="form-label">Nama aplikasi</label>
                        <input type="text" id="app_name" name="app_name" value="{{ $v('app_name') }}" maxlength="60" required
                               class="form-control @error('app_name') is-invalid @enderror">
                        @error('app_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label for="app_tagline" class="form-label">Tagline</label>
                        <input type="text" id="app_tagline" name="app_tagline" value="{{ $v('app_tagline') }}" maxlength="120"
                               class="form-control @error('app_tagline') is-invalid @enderror">
                        @error('app_tagline')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header fw-semibold">Struk</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="paper_width" class="form-label">Lebar kertas printer thermal</label>
                        <select id="paper_width" name="paper_width" class="form-select @error('paper_width') is-invalid @enderror">
                            @foreach (['58' => '58 mm', '80' => '80 mm'] as $val => $label)
                                <option value="{{ $val }}" @selected((string) $v('paper_width', '58') === (string) $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('paper_width')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label for="receipt_footer" class="form-label">Teks kaki struk</label>
                        <input type="text" id="receipt_footer" name="receipt_footer" value="{{ $v('receipt_footer') }}" maxlength="160"
                               class="form-control @error('receipt_footer') is-invalid @enderror">
                        @error('receipt_footer')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card">
                <div class="card-header fw-semibold">Kontak dan lokasi</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="address" class="form-label">Alamat</label>
                        <input type="text" id="address" name="address" value="{{ $v('address') }}" maxlength="255"
                               class="form-control @error('address') is-invalid @enderror">
                        @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Telepon</label>
                            <input type="text" id="phone" name="phone" value="{{ $v('phone') }}" maxlength="30"
                                   class="form-control @error('phone') is-invalid @enderror">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email bantuan</label>
                            <input type="email" id="email" name="email" value="{{ $v('email') }}" maxlength="120"
                                   class="form-control @error('email') is-invalid @enderror">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="operating_hours" class="form-label">Jam operasional</label>
                        <input type="text" id="operating_hours" name="operating_hours" value="{{ $v('operating_hours') }}" maxlength="80"
                               class="form-control @error('operating_hours') is-invalid @enderror" placeholder="Contoh: Setiap hari, 06.00 - 22.00">
                        @error('operating_hours')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="latitude" class="form-label">Latitude</label>
                            <input type="text" inputmode="decimal" id="latitude" name="latitude" value="{{ $v('latitude') }}"
                                   class="form-control @error('latitude') is-invalid @enderror" placeholder="-6.200000">
                            @error('latitude')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="longitude" class="form-label">Longitude</label>
                            <input type="text" inputmode="decimal" id="longitude" name="longitude" value="{{ $v('longitude') }}"
                                   class="form-control @error('longitude') is-invalid @enderror" placeholder="106.816666">
                            @error('longitude')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="form-text mt-2">Untuk mengambil koordinat: klik kanan lokasi di Google Maps, lalu klik angka koordinat untuk menyalinnya.</div>
                    <div class="mt-4">
                        <label for="map_embed" class="form-label">Sematan Google Maps <span class="fw-normal pk-muted">(opsional)</span></label>
                        <textarea id="map_embed" name="map_embed" rows="3" class="form-control @error('map_embed') is-invalid @enderror"
                                  placeholder="Tempel kode iframe dari Google Maps">{{ $v('map_embed') }}</textarea>
                        @error('map_embed')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">
                            Buka Google Maps, cari lokasi parkir, klik <b>Bagikan</b>, tab <b>Sematkan peta</b>, lalu <b>Salin HTML</b> dan tempel di sini.
                            Jika dikosongkan, peta dibuat dari latitude dan longitude di atas.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-4"><button type="submit" class="btn btn-primary">Simpan pengaturan</button></div>
</form>
@endsection

@push('scripts')
<script>
(() => {
    const rules = {
        logo:    { maxKB: 1024, minW: 128, minH: 128, square: false, name: 'Logo' },
        favicon: { maxKB: 512,  minW: 32,  minH: 32,  square: true,  name: 'Favicon' },
    };
    const size = (kb) => kb >= 1024 ? (kb / 1024).toFixed(2) + ' MB' : Math.round(kb) + ' KB';

    Object.entries(rules).forEach(([id, r]) => {
        const input = document.getElementById(id);
        const box = document.getElementById(id + 'Preview');
        const msg = document.getElementById(id + 'Msg');
        const original = box.innerHTML;

        const show = (text, ok) => {
            msg.textContent = text;
            msg.className = 'small mt-1 ' + (ok ? 'text-success' : 'text-danger');
        };
        const reject = (text) => { input.value = ''; box.innerHTML = original; show(text, false); };

        input.addEventListener('change', () => {
            msg.textContent = '';
            const file = input.files[0];
            if (!file) { box.innerHTML = original; return; }

            const kb = file.size / 1024;
            if (kb > r.maxKB) return reject(r.name + ' terlalu besar: ' + size(kb) + '. Batas maksimal ' + size(r.maxKB) + '.');

            const url = URL.createObjectURL(file);
            const img = new Image();
            img.onload = () => {
                const w = img.naturalWidth, h = img.naturalHeight;
                if (w < r.minW || h < r.minH) { URL.revokeObjectURL(url); return reject('Dimensi ' + w + ' x ' + h + ' px terlalu kecil. Minimal ' + r.minW + ' x ' + r.minH + ' px.'); }
                if (r.square && w !== h) { URL.revokeObjectURL(url); return reject('Gambar harus persegi, sedangkan ini ' + w + ' x ' + h + ' px.'); }
                box.replaceChildren(img);
                show('Sesuai: ' + w + ' x ' + h + ' px, ' + size(kb) + '. Klik Simpan pengaturan untuk menerapkan.', true);
            };
            img.onerror = () => { URL.revokeObjectURL(url); reject('File tidak dapat dibaca sebagai gambar.'); };
            img.src = url;
        });
    });
})();
</script>
@endpush
