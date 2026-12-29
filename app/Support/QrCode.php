<?php

namespace App\Support;

/**
 * Small QR code encoder, byte mode, error correction level M.
 *
 * It returns a module matrix so that both the web print view and the mobile
 * app can draw the same code without a PHP or JavaScript dependency.
 * Versions 1 to 10 cover payloads of up to 106 bytes, which is more than a
 * tracking URL needs.
 */
class QrCode
{
    /**
     * Error correction level M block layout: [ec codewords per block, [[blocks, data codewords per block], ...]].
     *
     * @var array<int, array{0: int, 1: array<int, array{0: int, 1: int}>}>
     */
    private const BLOCKS_M = [
        1 => [10, [[1, 16]]],
        2 => [16, [[1, 28]]],
        3 => [26, [[1, 44]]],
        4 => [18, [[2, 32]]],
        5 => [24, [[2, 43]]],
        6 => [16, [[4, 27]]],
        7 => [18, [[4, 31]]],
        8 => [22, [[2, 38], [2, 39]]],
        9 => [22, [[3, 36], [2, 37]]],
        10 => [26, [[4, 43], [1, 44]]],
    ];

    /**
     * @var array<int, array<int, int>>
     */
    private const ALIGNMENT = [
        1 => [],
        2 => [6, 18],
        3 => [6, 22],
        4 => [6, 26],
        5 => [6, 30],
        6 => [6, 34],
        7 => [6, 22, 38],
        8 => [6, 24, 42],
        9 => [6, 26, 46],
        10 => [6, 28, 50],
    ];

    /**
     * Return the module matrix. true is a dark module, false is light.
     *
     * @return array<int, array<int, bool>>
     */
    public static function matrix(string $text, ?int $maskOnly = null): array
    {
        $bytes = array_values(unpack('C*', $text) ?: []);
        $version = self::chooseVersion(count($bytes));
        [$ecPerBlock, $groups] = self::BLOCKS_M[$version];

        $dataCodewords = 0;
        foreach ($groups as [$count, $length]) {
            $dataCodewords += $count * $length;
        }

        $codewords = self::codewords($bytes, $version, $dataCodewords, $ecPerBlock, $groups);
        $size = 4 * $version + 17;

        $modules = array_fill(0, $size, array_fill(0, $size, false));
        $function = array_fill(0, $size, array_fill(0, $size, false));

        self::drawPatterns($modules, $function, $version, $size);
        self::placeData($modules, $function, $version, $size, $codewords);

        $best = null;
        $bestPenalty = PHP_INT_MAX;
        $masks = $maskOnly === null ? range(0, 7) : [$maskOnly];
        foreach ($masks as $mask) {
            $candidate = $modules;
            self::applyMask($candidate, $function, $mask, $size);
            self::drawFormat($candidate, $mask, $size);
            $penalty = self::penalty($candidate, $size);
            if ($penalty < $bestPenalty) {
                $bestPenalty = $penalty;
                $best = $candidate;
            }
        }

        return $best ?? $modules;
    }

    /**
     * Draw the matrix as one SVG path, with a quiet zone of four modules.
     */
    public static function svg(string $text, int $moduleSize = 4, string $class = ''): string
    {
        $matrix = self::matrix($text);
        $size = count($matrix);
        $quiet = 4;
        $total = ($size + 2 * $quiet) * $moduleSize;

        $path = '';
        for ($row = 0; $row < $size; $row++) {
            for ($col = 0; $col < $size; $col++) {
                if ($matrix[$row][$col]) {
                    $x = ($col + $quiet) * $moduleSize;
                    $y = ($row + $quiet) * $moduleSize;
                    $path .= 'M'.$x.' '.$y.'h'.$moduleSize.'v'.$moduleSize.'h-'.$moduleSize.'z';
                }
            }
        }

        $classAttribute = $class !== '' ? ' class="'.e($class).'"' : '';

        return '<svg'.$classAttribute.' xmlns="http://www.w3.org/2000/svg" width="'.$total.'" height="'.$total
            .'" viewBox="0 0 '.$total.' '.$total.'" role="img" aria-label="Parcel QR code">'
            .'<rect width="'.$total.'" height="'.$total.'" fill="#ffffff"/>'
            .'<path d="'.$path.'" fill="#000000"/></svg>';
    }

    private static function chooseVersion(int $byteCount): int
    {
        foreach (self::BLOCKS_M as $version => [$_, $groups]) {
            $dataCodewords = 0;
            foreach ($groups as [$count, $length]) {
                $dataCodewords += $count * $length;
            }
            $countBits = $version < 10 ? 8 : 16;
            $capacity = intdiv($dataCodewords * 8 - 4 - $countBits, 8);
            if ($byteCount <= $capacity) {
                return $version;
            }
        }

        throw new \InvalidArgumentException('The QR payload is too long for this encoder (106 bytes at most).');
    }

    /**
     * @param  array<int, int>  $bytes
     * @param  array<int, array{0: int, 1: int}>  $groups
     * @return array<int, int>
     */
    private static function codewords(array $bytes, int $version, int $dataCodewords, int $ecPerBlock, array $groups): array
    {
        $countBits = $version < 10 ? 8 : 16;
        $bits = '0100';
        $bits .= str_pad(decbin(count($bytes)), $countBits, '0', STR_PAD_LEFT);
        foreach ($bytes as $byte) {
            $bits .= str_pad(decbin($byte), 8, '0', STR_PAD_LEFT);
        }

        $capacity = $dataCodewords * 8;
        $bits .= str_repeat('0', min(4, $capacity - strlen($bits)));
        if (strlen($bits) % 8 !== 0) {
            $bits .= str_repeat('0', 8 - strlen($bits) % 8);
        }

        $data = [];
        for ($i = 0; $i < strlen($bits); $i += 8) {
            $data[] = bindec(substr($bits, $i, 8));
        }
        $pads = [0xEC, 0x11];
        $padIndex = 0;
        while (count($data) < $dataCodewords) {
            $data[] = $pads[$padIndex % 2];
            $padIndex++;
        }

        $blocks = [];
        $offset = 0;
        foreach ($groups as [$count, $length]) {
            for ($b = 0; $b < $count; $b++) {
                $blockData = array_slice($data, $offset, $length);
                $offset += $length;
                $blocks[] = ['data' => $blockData, 'ec' => self::errorCorrection($blockData, $ecPerBlock)];
            }
        }

        $result = [];
        $maxData = 0;
        foreach ($blocks as $block) {
            $maxData = max($maxData, count($block['data']));
        }
        for ($i = 0; $i < $maxData; $i++) {
            foreach ($blocks as $block) {
                if (isset($block['data'][$i])) {
                    $result[] = $block['data'][$i];
                }
            }
        }
        for ($i = 0; $i < $ecPerBlock; $i++) {
            foreach ($blocks as $block) {
                $result[] = $block['ec'][$i];
            }
        }

        return $result;
    }

    /**
     * @param  array<int, int>  $data
     * @return array<int, int>
     */
    private static function errorCorrection(array $data, int $ecLength): array
    {
        // Drop the leading 1 of the generator polynomial, so the remaining
        // coefficients line up with the remainder registers.
        $generator = array_slice(self::generator($ecLength), 1);
        $remainder = array_fill(0, $ecLength, 0);

        foreach ($data as $byte) {
            $factor = $byte ^ $remainder[0];
            array_shift($remainder);
            $remainder[] = 0;
            foreach ($generator as $index => $coefficient) {
                $remainder[$index] ^= self::multiply($coefficient, $factor);
            }
        }

        return $remainder;
    }

    /**
     * @return array<int, int>
     */
    private static function generator(int $degree): array
    {
        $result = [1];
        for ($i = 0; $i < $degree; $i++) {
            $next = array_fill(0, count($result) + 1, 0);
            foreach ($result as $index => $coefficient) {
                $next[$index] ^= $coefficient;
                $next[$index + 1] ^= self::multiply($coefficient, self::exp($i));
            }
            $result = $next;
        }

        return $result;
    }

    private static function exp(int $power): int
    {
        $value = 1;
        for ($i = 0; $i < $power; $i++) {
            $value <<= 1;
            if ($value & 0x100) {
                $value ^= 0x11D;
            }
        }

        return $value & 0xFF;
    }

    private static function multiply(int $a, int $b): int
    {
        $result = 0;
        while ($b > 0) {
            if ($b & 1) {
                $result ^= $a;
            }
            $b >>= 1;
            $a <<= 1;
            if ($a & 0x100) {
                $a ^= 0x11D;
            }
        }

        return $result & 0xFF;
    }

    /**
     * @param  array<int, array<int, bool>>  $modules
     * @param  array<int, array<int, bool>>  $function
     */
    private static function drawPatterns(array &$modules, array &$function, int $version, int $size): void
    {
        foreach ([[0, 0], [$size - 7, 0], [0, $size - 7]] as [$row, $col]) {
            for ($dr = -1; $dr <= 7; $dr++) {
                for ($dc = -1; $dc <= 7; $dc++) {
                    $r = $row + $dr;
                    $c = $col + $dc;
                    if ($r < 0 || $r >= $size || $c < 0 || $c >= $size) {
                        continue;
                    }
                    $inside = $dr >= 0 && $dr <= 6 && $dc >= 0 && $dc <= 6;
                    $dark = $inside && (
                        $dr === 0 || $dr === 6 || $dc === 0 || $dc === 6
                        || ($dr >= 2 && $dr <= 4 && $dc >= 2 && $dc <= 4)
                    );
                    $modules[$r][$c] = $dark;
                    $function[$r][$c] = true;
                }
            }
        }

        for ($i = 8; $i < $size - 8; $i++) {
            if (! $function[6][$i]) {
                $modules[6][$i] = $i % 2 === 0;
                $function[6][$i] = true;
            }
            if (! $function[$i][6]) {
                $modules[$i][6] = $i % 2 === 0;
                $function[$i][6] = true;
            }
        }

        $positions = self::ALIGNMENT[$version];
        $last = count($positions) - 1;
        foreach ($positions as $i => $row) {
            foreach ($positions as $j => $col) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $last) || ($i === $last && $j === 0)) {
                    continue;
                }
                for ($dr = -2; $dr <= 2; $dr++) {
                    for ($dc = -2; $dc <= 2; $dc++) {
                        $dark = max(abs($dr), abs($dc)) !== 1;
                        $modules[$row + $dr][$col + $dc] = $dark;
                        $function[$row + $dr][$col + $dc] = true;
                    }
                }
            }
        }

        // Format information areas, filled later.
        for ($i = 0; $i <= 8; $i++) {
            if (! $function[8][$i]) {
                $function[8][$i] = true;
            }
            if (! $function[$i][8]) {
                $function[$i][8] = true;
            }
        }
        for ($i = 0; $i < 8; $i++) {
            $function[8][$size - 1 - $i] = true;
            $function[$size - 1 - $i][8] = true;
        }

        $modules[$size - 8][8] = true;
        $function[$size - 8][8] = true;

        if ($version >= 7) {
            for ($i = 0; $i < 18; $i++) {
                $a = $size - 11 + $i % 3;
                $b = intdiv($i, 3);
                $function[$b][$a] = true;
                $function[$a][$b] = true;
            }
        }
    }

    /**
     * @param  array<int, array<int, bool>>  $modules
     * @param  array<int, array<int, bool>>  $function
     * @param  array<int, int>  $codewords
     */
    private static function placeData(array &$modules, array &$function, int $version, int $size, array $codewords): void
    {
        $bits = [];
        foreach ($codewords as $codeword) {
            for ($i = 7; $i >= 0; $i--) {
                $bits[] = ($codeword >> $i) & 1;
            }
        }

        $index = 0;
        $total = count($bits);

        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            $upward = (($right + 1) & 2) === 0;
            for ($vert = 0; $vert < $size; $vert++) {
                for ($j = 0; $j < 2; $j++) {
                    $col = $right - $j;
                    $row = $upward ? $size - 1 - $vert : $vert;
                    if ($function[$row][$col]) {
                        continue;
                    }
                    $modules[$row][$col] = $index < $total ? ($bits[$index] === 1) : false;
                    $index++;
                }
            }
        }
    }

    /**
     * @param  array<int, array<int, bool>>  $modules
     * @param  array<int, array<int, bool>>  $function
     */
    private static function applyMask(array &$modules, array $function, int $mask, int $size): void
    {
        for ($row = 0; $row < $size; $row++) {
            for ($col = 0; $col < $size; $col++) {
                if ($function[$row][$col]) {
                    continue;
                }
                $invert = match ($mask) {
                    0 => ($row + $col) % 2 === 0,
                    1 => $row % 2 === 0,
                    2 => $col % 3 === 0,
                    3 => ($row + $col) % 3 === 0,
                    4 => (intdiv($row, 2) + intdiv($col, 3)) % 2 === 0,
                    5 => ($row * $col) % 2 + ($row * $col) % 3 === 0,
                    6 => ((($row * $col) % 2 + ($row * $col) % 3) % 2) === 0,
                    default => ((($row + $col) % 2 + ($row * $col) % 3) % 2) === 0,
                };
                if ($invert) {
                    $modules[$row][$col] = ! $modules[$row][$col];
                }
            }
        }
    }

    /**
     * @param  array<int, array<int, bool>>  $modules
     */
    private static function drawFormat(array &$modules, int $mask, int $size): void
    {
        // Error correction level M is the two bits 00.
        $data = ($mask === 0 ? 0 : $mask) | 0b00000;
        $remainder = $data << 10;
        for ($i = 14; $i >= 10; $i--) {
            if (($remainder >> $i) & 1) {
                $remainder ^= 0x537 << ($i - 10);
            }
        }
        $bits = (($data << 10) | $remainder) ^ 0x5412;

        for ($i = 0; $i < 15; $i++) {
            $bit = (($bits >> $i) & 1) === 1;

            // First copy, down the left side and across the top.
            if ($i < 6) {
                $modules[$i][8] = $bit;
            } elseif ($i < 8) {
                $modules[$i + 1][8] = $bit;
            } else {
                $modules[$size - 15 + $i][8] = $bit;
            }

            // Second copy, across the top and down the right side.
            if ($i < 8) {
                $modules[8][$size - 1 - $i] = $bit;
            } elseif ($i === 8) {
                $modules[8][7] = $bit;
            } else {
                $modules[8][14 - $i] = $bit;
            }
        }
        $modules[$size - 8][8] = true;
    }

    /**
     * @param  array<int, array<int, bool>>  $modules
     */
    private static function penalty(array $modules, int $size): int
    {
        $score = 0;

        for ($row = 0; $row < $size; $row++) {
            $runColor = $modules[$row][0];
            $runLength = 1;
            for ($col = 1; $col < $size; $col++) {
                if ($modules[$row][$col] === $runColor) {
                    $runLength++;
                } else {
                    if ($runLength >= 5) {
                        $score += 3 + ($runLength - 5);
                    }
                    $runColor = $modules[$row][$col];
                    $runLength = 1;
                }
            }
            if ($runLength >= 5) {
                $score += 3 + ($runLength - 5);
            }
        }

        for ($col = 0; $col < $size; $col++) {
            $runColor = $modules[0][$col];
            $runLength = 1;
            for ($row = 1; $row < $size; $row++) {
                if ($modules[$row][$col] === $runColor) {
                    $runLength++;
                } else {
                    if ($runLength >= 5) {
                        $score += 3 + ($runLength - 5);
                    }
                    $runColor = $modules[$row][$col];
                    $runLength = 1;
                }
            }
            if ($runLength >= 5) {
                $score += 3 + ($runLength - 5);
            }
        }

        for ($row = 0; $row < $size - 1; $row++) {
            for ($col = 0; $col < $size - 1; $col++) {
                $value = $modules[$row][$col];
                if ($modules[$row][$col + 1] === $value
                    && $modules[$row + 1][$col] === $value
                    && $modules[$row + 1][$col + 1] === $value) {
                    $score += 3;
                }
            }
        }

        $pattern = [true, false, true, true, true, false, true, false, false, false, false];
        $reverse = array_reverse($pattern);
        for ($row = 0; $row < $size; $row++) {
            for ($col = 0; $col <= $size - 11; $col++) {
                $window = [];
                for ($k = 0; $k < 11; $k++) {
                    $window[] = $modules[$row][$col + $k];
                }
                if ($window === $pattern || $window === $reverse) {
                    $score += 40;
                }
            }
        }
        for ($col = 0; $col < $size; $col++) {
            for ($row = 0; $row <= $size - 11; $row++) {
                $window = [];
                for ($k = 0; $k < 11; $k++) {
                    $window[] = $modules[$row + $k][$col];
                }
                if ($window === $pattern || $window === $reverse) {
                    $score += 40;
                }
            }
        }

        $dark = 0;
        foreach ($modules as $row) {
            $dark += count(array_filter($row));
        }
        $total = $size * $size;
        $score += (int) (10 * floor(abs($dark * 100 / $total - 50) / 5));

        return $score;
    }
}
