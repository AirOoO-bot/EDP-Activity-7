<?php
$dir = __DIR__ . '/assets/images';
if (!is_dir($dir)) {
    mkdir($dir, 0777, true);
}
$path = $dir . '/tutoroo_logo.png';
$img = imagecreatetruecolor(200, 60);
$green = imagecolorallocate($img, 46, 125, 50);
$light = imagecolorallocate($img, 200, 230, 201);
$white = imagecolorallocate($img, 255, 255, 255);
imagefilledrectangle($img, 0, 0, 200, 60, $green);
imagefilledellipse($img, 30, 30, 40, 40, $light);
imagestring($img, 5, 55, 22, 'TUTOROO', $white);
imagepng($img, $path);
imagedestroy($img);
echo "Logo created at assets/images/tutoroo_logo.png";
