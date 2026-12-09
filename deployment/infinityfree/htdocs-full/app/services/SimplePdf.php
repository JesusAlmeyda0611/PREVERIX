<?php
declare(strict_types=1);

final class SimplePdf
{
    public static function create(array $lines, string $title): string
    {
        $objects = [];
        $objects[] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';
        $objects[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] '
            . '/Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>';
        $objects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica '
            . '/Encoding /WinAnsiEncoding >>';

        $streamLines = [];
        $streamLines[] = 'BT';
        $streamLines[] = '/F1 16 Tf';
        $streamLines[] = '50 790 Td';
        $streamLines[] = '(' . self::escape(self::toWinAnsi($title)) . ') Tj';
        $streamLines[] = '/F1 10 Tf';
        $streamLines[] = '0 -28 Td';
        foreach ($lines as $line) {
            $wrapped = wordwrap((string) $line, 82, "\n", true);
            foreach (explode("\n", $wrapped) as $wrappedLine) {
                $streamLines[] = '(' . self::escape(self::toWinAnsi($wrappedLine)) . ') Tj';
                $streamLines[] = '0 -15 Td';
            }
        }
        $streamLines[] = 'ET';
        $stream = implode("\n", $streamLines);
        $objects[] = '<< /Length ' . strlen($stream) . " >>\nstream\n"
            . $stream . "\nendstream";

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1) . " 0 obj\n" . $object . "\nendobj\n";
        }
        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1)
            . " /Root 1 0 R >>\nstartxref\n"
            . $xrefOffset . "\n%%EOF\n";
        return $pdf;
    }

    private static function escape(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }

    private static function toWinAnsi(string $text): string
    {
        $converted = iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);
        return $converted === false ? $text : $converted;
    }
}
