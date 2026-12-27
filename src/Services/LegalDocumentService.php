<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Formatter;

/**
 * Penyusun konten dinamis untuk halaman Biaya (/biaya), Syarat & Ketentuan (/syarat-ketentuan),
 * dan Kebijakan Privasi (/kebijakan-privasi).
 * Seluruh angka tarif, batas waktu, dan pasal kondisional otomatis mengikuti pengaturan & feature flag Admin.
 */
final class LegalDocumentService
{
    private SettingService $settings;
    private SellerTierService $tierService;
    private BadgeService $badgeService;

    public function __construct(
        ?SettingService $settings = null,
        ?SellerTierService $tierService = null,
        ?BadgeService $badgeService = null
    ) {
        $this->settings = $settings ?? new SettingService();
        $this->tierService = $tierService ?? new SellerTierService(null, $this->settings);
        $this->badgeService = $badgeService ?? new BadgeService(null, $this->settings);
    }

    /**
     * @return array<string, mixed>
     */
    public function feesData(): array
    {
        $s = $this->settings;
        $feePayer = $s->string('fee_payer', 'split');
        if (!in_array($feePayer, ['seller', 'buyer', 'split'], true)) {
            $feePayer = 'split';
        }

        $buyerBps = max(0, $s->int('buyer_fee_bps', 150));
        $buyerMin = max(0, $s->int('buyer_fee_min', 1500));
        $buyerMax = max(0, $s->int('buyer_fee_max', 10000));

        $sellerFlatPct = max(0, $s->int('fee_percent', 4));
        $sellerMin = max(0, $s->int('fee_min_amount', 3000));
        $sellerMax = max(0, $s->int('fee_max_amount', 100000));

        $tierEnabled = $this->tierService->isEnabled();
        $activePlans = [];
        if ($tierEnabled) {
            foreach ($this->tierService->allPlans() as $p) {
                if (empty($p['is_active'])) {
                    continue;
                }
                $bps = max(0, (int) $p['fee_bps']);
                $activePlans[] = [
                    'code' => (string) $p['code'],
                    'name' => (string) $p['name'],
                    'description' => (string) $p['description'],
                    'fee_bps' => $bps,
                    'fee_label' => SellerTierService::formatBpsPercent($bps),
                    'min_sales' => (int) $p['min_sales'],
                    'min_rating' => (float) $p['min_rating'],
                    'max_dispute_rate' => (float) $p['max_dispute_rate'],
                    'require_kyc' => !empty($p['require_kyc']),
                    'badge_style' => (string) ($p['badge_style'] ?? 'slate'),
                ];
            }
        }

        $adsEnabled = $s->string('feature_ads_enabled', '1') === '1';
        $adMinBid = max(1000, $s->int('ad_min_bid_per_day', 5000));

        $examples = [25000, 75000, 350000, 1250000, 5000000];
        $exampleRows = [];
        foreach ($examples as $price) {
            $buyerFee = $feePayer === 'seller'
                ? 0
                : $this->computeClampedFee($price, $buyerBps, $buyerMin, $buyerMax);
            $buyerTotal = $price + $buyerFee;

            $flatSellerFee = $feePayer === 'buyer'
                ? 0
                : min($price, $this->computeClampedFee($price, $sellerFlatPct * 100, $sellerMin, $sellerMax));

            $tierBreakdown = [];
            foreach ($activePlans as $tp) {
                $tFee = $feePayer === 'buyer'
                    ? 0
                    : min($price, $this->computeClampedFee($price, (int) $tp['fee_bps'], $sellerMin, $sellerMax));
                $tierBreakdown[$tp['code']] = [
                    'fee' => $tFee,
                    'net' => max(0, $price - $tFee),
                ];
            }

            $exampleRows[] = [
                'price' => $price,
                'buyer_fee' => $buyerFee,
                'buyer_total' => $buyerTotal,
                'seller_fee' => $flatSellerFee,
                'seller_net' => max(0, $price - $flatSellerFee),
                'tiers' => $tierBreakdown,
            ];
        }

        return [
            'fee_payer' => $feePayer,
            'buyer_fee_bps' => $buyerBps,
            'buyer_fee_label' => SellerTierService::formatBpsPercent($buyerBps),
            'buyer_fee_min' => $buyerMin,
            'buyer_fee_max' => $buyerMax,
            'seller_flat_percent' => $sellerFlatPct,
            'seller_flat_bps' => $sellerFlatPct * 100,
            'seller_min' => $sellerMin,
            'seller_max' => $sellerMax,
            'tier_enabled' => $tierEnabled,
            'tier_plans' => $activePlans,
            'ads_enabled' => $adsEnabled,
            'ad_min_bid' => $adMinBid,
            'min_order_amount' => $s->int('min_order_amount', 15000),
            'max_order_amount' => $s->int('max_order_amount', 25000000),
            'qris_fee_percent' => $s->string('qris_fee_percent', '1.0'),
            'va_fee_flat' => $s->int('va_fee_flat', 4000),
            'withdraw_min_amount' => $s->int('withdraw_min_amount', 25000),
            'withdraw_fee_amount' => $s->int('withdraw_fee_amount', 0),
            'hold_hours' => $s->int('hold_hours', 24),
            'example_rows' => $exampleRows,
        ];
    }

    /**
     * Menyusun pasal Syarat & Ketentuan secara dinamis dengan penomoran otomatis (1..N).
     *
     * @return list<array{id: string, number: int, heading: string, paragraphs: list<string>, bullets: list<string>}>
     */
    public function termsSections(): array
    {
        $s = $this->settings;
        $minOrder = Formatter::rupiah($s->int('min_order_amount', 15000));
        $maxOrder = Formatter::rupiah($s->int('max_order_amount', 25000000));
        $payMinutes = $s->int('pay_deadline_minutes', 60);
        $deliverHours = $s->int('deliver_deadline_hours', 24);
        $confirmHours = $s->int('confirm_deadline_hours', 24);
        $holdHours = $s->int('hold_hours', 24);
        $wdMin = Formatter::rupiah($s->int('withdraw_min_amount', 25000));

        $tierEnabled = $this->tierService->isEnabled();
        $officialOn = $s->string('feature_official_store_enabled', '0') === '1';
        $starOn = $s->string('feature_star_seller_enabled', '0') === '1';
        $badgeEnabled = $this->badgeService->isEnabled();
        $adsEnabled = $s->string('feature_ads_enabled', '1') === '1';

        $raw = [];

        $raw[] = [
            'id' => 'ruang-lingkup',
            'heading' => 'Ruang Lingkup Layanan Rekening Bersama',
            'paragraphs' => [
                'Titip Dulu adalah platform perantara rekening bersama (escrow) untuk transaksi produk digital di Indonesia. Kami menahan dana pembayaran pembeli secara aman dan baru meneruskannya kepada penjual setelah barang atau akses diterima serta dikonfirmasi sesuai kesepakatan.',
                'Kategori yang didukung mencakup Item Game, Koin atau Mata Uang Game, Akun Game (PC, Mobile, dan Console), AI Tools & SaaS, serta Akun Media Sosial, Email, dan Layanan Streaming, baik untuk pembelian satuan maupun multi-stok (bulk).',
            ],
            'bullets' => [
                'Titip Dulu bukan penerbit game ataupun penyedia resmi dari layanan AI, SaaS, email, maupun media sosial yang diperjualbelikan.',
                'Seluruh kesepakatan spesifikasi, garansi penjual, dan jadwal serah terima wajib dicatat di halaman pesanan Titip Dulu.',
            ],
        ];

        $raw[] = [
            'id' => 'kelayakan-akun',
            'heading' => 'Kelayakan Akun, Keamanan, dan Verifikasi KYC',
            'paragraphs' => [
                'Pengguna wajib berusia minimal 18 tahun atau memiliki izin orang tua/wali yang sah, serta mendaftar menggunakan data yang benar dan dapat dipertanggungjawabkan.',
                'Penjual dianjurkan menyelesaikan verifikasi identitas (KYC) dan mengaktifkan autentikasi dua faktor (2FA) untuk meningkatkan kepercayaan pembeli dan memperlancar proses penarikan dana.',
            ],
            'bullets' => [
                'Setiap pengguna bertanggung jawab penuh atas kerahasiaan kata sandi, kode OTP, dan perangkat yang digunakan untuk masuk.',
                'Dilarang membuat akun ganda untuk memanipulasi ulasan, menghindari sanksi, atau melakukan transaksi fiktif.',
            ],
        ];

        $raw[] = [
            'id' => 'aturan-listing',
            'heading' => 'Aturan Pemasangan Listing dan Produk Terlarang',
            'paragraphs' => [
                'Penjual menjamin bahwa seluruh item, koin, akun game, maupun akses layanan digital yang dipasang adalah legal, milik sendiri, dan bebas dari sengketa kepemilikan.',
            ],
            'bullets' => [
                'Dilarang keras menjual akun hasil hack, phishing, carding, pembayaran ilegal, atau produk yang melanggar hukum Indonesia.',
                'Listing yang dijeda oleh penjual, ditolak, atau dihapus oleh admin tidak ditampilkan kepada publik.',
                'Dilarang mencantumkan nomor WhatsApp, Telegram, atau ajakan transaksi di luar rekening bersama Titip Dulu pada judul, deskripsi, foto, maupun chat pesanan.',
            ],
        ];

        $raw[] = [
            'id' => 'alur-transaksi',
            'heading' => 'Alur Transaksi, Batas Waktu, dan Metode Serah Terima',
            'paragraphs' => [
                'Nominal transaksi per pesanan berada pada rentang ' . $minOrder . ' sampai ' . $maxOrder . '. Setelah pesanan dibuat, pembeli memiliki waktu ' . $payMinutes . ' menit untuk menyelesaikan pembayaran melalui kanal resmi yang tersedia.',
                'Setelah pembayaran terverifikasi, penjual wajib menyerahkan barang dalam batas waktu ' . $deliverHours . ' jam sesuai metode serah terima pada listing (Auction House, Mail in-game, Face-to-Face, Guild Bank, Gift, Drop Lokasi, atau Serah Terima Data Login/Akses termasuk lampiran .txt/.xlsx untuk kategori digital).',
                'Pembeli memiliki waktu ' . $confirmHours . ' jam sejak barang dikirim untuk memeriksa kelengkapan dan melakukan konfirmasi. Jika tidak ada komplain hingga batas waktu habis, sistem akan meneruskan dana secara otomatis ke saldo tunggu penjual selama ' . $holdHours . ' jam sebelum siap ditarik.',
            ],
            'bullets' => [],
        ];

        $raw[] = [
            'id' => 'rekam-layar-sengketa',
            'heading' => 'Wajib Rekam Layar (Unboxing Digital) dan Penyelesaian Sengketa',
            'paragraphs' => [
                'Untuk melindungi kedua belah pihak, pembeli wajib merekam layar secara utuh tanpa potongan sejak sebelum membuka kredensial atau menerima serah terima barang hingga proses pengecekan selesai. Penjual juga wajib menyimpan bukti pengiriman yang jelas.',
                'Apabila terjadi ketidaksesuaian spesifikasi atau kendala akses, pembeli dapat membuka sengketa sebelum menekan tombol konfirmasi. Tim mediasi Titip Dulu akan memeriksa bukti chat, lampiran, dan rekaman layar dari kedua pihak, lalu menetapkan keputusan refund atau pelepasan dana secara objektif dan final.',
            ],
            'bullets' => [],
        ];

        $buyerPct = SellerTierService::formatBpsPercent($s->int('buyer_fee_bps', 150));
        $sellerFlatDesc = $tierEnabled
            ? 'mengikuti skema komisi berjenjang 3-Tier Penjual yang aktif'
            : ('sebesar ' . $s->int('fee_percent', 4) . '% (minimal ' . Formatter::rupiah($s->int('fee_min_amount', 3000)) . ', maksimal ' . Formatter::rupiah($s->int('fee_max_amount', 100000)) . ')');

        $raw[] = [
            'id' => 'biaya-penarikan',
            'heading' => 'Biaya Layanan dan Penarikan Dana Penjual',
            'paragraphs' => [
                'Titip Dulu menerapkan skema biaya transparan: pembeli dikenakan biaya proteksi rekber sebesar ' . $buyerPct . ' (minimal ' . Formatter::rupiah($s->int('buyer_fee_min', 1500)) . ', maksimal ' . Formatter::rupiah($s->int('buyer_fee_max', 10000)) . ') ditambah biaya kanal pembayaran bila berlaku, sedangkan potongan penjual ' . $sellerFlatDesc . '.',
                'Penarikan saldo tersedia ke rekening bank atau e-wallet terdaftar dapat diajukan mulai dari ' . $wdMin . '. Detail simulasi lengkap dapat dilihat kapan saja pada halaman Biaya.',
            ],
            'bullets' => [],
        ];

        if ($tierEnabled) {
            $planBullets = [];
            foreach ($this->tierService->allPlans() as $p) {
                if (empty($p['is_active'])) {
                    continue;
                }
                $feeLbl = SellerTierService::formatBpsPercent((int) $p['fee_bps']);
                $reqParts = [];
                if (!empty($p['require_kyc'])) {
                    $reqParts[] = 'KYC Terverifikasi';
                }
                if ((int) $p['min_sales'] > 0) {
                    $reqParts[] = 'minimal ' . (int) $p['min_sales'] . ' transaksi sukses';
                }
                if ((float) $p['min_rating'] > 0) {
                    $reqParts[] = 'rating minimal ' . number_format((float) $p['min_rating'], 2);
                }
                $reqStr = $reqParts !== [] ? ('Syarat: ' . implode(', ', $reqParts) . '.') : 'Tier awal otomatis untuk seluruh penjual baru.';
                $planBullets[] = (string) $p['name'] . ' (potongan ' . $feeLbl . '): ' . $reqStr;
            }
            $raw[] = [
                'id' => 'program-tier-penjual',
                'heading' => 'Program 3-Tier Penjual dan Komisi Berjenjang',
                'paragraphs' => [
                    'Titip Dulu memberlakukan sistem tier penjual berjenjang untuk mengapresiasi penjual dengan performa baik. Evaluasi naik tier dilakukan otomatis setiap pesanan selesai dikonfirmasi, dan Admin berhak melakukan penyesuaian atau override tier bila diperlukan.',
                ],
                'bullets' => $planBullets,
            ];
        }

        if ($officialOn || $starOn) {
            $statusList = [];
            if ($officialOn) {
                $statusList[] = 'Official Store (Prioritas #1): status toko resmi terverifikasi oleh Admin dengan prioritas tampilan katalog tertinggi setelah kampanye Boost Listing.';
            }
            if ($starOn) {
                $statusList[] = 'Star Seller (Prioritas #2): status penjual pilihan rekomendasi dengan prioritas tampilan di atas penjual reguler.';
            }
            $raw[] = [
                'id' => 'official-star-seller',
                'heading' => 'Status Official Store dan Star Seller',
                'paragraphs' => [
                    'Status unggulan diberikan oleh Titip Dulu kepada penjual yang menjaga kualitas layanan, kecepatan kirim, dan tingkat kepuasan pembeli. Admin berhak mencabut status tersebut apabila ditemukan pelanggaran, lonjakan sengketa, atau keluhan berulang.',
                ],
                'bullets' => $statusList,
            ];
        }

        if ($badgeEnabled) {
            $raw[] = [
                'id' => 'sistem-badge',
                'heading' => 'Sistem Badge Penjual dan Pembeli',
                'paragraphs' => [
                    'Titip Dulu menampilkan badge masa gabung (Member Baru hingga Legenda 5+ Tahun) dan badge pencapaian otomatis maupun penghargaan khusus bagi penjual dan pembeli aktif.',
                    'Badge bersifat informatif berdasarkan rekam jejak di dalam sistem dan tidak menggantikan kewajiban pengguna untuk selalu memeriksa detail listing serta bertransaksi melalui rekening bersama.',
                ],
                'bullets' => [],
            ];
        }

        if ($adsEnabled) {
            $minBid = Formatter::rupiah($s->int('ad_min_bid_per_day', 5000));
            $raw[] = [
                'id' => 'iklan-boost-listing',
                'heading' => 'Layanan Iklan, Boost Listing, dan Saldo Iklan',
                'paragraphs' => [
                    'Penjual dapat mempromosikan listing aktif agar tampil di urutan teratas melalui fitur Boost Listing dengan sistem bidding harian mulai dari ' . $minBid . ' per hari menggunakan Saldo Iklan.',
                ],
                'bullets' => [
                    'Saldo Iklan dikelola terpisah dari Saldo Dompet Penjualan dan hanya dapat digunakan untuk keperluan promosi di Titip Dulu (tidak dapat ditarik tunai ke rekening bank).',
                    'Penjual dapat memindahkan dana dari Saldo Penjualan ke Saldo Iklan atau melakukan top-up langsung melalui kanal pembayaran resmi.',
                    'Apabila kampanye dihentikan lebih awal, sisa hari penuh yang belum berjalan akan dikembalikan ke Saldo Iklan penjual.',
                ],
            ];
        }

        $raw[] = [
            'id' => 'profil-toko-retensi',
            'heading' => 'Profil Toko Publik dan Retensi Data Chat 14 Hari',
            'paragraphs' => [
                'Setiap penjual memiliki halaman profil toko publik (/toko/{username}) yang menampilkan produk aktif, tab riwayat produk terjual sebagai rekam jejak, serta ulasan pembeli.',
                'Untuk menjaga performa sistem dan privasi pengguna, pesan chat pesanan beserta notifikasi transaksi dihapus otomatis setelah 14 hari sejak pesanan selesai, kecuali untuk pesanan yang sedang dalam status sengketa aktif.',
            ],
            'bullets' => [],
        ];

        $raw[] = [
            'id' => 'pembekuan-perubahan',
            'heading' => 'Pembatasan Akun dan Perubahan Syarat',
            'paragraphs' => [
                'Titip Dulu berhak menonaktifkan listing, menahan pencairan sementara, atau membekukan akun yang terbukti melakukan penipuan, penyalahgunaan sistem, atau pelanggaran Syarat dan Ketentuan ini.',
                'Syarat dan Ketentuan ini dapat diperbarui sewaktu-waktu menyesuaikan kebijakan operasional dan fitur yang aktif di platform. Dengan terus menggunakan Titip Dulu, kamu menyetujui versi terbaru yang berlaku.',
            ],
            'bullets' => [],
        ];

        return $this->assignNumbers($raw);
    }

    /**
     * Menyusun pasal Kebijakan Privasi secara dinamis sesuai integrasi & fitur aktif Admin.
     *
     * @return list<array{id: string, number: int, heading: string, paragraphs: list<string>, bullets: list<string>}>
     */
    public function privacySections(): array
    {
        $s = $this->settings;
        $googleOn = $s->string('google_login_enabled', '0') === '1' && trim($s->string('google_client_id', '')) !== '';
        $magicOn = $s->string('magic_link_enabled', '0') === '1';
        $s3On = $s->string('s3_enabled', '0') === '1';
        $ga4Id = trim($s->string('ga4_id', ''));
        $gtmId = trim($s->string('gtm_id', ''));
        $metaId = trim($s->string('meta_pixel_id', ''));
        $tiktokId = trim($s->string('tiktok_pixel_id', ''));
        $tierEnabled = $this->tierService->isEnabled();
        $badgeEnabled = $this->badgeService->isEnabled();
        $officialOn = $s->string('feature_official_store_enabled', '0') === '1';
        $starOn = $s->string('feature_star_seller_enabled', '0') === '1';

        $raw = [];

        $raw[] = [
            'id' => 'data-dikumpulkan',
            'heading' => 'Data Pribadi yang Kami Kumpulkan',
            'paragraphs' => [
                'Titip Dulu mengumpulkan data seminimal mungkin yang diperlukan untuk menjalankan transaksi rekening bersama secara aman, mencegah penipuan, dan memenuhi kewajiban pencatatan transaksi.',
            ],
            'bullets' => [
                'Data akun dasar: nama tampilan, alamat email, username/slug toko, nomor telepon (opsional), dan kata sandi ter-hash.',
                'Data verifikasi KYC penjual: foto dokumen identitas dan swafoto yang diunggah secara sukarela untuk verifikasi penjual.',
                'Data transaksi dan pencairan: rincian pesanan, rekening bank atau e-wallet tujuan penarikan, bukti serah terima, dan riwayat chat pesanan.',
                'Data teknis keamanan: alamat IP, jenis peramban (user-agent), waktu login, dan log audit untuk mencegah penyalahgunaan akun.',
            ],
        ];

        $authBullets = [
            'Login standar menggunakan email/username dan kata sandi terenkripsi (bcrypt/argon2) serta opsi pengamanan 2FA TOTP.',
        ];
        if ($googleOn) {
            $authBullets[] = 'Login Google (OAuth 2.0): jika kamu memilih masuk dengan Google, kami hanya menerima pengenal akun Google (sub), nama, dan alamat email untuk mencocokkan atau membuat akun Titip Dulu kamu.';
        }
        if ($magicOn) {
            $authBullets[] = 'Login Email OTP / Magic Link: jika kamu memilih masuk tanpa kata sandi, alamat email digunakan untuk mengirimkan kode verifikasi sekali pakai melalui penyedia autentikasi OTP yang terkonfigurasi.';
        }
        $raw[] = [
            'id' => 'metode-autentikasi',
            'heading' => 'Metode Autentikasi yang Aktif',
            'paragraphs' => [
                'Berikut metode autentikasi yang saat ini diaktifkan pada platform Titip Dulu untuk melindungi akses akun kamu:',
            ],
            'bullets' => $authBullets,
        ];

        $storageParagraphs = [
            'Seluruh berkas sensitif seperti dokumen KYC, kredensial akun transaksi, dan bukti pembayaran disimpan terenkripsi dan hanya dapat diakses melalui endpoint terotorisasi oleh pihak yang berhak (pembeli, penjual terkait, dan admin sengketa).',
        ];
        if ($s3On) {
            $storageParagraphs[] = 'Untuk keandalan dan kecepatan akses, media listing serta cadangan berkas terenkripsi juga disimpan pada layanan Cloud Object Storage (S3/U3) yang dikonfigurasi dengan mekanisme cadangan lokal.';
        }
        $raw[] = [
            'id' => 'keamanan-penyimpanan',
            'heading' => 'Keamanan, Enkripsi, dan Penyimpanan Media',
            'paragraphs' => $storageParagraphs,
            'bullets' => [],
        ];

        $publicItems = [
            'Nama toko, @username, avatar profil, tanggal bergabung, status verifikasi KYC, rating rata-rata, dan jumlah transaksi sukses.',
            'Daftar produk yang sedang aktif dan tab riwayat produk terjual (tanpa menampilkan data pribadi pembeli).',
            'Ulasan pembeli ditampilkan dengan nama pembeli yang disamarkan secara otomatis untuk melindungi privasi.',
        ];
        if ($tierEnabled || $officialOn || $starOn || $badgeEnabled) {
            $publicItems[] = 'Label status unggulan, tier penjual, serta badge masa gabung atau pencapaian yang sedang diaktifkan pada platform.';
        }
        $raw[] = [
            'id' => 'data-publik-toko',
            'heading' => 'Informasi yang Tampil di Profil Toko Publik',
            'paragraphs' => [
                'Halaman profil toko (/toko/{username}) dirancang untuk membantu calon pembeli menilai reputasi penjual secara transparan tanpa mengekspos data sensitif seperti alamat email, nomor telepon, rekening bank, ataupun dokumen KYC.',
            ],
            'bullets' => $publicItems,
        ];

        $raw[] = [
            'id' => 'pembayaran-notifikasi',
            'heading' => 'Pemrosesan Pembayaran dan Notifikasi Transaksi',
            'paragraphs' => [
                'Pembayaran pesanan (dan top-up Saldo Iklan bila diaktifkan) diproses melalui mitra payment gateway resmi (BorderPay untuk kanal QRIS dan Virtual Account). Titip Dulu tidak pernah menyimpan nomor kartu kredit atau PIN perbankan kamu.',
                'Alamat email kamu digunakan untuk mengirimkan notifikasi penting terkait status pesanan, verifikasi keamanan, dan pemulihan kata sandi.',
            ],
            'bullets' => [],
        ];

        $trackers = [];
        if ($ga4Id !== '') {
            $trackers[] = 'Google Analytics 4 (GA4): membantu memahami alur kunjungan dan kualitas pengalaman belanja dengan pengenal pengguna ter-hash (HMAC-SHA256) tanpa mengirim email mentah.';
        }
        if ($gtmId !== '') {
            $trackers[] = 'Google Tag Manager (GTM): mengelola pemuatan skrip analitik secara terpusat sesuai persetujuan cookie kamu.';
        }
        if ($metaId !== '') {
            $trackers[] = 'Meta Pixel: mengukur efektivitas kampanye promosi pada platform Meta hanya jika kamu menyetujui cookie opsional.';
        }
        if ($tiktokId !== '') {
            $trackers[] = 'TikTok Pixel: mengukur performa iklan pada platform TikTok hanya jika kamu menyetujui cookie opsional.';
        }

        if ($trackers !== []) {
            $raw[] = [
                'id' => 'cookie-analitik',
                'heading' => 'Cookie, Analitik, dan Kontrol Persetujuan',
                'paragraphs' => [
                    'Titip Dulu menggunakan cookie wajib agar sesi login, keamanan CSRF, dan alur transaksi berjalan normal. Untuk cookie analitik dan pemasaran, kami menerapkan Consent Mode v2 sehingga skrip pelacakan hanya aktif jika kamu memberikan persetujuan melalui banner cookie.',
                ],
                'bullets' => $trackers,
            ];
        } else {
            $raw[] = [
                'id' => 'cookie-analitik',
                'heading' => 'Penggunaan Cookie Esensial',
                'paragraphs' => [
                    'Saat ini Titip Dulu hanya menggunakan cookie esensial untuk menjaga sesi login, keamanan formulir (CSRF), preferensi tampilan terang/gelap, dan kelancaran transaksi rekening bersama. Tidak ada skrip pelacak iklan pihak ketiga yang dimuat.',
                ],
                'bullets' => [],
            ];
        }

        $raw[] = [
            'id' => 'retensi-data',
            'heading' => 'Masa Simpan dan Penghapusan Data Otomatis',
            'paragraphs' => [
                'Pesan chat pesanan, lampiran chat, dan notifikasi transaksi yang sudah selesai akan dihapus secara otomatis oleh sistem setelah 14 hari untuk meminimalkan penyimpanan data percakapan, kecuali apabila pesanan masih berstatus sengketa aktif.',
                'Catatan akuntansi transaksi (ledger), riwayat pembayaran, dan log audit keamanan disimpan selama diperlukan untuk keperluan rekonsiliasi keuangan, penanganan komplain, dan kepatuhan regulasi yang berlaku di Indonesia.',
            ],
            'bullets' => [],
        ];

        $raw[] = [
            'id' => 'hak-pengguna',
            'heading' => 'Hak Pengguna atas Data Pribadi (UU PDP)',
            'paragraphs' => [
                'Selaras dengan Undang-Undang Pelindungan Data Pribadi (UU PDP) di Indonesia, kamu memiliki hak untuk mengakses, memperbarui, mencabut persetujuan cookie opsional, serta mengajukan permintaan penonaktifan atau penghapusan akun (sepanjang tidak ada pesanan, saldo tertahan, atau sengketa aktif).',
                'Untuk pertanyaan atau permintaan terkait privasi data, silakan hubungi tim kami melalui halaman Kontak atau Live Chat Bantuan di dalam situs.',
            ],
            'bullets' => [],
        ];

        return $this->assignNumbers($raw);
    }

    /**
     * Daftar FAQ dinamis yang menyesuaikan fitur aktif di Admin Dashboard.
     *
     * @return list<array{category: string, q: string, a: string}>
     */
    public function faqItems(): array
    {
        $s = $this->settings;
        $minOrder = Formatter::rupiah($s->int('min_order_amount', 15000));
        $maxOrder = Formatter::rupiah($s->int('max_order_amount', 25000000));
        $deliverHours = $s->int('deliver_deadline_hours', 24);
        $confirmHours = $s->int('confirm_deadline_hours', 24);
        $holdHours = $s->int('hold_hours', 24);
        $wdMin = Formatter::rupiah($s->int('withdraw_min_amount', 25000));
        $buyerPct = SellerTierService::formatBpsPercent($s->int('buyer_fee_bps', 150));
        $tierEnabled = $this->tierService->isEnabled();
        $adsEnabled = $s->string('feature_ads_enabled', '1') === '1';

        $items = [
            [
                'category' => 'Umum',
                'q' => 'Apa itu Titip Dulu dan produk apa saja yang bisa ditransaksikan?',
                'a' => 'Titip Dulu adalah rekening bersama (escrow) untuk jual beli Item Game, Koin/Mata Uang Game, Akun Game (PC, Mobile, Console), AI Tools & SaaS, serta Akun Media Sosial, Email, dan Streaming. Uang pembeli kami tahan dulu dan baru cair ke penjual setelah produk diterima dan dicek',
            ],
            [
                'category' => 'Umum',
                'q' => 'Bagaimana cara memastikan transaksi saya aman dari penipuan?',
                'a' => 'Selalu lakukan pembayaran dan komunikasi di dalam halaman pesanan Titip Dulu, jangan pernah transfer langsung ke rekening pribadi penjual, dan wajib rekam layar tanpa potongan saat membuka data akun atau menerima serah terima item',
            ],
            [
                'category' => 'Pembeli',
                'q' => 'Berapa batas minimal dan maksimal transaksi per pesanan?',
                'a' => 'Nominal transaksi per pesanan berada di rentang ' . $minOrder . ' sampai ' . $maxOrder . '. Untuk produk satuan murah seperti koin game atau akun bulk, kamu bisa membeli beberapa unit sekaligus agar memenuhi batas minimal',
            ],
            [
                'category' => 'Pembeli',
                'q' => 'Metode pembayaran apa saja yang didukung?',
                'a' => 'Pembayaran diproses otomatis 24 jam melalui QRIS (mendukung semua e-wallet dan mobile banking) serta Virtual Account bank nasional (otomatis tersedia untuk nominal Rp 10.000 ke atas)',
            ],
            [
                'category' => 'Pembeli',
                'q' => 'Bagaimana jika penjual tidak mengirim barang atau produk tidak sesuai?',
                'a' => 'Penjual punya batas ' . $deliverHours . ' jam untuk mengirim produk setelah pembayaran masuk. Jika lewat batas waktu atau barang yang diterima tidak sesuai deskripsi, kamu dapat mengajukan sengketa selama masa cek ' . $confirmHours . ' jam agar dana dibekukan dan dimediasi admin',
            ],
            [
                'category' => 'Penjual',
                'q' => 'Berapa biaya layanan untuk pembeli dan penjual?',
                'a' => $tierEnabled
                    ? 'Pembeli dikenakan biaya proteksi rekber ' . $buyerPct . ' (di luar biaya kanal pembayaran). Penjual dikenakan komisi berjenjang sesuai Tier Penjual yang aktif (mulai dari 6.5% hingga 4.5%). Simulasi lengkap tersedia di halaman Biaya'
                    : 'Pembeli dikenakan biaya proteksi rekber ' . $buyerPct . ' (di luar biaya kanal pembayaran), sedangkan penjual dikenakan potongan ' . $s->int('fee_percent', 4) . '% per transaksi selesai. Simulasi lengkap tersedia di halaman Biaya',
            ],
            [
                'category' => 'Penjual',
                'q' => 'Kapan saldo penjualan bisa ditarik ke rekening bank atau e-wallet?',
                'a' => 'Setelah pembeli menekan konfirmasi (atau masa cek berakhir tanpa sengketa), dana melewati masa tunggu pengamanan ' . $holdHours . ' jam lalu masuk ke saldo tersedia. Penarikan bisa diajukan mulai dari ' . $wdMin,
            ],
            [
                'category' => 'Penjual',
                'q' => 'Apakah saya bisa menjual stok banyak (bulk) dalam satu listing?',
                'a' => 'Bisa. Untuk kategori Item Game, Koin, AI Tools & SaaS, Email, dan Akun Digital, penjual dapat mengisi jumlah stok, satuan harga, dan minimal pembelian. Pengiriman file .txt atau .xlsx juga didukung langsung di chat pesanan kategori digital',
            ],
            [
                'category' => 'Keamanan',
                'q' => 'Berapa lama riwayat chat pesanan dan notifikasi disimpan?',
                'a' => 'Pesan chat pesanan, lampiran chat, dan notifikasi transaksi otomatis dihapus setelah 14 hari sejak pesanan selesai demi menjaga privasi dan performa sistem, kecuali jika pesanan sedang dalam proses sengketa aktif',
            ],
        ];

        if ($adsEnabled) {
            $items[] = [
                'category' => 'Penjual',
                'q' => 'Bagaimana cara kerja Boost Listing dan Saldo Iklan?',
                'a' => 'Penjual dapat mempromosikan listing aktif agar tampil di urutan teratas beranda atau kategori menggunakan Saldo Iklan terpisah dengan sistem bidding harian. Semakin tinggi bid harian, semakin atas posisi listing kamu',
            ];
        }

        return $items;
    }

    /**
     * Menyusun pasal Kebijakan Cookie secara dinamis mengikuti pelacak aktif di Admin.
     *
     * @return list<array{id: string, number: int, heading: string, paragraphs: list<string>, bullets: list<string>}>
     */
    public function cookieSections(): array
    {
        $s = $this->settings;
        $ga4Id = trim($s->string('ga4_id', ''));
        $gtmId = trim($s->string('gtm_id', ''));
        $metaId = trim($s->string('meta_pixel_id', ''));
        $tiktokId = trim($s->string('tiktok_pixel_id', ''));

        $raw = [
            [
                'id' => 'apa-itu-cookie',
                'heading' => 'Apa Itu Cookie dan Mengapa Kami Menggunakannya',
                'paragraphs' => [
                    'Cookie adalah berkas teks kecil yang disimpan oleh peramban (browser) di perangkat kamu saat mengunjungi Titip Dulu. Cookie membantu situs mengenali sesi login, menjaga keamanan formulir, dan mengingat preferensi tampilan kamu',
                ],
                'bullets' => [],
            ],
            [
                'id' => 'cookie-esensial',
                'heading' => 'Cookie Esensial (Wajib Aktif)',
                'paragraphs' => [
                    'Cookie esensial selalu aktif karena diperlukan agar fitur inti rekening bersama bekerja dengan aman dan tidak dapat dimatikan melalui banner persetujuan',
                ],
                'bullets' => [
                    'Sesi autentikasi (login akun, verifikasi 2FA, dan status masuk)',
                    'Perlindungan CSRF untuk mencegah pengiriman formulir palsu dari pihak luar',
                    'Preferensi tampilan tema (Mode Terang / Mode Gelap) dan pilihan bahasa',
                    'Penyimpanan status persetujuan cookie (Consent Mode v2) agar banner tidak muncul berulang',
                ],
            ],
        ];

        $optBullets = [];
        if ($ga4Id !== '') {
            $optBullets[] = 'Google Analytics 4 (GA4): mengukur halaman populer dan alur transaksi secara agregat dengan pengenal pengguna ter-hash (HMAC-SHA256)';
        }
        if ($gtmId !== '') {
            $optBullets[] = 'Google Tag Manager (GTM): mengatur pemuatan skrip analitik hanya setelah kamu memberikan izin';
        }
        if ($metaId !== '') {
            $optBullets[] = 'Meta Pixel: membantu mengukur efektivitas iklan pada ekosistem Meta jika kamu menyetujui cookie pemasaran';
        }
        if ($tiktokId !== '') {
            $optBullets[] = 'TikTok Pixel: membantu mengukur performa kampanye promosi TikTok jika kamu menyetujui cookie pemasaran';
        }

        if ($optBullets !== []) {
            $raw[] = [
                'id' => 'cookie-opsional',
                'heading' => 'Cookie Analitik dan Pemasaran Opsional',
                'paragraphs' => [
                    'Cookie opsional hanya diaktifkan apabila kamu menekan tombol setuju pada banner cookie. Jika kamu memilih menolak cookie opsional, skrip pelacakan tetap dalam status ditolak (denied)',
                ],
                'bullets' => $optBullets,
            ];
        } else {
            $raw[] = [
                'id' => 'cookie-opsional',
                'heading' => 'Status Cookie Analitik dan Pihak Ketiga',
                'paragraphs' => [
                    'Saat ini tidak ada skrip analitik atau pelacak iklan pihak ketiga yang diaktifkan di Titip Dulu. Hanya cookie esensial yang digunakan selama kamu menggunakan platform',
                ],
                'bullets' => [],
            ];
        }

        $raw[] = [
            'id' => 'kelola-cookie',
            'heading' => 'Cara Mengelola atau Menghapus Cookie',
            'paragraphs' => [
                'Kamu dapat mengubah pilihan persetujuan cookie kapan saja menggunakan tombol Atur Pilihan Cookie di halaman ini, atau menghapus cookie secara langsung melalui pengaturan peramban (Chrome, Safari, Firefox, Edge)',
                'Perlu diperhatikan bahwa memblokir cookie esensial di pengaturan peramban dapat menyebabkan kamu tidak bisa masuk ke akun atau menyelesaikan checkout rekening bersama',
            ],
            'bullets' => [],
        ];

        return $this->assignNumbers($raw);
    }

    /**
     * Ringkasan status fitur aktif untuk ditampilkan sebagai metadata dokumen legal.
     *
     * @return list<string>
     */
    public function activeIntegrationLabels(): array
    {
        $s = $this->settings;
        $labels = ['Escrow & 2FA', 'Retensi Chat 14 Hari'];
        if ($s->string('google_login_enabled', '0') === '1' && trim($s->string('google_client_id', '')) !== '') {
            $labels[] = 'Login Google OAuth';
        }
        if ($s->string('magic_link_enabled', '0') === '1') {
            $labels[] = 'Email OTP';
        }
        if ($s->string('s3_enabled', '0') === '1') {
            $labels[] = 'Cloud Storage S3/U3';
        }
        if (trim($s->string('ga4_id', '')) !== '') {
            $labels[] = 'GA4 Consent Mode v2';
        }
        return $labels;
    }

    private function computeClampedFee(int $amount, int $bps, int $min, int $max): int
    {
        $raw = max($min, intdiv($amount * $bps, 10000));
        if ($max > 0) {
            $raw = min($max, $raw);
        }
        return $raw;
    }

    /**
     * @param list<array{id: string, heading: string, paragraphs: list<string>, bullets: list<string>}> $raw
     * @return list<array{id: string, number: int, heading: string, paragraphs: list<string>, bullets: list<string>}>
     */
    private function assignNumbers(array $raw): array
    {
        $out = [];
        $n = 1;
        foreach ($raw as $sec) {
            $out[] = [
                'id' => $sec['id'],
                'number' => $n++,
                'heading' => $sec['heading'],
                'paragraphs' => $sec['paragraphs'],
                'bullets' => $sec['bullets'],
            ];
        }
        return $out;
    }
}
