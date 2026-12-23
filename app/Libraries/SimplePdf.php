<?php
namespace App\Libraries;

/**
 * Pure-PHP A4 PDF 1.4 Generator (Zero external dependencies, InfinityFree compatible)
 */
class SimplePdf
{
    private array $pages = [];
    private int $currentPage = -1;
    private float $width = 595.28;  // A4 width in pt
    private float $height = 841.89; // A4 height in pt
    private string $font = 'F1';
    private float $fontSize = 10.0;

    public function addPage(): void
    {
        $this->pages[] = '';
        $this->currentPage = count($this->pages) - 1;
        // White page background
        $this->setFillColor(255, 255, 255);
        $this->rect(0, 0, $this->width, $this->height, 'F');
    }

    public function setFont(string $style = 'regular', float $size = 10.0): void
    {
        $this->font = ($style === 'bold') ? 'F2' : 'F1';
        $this->fontSize = $size;
    }

    public function setFillColor(int $r, int $g, int $b): void
    {
        $this->out(sprintf('%.3F %.3F %.3F rg', $r / 255, $g / 255, $b / 255));
    }

    public function setDrawColor(int $r, int $g, int $b): void
    {
        $this->out(sprintf('%.3F %.3F %.3F RG', $r / 255, $g / 255, $b / 255));
    }

    public function setTextColor(int $r, int $g, int $b): void
    {
        $this->out(sprintf('%.3F %.3F %.3F rg', $r / 255, $g / 255, $b / 255));
    }

    public function setLineWidth(float $w): void
    {
        $this->out(sprintf('%.2F w', $w));
    }

    public function line(float $x1, float $y1, float $x2, float $y2): void
    {
        $py1 = $this->height - $y1;
        $py2 = $this->height - $y2;
        $this->out(sprintf('%.2F %.2F m %.2F %.2F l S', $x1, $py1, $x2, $py2));
    }

    public function rect(float $x, float $y, float $w, float $h, string $style = 'S'): void
    {
        $py = $this->height - $y - $h;
        $op = match ($style) {
            'F' => 'f',
            'FD', 'DF' => 'B',
            default => 'S',
        };
        $this->out(sprintf('%.2F %.2F %.2F %.2F re %s', $x, $py, $w, $h, $op));
    }

    public function text(float $x, float $y, string $txt, string $align = 'L', float $boxWidth = 0): void
    {
        $txt = $this->sanitize($txt);
        $py = $this->height - $y;
        $drawX = $x;

        if ($align !== 'L' && $boxWidth > 0) {
            $approxWidth = $this->estimateWidth($txt);
            if ($align === 'R') {
                $drawX = $x + $boxWidth - $approxWidth;
            } elseif ($align === 'C') {
                $drawX = $x + ($boxWidth - $approxWidth) / 2;
            }
        }

        $escaped = $this->escapePdfString($txt);
        $this->out(sprintf('BT /%s %.2F Tf %.2F %.2F Td (%s) Tj ET', $this->font, $this->fontSize, $drawX, $py, $escaped));
    }

    public function multiLineText(float $x, float $y, string $txt, float $maxWidth, float $lineHeight = 14): float
    {
        $words = preg_split('/\s+/', trim($txt)) ?: [];
        $line = '';
        $curY = $y;
        foreach ($words as $word) {
            $test = $line === '' ? $word : $line . ' ' . $word;
            if ($this->estimateWidth($test) > $maxWidth && $line !== '') {
                $this->text($x, $curY, $line);
                $curY += $lineHeight;
                $line = $word;
            } else {
                $line = $test;
            }
        }
        if ($line !== '') {
            $this->text($x, $curY, $line);
            $curY += $lineHeight;
        }
        return $curY;
    }

    private function estimateWidth(string $txt): float
    {
        $factor = ($this->font === 'F2') ? 0.54 : 0.50;
        return strlen($txt) * $this->fontSize * $factor;
    }

    private function sanitize(string $txt): string
    {
        // Replace Rupee symbol and smart punctuation for standard Helvetica WinAnsi
        $txt = str_replace(['₹', '–', '—', '’', '‘', '“', '”'], ['Rs. ', '-', '-', "'", "'", '"', '"'], $txt);
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $txt);
        return $converted !== false ? $converted : preg_replace('/[^\x20-\x7E]/', '', $txt);
    }

    private function escapePdfString(string $s): string
    {
        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $s);
    }

    private function out(string $s): void
    {
        if ($this->currentPage < 0) {
            $this->addPage();
        }
        $this->pages[$this->currentPage] .= $s . "\n";
    }

    public function output(): string
    {
        if (empty($this->pages)) {
            $this->addPage();
        }

        $objects = [];
        $offsets = [];

        // 1: Catalog, 2: Pages, 3: F1 Helvetica, 4: F2 Helvetica-Bold
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>";
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";

        $pageRefs = [];
        $nextObj = 5;
        foreach ($this->pages as $content) {
            $contentObj = $nextObj++;
            $pageObj = $nextObj++;
            $objects[$contentObj] = "<< /Length " . strlen($content) . " >>\nstream\n" . $content . "endstream";
            $objects[$pageObj] = sprintf(
                "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>",
                $this->width,
                $this->height,
                $contentObj
            );
            $pageRefs[] = "$pageObj 0 R";
        }

        $objects[2] = "<< /Type /Pages /Kids [" . implode(' ', $pageRefs) . "] /Count " . count($pageRefs) . " >>";
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "$id 0 obj\n$body\nendobj\n";
        }

        $xrefPos = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 $count\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size $count /Root 1 0 R >>\nstartxref\n$xrefPos\n%%EOF";

        return $pdf;
    }
}
