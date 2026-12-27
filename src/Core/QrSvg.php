<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Generator QR Code SVG 100% lokal (ISO/IEC 18004, Byte Mode, EC Level M, Versi 1-10).
 * Tidak mengirim secret 2FA ke layanan pihak ketiga mana pun.
 */
final class QrSvg
{
    /**
     * Tabel Versi 1..10 EC Level M:
     * [totalCodewords, ecPerBlock, numBlocksGroup1, dataPerBlockGroup1, numBlocksGroup2, dataPerBlockGroup2, alignCoords]
     *
     * @var array<int, array{0:int,1:int,2:int,3:int,4:int,5:int,6:list<int>}>
     */
    private const VERSIONS_M = [
        1  => [26,   10,  1, 16,  0,  0, []],
        2  => [44,   16,  1, 28,  0,  0, [6, 18]],
        3  => [70,   26,  1, 44,  0,  0, [6, 22]],
        4  => [100,  18,  2, 32,  0,  0, [6, 26]],
        5  => [134,  24,  2, 43,  0,  0, [6, 30]],
        6  => [172,  16,  4, 27,  0,  0, [6, 34]],
        7  => [196,  18,  4, 31,  0,  0, [6, 22, 38]],
        8  => [242,  22,  2, 38,  2, 39, [6, 24, 42]],
        9  => [292,  22,  3, 36,  2, 37, [6, 26, 46]],
        10 => [346,  26,  4, 43,  1, 44, [6, 28, 50]],
        11 => [404,  30,  1, 50,  4, 51, [6, 30, 54]],
        12 => [466,  22,  6, 36,  2, 37, [6, 32, 58]],
        13 => [532,  22,  8, 37,  1, 38, [6, 34, 62]],
        14 => [581,  24,  4, 40,  5, 41, [6, 26, 46, 66]],
        15 => [655,  24,  5, 41,  5, 42, [6, 26, 48, 70]],
        16 => [733,  28,  7, 45,  3, 46, [6, 26, 50, 74]],
        17 => [815,  28, 10, 46,  1, 47, [6, 30, 54, 78]],
        18 => [901,  26,  9, 43,  4, 44, [6, 30, 56, 82]],
        19 => [991,  26,  3, 44, 11, 45, [6, 30, 58, 86]],
        20 => [1085, 26,  3, 41, 13, 42, [6, 34, 62, 90]],
    ];

    /**
     * Menghasilkan markup <svg> QR Code untuk string (misal otpauth://totp/...).
     */
    public static function render(string $text, int $pixelSize = 184): string
    {
        $bytes = array_values(unpack('C*', $text) ?: []);
        $len = count($bytes);

        $version = 0;
        foreach (self::VERSIONS_M as $v => $spec) {
            $dataCapacity = $spec[2] * $spec[3] + $spec[4] * $spec[5];
            $charCountBits = $v <= 9 ? 8 : 16;
            $requiredBytes = (int) ceil((4 + $charCountBits + $len * 8) / 8);
            if ($requiredBytes <= $dataCapacity) {
                $version = $v;
                break;
            }
        }
        if ($version === 0) {
            return '';
        }

        $spec = self::VERSIONS_M[$version];
        $dataCodewords = self::encodeDataBytes($bytes, $version, $spec[2] * $spec[3] + $spec[4] * $spec[5]);
        $allCodewords = self::interleaveWithEc($dataCodewords, $spec);

        $size = $version * 4 + 17;
        $matrix = array_fill(0, $size, array_fill(0, $size, -1));
        $isFunc = array_fill(0, $size, array_fill(0, $size, false));

        self::placeFinder($matrix, $isFunc, 0, 0, $size);
        self::placeFinder($matrix, $isFunc, $size - 7, 0, $size);
        self::placeFinder($matrix, $isFunc, 0, $size - 7, $size);
        self::placeTiming($matrix, $isFunc, $size);
        self::placeAlignments($matrix, $isFunc, $spec[6]);

        // Dark module
        $matrix[4 * $version + 9][8] = 1;
        $isFunc[4 * $version + 9][8] = true;

        // Reserve format info areas
        self::reserveFormat($isFunc, $size);
        if ($version >= 7) {
            self::placeVersionInfo($matrix, $isFunc, $version, $size);
        }

        // Place data bits
        self::placeDataBits($matrix, $isFunc, $allCodewords, $size);

        // Choose best mask (0..7)
        $bestMask = 0;
        $bestPenalty = PHP_INT_MAX;
        $bestMatrix = $matrix;
        for ($m = 0; $m < 8; $m++) {
            $cand = $matrix;
            self::applyMask($cand, $isFunc, $m, $size);
            self::writeFormatInfo($cand, $m, $size);
            $p = self::penaltyScore($cand, $size);
            if ($p < $bestPenalty) {
                $bestPenalty = $p;
                $bestMask = $m;
                $bestMatrix = $cand;
            }
        }
        unset($bestMask);

        $quiet = 4;
        $total = $size + $quiet * 2;
        $paths = [];
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($bestMatrix[$y][$x] === 1) {
                    $px = $x + $quiet;
                    $py = $y + $quiet;
                    $paths[] = "M{$px},{$py}h1v1h-1z";
                }
            }
        }

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" width="%d" height="%d" role="img" aria-label="QR Code" shape-rendering="crispEdges"><rect width="%d" height="%d" fill="#FFFFFF"/><path d="%s" fill="#111827"/></svg>',
            $total,
            $total,
            $pixelSize,
            $pixelSize,
            $total,
            $total,
            implode('', $paths)
        );
    }

    /**
     * @param list<int> $bytes
     * @return list<int>
     */
    private static function encodeDataBytes(array $bytes, int $version, int $dataCapacity): array
    {
        $bits = [];
        $pushBits = static function (int $val, int $count) use (&$bits): void {
            for ($i = $count - 1; $i >= 0; $i--) {
                $bits[] = ($val >> $i) & 1;
            }
        };

        // Mode indicator: Byte (0100)
        $pushBits(0b0100, 4);
        // Character count indicator
        $pushBits(count($bytes), $version <= 9 ? 8 : 16);
        foreach ($bytes as $b) {
            $pushBits($b, 8);
        }

        $maxBits = $dataCapacity * 8;
        // Terminator (up to 4 zero bits)
        $term = min(4, $maxBits - count($bits));
        for ($i = 0; $i < $term; $i++) {
            $bits[] = 0;
        }
        // Pad to byte boundary
        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }

        $out = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $byte = 0;
            for ($j = 0; $j < 8; $j++) {
                $byte = ($byte << 1) | $bits[$i + $j];
            }
            $out[] = $byte;
        }

        // Pad codewords alternating 0xEC, 0x11
        $pads = [0xEC, 0x11];
        $idx = 0;
        while (count($out) < $dataCapacity) {
            $out[] = $pads[$idx % 2];
            $idx++;
        }

        return $out;
    }

    /**
     * @param list<int> $data
     * @param array{0:int,1:int,2:int,3:int,4:int,5:int,6:list<int>} $spec
     * @return list<int>
     */
    private static function interleaveWithEc(array $data, array $spec): array
    {
        $ecLen = $spec[1];
        $g1Blocks = $spec[2];
        $g1Len = $spec[3];
        $g2Blocks = $spec[4];
        $g2Len = $spec[5];

        $genPoly = self::rsGeneratorPoly($ecLen);
        $dataBlocks = [];
        $ecBlocks = [];
        $offset = 0;

        for ($i = 0; $i < $g1Blocks; $i++) {
            $blk = array_slice($data, $offset, $g1Len);
            $offset += $g1Len;
            $dataBlocks[] = $blk;
            $ecBlocks[] = self::rsComputeRemainder($blk, $genPoly);
        }
        for ($i = 0; $i < $g2Blocks; $i++) {
            $blk = array_slice($data, $offset, $g2Len);
            $offset += $g2Len;
            $dataBlocks[] = $blk;
            $ecBlocks[] = self::rsComputeRemainder($blk, $genPoly);
        }

        $result = [];
        $maxDataLen = max($g1Len, $g2Len);
        for ($col = 0; $col < $maxDataLen; $col++) {
            foreach ($dataBlocks as $blk) {
                if (isset($blk[$col])) {
                    $result[] = $blk[$col];
                }
            }
        }
        for ($col = 0; $col < $ecLen; $col++) {
            foreach ($ecBlocks as $eb) {
                $result[] = $eb[$col];
            }
        }

        return $result;
    }

    /**
     * @return list<int>
     */
    private static function rsGeneratorPoly(int $degree): array
    {
        $poly = [1];
        $root = 1;
        for ($i = 0; $i < $degree; $i++) {
            $next = array_fill(0, count($poly) + 1, 0);
            for ($j = 0; $j < count($poly); $j++) {
                $next[$j] ^= $poly[$j];
                $next[$j + 1] ^= self::gfMul($poly[$j], $root);
            }
            $poly = $next;
            $root = self::gfMul($root, 2);
        }
        return $poly;
    }

    /**
     * @param list<int> $data
     * @param list<int> $genPoly
     * @return list<int>
     */
    private static function rsComputeRemainder(array $data, array $genPoly): array
    {
        $ecLen = count($genPoly) - 1;
        $rem = array_fill(0, $ecLen, 0);
        foreach ($data as $b) {
            $factor = $b ^ array_shift($rem);
            $rem[] = 0;
            if ($factor !== 0) {
                for ($i = 0; $i < $ecLen; $i++) {
                    $rem[$i] ^= self::gfMul($genPoly[$i + 1], $factor);
                }
            }
        }
        return $rem;
    }

    private static function gfMul(int $a, int $b): int
    {
        $res = 0;
        for ($i = 0; $i < 8; $i++) {
            if (($b & 1) !== 0) {
                $res ^= $a;
            }
            $hi = ($a & 0x80) !== 0;
            $a = ($a << 1) & 0xFF;
            if ($hi) {
                $a ^= 0x1D;
            }
            $b >>= 1;
        }
        return $res;
    }

    /**
     * @param list<list<int>> $m
     * @param list<list<bool>> $f
     */
    private static function placeFinder(array &$m, array &$f, int $ox, int $oy, int $size): void
    {
        for ($dy = -1; $dy <= 7; $dy++) {
            for ($dx = -1; $dx <= 7; $dx++) {
                $x = $ox + $dx;
                $y = $oy + $dy;
                if ($x < 0 || $y < 0 || $x >= $size || $y >= $size) {
                    continue;
                }
                $dist = max(abs($dx - 3), abs($dy - 3));
                $m[$y][$x] = ($dist !== 2 && $dist !== 4) ? 1 : 0;
                $f[$y][$x] = true;
            }
        }
    }

    /**
     * @param list<list<int>> $m
     * @param list<list<bool>> $f
     */
    private static function placeTiming(array &$m, array &$f, int $size): void
    {
        for ($i = 8; $i < $size - 8; $i++) {
            $bit = ($i % 2 === 0) ? 1 : 0;
            $m[6][$i] = $bit;
            $f[6][$i] = true;
            $m[$i][6] = $bit;
            $f[$i][6] = true;
        }
    }

    /**
     * @param list<list<int>> $m
     * @param list<list<bool>> $f
     * @param list<int> $coords
     */
    private static function placeAlignments(array &$m, array &$f, array $coords): void
    {
        $n = count($coords);
        for ($i = 0; $i < $n; $i++) {
            for ($j = 0; $j < $n; $j++) {
                // Skip corners overlapping finder patterns
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $n - 1) || ($i === $n - 1 && $j === 0)) {
                    continue;
                }
                $cx = $coords[$i];
                $cy = $coords[$j];
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $dist = max(abs($dx), abs($dy));
                        $m[$cy + $dy][$cx + $dx] = ($dist !== 1) ? 1 : 0;
                        $f[$cy + $dy][$cx + $dx] = true;
                    }
                }
            }
        }
    }

    /**
     * @param list<list<bool>> $f
     */
    private static function reserveFormat(array &$f, int $size): void
    {
        for ($i = 0; $i <= 8; $i++) {
            $f[8][$i] = true;
            $f[$i][8] = true;
        }
        for ($i = 0; $i < 8; $i++) {
            $f[8][$size - 1 - $i] = true;
        }
        for ($i = 0; $i < 7; $i++) {
            $f[$size - 1 - $i][8] = true;
        }
    }

    /**
     * @param list<list<int>> $m
     * @param list<list<bool>> $f
     */
    private static function placeVersionInfo(array &$m, array &$f, int $version, int $size): void
    {
        $rem = $version;
        for ($i = 0; $i < 12; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 11) * 0x1F25);
        }
        $bits = ($version << 12) | $rem;
        for ($i = 0; $i < 18; $i++) {
            $bit = ($bits >> $i) & 1;
            $a = $size - 11 + ($i % 3);
            $b = intdiv($i, 3);
            $m[$a][$b] = $bit;
            $f[$a][$b] = true;
            $m[$b][$a] = $bit;
            $f[$b][$a] = true;
        }
    }

    /**
     * @param list<list<int>> $m
     * @param list<list<bool>> $f
     * @param list<int> $codewords
     */
    private static function placeDataBits(array &$m, array $f, array $codewords, int $size): void
    {
        $bitIdx = 0;
        $totalBits = count($codewords) * 8;
        $up = true;

        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($vert = 0; $vert < $size; $vert++) {
                $y = $up ? ($size - 1 - $vert) : $vert;
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    if (!$f[$y][$x]) {
                        $bit = 0;
                        if ($bitIdx < $totalBits) {
                            $bit = ($codewords[intdiv($bitIdx, 8)] >> (7 - ($bitIdx % 8))) & 1;
                        }
                        $m[$y][$x] = $bit;
                        $bitIdx++;
                    }
                }
            }
            $up = !$up;
        }
    }

    /**
     * @param list<list<int>> $m
     * @param list<list<bool>> $f
     */
    private static function applyMask(array &$m, array $f, int $mask, int $size): void
    {
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($f[$y][$x]) {
                    continue;
                }
                $invert = match ($mask) {
                    0 => (($x + $y) % 2) === 0,
                    1 => ($y % 2) === 0,
                    2 => ($x % 3) === 0,
                    3 => (($x + $y) % 3) === 0,
                    4 => ((intdiv($y, 2) + intdiv($x, 3)) % 2) === 0,
                    5 => (($x * $y) % 2 + ($x * $y) % 3) === 0,
                    6 => ((($x * $y) % 2 + ($x * $y) % 3) % 2) === 0,
                    7 => ((($x + $y) % 2 + ($x * $y) % 3) % 2) === 0,
                    default => false,
                };
                if ($invert) {
                    $m[$y][$x] ^= 1;
                }
            }
        }
    }

    /**
     * Format Info untuk EC Level M (indicator 00) + mask 0..7.
     *
     * @param list<list<int>> $m
     */
    private static function writeFormatInfo(array &$m, int $mask, int $size): void
    {
        // EC Level M = 0b00
        $data = (0b00 << 3) | $mask;
        $rem = $data;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        }
        $bits = (($data << 10) | $rem) ^ 0x5412;

        // First copy (around top-left)
        for ($i = 0; $i <= 5; $i++) {
            $m[$i][8] = ($bits >> $i) & 1;
        }
        $m[7][8] = ($bits >> 6) & 1;
        $m[8][8] = ($bits >> 7) & 1;
        $m[8][7] = ($bits >> 8) & 1;
        for ($i = 9; $i < 15; $i++) {
            $m[8][14 - $i] = ($bits >> $i) & 1;
        }

        // Second copy (top-right and bottom-left)
        for ($i = 0; $i < 8; $i++) {
            $m[8][$size - 1 - $i] = ($bits >> $i) & 1;
        }
        for ($i = 8; $i < 15; $i++) {
            $m[$size - 15 + $i][8] = ($bits >> $i) & 1;
        }
    }

    /**
     * @param list<list<int>> $m
     */
    private static function penaltyScore(array $m, int $size): int
    {
        $score = 0;
        // Rule 1: adjacent modules in row/col
        for ($y = 0; $y < $size; $y++) {
            $runColor = $m[$y][0];
            $runLen = 1;
            for ($x = 1; $x < $size; $x++) {
                if ($m[$y][$x] === $runColor) {
                    $runLen++;
                } else {
                    if ($runLen >= 5) {
                        $score += 3 + ($runLen - 5);
                    }
                    $runColor = $m[$y][$x];
                    $runLen = 1;
                }
            }
            if ($runLen >= 5) {
                $score += 3 + ($runLen - 5);
            }
        }
        for ($x = 0; $x < $size; $x++) {
            $runColor = $m[0][$x];
            $runLen = 1;
            for ($y = 1; $y < $size; $y++) {
                if ($m[$y][$x] === $runColor) {
                    $runLen++;
                } else {
                    if ($runLen >= 5) {
                        $score += 3 + ($runLen - 5);
                    }
                    $runColor = $m[$y][$x];
                    $runLen = 1;
                }
            }
            if ($runLen >= 5) {
                $score += 3 + ($runLen - 5);
            }
        }
        // Rule 2: 2x2 blocks
        for ($y = 0; $y < $size - 1; $y++) {
            for ($x = 0; $x < $size - 1; $x++) {
                $c = $m[$y][$x];
                if ($c === $m[$y][$x + 1] && $c === $m[$y + 1][$x] && $c === $m[$y + 1][$x + 1]) {
                    $score += 3;
                }
            }
        }
        return $score;
    }
}
