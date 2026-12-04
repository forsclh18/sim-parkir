<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-settings');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'remove_logo'    => $this->boolean('remove_logo'),
            'remove_favicon' => $this->boolean('remove_favicon'),
            'logo_show_name' => $this->boolean('logo_show_name'),
            'map_embed'      => $this->normalizeMapEmbed($this->input('map_embed')),
        ]);
    }

    /** Jika yang ditempel kode <iframe ...>, ambil atribut src-nya saja. */
    private function normalizeMapEmbed(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        if (preg_match('/src\s*=\s*["\']([^"\']+)["\']/i', $value, $m)) {
            $value = html_entity_decode($m[1]);
        }

        return $value;
    }

    public function rules(): array
    {
        return [
            'app_name'        => ['required', 'string', 'max:60'],
            'app_tagline'     => ['nullable', 'string', 'max:120'],
            'address'         => ['nullable', 'string', 'max:255'],
            'phone'           => ['nullable', 'string', 'max:30'],
            'email'           => ['nullable', 'email', 'max:120'],
            'operating_hours' => ['nullable', 'string', 'max:80'],
            'latitude'        => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'       => ['nullable', 'numeric', 'between:-180,180'],
            // Peta: tempel kode iframe atau tautan dari Google Maps (Bagikan > Sematkan peta).
            'map_embed'       => ['nullable', 'string', 'max:1000', function (string $attribute, mixed $value, \Closure $fail) {
                $p  = parse_url((string) $value);
                $ok = ($p['scheme'] ?? '') === 'https'
                    && in_array($p['host'] ?? '', ['www.google.com', 'google.com', 'maps.google.com'], true)
                    && str_starts_with($p['path'] ?? '', '/maps');

                if (! $ok) {
                    $fail('Tautan peta harus berasal dari Google Maps. Gunakan menu Bagikan > Sematkan peta, lalu salin HTML-nya.');
                }
            }],
            'receipt_footer'  => ['nullable', 'string', 'max:160'],
            'paper_width'     => ['required', Rule::in(['58', '80'])],

            // Logo: PNG/JPG/WebP, maks 1 MB, minimal 128x128 px. (SVG sengaja tidak diizinkan demi keamanan.)
            'logo'            => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:1024',
                                  Rule::dimensions()->minWidth(128)->minHeight(128)],
            // Favicon: PNG/ICO, maks 512 KB, persegi, minimal 32x32 px.
            'favicon'         => ['nullable', 'file', 'mimes:png,ico', 'max:512',
                                  Rule::dimensions()->minWidth(32)->minHeight(32)->ratio(1)],
            'remove_logo'     => ['boolean'],
            'remove_favicon'  => ['boolean'],
            'logo_show_name'  => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'app_name' => 'nama aplikasi', 'app_tagline' => 'tagline', 'address' => 'alamat',
            'phone' => 'telepon', 'operating_hours' => 'jam operasional', 'latitude' => 'latitude',
            'longitude' => 'longitude', 'map_embed' => 'tautan peta', 'receipt_footer' => 'teks kaki struk', 'paper_width' => 'lebar kertas',
            'logo' => 'logo', 'favicon' => 'favicon',
        ];
    }

    public function messages(): array
    {
        return [
            'logo.mimes'         => 'Format logo harus PNG, JPG, atau WebP.',
            'logo.max'           => 'Ukuran file logo maksimal 1 MB.',
            'logo.dimensions'    => 'Dimensi logo minimal 128 x 128 piksel.',
            'logo.uploaded'      => 'Logo gagal diunggah. Ukuran file kemungkinan melebihi batas server (upload_max_filesize).',
            'favicon.mimes'      => 'Format favicon harus PNG atau ICO.',
            'favicon.max'        => 'Ukuran file favicon maksimal 512 KB.',
            'favicon.dimensions' => 'Favicon harus persegi (lebar sama dengan tinggi) dan minimal 32 x 32 piksel.',
            'favicon.uploaded'   => 'Favicon gagal diunggah. Ukuran file kemungkinan melebihi batas server (upload_max_filesize).',
        ];
    }
}
