<?php
// ── Fully Self-Contained QR Code Generator ───────────────────
// Pure PHP + GD only — zero external files, zero internet
// Based on QR spec ISO/IEC 18004, supports up to ~150 chars
// Usage: generate-qr.php?data=YOUR_DATA&size=220

$data = $_GET['data'] ?? '';
$size = max(100, min(500, (int)($_GET['size'] ?? 200)));
if (!$data) { http_response_code(400); exit('No data'); }

// ── QR Encoding (Version 3, Error Correction L, Byte Mode) ───

function qr_encode(string $data): array {
    // --- Galois Field GF(256) for Reed-Solomon ---
    $gfExp = array_fill(0, 512, 0);
    $gfLog = array_fill(0, 256, 0);
    $x = 1;
    for ($i = 0; $i < 255; $i++) {
        $gfExp[$i] = $x;
        $gfLog[$x] = $i;
        $x <<= 1;
        if ($x & 0x100) $x ^= 0x11d;
    }
    for ($i = 255; $i < 512; $i++) $gfExp[$i] = $gfExp[$i - 255];

    $gfMul = function($x, $y) use ($gfExp, $gfLog) {
        if ($x === 0 || $y === 0) return 0;
        return $gfExp[($gfLog[$x] + $gfLog[$y]) % 255];
    };

    $rsGen = function(int $n) use ($gfMul, $gfExp): array {
        $g = [1];
        for ($i = 0; $i < $n; $i++) {
            $ng = array_fill(0, count($g) + 1, 0);
            $ai = $gfExp[$i];
            foreach ($g as $j => $v) {
                $ng[$j] ^= $v;
                $ng[$j+1] ^= $gfMul($v, $ai);
            }
            $g = $ng;
        }
        return $g;
    };

    $rsEncode = function(array $msg, int $n) use ($gfMul, $rsGen): array {
        $gen = $rsGen($n);
        $out = array_merge($msg, array_fill(0, $n, 0));
        for ($i = 0; $i < count($msg); $i++) {
            $c = $out[$i];
            if ($c !== 0) foreach ($gen as $j => $v) $out[$i+$j] ^= $gfMul($v, $c);
        }
        return array_slice($out, count($msg));
    };

    // Choose version based on data length (byte mode, EC=L)
    $len = strlen($data);
    if      ($len <= 17)  { $ver = 1; $ecCount = 7;  $blocks = [[19, 7]]; }
    elseif  ($len <= 32)  { $ver = 2; $ecCount = 10; $blocks = [[34, 10]]; }
    elseif  ($len <= 53)  { $ver = 3; $ecCount = 15; $blocks = [[55, 15]]; }
    elseif  ($len <= 78)  { $ver = 4; $ecCount = 20; $blocks = [[80, 20]]; }
    elseif  ($len <= 106) { $ver = 5; $ecCount = 26; $blocks = [[108, 26]]; }
    else                  { $ver = 6; $ecCount = 18; $blocks = [[68,18],[68,18]]; }

    $size = 17 + 4 * $ver;

    // Build data bitstream
    $bits = '';
    $bits .= '0100'; // byte mode
    $bits .= sprintf('%08b', $len); // char count
    foreach (str_split($data) as $c) $bits .= sprintf('%08b', ord($c));
    // Terminator
    $bits .= '0000';
    // Pad to byte boundary
    while (strlen($bits) % 8) $bits .= '0';
    // Pad bytes
    $padBytes = ['11101100','00010001'];
    $dataCapacity = array_sum(array_map(fn($b) => $b[0] - $b[1], $blocks)) * 8;
    $pi = 0;
    while (strlen($bits) < $dataCapacity) { $bits .= $padBytes[$pi++ % 2]; }

    // Split bits into bytes
    $dataBytes = [];
    for ($i = 0; $i < strlen($bits); $i += 8) $dataBytes[] = bindec(substr($bits, $i, 8));

    // RS error correction
    $allBytes = [];
    $offset = 0;
    foreach ($blocks as [$total, $ecCount2]) {
        $msgLen = $total - $ecCount2;
        $msg = array_slice($dataBytes, $offset, $msgLen);
        $ec  = $rsEncode($msg, $ecCount2);
        $allBytes[] = array_merge($msg, $ec);
        $offset += $msgLen;
    }

    // Interleave if multiple blocks
    $finalBytes = [];
    $maxData = max(array_map(fn($b) => $b[0] - $b[1], $blocks));
    for ($i = 0; $i < $maxData; $i++)
        foreach ($allBytes as $b)
            if ($i < count($b) - $ecCount) $finalBytes[] = $b[$i];
    for ($i = 0; $i < $ecCount; $i++)
        foreach ($allBytes as $b)
            $finalBytes[] = $b[count($b) - $ecCount + $i];

    // Final bitstream
    $finalBits = '';
    foreach ($finalBytes as $byte) $finalBits .= sprintf('%08b', $byte);
    // Remainder bits
    $remBits = [0,7,7,7,7,7,0,0,0,0,0,0,0,3,3,0,0,0,0,0,0,0,0,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1];
    $finalBits .= str_repeat('0', $remBits[$ver] ?? 0);

    // ── Build QR matrix ──────────────────────────────────────
    $mat = array_fill(0, $size, array_fill(0, $size, -1)); // -1=unfilled
    $isFunc = array_fill(0, $size, array_fill(0, $size, false));

    $setFn = function(int $r, int $c, int $v) use (&$mat, &$isFunc, $size) {
        if ($r >= 0 && $r < $size && $c >= 0 && $c < $size) {
            $mat[$r][$c] = $v;
            $isFunc[$r][$c] = true;
        }
    };

    // Finder patterns
    foreach ([[0,0],[$size-7,0],[0,$size-7]] as [$dr,$dc]) {
        for ($r = 0; $r < 7; $r++) for ($c = 0; $c < 7; $c++) {
            $v = ($r===0||$r===6||$c===0||$c===6) ? 1 : ($r>=2&&$r<=4&&$c>=2&&$c<=4 ? 1 : 0);
            $setFn($dr+$r, $dc+$c, $v);
        }
        // Separator
        for ($i = -1; $i <= 7; $i++) {
            $setFn($dr-1, $dc+$i, 0); $setFn($dr+7, $dc+$i, 0);
            $setFn($dr+$i, $dc-1, 0); $setFn($dr+$i, $dc+7, 0);
        }
    }

    // Timing patterns
    for ($i = 8; $i < $size - 8; $i++) {
        $setFn(6, $i, $i%2===0?1:0);
        $setFn($i, 6, $i%2===0?1:0);
    }

    // Dark module
    $setFn(4*$ver+9, 8, 1);

    // Format info (mask pattern 0, EC level L = 01)
    // Precomputed for mask 0, ECL L
    $fmtBits = [1,1,0,1,0,1,0,1,0,0,0,1,0,0,1,0]; // format string
    $fmtPos = [[8,0],[8,1],[8,2],[8,3],[8,4],[8,5],[8,7],[8,8],
               [7,8],[5,8],[4,8],[3,8],[2,8],[1,8],[0,8]];
    $fmtPos2 = [[$size-1,8],[$size-2,8],[$size-3,8],[$size-4,8],[$size-5,8],
                [$size-6,8],[$size-7,8],[8,$size-8],[8,$size-7],[8,$size-6],
                [8,$size-5],[8,$size-4],[8,$size-3],[8,$size-2],[8,$size-1]];
    foreach ($fmtPos as $k => [$r,$c]) $setFn($r, $c, $fmtBits[$k]);
    foreach ($fmtPos2 as $k => [$r,$c]) $setFn($r, $c, $fmtBits[$k]);

    // Place data bits (zigzag)
    $bi = 0; $bitLen = strlen($finalBits);
    $cols = [];
    for ($c = $size-1; $c >= 1; $c -= 2) { if ($c === 6) $c--; $cols[] = $c; }
    $goUp = true;
    foreach ($cols as $colRight) {
        $rows = $goUp ? range($size-1, 0, -1) : range(0, $size-1);
        foreach ($rows as $r) {
            foreach ([$colRight, $colRight-1] as $c) {
                if (!$isFunc[$r][$c] && $bi < $bitLen) {
                    $bit = (int)$finalBits[$bi++];
                    // Mask pattern 0: (r+c) % 2 == 0
                    if (($r + $c) % 2 === 0) $bit ^= 1;
                    $mat[$r][$c] = $bit;
                }
            }
        }
        $goUp = !$goUp;
    }

    // Fill remaining unfilled with 0
    for ($r = 0; $r < $size; $r++) for ($c = 0; $c < $size; $c++)
        if ($mat[$r][$c] === -1) $mat[$r][$c] = 0;

    return ['matrix' => $mat, 'size' => $size];
}

// ── Render to PNG with GD ─────────────────────────────────────
$qr      = qr_encode($data);
$matrix  = $qr['matrix'];
$qrSize  = $qr['size'];
$border  = 4; // quiet zone in modules
$mod     = max(2, (int)floor($size / ($qrSize + $border * 2)));
$imgSize = ($qrSize + $border * 2) * $mod;

$img   = imagecreatetruecolor($imgSize, $imgSize);
$white = imagecolorallocate($img, 255, 255, 255);
$black = imagecolorallocate($img, 0, 0, 0);
imagefill($img, 0, 0, $white);

for ($r = 0; $r < $qrSize; $r++) {
    for ($c = 0; $c < $qrSize; $c++) {
        if ($matrix[$r][$c] === 1) {
            $x = ($c + $border) * $mod;
            $y = ($r + $border) * $mod;
            imagefilledrectangle($img, $x, $y, $x+$mod-1, $y+$mod-1, $black);
        }
    }
}

header('Content-Type: image/png');
header('Cache-Control: public, max-age=86400');
imagepng($img);
imagedestroy($img);
