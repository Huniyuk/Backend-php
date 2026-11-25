<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class CekFonnteCommand extends Command
{
    protected $signature = 'tagihan:cek-fonnte';
    protected $description = 'Cek status device di Fonnte API';

    public function handle(): int
    {
        $token = (string) config('services.whatsapp.api_token', '');
        $this->info('Memeriksa status device di Fonnte...');

        $response = Http::withHeaders(['Authorization' => $token])
            ->post('https://api.fonnte.com/device');

        $this->info('Respon Server Fonnte: ' . $response->body());

        return Command::SUCCESS;
    }
}
