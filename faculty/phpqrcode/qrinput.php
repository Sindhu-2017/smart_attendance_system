<?php
class QRinput {

    private $data = '';

    public function append($text)
    {
        $this->data .= $text;
    }

    public function getData()
    {
        return $this->data;
    }
}
?>
