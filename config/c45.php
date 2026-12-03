<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Model C4.5 Final — Prediksi Potensi Tunggakan
    |--------------------------------------------------------------------------
    |
    | Hasil penelitian: decision tree C4.5 dengan 6 atribut, 19 node,
    | 25 leaf, dan 25 rule. Root = Nominal Tunggakan.
    | Sumber: storage/app/c45/C45_MODEL_FINAL_KIOS40_7PERIODE.xlsx
    | (dataset 138 warga, 7 periode, 41 Tunggak / 97 Tidak Tunggak).
    | Evaluasi Stratified 5-Fold CV: accuracy 0.8043, precision 0.6944,
    | recall (Tunggak) 0.6098, F1 0.6494.
    |
    | Seluruh atribut dihitung dari 7 billing period terakhir (rolling window).
    | Nominal tunggakan memakai total tagihan aktual (Rumah Rp75.000/bulan,
    | Kios Rp40.000/bulan dari invoice, bukan konstanta).
    |
    | Tree ini bersifat deterministik dan hanya dibaca (read-only). Prediksi
    | TIDAK pernah mengubah status invoice/payment.
    |
    */

    'label' => 'C4.5 Final (Kios Rp40K, 7 Periode)',

    'source' => 'storage/app/c45/C45_MODEL_FINAL_KIOS40_7PERIODE.xlsx',

    'node_count' => 19,

    'leaf_count' => 25,

    'rule_count' => 25,

    'evaluation' => [
        'method' => 'Stratified 5-Fold Cross Validation',
        'accuracy' => 0.8043,
        'precision' => 0.6944,
        'recall_tunggak' => 0.6098,
        'f1_score' => 0.6494,
    ],

    'attributes' => [
        'nominal_tunggakan' => 'Nominal Tunggakan',
        'lama_tunggakan' => 'Lama Tunggakan',
        'frekuensi_telat_bayar' => 'Frekuensi Telat Bayar',
        'riwayat_pembayaran' => 'Riwayat Pembayaran',
        'rata_rata_keterlambatan' => 'Rata-rata Keterlambatan',
        'pola_waktu_pembayaran' => 'Pola Waktu Pembayaran',
    ],

    /*
    | Batas (threshold) kategori. Nilai diambil dari dataset training:
    | kolom nilai mentah vs kolom kategori pada file model final.
    |
    | - nominal_tunggakan  (rupiah): 0=Tidak Ada, <=150.000=Rendah,
    |   <=300.000=Sedang, >300.000=Tinggi.
    | - lama_tunggakan     (bulan):  0=Tidak Ada, 1-2=Pendek, 3-4=Sedang, >=5=Lama.
    | - frekuensi_telat_bayar (kali): 0-1=Rendah, 2-3=Sedang, >=4=Tinggi.
    | - riwayat_pembayaran (rasio lunas/total tagihan dlm 7 periode): >=6/7=Baik,
    |   4/7..<6/7=Cukup, <4/7=Buruk.
    | - rata_rata_keterlambatan (bulan): <=1=Rendah, <=2=Sedang, >2=Tinggi.
    | - pola_waktu_pembayaran (% transaksi settlement setelah tanggal 10):
    |   <=20=Awal, <=50=Campuran, >50=Setelah10.
    */

    'thresholds' => [
        'nominal_tunggakan' => ['tidak_ada' => 0, 'rendah' => 150000, 'sedang' => 300000],
        'lama_tunggakan' => ['tidak_ada' => 0, 'pendek' => 2, 'sedang' => 4],
        'frekuensi_telat_bayar' => ['rendah' => 1, 'sedang' => 3],
        'riwayat_pembayaran' => ['baik' => 6 / 7, 'cukup' => 4 / 7],
        'rata_rata_keterlambatan' => ['rendah' => 1, 'sedang' => 2],
        'pola_waktu_pembayaran' => ['awal' => 20, 'campuran' => 50],
    ],

    /*
    | Decision tree final (19 node, 25 leaf).
    |
    | Setiap node: { 'attribute' => <kunci atribut>, 'branches' => [ kategori => node/leaf ] }.
    | Leaf: { 'prediction' => 'Tunggak' | 'Tidak Tunggak' }.
    | Cabang '*' = kombinasi yang tidak muncul pada data training; memakai kelas
    | mayoritas node terdalam (fallback) agar prediksi tetap deterministik.
    |
    | Catatan fallback tie: node "frek=Sedang -> riwayat" dan "rata2=Rendah ->
    | riwayat" pada cabang nominal=Sedang memiliki distribusi 1:1 / 8:8 pada
    | training; kelas fallback memakai mayoritas node induk (Tidak Tunggak).
    */

    'tree' => [
        'attribute' => 'nominal_tunggakan',
        'branches' => [
            'Tidak Ada' => ['prediction' => 'Tidak Tunggak'],

            'Rendah' => [
                'attribute' => 'lama_tunggakan',
                'branches' => [
                    'Pendek' => [
                        'attribute' => 'pola_waktu_pembayaran',
                        'branches' => [
                            'Awal' => [
                                'attribute' => 'frekuensi_telat_bayar',
                                'branches' => [
                                    'Rendah' => [
                                        'attribute' => 'riwayat_pembayaran',
                                        'branches' => [
                                            'Baik' => ['prediction' => 'Tidak Tunggak'],
                                            'Cukup' => ['prediction' => 'Tidak Tunggak'],
                                            '*' => ['prediction' => 'Tidak Tunggak', 'fallback' => true],
                                        ],
                                    ],
                                    'Sedang' => ['prediction' => 'Tidak Tunggak'],
                                    '*' => ['prediction' => 'Tidak Tunggak', 'fallback' => true],
                                ],
                            ],

                            'Campuran' => [
                                'attribute' => 'rata_rata_keterlambatan',
                                'branches' => [
                                    'Rendah' => [
                                        'attribute' => 'frekuensi_telat_bayar',
                                        'branches' => [
                                            'Rendah' => ['prediction' => 'Tidak Tunggak'],
                                            'Sedang' => ['prediction' => 'Tunggak'],
                                            '*' => ['prediction' => 'Tunggak', 'fallback' => true],
                                        ],
                                    ],
                                    'Sedang' => ['prediction' => 'Tidak Tunggak'],
                                    '*' => ['prediction' => 'Tidak Tunggak', 'fallback' => true],
                                ],
                            ],

                            'Setelah10' => [
                                'attribute' => 'riwayat_pembayaran',
                                'branches' => [
                                    'Baik' => ['prediction' => 'Tidak Tunggak'],
                                    'Cukup' => [
                                        'attribute' => 'frekuensi_telat_bayar',
                                        'branches' => [
                                            'Rendah' => ['prediction' => 'Tidak Tunggak'],
                                            'Sedang' => ['prediction' => 'Tidak Tunggak'],
                                            'Tinggi' => ['prediction' => 'Tunggak'],
                                        ],
                                    ],
                                    '*' => ['prediction' => 'Tidak Tunggak', 'fallback' => true],
                                ],
                            ],
                        ],
                    ],

                    'Sedang' => ['prediction' => 'Tidak Tunggak'],

                    '*' => ['prediction' => 'Tidak Tunggak', 'fallback' => true],
                ],
            ],

            'Sedang' => [
                'attribute' => 'lama_tunggakan',
                'branches' => [
                    'Lama' => ['prediction' => 'Tidak Tunggak'],

                    'Sedang' => [
                        'attribute' => 'pola_waktu_pembayaran',
                        'branches' => [
                            'Awal' => [
                                'attribute' => 'riwayat_pembayaran',
                                'branches' => [
                                    'Buruk' => ['prediction' => 'Tunggak'],
                                    'Cukup' => [
                                        'attribute' => 'frekuensi_telat_bayar',
                                        'branches' => [
                                            'Rendah' => ['prediction' => 'Tunggak'],
                                            'Sedang' => ['prediction' => 'Tunggak'],
                                            '*' => ['prediction' => 'Tunggak', 'fallback' => true],
                                        ],
                                    ],
                                    '*' => ['prediction' => 'Tunggak', 'fallback' => true],
                                ],
                            ],

                            'Campuran' => [
                                'attribute' => 'frekuensi_telat_bayar',
                                'branches' => [
                                    'Rendah' => [
                                        'attribute' => 'riwayat_pembayaran',
                                        'branches' => [
                                            'Buruk' => ['prediction' => 'Tidak Tunggak'],
                                            'Cukup' => ['prediction' => 'Tidak Tunggak'],
                                            '*' => ['prediction' => 'Tidak Tunggak', 'fallback' => true],
                                        ],
                                    ],
                                    'Sedang' => [
                                        'attribute' => 'riwayat_pembayaran',
                                        'branches' => [
                                            'Buruk' => ['prediction' => 'Tunggak'],
                                            'Cukup' => ['prediction' => 'Tidak Tunggak'],
                                            '*' => ['prediction' => 'Tidak Tunggak', 'fallback' => true],
                                        ],
                                    ],
                                    '*' => ['prediction' => 'Tidak Tunggak', 'fallback' => true],
                                ],
                            ],

                            'Setelah10' => [
                                'attribute' => 'rata_rata_keterlambatan',
                                'branches' => [
                                    'Rendah' => [
                                        'attribute' => 'riwayat_pembayaran',
                                        'branches' => [
                                            'Buruk' => ['prediction' => 'Tunggak'],
                                            'Cukup' => [
                                                'attribute' => 'frekuensi_telat_bayar',
                                                'branches' => [
                                                    'Rendah' => ['prediction' => 'Tidak Tunggak'],
                                                    'Sedang' => ['prediction' => 'Tidak Tunggak'],
                                                    '*' => ['prediction' => 'Tidak Tunggak', 'fallback' => true],
                                                ],
                                            ],
                                            '*' => ['prediction' => 'Tidak Tunggak', 'fallback' => true],
                                        ],
                                    ],
                                    'Sedang' => ['prediction' => 'Tidak Tunggak'],
                                    '*' => ['prediction' => 'Tidak Tunggak', 'fallback' => true],
                                ],
                            ],
                        ],
                    ],

                    '*' => ['prediction' => 'Tidak Tunggak', 'fallback' => true],
                ],
            ],

            'Tinggi' => ['prediction' => 'Tunggak'],
        ],
    ],
];
