<?php
class QRbitstream {

    public static function stringToBitstream($text)
    {
        $bin = '';
        for ($i=0; $i < strlen($text); $i++) {
            $bin .= sprintf('%08b', ord($text[$i]));
        }
        return $bin;
    }

}
?>
