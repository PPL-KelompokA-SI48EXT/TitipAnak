<?php

namespace App\Support;

/**
 * Aturan validasi, label atribut, dan pesan galat bersama untuk data profil
 * agar perubahan aturan (misalnya format no_hp) cukup dilakukan di satu tempat.
 */
class AturanProfil
{
    /**
     * Aturan validasi nomor HP (hanya angka, boleh diawali + atau dipisah tanda -/spasi).
     *
     * @return array<int, string>
     */
    public static function noHp(): array
    {
        return ['required', 'string', 'min:10', 'max:20', 'regex:/^\+?[0-9][0-9\-\s]*$/'];
    }

    /**
     * Aturan validasi profil orang tua.
     *
     * @return array<string, mixed>
     */
    public static function rulesOrangTua(bool $denganNamaLengkap = true): array
    {
        $rules = [];

        if ($denganNamaLengkap) {
            $rules['nama_lengkap'] = ['required', 'string', 'max:100'];
        }

        return $rules + [
            'no_hp' => self::noHp(),
            'alamat' => ['required', 'string', 'max:500'],
            'pekerjaan' => ['required', 'string', 'max:100'],
            'kontak_darurat' => ['required', 'string', 'max:100'],
        ];
    }

    /**
     * Aturan validasi profil pengasuh.
     *
     * @return array<string, mixed>
     */
    public static function rulesPengasuh(): array
    {
        return [
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'no_hp' => self::noHp(),
            'alamat' => ['nullable', 'string', 'max:500'],
            'tanggal_bergabung' => ['required', 'date'],
        ];
    }

    /**
     * Label atribut untuk pesan validasi profil orang tua.
     *
     * @return array<string, string>
     */
    public static function attributesOrangTua(): array
    {
        return [
            'nama_lengkap' => 'nama lengkap',
            'no_hp' => 'no. HP',
            'alamat' => 'alamat',
            'pekerjaan' => 'pekerjaan',
            'kontak_darurat' => 'kontak darurat',
        ];
    }

    /**
     * Label atribut untuk pesan validasi profil pengasuh.
     *
     * @return array<string, string>
     */
    public static function attributesPengasuh(): array
    {
        return [
            'nama_lengkap' => 'nama lengkap',
            'no_hp' => 'no. HP',
            'alamat' => 'alamat',
            'tanggal_bergabung' => 'tanggal bergabung',
        ];
    }

    /**
     * Pesan galat kustom untuk aturan validasi profil.
     *
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'no_hp.regex' => 'No. HP harus berupa angka (boleh diawali + atau dipisah tanda -).',
        ];
    }
}
