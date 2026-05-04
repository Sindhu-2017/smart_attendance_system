<?php
class QRimage {

    public static function png($frame, $filename = false)
    {
        $h = count($frame);
        $w = strlen($frame[0]);

        $img = imagecreate($w, $h);
        $bg = imagecolorallocate($img, 255,255,255);
        $fg = imagecolorallocate($img, 0,0,0);

        for ($y=0; $y < $h; $y++) {
            for ($x=0; $x < $w; $x++) {
                $color = $frame[$y][$x] == '1' ? $fg : $bg;
                imagesetpixel($img, $x, $y, $color);
            }
        }

        if ($filename) {
            imagepng($img, $filename);
        } else {
            header('Content-type: image/png');
            imagepng($img);
        }

        imagedestroy($img);
    }
}
?>
