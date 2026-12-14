<?php

namespace Database\Seeders;

use App\Models\Region;
use Illuminate\Database\Seeder;

class TourismRegionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            'Kuta',
            'Legian',
            'Seminyak',
            'Canggu',
            'Kerobokan',
            'Jimbaran',
            'Nusa Dua',
            'Uluwatu / Pecatu',
            'Ungasan',
            'Sanur',
            'Ubud',
            'Tegallalang',
            'Payangan',
            'Bedugul / Candikuning',
            'Jatiluwih',
            'Nusa Penida',
            'Candidasa',
            'Padangbai',
            'Amed',
            'Tulamben',
            'Sidemen',
            'Kintamani',
            'Lovina',
            'Munduk',
            'Pemuteran',
            'Tanah Lot / Beraban',
            'Medewi',
        ] as $name) {
            if (! Region::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->exists()) {
                Region::query()->create(['name' => $name]);
            }
        }
    }
}
