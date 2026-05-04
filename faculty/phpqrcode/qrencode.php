<?php
class QRencode {

    private $level;
    private $size;
    private $margin;

    public static function factory($level, $size, $margin)
    {
        $enc = new QRencode();
        $enc->level = $level;
        $enc->size  = $size;
        $enc->margin = $margin;
        return $enc;
    }

    public function encodePNG($text, $outfile = false)
    {
        $bin = QRbitstream::stringToBitstream($text);
        $masked = QRmask::applyMask($bin);

        $frame = [];
        $lineSize = sqrt(strlen($masked));

        $row = 0;
        $col = 0;

        $frame[0] = '';

        for ($i=0; $i < strlen($masked); $i++) {
            $frame[$row] .= $masked[$i];
            $col++;

            if ($col >= $lineSize) {
                $col = 0;
                $row++;
                $frame[$row] = '';
            }
        }

        QRimage::png($frame, $outfile);
        return true;
    }
}
?>
