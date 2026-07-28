<?php

namespace Database\Seeders;

use App\Models\Bandeira;
use Illuminate\Database\Seeder;

class BandeiraSeeder extends Seeder
{
    public function run(): void
    {
        $bandeiras = [
            [
                'nome' => 'C6 Bank',
                'icone' => '<svg viewBox="0 0 40 24" xmlns="http://www.w3.org/2000/svg"><rect width="40" height="24" rx="4" fill="#1a1a2e"/><text x="20" y="16" text-anchor="middle" fill="white" font-size="10" font-weight="bold">C6</text></svg>',
            ],
            [
                'nome' => 'Nubank',
                'icone' => '<svg viewBox="0 0 40 24" xmlns="http://www.w3.org/2000/svg"><rect width="40" height="24" rx="4" fill="#820ad1"/><text x="20" y="16" text-anchor="middle" fill="white" font-size="8" font-weight="bold">Nubank</text></svg>',
            ],
            [
                'nome' => 'Sicoob',
                'icone' => '<svg viewBox="0 0 40 24" xmlns="http://www.w3.org/2000/svg"><rect width="40" height="24" rx="4" fill="#007d46"/><text x="20" y="16" text-anchor="middle" fill="white" font-size="8" font-weight="bold">Sicoob</text></svg>',
            ],
            [
                'nome' => 'Carrefour',
                'icone' => '<svg viewBox="0 0 40 24" xmlns="http://www.w3.org/2000/svg"><rect width="40" height="24" rx="4" fill="#003d8c"/><text x="20" y="16" text-anchor="middle" fill="white" font-size="7" font-weight="bold">Carrefour</text></svg>',
            ],
            [
                'nome' => 'Bradescard',
                'icone' => '<svg viewBox="0 0 40 24" xmlns="http://www.w3.org/2000/svg"><rect width="40" height="24" rx="4" fill="#cc0922"/><text x="20" y="16" text-anchor="middle" fill="white" font-size="7" font-weight="bold">Bradescard</text></svg>',
            ],
        ];

        foreach ($bandeiras as $bandeira) {
            Bandeira::firstOrCreate(
                ['nome' => $bandeira['nome']],
                $bandeira
            );
        }
    }
}
