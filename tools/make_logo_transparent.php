<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

ini_set('memory_limit', '2048M');
@set_time_limit(600);

$path = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'LOGO.png';

if (!file_exists($path)) {
    fwrite(STDERR, "ERROR: Logo not found at $path\n");
    exit(1);
}

if (!extension_loaded('gd')) {
    fwrite(STDERR, "ERROR: PHP GD extension not loaded.\n");
    exit(2);
}

$src = @imagecreatefrompng($path);
if (!$src) {
    fwrite(STDERR, "ERROR: Could not decode PNG.\n");
    exit(3);
}

$w = imagesx($src);
$h = imagesy($src);

// Read source pixels (RGB, ignore any original alpha we may have just written)
$srcPx = [];
for ($y = 0; $y < $h; $y++) {
    $row = [];
    for ($x = 0; $x < $w; $x++) {
        $c = @imagecolorat($src, $x, $y);
        $row[] = [($c >> 16) & 0xFF, ($c >> 8) & 0xFF, $c & 0xFF];
    }
    $srcPx[] = $row;
}

/*
 * Flood-fill "is background" detection from the OUTER EDGES of the image
 * (the 4 corners + every perimeter pixel).
 * This correctly marks ONLY the outer white square canvas as transparent,
 * leaving the intentional white rings / bands INSIDE the gear untouched.
 */
$tol = 22;          // tolerance for "close enough to canvas white"
$visited = array_fill(0, $h, array_fill(0, $w, false));
$isBg    = array_fill(0, $h, array_fill(0, $w, false));

// Reference white = pixel at (0,0) (the canvas corner)
$ref = $srcPx[0][0];
$refR = $ref[0]; $refG = $ref[1]; $refB = $ref[2];

$isNearRef = static function (int $r, int $g, int $b) use ($refR, $refG, $refB, $tol): bool {
    return (abs($r - $refR) <= $tol)
        && (abs($g - $refG) <= $tol)
        && (abs($b - $refB) <= $tol);
};

// Seed with every perimeter pixel (covers top+bottom rows and left+right columns)
$stack = [];
for ($x = 0; $x < $w; $x++) {
    if (!$visited[0][$x]    && $isNearRef($srcPx[0][$x][0],    $srcPx[0][$x][1],    $srcPx[0][$x][2]))    { $stack[] = [$x, 0]; }
    if (!$visited[$h-1][$x] && $isNearRef($srcPx[$h-1][$x][0], $srcPx[$h-1][$x][1], $srcPx[$h-1][$x][2])) { $stack[] = [$x, $h-1]; }
}
for ($y = 0; $y < $h; $y++) {
    if (!$visited[$y][0]    && $isNearRef($srcPx[$y][0][0],    $srcPx[$y][0][1],    $srcPx[$y][0][2]))    { $stack[] = [0, $y]; }
    if (!$visited[$y][$w-1] && $isNearRef($srcPx[$y][$w-1][0], $srcPx[$y][$w-1][1], $srcPx[$y][$w-1][2])) { $stack[] = [$w-1, $y]; }
}

// 4-connected flood fill (doesn't leak diagonally inside anti-aliased gear edges)
while (!empty($stack)) {
    [$x, $y] = array_pop($stack);
    if ($x < 0 || $x >= $w || $y < 0 || $y >= $h) continue;
    if ($visited[$y][$x]) continue;
    [$r, $g, $b] = $srcPx[$y][$x];
    if (!$isNearRef($r, $g, $b)) continue;

    $visited[$y][$x] = true;
    $isBg[$y][$x]    = true;

    $stack[] = [$x + 1, $y];
    $stack[] = [$x - 1, $y];
    $stack[] = [$x, $y + 1];
    $stack[] = [$x, $y - 1];
}

// Build true-color + alpha output
$out = imagecreatetruecolor($w, $h);
imagealphablending($out, false);
imagesavealpha($out, true);
$transparent = imagecolorallocatealpha($out, 0, 0, 0, 127);
imagefill($out, 0, 0, $transparent);

for ($y = 0; $y < $h; $y++) {
    for ($x = 0; $x < $w; $x++) {
        if ($isBg[$y][$x]) {
            imagesetpixel($out, $x, $y, $transparent);
        } else {
            [$r, $g, $b] = $srcPx[$y][$x];
            $col = imagecolorallocatealpha($out, $r, $g, $b, 0);
            imagesetpixel($out, $x, $y, $col);
            imagecolordeallocate($out, $col);
        }
    }
}

imagealphablending($out, false);
imagesavealpha($out, true);

$ok = imagepng($out, $path, 6);
$countBg = 0;
for ($y = 0; $y < $h; $y++) $countBg += array_sum($isBg[$y]);
$countTot = $w * $h;

imagedestroy($src);
imagedestroy($out);

if (!$ok) {
    fwrite(STDERR, "ERROR: Could not write output PNG.\n");
    exit(4);
}

$size = filesize($path);
echo "OK  — LOGO.png outer-canvas converted to real PNG alpha\n";
echo "path    : $path\n";
echo "dims    : {$w}x{$h}\n";
echo "size    : {$size} bytes\n";
echo "tol     : ±{$tol} color match vs corner ref ({$refR},{$refG},{$refB})\n";
echo "alpha px: {$countBg} / {$countTot} (canvas bg pixels)\n";
echo "note    : flood-fill from edges → internal white design rings are preserved opaque\n";
