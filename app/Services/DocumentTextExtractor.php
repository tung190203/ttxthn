<?php

namespace App\Services;

class DocumentTextExtractor
{
    /**
     * Trích xuất nội dung văn bản từ tệp DOCX, PDF hoặc TXT phục vụ tìm kiếm toàn văn
     */
    public function extract(string $absolutePath, ?string $ext = null): string
    {
        if (!is_file($absolutePath) || !is_readable($absolutePath)) {
            return '';
        }

        $ext = strtolower($ext ?: pathinfo($absolutePath, PATHINFO_EXTENSION));

        $text = match ($ext) {
            'docx' => $this->extractDocx($absolutePath),
            'pdf' => $this->extractPdf($absolutePath),
            'txt', 'csv', 'md' => (string) @file_get_contents($absolutePath),
            default => '',
        };

        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', ' ', $text) ?? $text;
        $text = preg_replace('/[ \t]+/u', ' ', $text) ?? $text;
        $text = preg_replace('/\R{3,}/u', "\n\n", $text) ?? $text;

        return mb_substr(trim($text), 0, 200000);
    }

    protected function extractDocx(string $path): string
    {
        if (!class_exists(\ZipArchive::class)) {
            return '';
        }

        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            return '';
        }

        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        if ($xml === false) {
            return '';
        }

        $xml = str_replace(['</w:p>', '</w:tr>', '</w:tc>'], ["\n", "\n", ' '], $xml);
        return html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    protected function extractPdf(string $path): string
    {
        // 1. Ưu tiên pdftotext nếu máy chủ có cài poppler-utils
        if (function_exists('shell_exec')) {
            $bin = trim((string) @shell_exec('which pdftotext 2>/dev/null'));
            if ($bin !== '') {
                $out = @shell_exec(escapeshellcmd($bin) . ' ' . escapeshellarg($path) . ' - 2>/dev/null');
                if (is_string($out) && trim($out) !== '') {
                    return $out;
                }
            }
        }

        // 2. Fallback thuần PHP: giải nén FlateDecode streams và đọc chuỗi text PDF
        $raw = @file_get_contents($path);
        if (!is_string($raw) || $raw === '') {
            return '';
        }

        $chunks = [];
        if (preg_match_all('/stream[\r\n]+(.*?)[\r\n]+endstream/s', $raw, $matches)) {
            foreach ($matches[1] as $stream) {
                $decoded = @gzuncompress($stream);
                if ($decoded === false) {
                    $decoded = @gzinflate($stream);
                }
                if ($decoded === false) {
                    $decoded = $stream;
                }

                if (preg_match_all('/\(([^()]*)\)\s*Tj/s', $decoded, $tjMatches)) {
                    foreach ($tjMatches[1] as $t) {
                        $chunks[] = $this->unescapePdfString($t);
                    }
                }
                if (preg_match_all('/\[(.*?)\]\s*TJ/s', $decoded, $arrMatches)) {
                    foreach ($arrMatches[1] as $arr) {
                        if (preg_match_all('/\(([^()]*)\)/s', $arr, $inner)) {
                            $chunks[] = implode('', array_map([$this, 'unescapePdfString'], $inner[1]));
                        }
                    }
                }
            }
        }

        return implode("\n", array_filter($chunks, fn($c) => trim($c) !== ''));
    }

    protected function unescapePdfString(string $str): string
    {
        return str_replace(['\\(', '\\)', '\\\\', '\\n', '\\r', '\\t'], ['(', ')', '\\', "\n", "\r", "\t"], $str);
    }
}
