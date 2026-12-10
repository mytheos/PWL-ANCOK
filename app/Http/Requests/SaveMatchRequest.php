<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveMatchRequest extends FormRequest
{
    /** Hanya pengguna dengan peran admin yang diizinkan mengelola jadwal pertandingan. */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Aturan validasi data jadwal pertandingan dan harga per sektor.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'home_team' => ['required', 'string', 'min:2', 'max:100'],
            'home_short' => ['required', 'string', 'min:2', 'max:8'],
            'home_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'away_team' => ['required', 'string', 'min:2', 'max:100'],
            'away_short' => ['required', 'string', 'min:2', 'max:8'],
            'away_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'competition' => ['required', 'string', 'min:2', 'max:120'],
            'stadium_name' => ['required', 'string', 'min:2', 'max:120'],
            'city' => ['required', 'string', 'min:2', 'max:80'],
            'kickoff_at' => ['required', 'date'],
            'kickoff_label' => ['nullable', 'string', 'max:120'],
            'status' => ['required', Rule::in(['upcoming', 'ongoing', 'finished', 'cancelled'])],
            'is_featured' => ['nullable', 'boolean'],
            'sector_prices' => ['required', 'array', 'min:1'],
            'sector_prices.*' => ['required', 'integer', 'min:10000', 'max:10000000'],
        ];
    }

    /**
     * Pesan validasi berbahasa Indonesia agar mudah dipahami admin.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'home_team.required' => 'Nama tim tuan rumah wajib diisi.',
            'away_team.required' => 'Nama tim tamu wajib diisi.',
            'home_color.regex' => 'Warna tim tuan rumah harus berformat heksadesimal (#RRGGBB).',
            'away_color.regex' => 'Warna tim tamu harus berformat heksadesimal (#RRGGBB).',
            'kickoff_at.required' => 'Tanggal dan jam kickoff wajib diisi.',
            'sector_prices.required' => 'Harga per sektor wajib diisi.',
            'sector_prices.*.integer' => 'Harga sektor harus berupa angka bulat rupiah.',
            'sector_prices.*.min' => 'Harga sektor minimal Rp 10.000.',
        ];
    }
}
