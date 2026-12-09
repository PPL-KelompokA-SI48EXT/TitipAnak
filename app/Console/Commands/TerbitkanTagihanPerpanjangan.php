<?php

namespace App\Console\Commands;

use App\Support\TagihanOtomatis;
use Illuminate\Console\Command;

class TerbitkanTagihanPerpanjangan extends Command
{
    protected $signature = 'tagihan:perpanjang-otomatis';

    protected $description = 'Terbitkan tagihan perpanjangan otomatis bagi langganan yang telah berakhir.';

    public function handle(): int
    {
        $jumlah = TagihanOtomatis::terbitkanPerpanjanganJikaHabis();

        $this->info("Berhasil menerbitkan {$jumlah} tagihan perpanjangan.");

        return self::SUCCESS;
    }
}
