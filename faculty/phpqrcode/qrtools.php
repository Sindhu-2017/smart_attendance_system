<?php
class QRtools {

    public static function binarize($frame)
    {
        $len = count($frame);
        foreach ($frame as &$row) {
            $row = implode('', array_map(function($v){ return $v ? '1':'0'; }, $row));
        }
        return $frame;
    }

    public static function multiply($frame, $scale)
    {
        $len = count($frame);
        $out = [];

        foreach ($frame as $line) {
            $row = str_split($line);
            $lineOut = '';
            foreach ($row as $c) $lineOut .= str_repeat($c, $scale);

            for ($i=0; $i < $scale; $i++) $out[] = $lineOut;
        }

        return $out;
    }
}
?>
