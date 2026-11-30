<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

require_once APPPATH . "third_party/omnipay/vendor/autoload.php";

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class QR_Code
{

    public function __construct()
    {
        $CI = &get_instance();
    }

    /**
     * Writes the QR code of $text to $upload_path . $file (default: $text) . '.png'. 10 px per square on
     * white, error correction M (larger squares than H), the version chosen for the text's length:
     * a camera reads it even printed small. It used to be 2 px per square on a see-through background.
     */
    public function generate($upload_path, $text, $file = null)
    {
        $data = $text;
        $options = new QROptions([
            'version' => -1,
            'eccLevel' => QRCode::ECC_M,
            'scale' => 10,
            'imageBase64' => false,
            'imageTransparent' => false,
            'foregroundColor' => '#000000',
            'backgroundColor' => '#ffffff',
            'qrCodeHeight'    => 10,
            'qrCodeWidth'     => 10,
            'outputType' => QRCode::OUTPUT_IMAGE_PNG
        ]);

        // Instantiating the code QR code class
        $qrCode = new QRCode($options);

        // generating the QR code image happens here
        $qrCodeImage = $qrCode->render($data, $upload_path . ($file !== null ? $file : $text) . '.png');
      

    }
}
