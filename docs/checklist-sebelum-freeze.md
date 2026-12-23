# Checklist Sebelum Git Freeze

Sebelum freeze, mohon tiap anggota mengisi sendiri bagiannya. Isi dengan jujur: kalau belum yakin, tulis "belum" dan jelaskan di kolom catatan.

Pertanyaannya:
1. Apakah task/PBI kamu sudah beres semua?
2. Sudah kamu pastikan tidak ada bug (sudah dicoba di aplikasi, bukan hanya lolos tes)?
3. Apakah ada yang masih menggantung (PR belum merge, komentar review belum dibalas, dsb)?

## Status per anggota

Isi dengan: Sudah / Belum / Sebagian.

| Anggota | PBI | Task beres? | Sudah dicoba, tidak ada bug? | PR sudah merge? | Catatan |
| --- | --- | --- | --- | --- | --- |
| Fadli | | | | | |
| Stephan | | | | | |
| Rahman | | | | | |
| Faris | | | | | |
| Raihan | PBI-21 (PK4-148), PBI-22 (PK4-149) | Sudah | Sudah | Sudah | PHPUnit 743 dan Dusk 56 tes lulus, bug hasil E2E sudah diperbaiki (PR #33), PR #30 sudah merge. Belum ada: tombol Tolak pendaftaran di UI admin (fitur, bukan bug). |

## Checklist bersama

Centang kalau sudah dipastikan (ubah `[ ]` menjadi `[x]`).

- [ ] Semua PR yang direncanakan sudah merge ke `main`
- [ ] `php artisan test` lulus di `main`
- [ ] `php artisan migrate:fresh --seed` berjalan tanpa error
- [ ] Alur utama dicoba manual di aplikasi (orang tua, pengasuh, admin)
- [ ] Tidak ada `dd()`, `dump()`, atau kode debug yang tertinggal
- [ ] Tidak ada file rahasia ter-commit (`.env`, kunci, kredensial)
- [ ] Komentar review di PR sudah dibalas
- [ ] Dokumen dan Jira sudah sesuai kondisi terakhir
