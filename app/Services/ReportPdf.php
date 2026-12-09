<?php

namespace App\Services;

class ReportPdf
{
    private const PAGE_WIDTH = 842;
    private const PAGE_HEIGHT = 595;
    private const LEFT = 32;
    private const TABLE_WIDTH = 778;

    public function make(string $title, array $headers, array $rows, array $filters = [], string $module = ''): string
    {
        $weights = match ($module) {
            'courses' => [0.05, 0.10, 0.23, 0.12, 0.08, 0.18, 0.24],
            'participants' => [0.05, 0.19, 0.25, 0.12, 0.18, 0.21],
            'enrollments' => [0.05, 0.17, 0.20, 0.20, 0.12, 0.10, 0.16],
            default => array_fill(0, count($headers), 1 / max(1, count($headers))),
        };
        $widths = array_map(fn ($weight) => self::TABLE_WIDTH * $weight, $weights);
        $rowsPerPage = 13;
        $rowPages = $rows ? array_chunk($rows, $rowsPerPage) : [[]];
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        ];
        $pageRefs = [];

        foreach ($rowPages as $pageIndex => $pageRows) {
            $pageId = 5 + ($pageIndex * 2);
            $contentId = $pageId + 1;
            $pageRefs[] = $pageId.' 0 R';
            $content = $this->pageHeader($title, $filters);
            $top = 454;
            $content .= $this->tableHeader($headers, $widths, $top);
            $y = $top - 30;

            if (! $pageRows) {
                $content .= $this->rect(self::LEFT, $y - 28, self::TABLE_WIDTH, 28, '0.97 0.97 0.98');
                $content .= $this->text(self::LEFT + 10, $y - 18, 'Tidak ada data yang sesuai dengan filter.', 9, '0.35 0.38 0.42');
                $y -= 28;
            }

            foreach ($pageRows as $rowIndex => $row) {
                $fill = ($rowIndex % 2 === 0) ? '0.97 0.98 0.99' : '1 1 1';
                $content .= $this->rect(self::LEFT, $y - 28, self::TABLE_WIDTH, 28, $fill);
                $x = self::LEFT;
                foreach ($widths as $columnIndex => $width) {
                    $value = (string) ($row[$columnIndex] ?? '-');
                    $lines = $this->wrap($value, max(5, (int) floor(($width - 12) / 4.2)), 2);
                    $content .= $this->text($x + 6, $y - 12, $lines[0] ?? '', 7.5, '0.16 0.18 0.22');
                    if (isset($lines[1])) $content .= $this->text($x + 6, $y - 22, $lines[1], 7.5, '0.16 0.18 0.22');
                    $x += $width;
                }
                $content .= $this->line(self::LEFT, $y - 28, self::LEFT + self::TABLE_WIDTH, $y - 28, '0.86 0.88 0.91');
                $y -= 28;
            }

            $content .= $this->line(self::LEFT, $y, self::LEFT + self::TABLE_WIDTH, $y, '0.86 0.88 0.91');
            $edgeX = self::LEFT;
            $content .= $this->line($edgeX, $top, $edgeX, $y, '0.86 0.88 0.91');
            foreach ($widths as $width) {
                $edgeX += $width;
                $content .= $this->line($edgeX, $top, $edgeX, $y, '0.86 0.88 0.91');
            }
            $content .= $this->line(self::LEFT, $top, self::LEFT + self::TABLE_WIDTH, $top, '0.86 0.88 0.91');

            $content .= $this->text(self::LEFT, 25, 'KursusKu | Laporan '.strtolower($title), 7, '0.45 0.47 0.50');
            $content .= $this->text(self::PAGE_WIDTH - 90, 25, 'Halaman '.($pageIndex + 1).' dari '.count($rowPages), 7, '0.45 0.47 0.50');
            $stream = "q\n".$content."Q\n";
            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.self::PAGE_WIDTH.' '.self::PAGE_HEIGHT.'] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents '.$contentId.' 0 R >>';
            $objects[$contentId] = '<< /Length '.strlen($stream).">>\nstream\n".$stream."endstream";
        }

        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $pageRefs).'] /Count '.count($pageRefs).' >>';
        ksort($objects);
        $pdf = "%PDF-1.4\n% KursusKu report\n";
        $offsets = [0];
        foreach ($objects as $id => $object) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id." 0 obj\n".$object."\nendobj\n";
        }
        $xrefOffset = strlen($pdf);
        $size = max(array_keys($objects)) + 1;
        $pdf .= "xref\n0 {$size}\n0000000000 65535 f \n";
        for ($id = 1; $id < $size; $id++) $pdf .= sprintf("%010d 00000 n \n", $offsets[$id] ?? 0);
        return $pdf."trailer\n<< /Size {$size} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";
    }

    private function pageHeader(string $title, array $filters): string
    {
        $content = $this->rect(0, self::PAGE_HEIGHT - 92, self::PAGE_WIDTH, 92, '0.83 0.08 0.38');
        $content .= $this->text(self::LEFT, 535, $title, 18, '1 1 1', true);
        $content .= $this->text(self::LEFT, 516, 'Ringkasan data KursusKu', 9, '1 0.91 0.96');
        $content .= $this->text(self::PAGE_WIDTH - 190, 535, 'Dibuat '.now()->format('d/m/Y H:i'), 8, '1 1 1');

        $summary = mb_substr(collect($filters)->map(fn ($value, $label) => $label.': '.$value)->implode('   |   '), 0, 130);
        $content .= $this->text(self::LEFT, 490, $summary ?: 'Filter: Semua data', 8, '0.26 0.29 0.34');
        return $content;
    }

    private function tableHeader(array $headers, array $widths, float $top): string
    {
        $content = $this->rect(self::LEFT, $top - 30, self::TABLE_WIDTH, 30, '0.16 0.18 0.22');
        $x = self::LEFT;
        foreach ($headers as $index => $header) {
            $content .= $this->text($x + 6, $top - 19, (string) $header, 7.5, '1 1 1', true);
            $x += $widths[$index] ?? 0;
        }
        return $content;
    }

    private function wrap(string $value, int $limit, int $maxLines): array
    {
        $value = trim(preg_replace('/\s+/u', ' ', $value) ?? $value);
        if ($value === '') return ['-'];
        $words = preg_split('/\s+/u', $value) ?: [$value];
        $lines = [''];
        foreach ($words as $word) {
            foreach (mb_str_split($word, $limit) as $partIndex => $part) {
                $last = count($lines) - 1;
                $separator = $partIndex === 0 && $lines[$last] !== '' ? ' ' : '';
                $candidate = $lines[$last].$separator.$part;
                if (mb_strlen($candidate) <= $limit) {
                    $lines[$last] = $candidate;
                } elseif (count($lines) < $maxLines) {
                    $lines[] = $part;
                } else {
                    $lines[$last] = rtrim(mb_substr($lines[$last], 0, max(1, $limit - 1))).'…';
                    return $lines;
                }
            }
        }
        return $lines;
    }

    private function text(float $x, float $y, string $value, float $size, string $color, bool $bold = false): string
    {
        return $color.' rg BT /F'.($bold ? '2' : '1').' '.$size.' Tf 1 0 0 1 '.$x.' '.$y.' Tm ('.$this->pdfString($value).") Tj ET\n";
    }

    private function rect(float $x, float $y, float $width, float $height, string $color): string
    {
        return $color.' rg '.$x.' '.$y.' '.$width.' '.$height." re f\n";
    }

    private function line(float $x1, float $y1, float $x2, float $y2, string $color): string
    {
        return $color.' RG 0.5 w '.$x1.' '.$y1.' m '.$x2.' '.$y2." l S\n";
    }

    private function pdfString(string $text): string
    {
        $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        $encoded = $encoded === false ? '' : $encoded;
        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', '', ' '], $encoded);
    }
}
