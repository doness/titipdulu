<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Formatter;

/**
 * Mesin konten Programmatic SEO anti-spam untuk 650+ halaman organik Titip Dulu.
 *
 * Seluruh teks ditulis natural dalam Bahasa Indonesia (sapaan "kamu"),
 * bebas tanda pisah panjang (em dash / en dash), dan menggabungkan
 * data nyata dari database (jumlah listing, rentang harga, simulasi biaya rekber)
 * dengan matriks pengetahuan keamanan spesifik per genre dan kota.
 */
final class PseoContentService
{
    /** @var list<string> 20 game & platform paling dicari di Indonesia untuk cluster kota */
    public const POPULAR_CITY_GAMES = [
        'mobile-legends',
        'free-fire',
        'pubg-mobile',
        'valorant',
        'roblox',
        'genshin-impact',
        'honor-of-kings',
        'ingress',
        'pokemon-go',
        'cod-mobile',
        'dota-2',
        'point-blank',
        'fc-mobile',
        'efootball',
        'growtopia',
        'minecraft',
        'instagram',
        'tiktok',
        'facebook',
        'gmail',
    ];

    /** @var list<string> */
    public const SOCMED_SLUGS = ['instagram', 'facebook', 'tiktok', 'gmail'];

    /** @var array<string, array{name: string, region: string, hub_note: string, meetup_tip: string}> */
    public const INDONESIAN_CITIES = [
        'jakarta' => [
            'name' => 'Jakarta',
            'region' => 'DKI Jakarta',
            'hub_note' => 'Sebagai pusat komunitas esports dan transaksi digital terbesar di Indonesia, permintaan tukar akun dan item di Jakarta berlangsung aktif dari pagi hingga larut malam.',
            'meetup_tip' => 'Jika penjual dan pembeli sama-sama berada di area Jakarta Pusat, Selatan, atau Barat dan memilih serah terima langsung, pilih ruang publik ramai seperti kafe di pusat perbelanjaan sambil tetap menahan dana di rekening bersama.',
        ],
        'bandung' => [
            'name' => 'Bandung',
            'region' => 'Jawa Barat',
            'hub_note' => 'Komunitas gamer kampus dan warnet modern di Bandung dikenal aktif melakukan jual beli skin, item musiman, hingga akun rank tinggi lintas game mobile dan PC.',
            'meetup_tip' => 'Untuk transaksi tatap muka di wilayah Dago, Braga, atau Buah Batu, pastikan pemindahan akun dan pergantian email pemulihan selesai sebelum kamu menekan tombol konfirmasi.',
        ],
        'surabaya' => [
            'name' => 'Surabaya',
            'region' => 'Jawa Timur',
            'hub_note' => 'Surabaya menjadi poros transaksi gamer Jawa Timur dengan perputaran cepat pada kategori MOBA, FPS kompetitif, dan akun media sosial untuk kebutuhan bisnis lokal.',
            'meetup_tip' => 'Baik transaksi jarak jauh maupun bertemu di area Tunjungan atau Surabaya Barat, pembayaran lewat QRIS dan Virtual Account di Titip Dulu memastikan bukti pembayaran tercatat rapi.',
        ],
        'yogyakarta' => [
            'name' => 'Yogyakarta',
            'region' => 'DI Yogyakarta',
            'hub_note' => 'Tingginya populasi pelajar dan mahasiswa membuat ekosistem jual beli item dan akun game di Yogyakarta sangat hidup, terutama untuk nominal transaksi yang ramah kantong hingga akun koleksi.',
            'meetup_tip' => 'Hindari transfer langsung ke rekening pribadi meski penjual mengaku satu kampus atau satu kota. Gunakan rekening bersama agar dana baru cair setelah akun aman di tanganmu.',
        ],
        'semarang' => [
            'name' => 'Semarang',
            'region' => 'Jawa Tengah',
            'hub_note' => 'Pemain di Semarang dan sekitarnya kerap mencari perantara yang netral agar bisa bertransaksi tidak hanya dengan warga lokal, tetapi juga dengan penjual dari seluruh Indonesia.',
            'meetup_tip' => 'Gunakan fitur chat di dalam halaman pesanan untuk menyepakati jadwal serah terima dan menyimpan tangkapan layar kondisi akun sebelum login pertama kali.',
        ],
        'medan' => [
            'name' => 'Medan',
            'region' => 'Sumatera Utara',
            'hub_note' => 'Medan memiliki basis pemain game kompetitif yang kuat di Sumatera, dengan minat tinggi pada akun siap turnamen, skin eksklusif, dan aset digital untuk kreator.',
            'meetup_tip' => 'Pembayaran via QRIS atau Virtual Account bank nasional di Titip Dulu memudahkan transaksi lintas pulau tanpa perlu khawatir perbedaan bank atau jadwal kirim.',
        ],
        'denpasar' => [
            'name' => 'Denpasar',
            'region' => 'Bali',
            'hub_note' => 'Di Denpasar dan kawasan Badung, kebutuhan transaksi digital mencakup akun game populer sekaligus akun Instagram dan TikTok untuk pelaku usaha pariwisata serta UMKM.',
            'meetup_tip' => 'Perhatikan perbedaan waktu WITA dan WIB pada batas waktu konfirmasi pesanan, serta pastikan seluruh akses 2FA akun sudah dipindahkan ke perangkatmu.',
        ],
        'makassar' => [
            'name' => 'Makassar',
            'region' => 'Sulawesi Selatan',
            'hub_note' => 'Makassar menjadi simpul utama komunitas gamer Indonesia bagian timur. Rekening bersama membantu pemain lokal membeli item langka dari penjual di Jawa maupun Sumatera tanpa rasa waswas.',
            'meetup_tip' => 'Rekam layar sejak pertama kali menerima data login dan saat mengganti kata sandi agar kamu memiliki bukti kuat bila terjadi ketidaksesuaian spesifikasi.',
        ],
        'tangerang' => [
            'name' => 'Tangerang',
            'region' => 'Banten',
            'hub_note' => 'Area Tangerang, BSD, dan Karawaci memiliki banyak pemain aktif PC dan mobile yang rutin mencari cara aman untuk menjual akun lama atau membeli item koleksi.',
            'meetup_tip' => 'Meski penjual berlokasi dekat di kawasan Tangerang Raya, tetap selesaikan pembayaran melalui sistem Titip Dulu supaya masa cek dan perlindungan sengketa aktif penuh.',
        ],
        'bekasi' => [
            'name' => 'Bekasi',
            'region' => 'Jawa Barat',
            'hub_note' => 'Komunitas gamer di Bekasi sangat aktif pada jam pulang kerja dan akhir pekan. Transaksi otomatis 24 jam via QRIS membuat proses beli item tidak perlu menunggu admin bangun.',
            'meetup_tip' => 'Cek detail deskripsi listing dengan teliti dan manfaatkan fitur Tanya Penjual sebelum checkout untuk memastikan ketersediaan stok item atau kelengkapan data akun.',
        ],
        'depok' => [
            'name' => 'Depok',
            'region' => 'Jawa Barat',
            'hub_note' => 'Banyak mahasiswa dan pekerja muda di Depok memanfaatkan rekening bersama untuk jual beli akun game serta akun media sosial secara cepat dan transparan.',
            'meetup_tip' => 'Simpan seluruh riwayat diskusi di chat Titip Dulu dan jangan pernah memindahkan pembayaran ke luar platform agar perlindungan dana tetap berlaku.',
        ],
        'bogor' => [
            'name' => 'Bogor',
            'region' => 'Jawa Barat',
            'hub_note' => 'Pemain dari Kota maupun Kabupaten Bogor sering mencari perantara tepercaya untuk membeli item in-game serta akun rank menengah ke atas dengan biaya proteksi yang jelas di awal.',
            'meetup_tip' => 'Pastikan nomor rekening atau e-wallet penarikan penjual sudah terverifikasi KYC di sistem Titip Dulu untuk meminimalkan risiko akun bodong.',
        ],
        'malang' => [
            'name' => 'Malang',
            'region' => 'Jawa Timur',
            'hub_note' => 'Sebagai kota pendidikan dengan komunitas esports kampus yang ramai, Malang mencatatkan perputaran tinggi untuk transaksi akun dan item game mobile setiap minggunya.',
            'meetup_tip' => 'Lakukan pengecekan ulang pada riwayat bind pihak ketiga (Google, Facebook, Apple ID, atau VK) sebelum menyelesaikan pesanan di halaman detail transaksi.',
        ],
        'palembang' => [
            'name' => 'Palembang',
            'region' => 'Sumatera Selatan',
            'hub_note' => 'Gamer di Palembang mengandalkan rekening bersama daring agar bisa bertransaksi lintas kota dengan aman tanpa harus mencari kenalan lokal yang kebetulan menjual item incaran.',
            'meetup_tip' => 'Gunakan masa cek yang tersedia setelah penjual menandai barang dikirim untuk memastikan item sudah masuk ke inventaris dan akun bisa diakses penuh.',
        ],
        'balikpapan' => [
            'name' => 'Balikpapan',
            'region' => 'Kalimantan Timur',
            'hub_note' => 'Pemain di Balikpapan dan Kalimantan Timur kini dapat mengakses pasar item serta akun digital nasional dengan standar keamanan yang setara dengan kota besar lain.',
            'meetup_tip' => 'Verifikasi koneksi internet stabil saat menerima kode OTP pergantian email agar proses pengambilalihan akun berjalan lancar dalam satu sesi.',
        ],
    ];

    /** @var array<string, array{label: string, short: string}> */
    public const INTENTS = [
        'beli-akun' => ['label' => 'Beli Akun Aman', 'short' => 'Beli Akun'],
        'beli-item' => ['label' => 'Beli Item & Aset', 'short' => 'Beli Item'],
        'rekber' => ['label' => 'Jasa Rekber & Biaya', 'short' => 'Rekber'],
        'cara-aman' => ['label' => 'Panduan Anti Penipuan', 'short' => 'Cara Aman'],
    ];

    /**
     * Memilih gambar hero WebP lokal (hasil kurasi Unsplash) berdasarkan genre/topik.
     */
    public function heroImageForGame(array $game, ?string $context = null): string
    {
        if ($context === 'city') {
            return '/assets/seo/seo-city.webp';
        }
        if ($context === 'rekber') {
            return '/assets/seo/seo-escrow.webp';
        }
        $slug = strtolower((string) ($game['slug'] ?? ''));
        $genre = strtolower((string) ($game['genre'] ?? ''));
        if (in_array($slug, self::SOCMED_SLUGS, true) || in_array($genre, ['akun_digital', 'ai_saas'], true)) {
            return '/assets/seo/seo-socmed.webp';
        }
        if (in_array($slug, ['ingress', 'pokemon-go'], true)) {
            return '/assets/seo/seo-geo-ar.webp';
        }
        if (str_contains($genre, 'moba')) {
            return '/assets/seo/seo-moba.webp';
        }
        if (str_contains($genre, 'fps') || str_contains($genre, 'shooter') || str_contains($genre, 'battle')) {
            return '/assets/seo/seo-fps.webp';
        }
        if (str_contains($genre, 'rpg') || str_contains($genre, 'gacha') || str_contains($genre, 'mmorpg')) {
            return '/assets/seo/seo-rpg.webp';
        }
        if (str_contains($genre, 'sport') || str_contains($genre, 'racing')) {
            return '/assets/seo/seo-sports.webp';
        }
        if (str_contains($genre, 'sandbox') || str_contains($genre, 'survival')) {
            return '/assets/seo/seo-sandbox.webp';
        }
        return '/assets/seo/seo-moba.webp';
    }

    /**
     * Matriks pengetahuan keamanan spesifik per genre agar konten pSEO unik dan benar-benar membantu.
     *
     * @return array{bind_tip: string, scam_warning: string, check_items: list<string>}
     */
    public function genreKnowledge(array $game): array
    {
        $slug = strtolower((string) ($game['slug'] ?? ''));
        $genre = strtolower((string) ($game['genre'] ?? ''));
        $name = (string) ($game['name'] ?? 'game ini');

        if ($genre === 'ai_saas') {
            return [
                'bind_tip' => 'Pastikan paket langganan atau tier ' . $name . ' sudah aktif sesuai deskripsi (Private, Invite Email Sendiri, atau Shared). Jika akun private, segera ganti kata sandi dan amankan 2FA sebelum konfirmasi pesanan.',
                'scam_warning' => 'Modus penipuan yang sering terjadi pada langganan ' . $name . ' adalah paket berstatus trial singkat atau pembayaran kartu bermasalah yang dicabut beberapa hari kemudian tanpa garansi.',
                'check_items' => [
                    'Periksa status langganan aktif, batas kuota/kredit, dan tanggal berakhir di halaman billing akun.',
                    'Pastikan tipe akses (Private, Invite Email Sendiri, atau Shared) sesuai dengan kesepakatan di listing.',
                    'Untuk akun private, ganti kata sandi dan cek perangkat yang tertaut sebelum menyelesaikan pesanan.',
                    'Simpan tangkapan layar status paket dan kesepakatan garansi penjual di ruang chat pesanan.',
                ],
            ];
        }

        if (in_array($slug, self::SOCMED_SLUGS, true) || $genre === 'akun_digital') {
            return [
                'bind_tip' => 'Pastikan kamu menerima akses email utama (OGE atau email pemulihan aktif), menghapus perangkat lama di menu keamanan login, lalu mengaktifkan autentikasi dua faktor (2FA) milikmu sendiri.',
                'scam_warning' => 'Modus penipuan yang sering terjadi pada akun ' . $name . ' adalah penjual masih menyisakan nomor HP lama atau akun tertaut di Meta Account Center sehingga akun bisa ditarik kembali beberapa hari kemudian.',
                'check_items' => [
                    'Periksa riwayat pelanggaran, shadowban, atau pembatasan monetisasi di menu status akun.',
                    'Ganti alamat email utama, nomor telepon pemulihan, dan keluarkan seluruh sesi login perangkat lama.',
                    'Aktifkan aplikasi autentikator 2FA baru dan simpan kode cadangan sebelum mengonfirmasi pesanan.',
                    'Rekam layar proses serah terima sejak pertama kali masuk sebagai bukti unboxing digital.',
                ],
            ];
        }

        if (in_array($slug, ['ingress', 'pokemon-go'], true)) {
            return [
                'bind_tip' => 'Untuk serah terima item lapangan, pastikan lokasi drop atau titik pertemuan disepakati di chat pesanan. Untuk transaksi akun, periksa tautan Google, Apple ID, atau Niantic ID agar tidak ada login ganda.',
                'scam_warning' => 'Hindari penjual yang meminta pembayaran di luar aplikasi sebelum drop capsule selesai atau yang menawarkan akun hasil spoofing dengan riwayat peringatan (strike).',
                'check_items' => [
                    'Pastikan jumlah item, level, atau isi capsule sesuai persis dengan deskripsi listing.',
                    'Dokumentasikan tangkapan layar inventaris sebelum dan sesudah serah terima di dalam game.',
                    'Untuk akun, periksa status pelanggaran Niantic dan pindahkan seluruh metode login ke milikmu.',
                    'Gunakan fitur konfirmasi hanya setelah item benar-benar masuk ke penyimpanan akunmu.',
                ],
            ];
        }

        if (str_contains($genre, 'moba')) {
            return [
                'bind_tip' => 'Periksa seluruh tautan akun pihak ketiga seperti Moonton, Google Play, Facebook, VK, TikTok, atau Apple ID. Pastikan semua platform yang tidak dipakai sudah dilepas (unbind) dan email utama diganti ke emailmu.',
                'scam_warning' => 'Penipuan umum pada jual beli akun ' . $name . ' adalah klaim akun lewat form pemulihan menggunakan bukti top-up lama. Pilih penjual yang sudah terverifikasi KYC di Titip Dulu untuk menekan risiko tersebut.',
                'check_items' => [
                    'Cocokkan jumlah skin, emblem, rank tertinggi, dan winrate dengan tangkapan layar di listing.',
                    'Cek menu pengaturan akun untuk memastikan tidak ada perangkat sekunder atau bind pihak ketiga tertinggal.',
                    'Ubah kata sandi dan email utama, lalu aktifkan verifikasi perangkat baru.',
                    'Rekam video layar saat mengecek inventaris dan profil akun sebagai arsip bukti.',
                ],
            ];
        }

        if (str_contains($genre, 'fps') || str_contains($genre, 'shooter') || str_contains($genre, 'battle')) {
            return [
                'bind_tip' => 'Pastikan email pendaftaran awal dan autentikasi dua faktor (seperti Riot Guard, Steam Guard, atau Garena/Activision) berpindah penuh ke tanganmu sebelum dana dilepaskan.',
                'scam_warning' => 'Waspadai akun ' . $name . ' berharga jauh di bawah pasaran karena sering kali terkait riwayat penggunaan cheat yang berpotensi terkena banned gelombang berikutnya.',
                'check_items' => [
                    'Cek riwayat pertandingan dan status reputasi akun untuk memastikan bebas hukuman atau penalti.',
                    'Periksa kelengkapan skin senjata, battle pass, serta mata uang in-game yang dijanjikan.',
                    'Ganti email pemulihan dan aktifkan 2FA di perangkatmu sendiri.',
                    'Simpan tangkapan layar saat pertama kali login ke lobi game.',
                ],
            ];
        }

        if (str_contains($genre, 'rpg') || str_contains($genre, 'gacha') || str_contains($genre, 'mmorpg')) {
            return [
                'bind_tip' => 'Pada game ' . $name . ', cek apakah username login, tanggal lahir akun, atau tautan publisher (HoYoverse, Bandai, Steam, dll.) masih menyisakan akses pihak lain.',
                'scam_warning' => 'Jangan tergiur tawaran transfer langsung demi potongan harga kecil. Risiko rollback atau pengembalian top-up (refund minus currency) bisa dicegah dengan masa cek dan penahanan dana di rekening bersama.',
                'check_items' => [
                    'Cocokkan daftar karakter bintang tinggi, senjata utama, level akun, dan server yang dipilih.',
                    'Pastikan saldo mata uang premium tidak minus dan tidak ada masalah penagihan tertunda.',
                    'Pindahkan email utama, hapus perangkat tepercaya lama, dan aktifkan verifikasi login.',
                    'Konfirmasi pesanan hanya jika seluruh spesifikasi akun sesuai deskripsi penjual.',
                ],
            ];
        }

        return [
            'bind_tip' => 'Pastikan serah terima item dilakukan lewat fitur trade resmi di dalam ' . $name . ', dan untuk pembelian akun, pindahkan email utama beserta autentikasi dua faktor sebelum konfirmasi.',
            'scam_warning' => 'Penipu kerap memakai tautan phishing atau mengajak transaksi lewat pesan pribadi di luar Titip Dulu. Seluruh komunikasi dan pembayaran harus tetap berada di dalam halaman pesanan.',
            'check_items' => [
                'Cocokkan spesifikasi item atau akun ' . $name . ' dengan tangkapan layar yang dipasang penjual.',
                'Lakukan serah terima hanya melalui metode resmi yang tertera pada halaman listing.',
                'Rekam layar sebelum dan sesudah menerima barang sebagai bukti sah jika terjadi sengketa.',
                'Tekan tombol konfirmasi setelah item benar-benar aman di inventaris atau akunmu.',
            ],
        ];
    }

    /**
     * Menghitung tabel simulasi biaya rekber nyata dari pengaturan database.
     *
     * @return list<array{price: int, buyer_fee: int, buyer_total: int, seller_fee: int, seller_net: int}>
     */
    public function feeSimulationTable(): array
    {
        $orderSvc = new OrderService();
        $samples = [50000, 150000, 500000, 1000000];
        $rows = [];
        foreach ($samples as $price) {
            $b = $orderSvc->calculateBreakdown($price);
            $rows[] = [
                'price' => $price,
                'buyer_fee' => (int) ($b['buyer_fee_amount'] ?? 0),
                'buyer_total' => (int) ($b['buyer_total_amount'] ?? $price),
                'seller_fee' => (int) ($b['fee_amount'] ?? 0),
                'seller_net' => (int) ($b['seller_net_amount'] ?? $price),
            ];
        }
        return $rows;
    }

    /**
     * Mengambil statistik agregat listing aktif untuk game (dengan micro-cache file 15 menit).
     *
     * @return array{count: int, min_price: int, max_price: int}
     */
    public function gameListingStats(int $gameId, ?string $city = null): array
    {
        $cacheKey = 'stats_g' . $gameId . '_' . ($city !== null ? md5(strtolower($city)) : 'all');
        $cached = $this->readCache($cacheKey, 900);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $pdo = Database::connection();
            if ($city !== null && $city !== '') {
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) AS cnt, COALESCE(MIN(price), 0) AS min_p, COALESCE(MAX(price), 0) AS max_p
                    FROM listings
                    WHERE game_id = :gid AND status = 'active' AND LOWER(COALESCE(city, '')) LIKE LOWER(:city)
                ");
                $stmt->execute(['gid' => $gameId, 'city' => '%' . $city . '%']);
            } else {
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) AS cnt, COALESCE(MIN(price), 0) AS min_p, COALESCE(MAX(price), 0) AS max_p
                    FROM listings
                    WHERE game_id = :gid AND status = 'active'
                ");
                $stmt->execute(['gid' => $gameId]);
            }
            $row = $stmt->fetch() ?: [];
            $data = [
                'count' => (int) ($row['cnt'] ?? 0),
                'min_price' => (int) ($row['min_p'] ?? 0),
                'max_price' => (int) ($row['max_p'] ?? 0),
            ];
            $this->writeCache($cacheKey, $data);
            return $data;
        } catch (\Throwable) {
            return ['count' => 0, 'min_price' => 0, 'max_price' => 0];
        }
    }

    /**
     * Membangun konten unik untuk 4 halaman intent per game (/game/{slug}/{intent}).
     *
     * @param list<string> $methodLabels
     * @return array<string, mixed>
     */
    public function buildGameIntentPage(array $game, string $intent, array $methodLabels, array $stats): array
    {
        $name = (string) $game['name'];
        $slug = (string) $game['slug'];
        $isSocmed = in_array($slug, self::SOCMED_SLUGS, true) || in_array(strtolower((string) ($game['genre'] ?? '')), ['akun_digital', 'ai_saas'], true);
        $knowledge = $this->genreKnowledge($game);
        $methodsText = $methodLabels !== [] ? implode(', ', $methodLabels) : 'serah terima resmi sesuai kesepakatan';
        $priceNote = $stats['count'] > 0
            ? 'Saat ini tersedia ' . $stats['count'] . ' listing aktif ' . $name . ' dengan kisaran harga ' . Formatter::rupiah($stats['min_price']) . ' sampai ' . Formatter::rupiah($stats['max_price']) . '.'
            : 'Stok listing ' . $name . ' diperbarui setiap hari oleh penjual terverifikasi KYC. Kamu juga bisa langsung memasang penawaran jika ingin menjual item atau akun.';

        if ($intent === 'beli-akun') {
            $title = 'Beli Akun ' . $name . ' Aman Pakai Rekber';
            $metaDesc = 'Cari dan beli akun ' . $name . ' dengan aman lewat rekening bersama Titip Dulu. Uang ditahan sampai data login berpindah penuh dan dicek pembeli.';
            $subtitle = 'Pindahkan kepemilikan akun ' . $name . ' tanpa cemas penipuan. Dana ditahan di rekening bersama sampai kamu mengecek seluruh spesifikasi dan mengamankan login.';
            $sections = [
                [
                    'heading' => 'Kenapa beli akun ' . $name . ' sebaiknya lewat rekening bersama',
                    'body' => 'Transaksi akun ' . $name . ' melibatkan perpindahan email utama, kata sandi, dan tautan keamanan. Jika kamu langsung mentransfer uang ke penjual yang belum dikenal, risiko akun tidak dikirim atau data tidak sesuai sangat besar. Dengan Titip Dulu, dana pembeli disimpan dulu di sistem dan baru diteruskan setelah serah terima selesai diverifikasi. ' . $priceNote,
                ],
                [
                    'heading' => 'Panduan cek bind dan pengamanan akun ' . $name,
                    'body' => $knowledge['bind_tip'] . ' Selain itu, pastikan kamu hanya berkomunikasi lewat ruang chat pesanan Titip Dulu agar seluruh riwayat kesepakatan tercatat rapi.',
                ],
                [
                    'heading' => 'Waspada modus penipuan umum pada akun ' . $name,
                    'body' => $knowledge['scam_warning'] . ' Bila dalam masa cek ditemukan ketidaksesuaian, kamu bisa membuka sengketa dengan melampirkan rekaman layar atau tangkapan layar bukti.',
                ],
            ];
            $faqs = [
                [
                    'q' => 'Apakah aman membeli akun ' . $name . ' di Titip Dulu?',
                    'a' => 'Aman karena penjual diwajibkan lolos verifikasi identitas (KYC) sebelum menjual, dan dana pembayaran ditahan di rekening bersama hingga kamu mengonfirmasi akun sesuai.',
                ],
                [
                    'q' => 'Berapa lama waktu untuk mengecek akun ' . $name . ' setelah dikirim penjual?',
                    'a' => 'Setelah penjual menyerahkan data login, kamu memiliki waktu pemeriksaan sesuai ketentuan pesanan (hingga 3x24 jam sebelum penyelesaian otomatis) untuk mengganti email, sandi, dan mengecek isi akun.',
                ],
                [
                    'q' => 'Apa yang harus dilakukan jika akun ' . $name . ' tidak sesuai deskripsi?',
                    'a' => 'Jangan tekan tombol konfirmasi. Segera klik ajukan sengketa di halaman pesanan dan unggah bukti tangkapan layar atau video agar admin meninjau transaksi secara objektif.',
                ],
            ];
        } elseif ($intent === 'beli-item') {
            $assetWord = $isSocmed ? 'Aset dan Halaman' : 'Item';
            $title = 'Beli ' . $assetWord . ' ' . $name . ' Murah dan Aman';
            $metaDesc = 'Jual beli ' . strtolower($assetWord) . ' ' . $name . ' dengan proteksi rekening bersama Titip Dulu. Metode serah terima: ' . $methodsText . '.';
            $subtitle = 'Temukan ' . strtolower($assetWord) . ' ' . $name . ' pilihan dari penjual terverifikasi. Pembayaran QRIS, Virtual Account, dan E-Wallet terpantau langsung di dalam sistem.';
            $sections = [
                [
                    'heading' => 'Alur beli ' . strtolower($assetWord) . ' ' . $name . ' di Titip Dulu',
                    'body' => 'Untuk membeli ' . strtolower($assetWord) . ' ' . $name . ', pilih listing yang sesuai anggaran lalu selesaikan pembayaran di halaman bayar internal Titip Dulu. Begitu pembayaran lunas, penjual wajib menyerahkan barang melalui metode ' . $methodsText . ' maksimal dalam batas waktu respon yang ditentukan. ' . $priceNote,
                ],
                [
                    'heading' => 'Keuntungan memakai rekber untuk transaksi ' . strtolower($assetWord),
                    'body' => 'Berbeda dengan transfer langsung yang tidak memiliki jaminan jika penjual menghilang, sistem Titip Dulu secara otomatis mengembalikan dana ke pembeli apabila penjual tidak mengirim barang dalam 2x24 jam. Penjual juga terlindungi karena dana pembeli sudah benar-benar masuk sebelum barang diserahkan.',
                ],
                [
                    'heading' => 'Tips serah terima ' . strtolower($assetWord) . ' ' . $name . ' tanpa kendala',
                    'body' => 'Sebelum checkout, kamu bisa memakai tombol Tanya Penjual untuk memastikan jadwal online penjual. Saat serah terima berlangsung, selalu simpan tangkapan layar atau rekaman layar sebagai dokumentasi standar.',
                ],
            ];
            $faqs = [
                [
                    'q' => 'Metode serah terima apa saja yang didukung untuk ' . $name . '?',
                    'a' => 'Transaksi ' . $name . ' di Titip Dulu mendukung metode ' . $methodsText . ' sesuai aturan masing-masing listing.',
                ],
                [
                    'q' => 'Apakah bisa bayar pakai QRIS untuk pembelian nominal kecil?',
                    'a' => 'Ya, pembayaran QRIS dan E-Wallet mendukung nominal terjangkau secara instan, sedangkan Virtual Account bank tersedia untuk total pembayaran mulai Rp 10.000.',
                ],
                [
                    'q' => 'Bagaimana jika penjual tidak merespons setelah saya bayar?',
                    'a' => 'Jika penjual tidak memproses pesanan dalam 2x24 jam, sistem otomatis membatalkan pesanan dan mengembalikan dana pembayaran ke pihak pembeli.',
                ],
            ];
        } elseif ($intent === 'rekber') {
            $title = 'Jasa Rekber ' . $name . ' Resmi dan Transparan';
            $metaDesc = 'Butuh jasa rekber ' . $name . ' yang aman dan biaya jelas di awal? Cek simulasi biaya proteksi dan cara kerja rekening bersama Titip Dulu.';
            $subtitle = 'Perantara transaksi ' . $name . ' otomatis tanpa ribet menunggu admin manual. Pembayaran diverifikasi sistem dan tercatat di buku besar keuangan.';
            $sections = [
                [
                    'heading' => 'Cara kerja jasa rekber ' . $name . ' di Titip Dulu',
                    'body' => 'Titip Dulu menggantikan proses rekber manual di grup chat yang rawan admin palsu atau kloning akun. Seluruh langkah transaksi ' . $name . ' berjalan di dalam satu halaman pesanan resmi: mulai dari pembayaran terverifikasi gateway, ruang chat dengan sensor nomor otomatis, unggah bukti kirim, hingga pencairan dana ke rekening penjual.',
                ],
                [
                    'heading' => 'Transparansi biaya proteksi rekening bersama',
                    'body' => 'Tidak ada potongan tersembunyi di belakang. Pembeli melihat rincian harga item, biaya proteksi rekber, serta biaya kanal pembayaran sebelum memindai QRIS atau mentransfer ke Virtual Account. Penjual pun dapat melihat estimasi saldo bersih yang akan diterima setelah masa tunggu selesai.',
                ],
                [
                    'heading' => 'Perlindungan adil bagi pembeli dan penjual',
                    'body' => 'Sistem menerapkan aturan waktu yang jelas bagi kedua belah pihak: penjual wajib memproses pesanan maksimal 2x24 jam agar tidak batal otomatis, dan pembeli diberi waktu hingga 3x24 jam untuk konfirmasi barang agar dana penjual tidak tertahan tanpa kejelasan.',
                ],
            ];
            $faqs = [
                [
                    'q' => 'Berapa biaya jasa rekber ' . $name . ' di Titip Dulu?',
                    'a' => 'Biaya proteksi dihitung transparan sesuai nominal transaksi seperti pada tabel simulasi di halaman ini. Kamu bisa melihat angka pastinya sebelum melakukan pembayaran.',
                ],
                [
                    'q' => 'Apakah Titip Dulu melayani rekber ' . $name . ' 24 jam?',
                    'a' => 'Ya. Pembayaran QRIS, Virtual Account, dan E-Wallet diverifikasi otomatis oleh sistem 24 jam penuh setiap hari.',
                ],
                [
                    'q' => 'Kenapa chat di halaman pesanan menyensor nomor WhatsApp?',
                    'a' => 'Penyensoran kontak di luar platform bertujuan melindungi pengguna dari upaya pengalihan transaksi ke jalur tidak resmi yang tidak dilindungi garansi rekber.',
                ],
            ];
        } else {
            // cara-aman
            $title = 'Cara Aman Jual Beli Akun dan Item ' . $name;
            $metaDesc = 'Panduan lengkap cara aman transaksi ' . $name . ' agar terhindar dari penipuan, akun hackback, dan bukti palsu. Ikuti checklist resmi Titip Dulu.';
            $subtitle = 'Pelajari langkah pencegahan penipuan paling efektif sebelum membeli atau menjual aset digital ' . $name . '.';
            $sections = [
                [
                    'heading' => 'Risiko paling sering terjadi saat transaksi ' . $name,
                    'body' => $knowledge['scam_warning'] . ' Oleh karena itu, langkah pertama yang wajib kamu terapkan adalah selalu menahan dana melalui rekening bersama resmi dan menolak ajakan transfer langsung.',
                ],
                [
                    'heading' => 'Langkah verifikasi teknis sebelum konfirmasi pesanan',
                    'body' => $knowledge['bind_tip'] . ' Luangkan waktu beberapa menit untuk memeriksa detail profil, inventaris, dan riwayat keamanan akun secara menyeluruh.',
                ],
                [
                    'heading' => 'Pentingnya bukti unboxing digital sebelum dan sesudah transaksi',
                    'body' => 'Sama seperti membuka paket belanja fisik, biasakan merekam layar perangkat sejak sebelum login pertama kali hingga proses penggantian data keamanan selesai. Jika terjadi perbedaan spesifikasi, rekaman tersebut menjadi bukti terkuat bagi tim moderasi Titip Dulu untuk mengambil keputusan adil.',
                ],
            ];
            $faqs = [
                [
                    'q' => 'Apa ciri utama penipu saat jual beli akun ' . $name . '?',
                    'a' => 'Penipu biasanya menawarkan harga jauh di bawah pasar, terburu-buru meminta transfer langsung di luar platform, menolak memakai rekening bersama, atau mengirim bukti tangkapan layar yang buram dan tidak konsisten.',
                ],
                [
                    'q' => 'Apakah penjual di Titip Dulu sudah diverifikasi?',
                    'a' => 'Ya, setiap penjual wajib melewati verifikasi identitas (KYC) dan mendaftarkan rekening bank atau e-wallet atas nama pribadi sebelum dapat mempublikasikan listing.',
                ],
                [
                    'q' => 'Bolehkah saya bertanya ke penjual dulu sebelum bayar?',
                    'a' => 'Tentu saja. Gunakan fitur chat Tanya Penjual di halaman listing untuk menanyakan detail akun atau stok item, dan seluruh percakapan tetap terekam untuk keamanan bersama.',
                ],
            ];
        }

        return [
            'title' => $title,
            'meta_title' => $title . ' | Titip Dulu',
            'meta_desc' => $metaDesc,
            'subtitle' => $subtitle,
            'badge' => self::INTENTS[$intent]['label'] . ' · ' . $name,
            'hero_image' => $this->heroImageForGame($game, $intent === 'rekber' ? 'rekber' : null),
            'sections' => $sections,
            'checklist' => $knowledge['check_items'],
            'show_fee_table' => $intent === 'rekber' || $intent === 'beli-akun',
            'faqs' => $faqs,
        ];
    }

    /**
     * Membangun konten unik untuk halaman Rekber Game per Kota (/rekber/{game}/{city}).
     *
     * @param list<string> $methodLabels
     * @return array<string, mixed>
     */
    public function buildGameCityPage(array $game, string $citySlug, array $methodLabels, array $stats): array
    {
        $city = self::INDONESIAN_CITIES[$citySlug];
        $cityName = $city['name'];
        $name = (string) $game['name'];
        $knowledge = $this->genreKnowledge($game);
        $methodsText = $methodLabels !== [] ? implode(', ', $methodLabels) : 'serah terima resmi';

        $title = 'Rekber Jual Beli ' . $name . ' ' . $cityName;
        $metaDesc = 'Cari layanan rekber jual beli item dan akun ' . $name . ' di ' . $cityName . ' (' . $city['region'] . '). Aman tanpa takut ditipu, pembayaran QRIS dan Virtual Account.';
        $subtitle = 'Solusi transaksi ' . $name . ' yang aman untuk komunitas gamer di ' . $cityName . ' maupun lintas kota seluruh Indonesia.';

        $stockNote = $stats['count'] > 0
            ? 'Tercatat ' . $stats['count'] . ' listing ' . $name . ' terkait wilayah ' . $cityName . ' yang sedang aktif dengan harga mulai ' . Formatter::rupiah($stats['min_price']) . '.'
            : 'Selain listing lokal di ' . $cityName . ', kamu juga bebas membeli seluruh listing aktif ' . $name . ' dari penjual terverifikasi di seluruh Indonesia karena dana sepenuhnya dilindungi rekening bersama.';

        $sections = [
            [
                'heading' => 'Transaksi ' . $name . ' di ' . $cityName . ' lebih tenang dengan rekber',
                'body' => $city['hub_note'] . ' ' . $stockNote,
            ],
            [
                'heading' => 'Tips COD lokal vs rekber online di ' . $cityName,
                'body' => $city['meetup_tip'] . ' Metode serah terima yang umum dipakai pada kategori ' . $name . ' mencakup ' . $methodsText . '.',
            ],
            [
                'heading' => 'Checklist keamanan khusus ' . $name,
                'body' => $knowledge['bind_tip'] . ' ' . $knowledge['scam_warning'],
            ],
        ];

        $faqs = [
            [
                'q' => 'Apakah saya bisa membeli item ' . $name . ' dari penjual luar ' . $cityName . '?',
                'a' => 'Bisa. Seluruh transaksi di Titip Dulu berjalan secara daring dengan proteksi rekening bersama, sehingga kamu dari ' . $cityName . ' aman bertransaksi dengan penjual di kota mana pun.',
            ],
            [
                'q' => 'Jika saya ingin COD ' . $name . ' di ' . $cityName . ', apakah tetap perlu rekber?',
                'a' => 'Tetap sangat disarankan. Dengan menahan dana di Titip Dulu, kamu terhindar dari risiko membawa uang tunai dan tetap memiliki catatan bukti transaksi resmi bila terjadi kendala pasca serah terima.',
            ],
            [
                'q' => 'Pembayaran apa saja yang bisa dipakai pembeli di ' . $cityName . '?',
                'a' => 'Kamu bisa membayar menggunakan QRIS, Virtual Account bank nasional (BCA, BNI, BRI, Mandiri, Permata, CIMB, BSI), serta e-wallet populer seperti DANA, OVO, GoPay, dan ShopeePay.',
            ],
        ];

        return [
            'title' => $title,
            'meta_title' => $title . ' Aman & Terpercaya | Titip Dulu',
            'meta_desc' => $metaDesc,
            'subtitle' => $subtitle,
            'badge' => 'Rekber ' . $cityName . ' · ' . $city['region'],
            'hero_image' => $this->heroImageForGame($game, 'city'),
            'sections' => $sections,
            'checklist' => $knowledge['check_items'],
            'show_fee_table' => true,
            'faqs' => $faqs,
        ];
    }

    /**
     * Daftar 25 panduan editorial evergreen (/panduan/{slug}).
     *
     * @return array<string, array{title: string, category: string, image: string, summary: string, sections: list<array{heading: string, body: string}>, checklist: list<string>, faqs: list<array{q: string, a: string}>}>
     */
    public function allGuides(): array
    {
        $baseGuides = [
            'apa-itu-rekber-game' => [
                'title' => 'Apa Itu Rekber Game dan Kenapa Penting untuk Transaksi Online',
                'category' => 'Dasar Rekber',
                'image' => '/assets/seo/seo-escrow.webp',
                'summary' => 'Pahami cara kerja rekening bersama (escrow) dalam melindungi uang pembeli dan barang penjual saat jual beli item atau akun game online.',
                'sections' => [
                    ['heading' => 'Pengertian sederhana rekening bersama', 'body' => 'Rekening bersama atau rekber adalah layanan pihak ketiga yang menahan dana pembeli sementara waktu sampai penjual menyerahkan item atau akun sesuai kesepakatan. Setelah pembeli mengecek barang dan menekan konfirmasi, barulah dana diteruskan ke penjual.'],
                    ['heading' => 'Kenapa rekber berbasis platform lebih aman daripada admin chat', 'body' => 'Pada rekber manual di grup chat, penipu sering memalsukan nama dan foto profil admin untuk mengelabui pembeli. Di platform seperti Titip Dulu, pembayaran diverifikasi otomatis oleh payment gateway, status pesanan tercatat jelas, dan setiap penjual sudah melewati verifikasi KYC.'],
                    ['heading' => 'Kapan kamu wajib menggunakan rekber', 'body' => 'Gunakan rekber setiap kali bertransaksi dengan orang yang belum kamu kenal dekat, membeli akun bernilai ratusan ribu hingga jutaan rupiah, atau melakukan trade item lintas kota.'],
                ],
                'checklist' => [
                    'Pastikan alamat website resmi Titip Dulu sebelum login atau membayar.',
                    'Simpan semua percakapan kesepakatan di fitur chat dalam pesanan.',
                    'Jangan pernah menekan tombol konfirmasi sebelum barang benar-benar dicek.',
                ],
                'faqs' => [
                    ['q' => 'Apakah rekber hanya untuk transaksi mahal?', 'a' => 'Tidak. Kamu tetap bisa menggunakan rekber untuk transaksi item bernilai terjangkau agar selalu aman dari penipuan.'],
                    ['q' => 'Siapa yang menanggung biaya rekber?', 'a' => 'Rincian biaya proteksi pembeli dan biaya layanan penjual ditampilkan transparan di halaman checkout sebelum kamu membayar.'],
                ],
            ],
            'cara-cek-akun-ml-anti-hackback' => [
                'title' => 'Cara Cek Akun Mobile Legends Sebelum Beli agar Bebas Hackback',
                'category' => 'Keamanan Akun',
                'image' => '/assets/seo/seo-moba.webp',
                'summary' => 'Langkah praktis memeriksa Moonton Account, bind pihak ketiga, dan perangkat tertaut saat membeli akun Mobile Legends lewat rekber.',
                'sections' => [
                    ['heading' => 'Periksa seluruh bind pihak ketiga', 'body' => 'Buka menu Profil lalu Pengaturan Akun. Pastikan Google Play, Facebook, TikTok, dan VK dalam kondisi kosong atau sudah dipindahkan sepenuhnya ke akun milikmu sendiri.'],
                    ['heading' => 'Pindahkan email Moonton Account', 'body' => 'Jangan hanya mengganti kata sandi. Pastikan alamat email yang terdaftar di Moonton Account diubah ke email pribadimu dan verifikasi perangkat lama telah dicabut melalui fitur Manajemen Perangkat.'],
                    ['heading' => 'Manfaatkan masa cek di Titip Dulu', 'body' => 'Jangan terburu-buru menyelesaikan pesanan sebelum seluruh langkah penggantian email selesai dan kamu berhasil login ulang dari perangkatmu tanpa kendala.'],
                ],
                'checklist' => [
                    'Cek jumlah skin, emblem, dan histori pelanggaran kredit skor.',
                    'Lepas semua tautan sosial media lama dan bersihkan daftar perangkat tepercaya.',
                    'Rekam layar selama proses pemindahan email Moonton.',
                ],
                'faqs' => [
                    ['q' => 'Apa itu akun monsep di Mobile Legends?', 'a' => 'Monsep berarti akun hanya terhubung ke Moonton Account sepaket dengan email utamanya tanpa tautan pihak ketiga lain, sehingga lebih mudah diamankan pembeli.'],
                ],
            ],
            'cara-aman-beli-akun-instagram' => [
                'title' => 'Cara Aman Beli Akun Instagram untuk Bisnis dan Kreator',
                'category' => 'Akun Media Sosial',
                'image' => '/assets/seo/seo-socmed.webp',
                'summary' => 'Panduan lengkap memeriksa kualitas pengikut, status monetisasi, email asli (OGE), serta pemindahan Meta Account Center saat membeli akun Instagram.',
                'sections' => [
                    ['heading' => 'Cek kesehatan akun dan status pelanggaran', 'body' => 'Sebelum membayar atau mengonfirmasi pesanan, periksa menu Status Akun di pengaturan Instagram untuk memastikan tidak ada pembatasan rekomendasi, pelanggaran hak cipta, atau shadowban.'],
                    ['heading' => 'Putus tautan Meta Account Center', 'body' => 'Banyak pembeli lupa memeriksa Meta Account Center. Jika akun Instagram masih terhubung dengan Facebook milik penjual, akses bisa ditarik kembali. Lepaskan semua tautan profil lama sebelum mengganti sandi.'],
                    ['heading' => 'Ganti email, nomor HP, dan aktifkan 2FA baru', 'body' => 'Ubah email utama dan nomor telepon pemulihan, keluarkan seluruh sesi login di menu Aktivitas Login, lalu aktifkan aplikasi autentikator 2FA milikmu sendiri.'],
                ],
                'checklist' => [
                    'Minta tangkapan layar insight jangkauan 30 hari terakhir sebelum checkout.',
                    'Pastikan email pendaftaran awal (OGE) diserahkan bila dijanjikan di listing.',
                    'Hapus perangkat lama dari daftar aktivitas login Instagram.',
                ],
                'faqs' => [
                    ['q' => 'Kenapa transaksi akun Instagram rawan ditarik balik?', 'a' => 'Biasanya karena email lama atau tautan Facebook di Meta Account Center belum dilepas saat serah terima.'],
                ],
            ],
            'cara-aman-beli-akun-tiktok' => [
                'title' => 'Panduan Beli Akun TikTok Affiliate dan Kreator Secara Aman',
                'category' => 'Akun Media Sosial',
                'image' => '/assets/seo/seo-socmed.webp',
                'summary' => 'Hal wajib yang harus diperiksa saat membeli akun TikTok, mulai dari status TikTok Shop, pelanggaran pedoman komunitas, hingga pemindahan nomor HP.',
                'sections' => [
                    ['heading' => 'Periksa fitur keranjang kuning dan riwayat poin pelanggaran', 'body' => 'Bagi pembeli yang mengincar akun untuk jualan atau affiliate, cek langsung halaman TikTok Shop Seller/Creator untuk memastikan poin pelanggaran bersih dan fitur live streaming tidak sedang dibekukan.'],
                    ['heading' => 'Pindahkan email, nomor telepon, dan tautan pihak ketiga', 'body' => 'Pastikan tautan Google, Apple ID, atau Facebook lama dilepas dari menu Kelola Akun TikTok, lalu ganti nomor telepon dan email pemulihan ke milikmu.'],
                    ['heading' => 'Gunakan rekber untuk menahan dana selama proses OTP', 'body' => 'Pemindahan nomor HP di TikTok memerlukan kode OTP dari pemilik lama. Rekening bersama memastikan penjual kooperatif menyelesaikan seluruh kode verifikasi sebelum dana dicairkan.'],
                ],
                'checklist' => [
                    'Cek keaslian interaksi komentar dan jumlah tayangan video terbaru.',
                    'Verifikasi tidak ada pelanggaran hak cipta atau pembatasan live.',
                    'Keluarkan semua perangkat lama di menu Keamanan TikTok.',
                ],
                'faqs' => [
                    ['q' => 'Berapa lama proses ganti nomor HP di akun TikTok?', 'a' => 'Biasanya langsung selesai dalam hitungan menit asalkan penjual siap memberikan kode OTP verifikasi di ruang chat pesanan.'],
                ],
            ],
            'cara-aman-beli-akun-facebook-fanpage' => [
                'title' => 'Cara Aman Serah Terima Akun Facebook dan Halaman Fanpage',
                'category' => 'Akun Media Sosial',
                'image' => '/assets/seo/seo-socmed.webp',
                'summary' => 'Langkah memindahkan akses Admin penuh Halaman Facebook (Fanpage) serta mengecek status kualitas halaman dan Business Manager.',
                'sections' => [
                    ['heading' => 'Bedakan akses Tugas dan akses Kontrol Penuh', 'body' => 'Saat membeli Halaman Facebook (Fanpage), pastikan kamu ditambahkan sebagai pengguna dengan Kontrol Penuh, bukan sekadar akses tugas parsial. Setelah kamu masuk, hapus akses pemilik lama.'],
                    ['heading' => 'Periksa kepemilikan Meta Business Manager', 'body' => 'Cek apakah Fanpage masih diklaim oleh akun Business Manager milik penjual. Jika masih terikat, minta penjual melepaskan aset halaman tersebut terlebih dahulu agar kepemilikanmu mutlak.'],
                    ['heading' => 'Cek kualitas halaman dan kelayakan monetisasi', 'body' => 'Pastikan status Kualitas Halaman berwarna hijau tanpa peringatan pembatasan iklan atau pelanggaran kebijakan mitra.'],
                ],
                'checklist' => [
                    'Cek menu Kualitas Halaman dan status monetisasi iklan.',
                    'Pastikan Business Manager lama sudah dilepas dari Fanpage.',
                    'Keluarkan admin lama dan simpan bukti tangkapan layar daftar admin baru.',
                ],
                'faqs' => [
                    ['q' => 'Apakah Fanpage bisa dibeli tanpa membeli akun Facebook pribadi penjual?', 'a' => 'Bisa. Penjual cukup menambahkan akun Facebook kamu sebagai pemilik kontrol penuh pada Fanpage tersebut lalu menghapus aksesnya sendiri.'],
                ],
            ],
            'cara-aman-beli-akun-gmail' => [
                'title' => 'Cara Mengamankan Akun Gmail Tua dan Akun Google Setelah Pembelian',
                'category' => 'Akun Digital',
                'image' => '/assets/seo/seo-socmed.webp',
                'summary' => 'Prosedur mengamankan akun Gmail setelah serah terima: ganti email pemulihan, hapus nomor HP lama, dan atur ulang sesi perangkat.',
                'sections' => [
                    ['heading' => 'Bersihkan opsi pemulihan lama', 'body' => 'Masuk ke halaman Keamanan Akun Google. Ganti alamat email pemulihan dan nomor telepon pemulihan, serta hapus seluruh passkey atau kunci keamanan lama yang tidak kamu kenal.'],
                    ['heading' => 'Keluarkan semua perangkat aktif', 'body' => 'Buka bagian Perangkat Anda di pengaturan Google dan klik keluar pada seluruh perangkat milik penjual. Setelah itu ubah kata sandi utama dan aktifkan Verifikasi 2 Langkah baru.'],
                    ['heading' => 'Perhatikan masa penyesuaian keamanan Google', 'body' => 'Google terkadang menahan perubahan sensitif selama beberapa hari pada perangkat baru. Simpan bukti transaksi di Titip Dulu dan pastikan penjual tetap kooperatif selama masa cek.'],
                ],
                'checklist' => [
                    'Ganti sandi, nomor HP pemulihan, dan email pemulihan.',
                    'Hapus seluruh perangkat lama serta akses aplikasi pihak ketiga.',
                    'Aktifkan Google Authenticator atau kode cadangan baru.',
                ],
                'faqs' => [
                    ['q' => 'Apa gunanya membeli akun Gmail berumur tua?', 'a' => 'Akun Gmail lama biasanya diminati untuk kebutuhan operasional digital, pendaftaran layanan, atau pendamping akun game yang terikat sejak lama.'],
                ],
            ],
            'cara-rekam-bukti-unboxing-transaksi-digital' => [
                'title' => 'Panduan Rekam Bukti Unboxing Transaksi Digital untuk Pembeli dan Penjual',
                'category' => 'Panduan Sengketa',
                'image' => '/assets/seo/seo-guide.webp',
                'summary' => 'Kenapa rekaman layar sebelum dan sesudah transaksi sangat penting, serta cara membuat bukti yang sah jika terjadi sengketa pesanan.',
                'sections' => [
                    ['heading' => 'Apa itu bukti unboxing digital', 'body' => 'Bukti unboxing digital adalah rekaman layar tanpa potongan sejak sebelum kamu menerima item atau login ke akun yang dibeli hingga seluruh pengecekan selesai dilakukan.'],
                    ['heading' => 'Apa saja yang wajib terlihat di rekaman', 'body' => 'Tampilkan jam sistem perangkat, nomor pesanan Titip Dulu, proses login atau penerimaan trade di dalam game, serta detail spesifikasi barang yang diperiksa.'],
                    ['heading' => 'Manfaat bagi penjual juga sama besarnya', 'body' => 'Penjual disarankan merekam proses pengiriman item atau penyerahan data login agar terlindungi dari klaim palsu pembeli yang mengaku belum menerima barang.'],
                ],
                'checklist' => [
                    'Mulai rekam layar sebelum membuka data akun atau menerima trade.',
                    'Hindari mengedit atau memotong video agar keasliannya mudah diverifikasi.',
                    'Unggah tangkapan layar utama langsung ke kolom bukti atau chat pesanan.',
                ],
                'faqs' => [
                    ['q' => 'Apakah tangkapan layar saja cukup?', 'a' => 'Tangkapan layar membantu, tetapi rekaman layar utuh jauh lebih kuat jika terjadi perselisihan spesifikasi akun atau item.'],
                ],
            ],
            'ciri-penipu-jual-beli-akun-game' => [
                'title' => '7 Ciri Penipu Jual Beli Akun Game yang Wajib Kamu Kenali',
                'category' => 'Anti Penipuan',
                'image' => '/assets/seo/seo-escrow.webp',
                'summary' => 'Kenali pola umum pelaku penipuan akun dan item game online agar uangmu tetap aman saat berbelanja di internet.',
                'sections' => [
                    ['heading' => 'Harga terlalu murah dan memaksa transaksi cepat', 'body' => 'Pelaku sering memasang harga setengah dari pasaran lalu mendesak pembeli segera transfer dengan alasan sedang butuh uang mendadak atau sudah ada pembeli lain yang mengantre.'],
                    ['heading' => 'Menolak rekening bersama resmi', 'body' => 'Penipu akan mencari berbagai alasan untuk menghindari rekber resmi, atau justru menyodorkan link rekber palsu dengan alamat domain yang mirip.'],
                    ['heading' => 'Meminta komunikasi pindah ke luar platform', 'body' => 'Begitu transaksi dipindahkan ke chat pribadi di luar Titip Dulu, sistem tidak lagi bisa melindungi dana atau memverifikasi riwayat percakapan.'],
                ],
                'checklist' => [
                    'Waspadai harga yang tidak masuk akal dibanding pasaran.',
                    'Selalu cek status verifikasi KYC penjual di halaman listing.',
                    'Tolak ajakan transfer langsung ke rekening pribadi di luar sistem.',
                ],
                'faqs' => [
                    ['q' => 'Apa yang harus saya lakukan jika menemukan listing mencurigakan?', 'a' => 'Gunakan tombol Laporkan Listing di halaman detail produk agar tim admin segera meninjau dan menonaktifkan listing tersebut.'],
                ],
            ],
            'beda-qris-dan-virtual-account-rekber' => [
                'title' => 'Perbedaan QRIS, Virtual Account, dan E-Wallet saat Bayar Rekber',
                'category' => 'Pembayaran',
                'image' => '/assets/seo/seo-escrow.webp',
                'summary' => 'Pilih metode pembayaran paling praktis dan hemat biaya sesuai nominal transaksi rekber kamu di Titip Dulu.',
                'sections' => [
                    ['heading' => 'QRIS untuk transaksi cepat dan nominal kecil', 'body' => 'QRIS bisa dipindai dari hampir semua aplikasi mobile banking maupun e-wallet di Indonesia. Cocok untuk pembayaran cepat termasuk transaksi di bawah Rp 10.000 dengan konfirmasi otomatis dalam hitungan detik.'],
                    ['heading' => 'Virtual Account untuk nominal menengah hingga besar', 'body' => 'Untuk transaksi mulai Rp 10.000 ke atas, Virtual Account (BCA, BNI, BRI, Mandiri, Permata, CIMB, BSI) sangat nyaman karena biaya administrasi tetap dan mudah dibayar lewat m-banking.'],
                    ['heading' => 'E-Wallet langsung dari saldo dompet digital', 'body' => 'Jika saldo kamu tersimpan di DANA, OVO, GoPay, atau ShopeePay, kamu bisa langsung memilih kanal E-Wallet yang tersedia di halaman bayar Titip Dulu.'],
                ],
                'checklist' => [
                    'Pastikan membayar tepat sesuai nominal total yang tertera di halaman bayar.',
                    'Tunggu beberapa detik hingga status otomatis berubah menjadi Dibayar.',
                    'Kamu bebas mengganti metode pembayaran selama tagihan belum dilunasi.',
                ],
                'faqs' => [
                    ['q' => 'Kenapa Virtual Account tidak muncul untuk pesanan Rp 5.000?', 'a' => 'Kanal Virtual Account bank memiliki batas minimal transaksi Rp 10.000. Untuk nominal di bawah itu, silakan gunakan QRIS atau E-Wallet.'],
                ],
            ],
            'aturan-batas-waktu-dan-auto-refund-rekber' => [
                'title' => 'Memahami Aturan Batas Waktu 2x24 Jam dan 3x24 Jam di Titip Dulu',
                'category' => 'Dasar Rekber',
                'image' => '/assets/seo/seo-guide.webp',
                'summary' => 'Penjelasan transparan tentang aturan otomatis batal jika penjual pasif dan otomatis selesai jika pembeli lupa konfirmasi.',
                'sections' => [
                    ['heading' => 'Batas respon penjual 2x24 jam (auto refund)', 'body' => 'Setelah pembeli melunasi pembayaran, penjual wajib memproses dan menyerahkan barang maksimal dalam 2x24 jam. Jika melewati batas tersebut tanpa pengiriman, sistem otomatis membatalkan pesanan dan mengembalikan dana ke pembeli.'],
                    ['heading' => 'Batas konfirmasi pembeli 3x24 jam (auto release)', 'body' => 'Setelah penjual mengirim barang beserta bukti, pembeli memiliki waktu hingga 3x24 jam untuk mengecek dan konfirmasi. Jika tidak ada kendala atau sengketa sampai batas waktu habis, pesanan otomatis selesai agar hak penjual tetap adil.'],
                    ['heading' => 'Notifikasi pengingat otomatis sebelum batas waktu', 'body' => 'Baik pembeli maupun penjual menerima notifikasi pengingat di lonceng akun dan email sebelum tenggat waktu berakhir sehingga tidak ada pihak yang dirugikan karena lupa.'],
                ],
                'checklist' => [
                    'Aktifkan pengecekan email agar tidak melewatkan notifikasi pesanan.',
                    'Segera ajukan sengketa sebelum 3x24 jam bila barang tidak sesuai.',
                    'Penjual sebaiknya segera mengunggah bukti kirim yang jelas begitu barang diserahkan.',
                ],
                'faqs' => [
                    ['q' => 'Apakah saya bisa mempercepat pencairan dengan konfirmasi lebih awal?', 'a' => 'Ya. Begitu kamu yakin item atau akun sudah aman di tanganmu, tekan tombol Konfirmasi Barang Diterima agar pesanan segera selesai.'],
                ],
            ],
        ];

        // Tambahkan 15 panduan spesifik game & topik operasional untuk melengkapi total 25 panduan editorial
        $extraSpecs = [
            'cara-aman-beli-akun-valorant' => ['Cara Aman Beli Akun Valorant dan Pindah Email Riot ID', 'Keamanan Akun', '/assets/seo/seo-fps.webp', 'Valorant', 'Riot ID, email pendaftaran awal (First Email), dan riwayat VP'],
            'cara-aman-beli-item-roblox' => ['Cara Beli Item Roblox Blox Fruits dan Pet Adopt Me Tanpa Tertipu', 'Panduan Trade', '/assets/seo/seo-sandbox.webp', 'Roblox', 'fitur trade resmi in-game, server privat, dan bukti rekaman layar'],
            'cara-aman-beli-akun-free-fire' => ['Tips Aman Jual Beli Akun Free Fire Bind Google dan Facebook', 'Keamanan Akun', '/assets/seo/seo-fps.webp', 'Free Fire', 'tautan Google/Facebook/VK, status pemulihan, dan koleksi bundle langka'],
            'cara-aman-beli-akun-pubg-mobile' => ['Panduan Cek Akun PUBG Mobile Sebelum Transaksi Rekber', 'Keamanan Akun', '/assets/seo/seo-fps.webp', 'PUBG Mobile', 'slot link sosial media, email utama, dan masa tunggu unbind 7 hari'],
            'cara-aman-beli-akun-genshin-impact' => ['Cara Cek Akun Genshin Impact HoYoverse Pass agar Bebas Rollback', 'Keamanan Akun', '/assets/seo/seo-rpg.webp', 'Genshin Impact', 'HoYoverse Pass, username tertaut, perangkat tepercaya, dan status Primogem'],
            'cara-aman-trade-item-dota-2' => ['Cara Aman Jual Beli Skin dan Arcana Dota 2 via Steam Trade', 'Panduan Trade', '/assets/seo/seo-moba.webp', 'Dota 2', 'Steam Trade Offer resmi, Steam Guard Mobile, dan masa cooldown item'],
            'cara-aman-drop-capsule-ingress' => ['Panduan Serah Terima Item Ingress Drop Capsule yang Aman', 'Geo-AR', '/assets/seo/seo-geo-ar.webp', 'Ingress', 'koordinasi titik portal publik, isi Quantum/Key Capsule, dan konfirmasi rekber'],
            'cara-aman-beli-akun-pokemon-go' => ['Tips Aman Jual Beli Akun dan Trade Pokemon GO', 'Geo-AR', '/assets/seo/seo-geo-ar.webp', 'Pokemon GO', 'status peringatan Niantic, tautan Google/PTC, dan biaya Stardust trade'],
            'cara-aman-beli-dl-growtopia' => ['Cara Aman Beli World Lock dan Diamond Lock Growtopia Pakai Rekber', 'Panduan Trade', '/assets/seo/seo-sandbox.webp', 'Growtopia', 'world khusus serah terima, pemeriksaan nama karakter, dan rekaman trade'],
            'cara-aman-beli-akun-honor-of-kings' => ['Panduan Beli Akun Honor of Kings dengan Aman untuk Pemula', 'Keamanan Akun', '/assets/seo/seo-moba.webp', 'Honor of Kings', 'Level Infinite Pass, tautan media sosial, dan kelengkapan skin hero'],
            'cara-aman-beli-akun-fc-mobile' => ['Cara Aman Jual Beli Akun FC Mobile OVR Tinggi', 'Keamanan Akun', '/assets/seo/seo-sports.webp', 'FC Mobile', 'EA Account, Google Play Games, dan kestabilan komposisi skuad'],
            'cara-aman-beli-akun-efootball' => ['Tips Cek Akun eFootball Konami ID Sebelum Konfirmasi Rekber', 'Keamanan Akun', '/assets/seo/seo-sports.webp', 'eFootball', 'Konami ID, pergantian email utama, dan sisa kontrak pemain Epic'],
            'panduan-verifikasi-kyc-penjual' => ['Panduan Verifikasi Penjual (KYC) di Titip Dulu agar Cepat Disetujui', 'Untuk Penjual', '/assets/seo/seo-guide.webp', 'Titip Dulu', 'foto KTP jelas tanpa silau, kesesuaian nama rekening bank, dan keamanan data terenkripsi'],
            'cara-tarik-saldo-penjual-titip-dulu' => ['Cara Mencairkan Saldo Penjualan ke Rekening Bank dan E-Wallet', 'Untuk Penjual', '/assets/seo/seo-escrow.webp', 'Titip Dulu', 'masa tunggu saldo, minimal penarikan, dan verifikasi rekening atas nama pribadi'],
            'cara-boost-listing-agar-cepat-laku' => ['Strategi Boost Listing dan Bidding Iklan agar Jualan Game Cepat Laku', 'Untuk Penjual', '/assets/seo/seo-guide.webp', 'Titip Dulu', 'pengisian saldo iklan, pemilihan bid harian kompetitif, dan optimasi judul listing'],
        ];

        foreach ($extraSpecs as $slug => [$title, $cat, $img, $topic, $focus]) {
            $baseGuides[$slug] = [
                'title' => $title,
                'category' => $cat,
                'image' => $img,
                'summary' => 'Panduan praktis mengenai ' . $focus . ' pada transaksi ' . $topic . ' menggunakan rekening bersama Titip Dulu.',
                'sections' => [
                    [
                        'heading' => 'Hal terpenting yang perlu diperhatikan pada ' . $topic,
                        'body' => 'Saat melakukan transaksi terkait ' . $topic . ', fokus utama yang wajib diperiksa sejak awal meliputi ' . $focus . '. Dengan pengecekan yang teliti sebelum menekan konfirmasi, kamu bisa menghindari sebagian besar masalah yang sering merugikan pembeli maupun penjual.',
                    ],
                    [
                        'heading' => 'Alur aman menggunakan rekening bersama Titip Dulu',
                        'body' => 'Pastikan seluruh pembayaran dilakukan melalui halaman bayar resmi Titip Dulu agar dana ditahan secara transparan. Gunakan ruang chat di dalam pesanan untuk menyepakati jadwal serah terima dan mengunggah bukti pendukung.',
                    ],
                    [
                        'heading' => 'Langkah cepat jika terjadi kendala di tengah transaksi',
                        'body' => 'Jika spesifikasi tidak sesuai atau salah satu pihak tidak kooperatif, jangan selesaikan pesanan. Klik tombol pengajuan sengketa sebelum masa cek berakhir dan sertakan rekaman layar atau tangkapan layar yang jelas agar tim moderasi dapat membantu menyelesaikan masalah secara adil.',
                    ],
                ],
                'checklist' => [
                    'Periksa dengan teliti bagian ' . $focus . ' sebelum konfirmasi.',
                    'Simpan seluruh percakapan dan bukti serah terima di dalam halaman pesanan.',
                    'Pastikan penjual atau pembeli tidak mengajak berpindah ke pembayaran di luar platform.',
                ],
                'faqs' => [
                    [
                        'q' => 'Apakah transaksi ' . $topic . ' di Titip Dulu dilindungi garansi penahanan dana?',
                        'a' => 'Ya. Dana pembeli ditahan di rekening bersama dan baru dilepaskan setelah barang diterima serta dikonfirmasi sesuai kesepakatan.',
                    ],
                    [
                        'q' => 'Bagaimana cara memulai transaksi ' . $topic . ' di Titip Dulu?',
                        'a' => 'Kamu cukup membuka katalog, memilih listing yang cocok, lalu menyelesaikan pembayaran QRIS, Virtual Account, atau E-Wallet langsung dari halaman pesanan.',
                    ],
                ],
            ];
        }

        return $baseGuides;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function readCache(string $key, int $ttlSeconds): ?array
    {
        $file = BASE_PATH . '/storage/cache/seo/' . $key . '.json';
        if (!is_file($file)) {
            return null;
        }
        $mtime = @filemtime($file);
        if ($mtime === false || (time() - $mtime) > $ttlSeconds) {
            return null;
        }
        $raw = @file_get_contents($file);
        if (!is_string($raw) || $raw === '') {
            return null;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function writeCache(string $key, array $data): void
    {
        $dir = BASE_PATH . '/storage/cache/seo';
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return;
        }
        @file_put_contents($dir . '/' . $key . '.json', json_encode($data, JSON_UNESCAPED_UNICODE));
    }
}
