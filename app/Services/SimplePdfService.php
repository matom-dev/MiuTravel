<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\File;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;

class SimplePdfService
{
    public function render(string $html, string $orientation = 'portrait', bool $pageNumbers = true): string
    {
        $cacheDirectory = storage_path('framework/cache/pdf');
        File::ensureDirectoryExists($cacheDirectory);

        $options = new Options;
        $options->setChroot(public_path('shared/fonts'));
        $options->setTempDir($cacheDirectory);
        $options->setFontDir($cacheDirectory);
        $options->setFontCache($cacheDirectory);
        $options->setDefaultFont('Be Vietnam Pro');
        $options->setFontHeightRatio(0.9);
        $options->setIsFontSubsettingEnabled(true);
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);

        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', $orientation);
        $pdf->render();

        if ($pageNumbers) {
            $font = $pdf->getFontMetrics()->getFont('Be Vietnam Pro');
            $pdf->getCanvas()->page_script(function ($pageNumber, $pageCount, $canvas, $fontMetrics) use ($font) {
                $text = 'Trang '.$pageNumber.' / '.$pageCount;
                $width = $fontMetrics->getTextWidth($text, $font, 8);
                $canvas->text($canvas->get_width() - 34 - $width, $canvas->get_height() - 31, $text, $font, 8, [0.36, 0.41, 0.49]);
            });
        }

        return $pdf->output();
    }

    /** Render bounded HTML batches so large exports fit the server's memory limit. */
    public function renderBatches(iterable $documents, string $orientation = 'landscape'): string
    {
        $pdf = new Fpdi('P', 'pt', 'A4');
        $pdf->SetAutoPageBreak(false);
        $pdf->SetTitle('Danh sách đặt tour - Miu Travel', true);
        $pages = [];

        foreach ($documents as $html) {
            $source = StreamReader::createByString($this->render($html, $orientation, false));
            $pageCount = $pdf->setSourceFile($source);
            for ($number = 1; $number <= $pageCount; $number++) {
                $template = $pdf->importPage($number);
                $pages[] = [$template, $pdf->getTemplateSize($template)];
            }
            // Dompdf's frame tree contains cycles; release each batch before the next render.
            gc_collect_cycles();
        }

        foreach ($pages as $index => [$template, $size]) {
            $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $pdf->useTemplate($template);
            $pdf->SetFont('Helvetica', '', 8);
            $pdf->SetTextColor(92, 105, 125);
            $text = 'Trang '.($index + 1).' / '.count($pages);
            $pdf->Text($size['width'] - 34 - $pdf->GetStringWidth($text), $size['height'] - 24, $text);
        }

        return $pdf->Output('S');
    }
}
