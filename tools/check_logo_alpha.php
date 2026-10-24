<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$im = imagecreatefrompng(dirname(__DIR__) . '/img/LOGO.png');
$c = imagecolorat($im, 0, 0);
$a = ($c >> 24) & 0x7F;
$r = ($c >> 16) & 0xFF;
$g = ($c >> 8) & 0xFF;
$b = $c & 0xFF;
echo "corner r,g,b=$r,$g,$b alpha=$a (127=transparent)\n";
$info = getimagesize(dirname(__DIR__) . '/img/LOGO.png');
print_r($info);
