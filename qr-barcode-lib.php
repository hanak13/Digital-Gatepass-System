<?php
// == QR + Barcode Library ==
// Call these functions directly - returns base64 data URI
// No headers sent, no exit, no $_GET - safe to include anywhere
//
// Usage:
//   $src = qr_generate_base64('ABEX26020009', 150);
//   $src = barcode_generate_base64('ABEX26020009', 3, 60);
//   echo '<img src="' . $src . '">'

// == QR Code Generator ==
function qr_generate_base64(string $data, int $size = 200): string {
    $matrix = _qr_build_matrix($data);
    if (!$matrix) return '';

    $qrSize = count($matrix);
    $border  = 4;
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

    ob_start();
    imagepng($img);
    $png = ob_get_clean();
    imagedestroy($img);
    return 'data:image/png;base64,' . base64_encode($png);
}

function _qr_build_matrix(string $data): ?array {
    $gfExp = array_fill(0, 512, 0);
    $gfLog = array_fill(0, 256, 0);
    $x = 1;
    for ($i = 0; $i < 255; $i++) {
        $gfExp[$i] = $x; $gfLog[$x] = $i;
        $x <<= 1; if ($x & 0x100) $x ^= 0x11d;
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
            foreach ($g as $j => $v) { $ng[$j] ^= $v; $ng[$j+1] ^= $gfMul($v, $ai); }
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

    $len = strlen($data);
    if      ($len <= 17)  { $ver=1; $ecC=7;  $blk=[[19,7]]; }
    elseif  ($len <= 32)  { $ver=2; $ecC=10; $blk=[[34,10]]; }
    elseif  ($len <= 53)  { $ver=3; $ecC=15; $blk=[[55,15]]; }
    elseif  ($len <= 78)  { $ver=4; $ecC=20; $blk=[[80,20]]; }
    elseif  ($len <= 106) { $ver=5; $ecC=26; $blk=[[108,26]]; }
    else                  { $ver=6; $ecC=18; $blk=[[68,18],[68,18]]; }

    $sz = 17 + 4 * $ver;
    $mat = array_fill(0, $sz, array_fill(0, $sz, -1));
    $isF = array_fill(0, $sz, array_fill(0, $sz, false));

    $set = function(int $r, int $c, int $v) use (&$mat, &$isF, $sz) {
        if ($r>=0&&$r<$sz&&$c>=0&&$c<$sz) { $mat[$r][$c]=$v; $isF[$r][$c]=true; }
    };

    foreach ([[0,0],[$sz-7,0],[0,$sz-7]] as [$dr,$dc]) {
        for ($r=0;$r<7;$r++) for ($c=0;$c<7;$c++) {
            $v=($r===0||$r===6||$c===0||$c===6)?1:($r>=2&&$r<=4&&$c>=2&&$c<=4?1:0);
            $set($dr+$r,$dc+$c,$v);
        }
        for ($i=-1;$i<=7;$i++) { $set($dr-1,$dc+$i,0);$set($dr+7,$dc+$i,0);$set($dr+$i,$dc-1,0);$set($dr+$i,$dc+7,0); }
    }
    for ($i=8;$i<$sz-8;$i++) { $set(6,$i,$i%2===0?1:0); $set($i,6,$i%2===0?1:0); }
    $set(4*$ver+9,8,1);

    $fmt=[1,1,0,1,0,1,0,1,0,0,0,1,0,0,1,0];
    $fp=[  [8,0],[8,1],[8,2],[8,3],[8,4],[8,5],[8,7],[8,8],[7,8],[5,8],[4,8],[3,8],[2,8],[1,8],[0,8]];
    $fp2=[[$sz-1,8],[$sz-2,8],[$sz-3,8],[$sz-4,8],[$sz-5,8],[$sz-6,8],[$sz-7,8],
           [8,$sz-8],[8,$sz-7],[8,$sz-6],[8,$sz-5],[8,$sz-4],[8,$sz-3],[8,$sz-2],[8,$sz-1]];
    foreach ($fp  as $k=>[$r,$c]) $set($r,$c,$fmt[$k]);
    foreach ($fp2 as $k=>[$r,$c]) $set($r,$c,$fmt[$k]);

    $bits='';
    $bits.='0100'.sprintf('%08b',$len);
    foreach (str_split($data) as $ch) $bits.=sprintf('%08b',ord($ch));
    $bits.='0000';
    while(strlen($bits)%8) $bits.='0';
    $cap=array_sum(array_map(fn($b)=>$b[0]-$b[1],$blk))*8;
    $pi=0; $pads=['11101100','00010001'];
    while(strlen($bits)<$cap) $bits.=$pads[$pi++%2];

    $dBytes=[];
    for($i=0;$i<strlen($bits);$i+=8) $dBytes[]=bindec(substr($bits,$i,8));

    $allB=[]; $off=0;
    foreach($blk as [$tot,$ec2]) {
        $mLen=$tot-$ec2; $msg=array_slice($dBytes,$off,$mLen);
        $allB[]=array_merge($msg,$rsEncode($msg,$ec2)); $off+=$mLen;
    }

    $final=[]; $maxD=max(array_map(fn($b)=>$b[0]-$b[1],$blk));
    for($i=0;$i<$maxD;$i++) foreach($allB as $b) if($i<count($b)-$ecC) $final[]=$b[$i];
    for($i=0;$i<$ecC;$i++)  foreach($allB as $b) $final[]=$b[count($b)-$ecC+$i];

    $fb=''; foreach($final as $byte) $fb.=sprintf('%08b',$byte);
    $rem=[0,7,7,7,7,7,0,0,0,0,0,0,0,3,3,0,0,0,0,0,0,0,0,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1];
    $fb.=str_repeat('0',$rem[$ver]??0);

    $bi=0; $fbl=strlen($fb);
    $cols=[];
    for($c=$sz-1;$c>=1;$c-=2){if($c===6)$c--;$cols[]=$c;}
    $goUp=true;
    foreach($cols as $cr){
        $rows=$goUp?range($sz-1,0,-1):range(0,$sz-1);
        foreach($rows as $r) foreach([$cr,$cr-1] as $c) {
            if(!$isF[$r][$c]&&$bi<$fbl){
                $bit=(int)$fb[$bi++];
                if(($r+$c)%2===0) $bit^=1;
                $mat[$r][$c]=$bit;
            }
        }
        $goUp=!$goUp;
    }
    for($r=0;$r<$sz;$r++) for($c=0;$c<$sz;$c++) if($mat[$r][$c]===-1) $mat[$r][$c]=0;
    return $mat;
}

// == Barcode Generator (Code128B) ==
function barcode_generate_base64(string $text, int $scale = 3, int $height = 60, bool $showText = true): string {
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
        '11010000100','11010010000','11010011100','1100011101011',
    ];

    $checksum = 104; $pos = 1; $chars = [104];
    foreach (str_split($text) as $ch) {
        $v = ord($ch) - 32;
        if ($v < 0 || $v > 95) $v = 0;
        $chars[] = $v; $checksum += $v * $pos++;
    }
    $chars[] = $checksum % 103;
    $chars[] = 106;

    $bits = '10';
    foreach ($chars as $c) $bits .= ($table[$c] ?? '11011001100');
    $bits .= '11';

    $modules = str_split($bits);
    $padX    = 10 * $scale;
    $fontH   = $showText ? 14 : 0;
    $imgW    = count($modules) * $scale + $padX * 2;
    $imgH    = $height + $fontH + 8;

    $img   = imagecreatetruecolor($imgW, $imgH);
    $white = imagecolorallocate($img, 255, 255, 255);
    $black = imagecolorallocate($img, 0, 0, 0);
    imagefill($img, 0, 0, $white);

    $x = $padX;
    foreach ($modules as $bit) {
        $col = ($bit === '1') ? $black : $white;
        imagefilledrectangle($img, $x, 4, $x+$scale-1, 4+$height-1, $col);
        $x += $scale;
    }
    if ($showText) {
        $tx = (int)(($imgW - strlen($text) * 6) / 2);
        imagestring($img, 2, $tx, 4+$height+2, $text, $black);
    }

    ob_start();
    imagepng($img);
    $png = ob_get_clean();
    imagedestroy($img);
    return 'data:image/png;base64,' . base64_encode($png);
}
