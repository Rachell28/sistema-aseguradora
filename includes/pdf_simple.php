<?php
class PdfSimple
{
    private array $lines = [];
    private int $fontSize = 10;
    private ?string $logoPath = null;

    public function logo(string $path): void
    {
        if (is_file($path)) {
            $this->logoPath = $path;
        }
    }

    public function title(string $text): void
    {
        $this->lines[] = ['text' => strtoupper($text), 'size' => 15];
        $this->lines[] = ['text' => str_repeat('-', 74), 'size' => 9];
    }

    public function subtitle(string $text): void
    {
        $this->lines[] = ['text' => $text, 'size' => 12];
    }

    public function paragraph(string $label, string $value = ''): void
    {
        $this->lines[] = ['text' => $label . ($value !== '' ? ': ' . $value : ''), 'size' => $this->fontSize];
    }

    public function line(string $text): void
    {
        $this->lines[] = ['text' => $text, 'size' => $this->fontSize];
    }

    public function spacer(): void
    {
        $this->lines[] = ['text' => '', 'size' => $this->fontSize];
    }

    public function table(array $headers, array $rows): void
    {
        $this->lines[] = ['text' => implode(' | ', $headers), 'size' => 9];
        $this->lines[] = ['text' => str_repeat('-', 86), 'size' => 9];
        foreach ($rows as $row) {
            $this->lines[] = ['text' => implode(' | ', array_map('strval', $row)), 'size' => 9];
        }
    }

    private function escapePdfText(string $text): string
    {
        $map = [
            'Ã¡'=>'a','Ã©'=>'e','Ã­'=>'i','Ã³'=>'o','Ãº'=>'u','Ã±'=>'n',
            'Ã'=>'A','Ã‰'=>'E','Ã'=>'I','Ã“'=>'O','Ãš'=>'U','Ã‘'=>'N',
            'Ã¼'=>'u','Ãœ'=>'U'
        ];
        $text = strtr($text, $map);
        $text = str_replace(["\\", "(", ")"], ["\\\\", "\\(", "\\)"], $text);
        return preg_replace('/[^\x09\x0A\x0D\x20-\x7E]/', '', $text);
    }

    private function buildTextContent(bool $withLogo): string
    {
        $startY = $withLogo ? 650 : 755;
        $content = "BT\n50 {$startY} Td\n14 TL\n";
        foreach ($this->lines as $line) {
            $size = (int) ($line['size'] ?? 10);
            $text = substr($this->escapePdfText((string) $line['text']), 0, 105);
            $content .= "/F1 $size Tf\n(" . $text . ") Tj\nT*\n";
        }
        return $content . "ET\n";
    }

    private function buildLogoContent(): string
    {
        if (!$this->logoPath || !is_file($this->logoPath)) {
            return '';
        }
        return "q\n115 0 0 115 248 662 cm\n/Im1 Do\nQ\n";
    }

    public function output(string $filename): void
    {
        $hasLogo = $this->logoPath && is_file($this->logoPath);
        $content = $this->buildLogoContent() . $this->buildTextContent($hasLogo);

        $objects = [];
        $objects[] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[] = "<< /Type /Pages /Kids [3 0 R] /Count 1 >>";

        $resources = "<< /Font << /F1 4 0 R >>";
        $imageObjectNumber = 0;
        $imageObject = null;
        if ($hasLogo) {
            $imageInfo = getimagesize($this->logoPath);
            $imageData = file_get_contents($this->logoPath);
            if ($imageInfo && $imageData !== false && ($imageInfo[2] ?? null) === IMAGETYPE_JPEG) {
                $imageObjectNumber = 6;
                $resources .= " /XObject << /Im1 {$imageObjectNumber} 0 R >>";
                $colorSpace = (($imageInfo['channels'] ?? 3) === 4) ? '/DeviceCMYK' : '/DeviceRGB';
                $imageObject = "<< /Type /XObject /Subtype /Image /Width {$imageInfo[0]} /Height {$imageInfo[1]} /ColorSpace {$colorSpace} /BitsPerComponent 8 /Filter /DCTDecode /Length " . strlen($imageData) . " >>\nstream\n" . $imageData . "\nendstream";
            }
        }
        $resources .= " >>";

        $objects[] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources {$resources} /Contents 5 0 R >>";
        $objects[] = "<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>";
        $objects[] = "<< /Length " . strlen($content) . " >>\nstream\n" . $content . "endstream";
        if ($imageObject !== null) {
            $objects[] = $imageObject;
        }

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $i => $object) {
            $offsets[] = strlen($pdf);
            $num = $i + 1;
            $pdf .= "$num 0 obj\n$object\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= str_pad((string) $offsets[$i], 10, '0', STR_PAD_LEFT) . " 00000 n \n";
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
        exit();
    }
}
?>