<?php
/**
 * PHP QR Code Library Wrapper
 * Mimics the popular phpqrcode library structure using an external API for the actual generation.
 */

class QRcode
{
    public static function png($text, $outfile = false, $level = 'L', $size = 4, $margin = 4)
    {
        $url = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($text);
        $image = file_get_contents($url);

        if ($outfile !== false) {
            file_put_contents($outfile, $image);
        }
        else {
            header('Content-type: image/png');
            echo $image;
        }
    }
}
?>
