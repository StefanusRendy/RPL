<?php

return [
    'compatibility' => [
        'Type 2' => ['Type 2'],
        'CCS2' => ['CCS2', 'Type 2'],
        'CHAdeMO' => ['CHAdeMO'],
        'GB/T' => ['GB/T'],
    ],
    'stations' => [
        [
            'name' => 'SPKLU PLN Malioboro Utama',
            'address' => 'Jl. Malioboro No. 52, Yogyakarta',
            'distance' => '1,2 km',
            'coords' => [-7.7926, 110.3658],
            'ports' => [
                ['id' => 'MAL-CCS2-01', 'name' => 'Port 1 · CCS2 Fast', 'connector' => 'CCS2', 'power_kw' => 50, 'status' => 'tersedia'],
                ['id' => 'MAL-T2-02', 'name' => 'Port 2 · Type 2', 'connector' => 'Type 2', 'power_kw' => 22, 'status' => 'digunakan'],
            ],
        ],
        [
            'name' => 'SPKLU PLN UGM Bulaksumur',
            'address' => 'Jl. Kaliurang, Bulaksumur, Yogyakarta',
            'distance' => '3,5 km',
            'coords' => [-7.7715, 110.3777],
            'ports' => [
                ['id' => 'UGM-CCS2-01', 'name' => 'Port 1 · CCS2 Fast', 'connector' => 'CCS2', 'power_kw' => 50, 'status' => 'tersedia'],
                ['id' => 'UGM-CHD-02', 'name' => 'Port 2 · CHAdeMO', 'connector' => 'CHAdeMO', 'power_kw' => 50, 'status' => 'tersedia'],
                ['id' => 'UGM-T2-03', 'name' => 'Port 3 · Type 2', 'connector' => 'Type 2', 'power_kw' => 22, 'status' => 'tersedia'],
            ],
        ],
        [
            'name' => 'SPKLU PLN Mandala Krida',
            'address' => 'Jl. Kusumanegara, Yogyakarta',
            'distance' => '4,8 km',
            'coords' => [-7.8012, 110.3855],
            'ports' => [
                ['id' => 'MKR-CCS2-01', 'name' => 'Port 1 · CCS2 Fast', 'connector' => 'CCS2', 'power_kw' => 50, 'status' => 'digunakan'],
                ['id' => 'MKR-T2-02', 'name' => 'Port 2 · Type 2', 'connector' => 'Type 2', 'power_kw' => 22, 'status' => 'digunakan'],
            ],
        ],
        [
            'name' => 'SPKLU Area Kotabaru',
            'address' => 'Kawasan Kotabaru, Gondokusuman, Yogyakarta',
            'distance' => '2,4 km',
            'coords' => [-7.7820, 110.3751],
            'ports' => [
                ['id' => 'KTB-CCS2-01', 'name' => 'Port 1 · CCS2 Fast', 'connector' => 'CCS2', 'power_kw' => 50, 'status' => 'tersedia'],
                ['id' => 'KTB-T2-02', 'name' => 'Port 2 · Type 2', 'connector' => 'Type 2', 'power_kw' => 22, 'status' => 'tersedia'],
            ],
        ],
        [
            'name' => 'SPKLU Area Baciro',
            'address' => 'Baciro, Gondokusuman, Yogyakarta',
            'distance' => '3,1 km',
            'coords' => [-7.7971, 110.3797],
            'ports' => [
                ['id' => 'BAC-CCS2-01', 'name' => 'Port 1 · CCS2 Fast', 'connector' => 'CCS2', 'power_kw' => 50, 'status' => 'tersedia'],
                ['id' => 'BAC-CHD-02', 'name' => 'Port 2 · CHAdeMO', 'connector' => 'CHAdeMO', 'power_kw' => 50, 'status' => 'maintenance'],
            ],
        ],
        [
            'name' => 'SPKLU Area Gejayan',
            'address' => 'Jl. Affandi, Caturtunggal, Sleman',
            'distance' => '5,2 km',
            'coords' => [-7.7704, 110.3895],
            'ports' => [
                ['id' => 'GJY-CCS2-01', 'name' => 'Port 1 · CCS2 Fast', 'connector' => 'CCS2', 'power_kw' => 50, 'status' => 'digunakan'],
                ['id' => 'GJY-CHD-02', 'name' => 'Port 2 · CHAdeMO', 'connector' => 'CHAdeMO', 'power_kw' => 50, 'status' => 'tersedia'],
            ],
        ],
        [
            'name' => 'SPKLU Area Jombor',
            'address' => 'Kawasan Terminal Jombor, Sleman',
            'distance' => '8,1 km',
            'coords' => [-7.7490, 110.3580],
            'ports' => [
                ['id' => 'JMB-CCS2-01', 'name' => 'Port 1 · CCS2 Fast', 'connector' => 'CCS2', 'power_kw' => 50, 'status' => 'tersedia'],
                ['id' => 'JMB-GBT-02', 'name' => 'Port 2 · GB/T Fast', 'connector' => 'GB/T', 'power_kw' => 60, 'status' => 'tersedia'],
            ],
        ],
        [
            'name' => 'SPKLU Area Wirobrajan',
            'address' => 'Wirobrajan, Yogyakarta',
            'distance' => '4,5 km',
            'coords' => [-7.8010, 110.3530],
            'ports' => [
                ['id' => 'WBR-T2-01', 'name' => 'Port 1 · Type 2', 'connector' => 'Type 2', 'power_kw' => 22, 'status' => 'tersedia'],
            ],
        ],
        [
            'name' => 'SPKLU Area Godean',
            'address' => 'Jl. Godean, Sleman',
            'distance' => '7,3 km',
            'coords' => [-7.7700, 110.3370],
            'ports' => [
                ['id' => 'GDN-CCS2-01', 'name' => 'Port 1 · CCS2 Fast', 'connector' => 'CCS2', 'power_kw' => 50, 'status' => 'tersedia'],
            ],
        ],
        [
            'name' => 'SPKLU Area Sleman',
            'address' => 'Kawasan Sleman, Yogyakarta',
            'distance' => '9,2 km',
            'coords' => [-7.7160, 110.3550],
            'ports' => [
                ['id' => 'SLM-CCS2-01', 'name' => 'Port 1 · CCS2 Fast', 'connector' => 'CCS2', 'power_kw' => 50, 'status' => 'tersedia'],
                ['id' => 'SLM-T2-02', 'name' => 'Port 2 · Type 2', 'connector' => 'Type 2', 'power_kw' => 22, 'status' => 'digunakan'],
            ],
        ],
    ],
];
