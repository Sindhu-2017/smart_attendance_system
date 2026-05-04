<?php
/* --------------------------------------------------
   LOAD CONFIG SAFELY
-------------------------------------------------- */
require_once __DIR__ . '/qrconfig.php';
require_once __DIR__ . '/qrconst.php';
require_once __DIR__ . '/qrtools.php';
require_once __DIR__ . '/qrimage.php';
require_once __DIR__ . '/qrspec.php';
require_once __DIR__ . '/qrbitstream.php';
require_once __DIR__ . '/qrmask.php';
require_once __DIR__ . '/qrencode.php';

/* --------------------------------------------------
   MAIN QR API
-------------------------------------------------- */
class QRcode {

    public static function png(
        $text,
        $outfile = false,
        $level = QR_ECLEVEL_L,
        $size = 3,
        $margin = 4,
        $saveandprint = false
    ) {
        $enc = new QRencode();
        $enc->encodePNG($text, $outfile, $level, $size, $margin, $saveandprint);
    }
}
