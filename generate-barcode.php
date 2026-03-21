<?php
// ── Local Barcode Generator (Code128) ────────────────────────
// Pure PHP — no internet, no composer
// Usage: generate-barcode.php?text=SERIAL123&height=60&scale=3
// Returns: PNG image

$text   = $_GET['text']   ?? '';
$height = max(20, min(200, (int)($_GET['height'] ?? 60)));
$scale  = max(1,  min(5,   (int)($_GET['scale']  ?? 3)));
$showTxt = isset($_GET['notext']) ? false : true;

if (!$text) { http_response_code(400); exit('No text'); }

header('Content-Type: image/png');
header('Cache-Control: public, max-age=86400');

// ── Code128B encoder (pure math, no lib) ─────────────────────
// Code128 charset B covers ASCII 32-127
function code128_encode(string $text): array {
    $bars = [];
    // Start B = 104
    $checksum = 104;
    $pos = 1;
    $chars = [104]; // start B

    foreach (str_split($text) as $ch) {
        $v = ord($ch) - 32;
        if ($v < 0 || $v > 95) $v = 0; // replace invalid
        $chars[] = $v;
        $checksum += $v * $pos;
        $pos++;
    }
    $chars[] = $checksum % 103; // check char
    $chars[] = 106;              // stop char

    // Code128 bar widths table (11 modules each, stop=13)
    $table = [
        '11011001100','11001101100','11001100110','10010011000','10010001100',
        '10001001100','10011001000','10011000100','10001100100','11001001000',
        '11001000100','11000100100','10110011100','10011011100','10011001110',
        '10111001100','10011101100','10011100110','11001110010','11001011100',
        '11001001110','11011100100','11001110100','11101101110','11101001100',
        '11100101100','11100100110','11101100100','11100110100','11100110010',
        '11011011000','11011000110','11000110110','10100011000','10001011000',
        '10001000110','10110001000','10001101000','10001100010','11010001000',
        '11000101000','11000100010','10110111000','10110001110','10001101110',
        '10111011000','10111000110','10001110110','11101110110','11010001110',
        '11000101110','11011101000','11011100010','11011101110','11101011000',
        '11101000110','11100010110','11101101000','11101100010','11100011010',
        '11101111010','11001000010','11110001010','10100110000','10100001100',
        '10010110000','10010000110','10000101100','10000100110','10110010000',
        '10110000100','10011010000','10011000010','10000110100','10000110010',
        '11000010010','11001010000','11110111010','11000010100','10001111010',
        '10100111100','10010111100','10010011110','10111100100','10011110100',
        '10011110010','11110100100','11110010100','11110010010','11011011110',
        '11011110110','11110110110','10101111000','10100011110','10001011110',
        '10111101000','10111100010','11110101000','11110100010','10111011110',
        '10111101110','11101011110','11110101110',
        '11010000100','11010010000','11010011100','1100011101011', // 103,104,105,stop
    ];

    $bits = '10'; // quiet zone start (narrow)
    foreach ($chars as $i => $c) {
        $pattern = $table[$c] ?? '11011001100';
        $bits .= $pattern;
    }
    $bits .= '11'; // end quiet

    return str_split($bits);
}

$modules = code128_encode($text);
$barW    = count($modules) * $scale;
$padX    = 10 * $scale;
$fontH   = $showTxt ? 14 : 0;
$imgW    = $barW + $padX * 2;
$imgH    = $height + $fontH + 8;

$img   = imagecreatetruecolor($imgW, $imgH);
$white = imagecolorallocate($img, 255, 255, 255);
$black = imagecolorallocate($img, 0, 0, 0);
imagefill($img, 0, 0, $white);

// Draw bars
$x = $padX;
foreach ($modules as $bit) {
    $color = ($bit === '1') ? $black : $white;
    imagefilledrectangle($img, $x, 4, $x + $scale - 1, 4 + $height - 1, $color);
    $x += $scale;
}

// Draw text below
if ($showTxt) {
    $tx = (int)(($imgW - strlen($text) * 6) / 2);
    imagestring($img, 2, $tx, 4 + $height + 2, $text, $black);
}

imagepng($img);
imagedestroy($img);
