<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

ini_set('memory_limit', '2048M');
@set_time_limit(600);

$path = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'LOGO.png';

if (!file_exists($path)) { fwrite(STDERR, "Missing LOGO.png at $path\n"); exit(1); }
if (!extension_loaded('gd')) { fwrite(STDERR, "PHP GD not loaded\n"); exit(2); }

$src = @imagecreatefrompng($path);
if (!$src) { fwrite(STDERR, "Could not decode PNG\n"); exit(3); }

$w = imagesx($src); $h = imagesy($src);
$cx = $w / 2.0; $cy = $h / 2.0;

/*
 * GEAR SILHOUETTE OUTER RADIUS (from image center 450,450 in a 900×900 image):
 *   The gear is a 12-tooth cog whose tips reach out to r ≈ 425px. Any pixel INSIDE
 *   r = 435 is part of the logo; any transparent pixel in there is the corruption.
 *   (Pixels outside r = 440 remain the outer canvas → we'll make them fully
 *   transparent via flood-fill at the end.)
 */
$GEAR_INNER_RADIUS_SQ = 435.0 * 435.0;

$restored = 0;

for ($y = 0; $y < $h; $y++) {
    for ($x = 0; $x < $w; $x++) {
        $dx = $x - $cx;
        $dy = $y - $cy;
        $rSq = $dx*$dx + $dy*$dy;
        // Only care about pixels that are inside the gear shape
        if ($rSq > $GEAR_INNER_RADIUS_SQ) continue;

        $c = @imagecolorat($src, $x, $y);
        $a = ($c >> 24) & 0x7F;
        $r = ($c >> 16) & 0xFF;
        $g = ($c >> 8) & 0xFF;
        $b = $c & 0xFF;

        $isCorrupted = (
            // First-pass signature: transparent + stored as black 0,0,0
            ($a >= 125 && $r < 10 && $g < 10 && $b < 10)
            // OR: should-have-been opaque-white that was blown to translucent
            || ($a >= 120 && $r > 230 && $g > 230 && $b > 230)
        );

        if ($isCorrupted) {
            $white = imagecolorallocatealpha($src, 255, 255, 255, 0);
            imagesetpixel($src, $x, $y, $white);
            imagecolordeallocate($src, $white);
            $restored++;
        }
    }
}

/*
 * Second pass — flood-fill the OUTER CANVAS ONLY to alpha transparency
 * (perimeter → 4-connected, only touching pure-white / fully-transparent pixels).
 * This gives us the correct final result: gear interior opaque white bands
 * preserved, outer square canvas fully transparent.
 */
imagealphablending($src, false);
imagesavealpha($src, true);

$TRANSPARENT = imagecolorallocatealpha($src, 0, 0, 0, 127);
$visited = array_fill(0, $h, array_fill(0, $w, false));
$stack = [];
for ($x = 0; $x < $w; $x++) { $stack[] = [$x, 0]; $stack[] = [$x, $h - 1]; }
for ($y = 0; $y < $h; $y++) { $stack[] = [0, $y]; $stack[] = [$w - 1, $y]; }

$canvasCleared = 0;
while (!empty($stack)) {
    [$x, $y] = array_pop($stack);
    if ($x < 0 || $x >= $w || $y < 0 || $y >= $h) continue;
    if ($visited[$y][$x]) continue;

    $c = imagecolorat($src, $x, $y);
    $a = ($c >> 24) & 0x7F;
    $r = ($c >> 16) & 0xFF;
    $g = ($c >> 8) & 0xFF;
    $bb = $c & 0xFF;

    // Flood ONLY through canvas-like (pure white or already transparent) pixels
    $canvasLike = ($a >= 125) || ($r > 245 && $g > 245 && $bb > 245);
    if (!$canvasLike) continue;

    $visited[$y][$x] = true;
    imagesetpixel($src, $x, $y, $TRANSPARENT);
    $canvasCleared++;

    $stack[] = [$x + 1, $y];
    $stack[] = [$x - 1, $y];
    $stack[] = [$x, $y + 1];
    $stack[] = [$x, $y - 1];
}

imagealphablending($src, false);
imagesavealpha($src, true);

imagepng($src, $path, 6);
imagedestroy($src);

$size = filesize($path);
echo "LOGO.png repaired.\n";
echo "path          : $path\n";
echo "dims          : {$w}x{$h}\n";
echo "file size     : $size bytes\n";
echo "restored px   : $restored (opaque white pixels inside gear silhouette)\n";
echo "cleared canvas: $canvasCleared (transparent outer square pixels from edges)\n";
