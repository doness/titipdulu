<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Daftar lengkap Bank di Indonesia (BUMN, Digital, Swasta Nasional/Internasional, BPD)
 * serta E-Wallet populer Indonesia untuk penarikan dana.
 */
final class PayoutProviders
{
    /**
     * @return array<string, array<string, string>>
     */
    public static function bankGroups(): array
    {
        return [
            'Bank Utama & BUMN' => [
                'BCA' => 'Bank Central Asia (BCA)',
                'MANDIRI' => 'Bank Mandiri',
                'BRI' => 'Bank Rakyat Indonesia (BRI)',
                'BNI' => 'Bank Negara Indonesia (BNI)',
                'BSI' => 'Bank Syariah Indonesia (BSI)',
                'BTN' => 'Bank Tabungan Negara (BTN)',
            ],
            'Bank Digital Populer' => [
                'JAGO' => 'Bank Jago',
                'SEABANK' => 'SeaBank Indonesia',
                'BLU_BCA' => 'blu by BCA Digital',
                'BNC' => 'Bank Neo Commerce (BNC)',
                'ALLO' => 'Allo Bank Indonesia',
                'KROM' => 'Krom Bank Indonesia',
                'SUPERBANK' => 'Superbank Indonesia',
                'LINE_BANK' => 'LINE Bank (KEB Hana)',
                'BANK_RAYA' => 'Bank Raya Indonesia',
                'ALADIN' => 'Bank Aladin Syariah',
                'BANK_SAQU' => 'Bank Saqu (Bank Jasa Jakarta)',
                'HIBANK' => 'hibank Indonesia',
                'JENIUS' => 'Jenius (Bank SMBC / BTPN)',
            ],
            'Bank Swasta Nasional & Internasional' => [
                'CIMB' => 'CIMB Niaga',
                'DANAMON' => 'Bank Danamon Indonesia',
                'PERMATA' => 'Bank Permata',
                'MEGA' => 'Bank Mega',
                'MEGA_SYARIAH' => 'Bank Mega Syariah',
                'OCBC' => 'OCBC Indonesia (NISP)',
                'PANIN' => 'Panin Bank',
                'PANIN_DUBAI' => 'Panin Dubai Syariah Bank',
                'MAYBANK' => 'Maybank Indonesia',
                'SINARMAS' => 'Bank Sinarmas',
                'MUAMALAT' => 'Bank Muamalat Indonesia',
                'BCA_SYARIAH' => 'BCA Syariah',
                'KB_BANK' => 'KB Bank (Bukopin)',
                'KB_SYARIAH' => 'KB Bukopin Syariah',
                'MAYAPADA' => 'Bank Mayapada Internasional',
                'MASPION' => 'Bank Maspion Indonesia',
                'MESTIKA' => 'Bank Mestika Dharma',
                'GANESHA' => 'Bank Ganesha',
                'VICTORIA' => 'Bank Victoria Internasional',
                'SAMPOERNA' => 'Bank Sahabat Sampoerna',
                'ARTHA_GRAHA' => 'Bank Artha Graha Internasional',
                'BUMI_ARTA' => 'Bank Bumi Arta',
                'CAPITAL' => 'Bank Capital Indonesia',
                'INDEX' => 'Bank Index Selindo',
                'INA_PERDANA' => 'Bank Ina Perdana',
                'MNC_BANK' => 'MNC Bank',
                'NOBU' => 'Bank Nationalnobu (Nobu Bank)',
                'OKE_BANK' => 'Bank Oke Indonesia',
                'AMAR_BANK' => 'Bank Amar Indonesia',
                'MAS_BANK' => 'Bank Multiarta Sentosa (MAS)',
                'BTPN_SYARIAH' => 'Bank BTPN Syariah',
                'DBS' => 'Bank DBS Indonesia',
                'HSBC' => 'HSBC Indonesia',
                'UOB' => 'Bank UOB Indonesia',
                'STANCHART' => 'Standard Chartered Indonesia',
                'CITIBANK' => 'Citibank Indonesia',
                'CCB' => 'Bank China Construction (CCB)',
                'ICBC' => 'Bank ICBC Indonesia',
                'SHINHAN' => 'Bank Shinhan Indonesia',
                'WOORI' => 'Bank Woori Saudara',
                'QNB' => 'Bank QNB Indonesia',
                'COMMONWEALTH' => 'Bank Commonwealth',
                'JTRUST' => 'J Trust Bank Indonesia',
                'SBI' => 'Bank SBI Indonesia',
                'CTBC' => 'Bank CTBC Indonesia',
                'ANZ' => 'Bank ANZ Indonesia',
            ],
            'Bank Pembangunan Daerah (BPD)' => [
                'BJB' => 'Bank BJB (Jawa Barat & Banten)',
                'BJB_SYARIAH' => 'Bank BJB Syariah',
                'BANK_DKI' => 'Bank DKI',
                'BANK_JATENG' => 'Bank Jateng',
                'BANK_JATIM' => 'Bank Jatim',
                'BPD_DIY' => 'Bank BPD DIY',
                'BPD_BALI' => 'Bank BPD Bali',
                'BANK_BANTEN' => 'Bank Banten',
                'BANK_ACEH' => 'Bank Aceh Syariah',
                'BANK_SUMUT' => 'Bank Sumut',
                'BANK_NAGARI' => 'Bank Nagari (Sumatera Barat)',
                'BRK_SYARIAH' => 'Bank Riau Kepri Syariah',
                'BANK_JAMBI' => 'Bank Jambi',
                'BANK_SUMSELBABEL' => 'Bank Sumsel Babel',
                'BANK_BENGKULU' => 'Bank Bengkulu',
                'BANK_LAMPUNG' => 'Bank Lampung',
                'BANK_NTB_SYARIAH' => 'Bank NTB Syariah',
                'BANK_NTT' => 'Bank NTT',
                'BANK_KALBAR' => 'Bank Kalbar',
                'BANK_KALTENG' => 'Bank Kalteng',
                'BANK_KALSEL' => 'Bank Kalsel',
                'BANK_KALTIMTARA' => 'Bank Kaltimtara',
                'BANK_SULSELBAR' => 'Bank Sulselbar',
                'BANK_SULUTGO' => 'Bank SulutGo',
                'BANK_SULTENG' => 'Bank Sulteng',
                'BANK_SULTRA' => 'Bank Sultra',
                'BANK_MALUKU' => 'Bank Maluku Malut',
                'BANK_PAPUA' => 'Bank Papua',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function banksFlat(): array
    {
        $flat = [];
        foreach (self::bankGroups() as $group) {
            foreach ($group as $code => $name) {
                $flat[$code] = $name;
            }
        }
        return $flat;
    }

    /**
     * @return array<string, string>
     */
    public static function ewallets(): array
    {
        return [
            'GOPAY' => 'GoPay',
            'OVO' => 'OVO',
            'DANA' => 'DANA',
            'SHOPEEPAY' => 'ShopeePay',
            'LINKAJA' => 'LinkAja',
            'ASTRAPAY' => 'AstraPay',
            'ISAKU' => 'i.saku',
            'SAKUKU' => 'Sakuku (BCA)',
            'DOKU' => 'DOKU Wallet',
        ];
    }

    public static function resolveProviderName(string $type, string $code): ?string
    {
        $key = strtoupper(trim($code));
        if ($type === 'ewallet') {
            $list = self::ewallets();
            return $list[$key] ?? null;
        }
        if ($type === 'bank') {
            $list = self::banksFlat();
            return $list[$key] ?? null;
        }
        return null;
    }

    /**
     * Validasi nomor rekening bank (8-20 digit) atau nomor HP e-wallet (08..., 10-15 digit).
     *
     * @return array{ok: bool, clean: string, error?: string}
     */
    public static function validateNumber(string $type, string $raw): array
    {
        $digits = preg_replace('/\D+/', '', trim($raw)) ?? '';
        if ($type === 'ewallet') {
            if (str_starts_with($digits, '628')) {
                $digits = '0' . substr($digits, 2);
            }
            if (!preg_match('/^08[0-9]{8,13}$/', $digits)) {
                return ['ok' => false, 'clean' => '', 'error' => 'Nomor HP e-wallet harus diawali 08 dan terdiri dari 10 sampai 15 digit.'];
            }
            return ['ok' => true, 'clean' => $digits];
        }

        if (!preg_match('/^[0-9]{6,20}$/', $digits)) {
            return ['ok' => false, 'clean' => '', 'error' => 'Nomor rekening bank harus terdiri dari 6 sampai 20 digit angka.'];
        }
        return ['ok' => true, 'clean' => $digits];
    }
}
