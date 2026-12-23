<?php

namespace App\Console\Commands;

use App\Models\Pendaftaran;
use Illuminate\Console\Command;

class TerbitkanTagihanPerpanjangan extends Command
{
    protected $signature = 'tagihan:perpanjang-otomatis';

    protected $description = 'Terbitkan tagihan perpanjangan otomatis bagi langganan yang telah berakhir.';

    public function handle(): int
    {
        $jumlah = Pendaftaran::terbitkanPerpanjanganYangHabis();

        $this->info("Berhasil menerbitkan {$jumlah} tagihan perpanjangan.");

        return self::SUCCESS;
    }
}
