<?php

namespace App\Support;

/**
 * Small PDF writer for report exports.
 *
 * It writes text-only A4 pages with the built-in Helvetica fonts, so the project
 * needs no extra package to export a report. Every page carries a footer with the
 * document title and the page number.
 */
class PdfDocument
{
    private const PAGE_WIDTH = 595.28;

    private const PAGE_HEIGHT = 841.89;

    private const MARGIN_X = 42.0;

    private const MARGIN_TOP = 56.0;

    private const MARGIN_BOTTOM = 48.0;

    /** @var array<int, string> */
    private array $pages = [];

    private string $buffer = '';

    private float $y;

    public function __construct(
        private readonly string $title,
        private readonly string $subtitle = '',
    ) {
        $this->y = self::PAGE_HEIGHT - self::MARGIN_TOP;
    }

    public function title(): void
    {
        $this->text($this->title, 16, true);
        if ($this->subtitle !== '') {
            $this->text($this->subtitle, 9.5, false, 0.0, '0.35 0.4 0.47');
        }
        $this->rule();
        $this->space(8);
    }

    public function heading(string $text): void
    {
        $this->ensureSpace(46);
        $this->space(6);
        $this->text($text, 12, true);
        $this->space(2);
    }

    public function line(string $text, float $size = 9.5, bool $bold = false, string $color = '0.15 0.19 0.25'): void
    {
        $this->ensureSpace($size + 8);
        $this->text($text, $size, $bold, 0, $color);
    }

    public function space(float $height): void
    {
        $this->y -= $height;
    }

    public function rule(): void
    {
        $this->ensureSpace(10);
        $this->y -= 4;
        $this->buffer .= sprintf(
            "0.85 0.88 0.92 RG 0.6 w %.2f %.2f m %.2f %.2f l S\n",
            self::MARGIN_X,
            $this->y,
            self::PAGE_WIDTH - self::MARGIN_X,
            $this->y,
        );
        $this->y -= 6;
    }

    /**
     * @param  array<int, string>  $headings
     * @param  array<int, array<int, string|int|float|null>>  $rows
     * @param  array<int, float>  $widths  Column widths in points.
     */
    public function table(array $headings, array $rows, array $widths, float $size = 8.5): void
    {
        $this->drawHeadings($headings, $widths, $size);

        if ($rows === []) {
            $this->line('No data for this section.', $size, false, '0.45 0.5 0.55');

            return;
        }

        foreach ($rows as $row) {
            if ($this->y - ($size + 8) < self::MARGIN_BOTTOM) {
                $this->newPage();
                $this->drawHeadings($headings, $widths, $size);
            }

            $x = self::MARGIN_X;
            $this->y -= $size + 3.5;
            foreach ($widths as $index => $width) {
                $value = $this->fit((string) ($row[$index] ?? ''), $width, $size);
                $this->buffer .= $this->textOperation($value, $x, $this->y, $size, false);
                $x += $width;
            }
            $this->buffer .= "\n";
        }

        $this->y -= 6;
    }

    public function output(): string
    {
        $this->flushPage();

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $next = 5;
        $kids = [];
        foreach ($this->pages as $index => $content) {
            $contentObject = $next++;
            $pageObject = $next++;
            $stream = $content.$this->footerOperation($index + 1);

            $objects[$contentObject] = '<< /Length '.strlen($stream)." >>\nstream\n".$stream."\nendstream";
            $objects[$pageObject] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2f %.2f] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>',
                self::PAGE_WIDTH,
                self::PAGE_HEIGHT,
                $contentObject,
            );
            $kids[] = $pageObject.' 0 R';
        }

        $objects[2] = '<< /Type /Pages /Count '.count($kids).' /Kids ['.implode(' ', $kids).'] >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $number => $body) {
            $offsets[$number] = strlen($pdf);
            $pdf .= $number." 0 obj\n".$body."\nendobj\n";
        }

        $xrefPosition = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 ".$count."\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= str_pad((string) $offset, 10, '0', STR_PAD_LEFT)." 00000 n \n";
        }
        $pdf .= "trailer\n<< /Size ".$count." /Root 1 0 R >>\nstartxref\n".$xrefPosition."\n%%EOF\n";

        return $pdf;
    }

    /**
     * @param  array<int, string>  $headings
     * @param  array<int, float>  $widths
     */
    private function drawHeadings(array $headings, array $widths, float $size): void
    {
        $this->ensureSpace($size + 16);
        $this->y -= $size + 4;
        $x = self::MARGIN_X;
        foreach ($widths as $index => $width) {
            $value = $this->fit($headings[$index] ?? '', $width, $size);
            $this->buffer .= $this->textOperation($value, $x, $this->y, $size, true);
            $x += $width;
        }
        $this->buffer .= "\n";
        $this->y -= 4;
        $this->buffer .= sprintf(
            "0.8 0.84 0.89 RG 0.6 w %.2f %.2f m %.2f %.2f l S\n",
            self::MARGIN_X,
            $this->y,
            self::PAGE_WIDTH - self::MARGIN_X,
            $this->y,
        );
        $this->y -= 2;
    }

    private function text(string $text, float $size, bool $bold, float $offset = 0.0, string $color = '0.15 0.19 0.25'): void
    {
        $this->y -= $size + 4;
        $this->buffer .= sprintf("BT %s rg\n", $color)
            .$this->textOperation($text, self::MARGIN_X + $offset, $this->y, $size, $bold)
            ."ET\n";
    }

    private function textOperation(string $text, float $x, float $y, float $size, bool $bold): string
    {
        return sprintf(
            'BT /%s %.2f Tf %.2f %.2f Td (%s) Tj ET',
            $bold ? 'F2' : 'F1',
            $size,
            $x,
            $y,
            $this->escape($text),
        );
    }

    private function footerOperation(int $page): string
    {
        $label = $this->title.' · page '.$page.' of '.count($this->pages);

        return "\nBT /F1 7.5 Tf 0.45 0.5 0.55 rg ".self::MARGIN_X.' '.(self::MARGIN_BOTTOM - 18)
            .' Td ('.$this->escape($this->toAnsi($label)).') Tj ET';
    }

    private function ensureSpace(float $needed): void
    {
        if ($this->y - $needed < self::MARGIN_BOTTOM) {
            $this->newPage();
        }
    }

    private function newPage(): void
    {
        $this->flushPage();
        $this->y = self::PAGE_HEIGHT - self::MARGIN_TOP;
    }

    private function flushPage(): void
    {
        if ($this->buffer !== '' || $this->pages === []) {
            $this->pages[] = $this->buffer;
            $this->buffer = '';
        }
    }

    private function fit(string $text, float $width, float $size): string
    {
        $text = $this->toAnsi($text);
        $perChar = $size * 0.5;
        $max = max(3, (int) floor($width / $perChar));

        return strlen($text) > $max ? rtrim(substr($text, 0, $max - 1)).'…' : $text;
    }

    private function toAnsi(string $text): string
    {
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);

        return $converted === false ? preg_replace('/[^\x20-\x7E]/', '?', $text) ?? $text : $converted;
    }

    private function escape(string $text): string
    {
        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $text);
    }
}
