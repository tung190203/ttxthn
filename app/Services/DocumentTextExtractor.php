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

        $text = $this->sanitizeUtf8($text);
        if ($text === '') {
            return '';
        }

        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', ' ', $text) ?? $text;
        $text = preg_replace('/[ \t]+/u', ' ', $text) ?? $text;
        $text = preg_replace('/\R{3,}/u', "\n\n", $text) ?? $text;

        return mb_substr(trim($text), 0, 200000, 'UTF-8');
    }

    /**
     * Loại bỏ toàn bộ byte UTF-8 không hợp lệ và ký tự replacement (U+FFFD)
     * để tránh lỗi MySQL 1366 (Incorrect string value) khi lưu vào cột utf8mb4.
     */
    protected function sanitizeUtf8(string $text): string
    {
        if ($text === '') {
            return '';
        }

        if (function_exists('iconv')) {
            $cleaned = @iconv('UTF-8', 'UTF-8//IGNORE', $text);
            if (is_string($cleaned)) {
                $text = $cleaned;
            }
        }

        if (function_exists('mb_convert_encoding')) {
            $text = @mb_convert_encoding($text, 'UTF-8', 'UTF-8');
        }

        // Loại bỏ ký tự thay thế Unicode bị lỗi font () và các byte null
        $text = str_replace(["\0", "\u{FFFD}"], '', (string) $text);

        return $text;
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

        // 2. Fallback thuần PHP: giải nén FlateDecode streams và đọc chuỗi text PDF (bỏ qua stream quá lớn / ảnh)
        $fileSize = @filesize($path);
        if ($fileSize === false || $fileSize > 15 * 1024 * 1024) {
            return '';
        }

        $raw = @file_get_contents($path);
        if (!is_string($raw) || $raw === '') {
            return '';
        }

        $chunks = [];
        $offset = 0;
        $totalLen = strlen($raw);
        $maxStreams = 800;
        $streamCount = 0;

        while ($streamCount < $maxStreams && ($startPos = strpos($raw, 'stream', $offset)) !== false) {
            $streamCount++;
            $dataStart = $startPos + 6;
            if ($dataStart < $totalLen && $raw[$dataStart] === "\r") {
                $dataStart++;
            }
            if ($dataStart < $totalLen && $raw[$dataStart] === "\n") {
                $dataStart++;
            }

            $endPos = strpos($raw, 'endstream', $dataStart);
            if ($endPos === false) {
                break;
            }
            $offset = $endPos + 9;

            $streamLen = $endPos - $dataStart;
            // Bỏ qua stream ảnh / nhị phân quá lớn (> 512KB) để tránh tràn RAM
            if ($streamLen <= 0 || $streamLen > 524288) {
                continue;
            }

            $stream = substr($raw, $dataStart, $streamLen);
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

        $joined = implode("\n", array_filter($chunks, fn($c) => trim($c) !== ''));
        $cleaned = $this->sanitizeUtf8($joined);

        // Nếu PDF dùng font CID mã hóa nên fallback PHP chỉ đọc được ký tự rác -> trả rỗng để hiện cảnh báo OCR
        if ($cleaned !== '' && mb_strlen($cleaned, 'UTF-8') >= 20) {
            $readable = preg_replace('/[^\p{L}\p{N}\s.,;:\/\-()]+/u', '', $cleaned) ?? '';
            if (mb_strlen($readable, 'UTF-8') / max(1, mb_strlen($cleaned, 'UTF-8')) < 0.45) {
                return '';
            }
        }

        return $cleaned;
    }

    protected function unescapePdfString(string $str): string
    {
        return str_replace(['\\(', '\\)', '\\\\', '\\n', '\\r', '\\t'], ['(', ')', '\\', "\n", "\r", "\t"], $str);
    }
}
