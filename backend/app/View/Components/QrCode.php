<?php

declare(strict_types=1);

namespace App\View\Components;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode as QRCodeGenerator;
use chillerlan\QRCode\QROptions;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Illuminate\View\Component;

/**
 * A QR code of a URL as inline SVG, drawn on the server: `<x-qr-code :url="$link" />`.
 * The page never sends the URL to a QR service.
 */
final class QrCode extends Component
{
    public function __construct(public string $url) {}

    public function render(): Htmlable
    {
        $svg = (new QRCodeGenerator(new QROptions([
            // v5 reads `outputInterface` only with the CUSTOM type; v6 drops `outputType`.
            'outputType' => QROutputInterface::CUSTOM,
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => false,
            'svgAddXmlHeader' => false,
            'eccLevel' => EccLevel::M,
            'quietzoneSize' => 2,
            'drawLightModules' => false,
            'connectPaths' => true,
            'cssClass' => 'qr-code',
        ])))->render($this->url);

        return new HtmlString(sprintf(
            '<figure class="qr" role="img" aria-label="%s">%s</figure>',
            e("QR code for {$this->url}"),
            $svg,
        ));
    }
}
