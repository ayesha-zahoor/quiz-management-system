<?php
namespace App\Services\AI;

use Illuminate\Support\Facades\Log;
use Smalot\PdfParser\Parser;
use RuntimeException;
use ZipArchive;

class DocumentProcessingService
{
    public function extractText(string $filePath): string
    {
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        try {
            $text = match ($extension) {
                'pdf'  => $this->extractPdfText($filePath),
                'docx' => $this->extractDocxText($filePath),
                'txt'  => $this->extractTxtText($filePath),
                'pptx' => $this->extractPptxText($filePath),
                default => throw new RuntimeException('Unsupported file format.'),
            };
        } catch (RuntimeException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::warning('Document extraction failed', ['file' => $filePath, 'error' => $e->getMessage()]);
            throw new RuntimeException(
                "We couldn't read this file. It may be damaged or password-protected. Try a .txt or .docx file, or paste the text."
            );
        }

        $text = $this->clean($text);

        if (mb_strlen($text) < 50) {
            throw new RuntimeException(
                $extension === 'pdf'
                    ? 'No selectable text was found in this PDF. It may be a scanned document (images). Please upload a text-based PDF, a .docx/.txt file, or paste the text.'
                    : 'No readable text was found in this file. Please check the file or paste the text.'
            );
        }

        if ($this->looksGarbled($text)) {
            throw new RuntimeException(
                'The text extracted from this file is unreadable (this happens with some PDFs). Please upload a .docx or .txt version, or paste the text.'
            );
        }

        return $text;
    }

    private function extractPdfText(string $filePath): string
    {
        ini_set('memory_limit', '512M');
        return (new Parser())->parseFile($filePath)->getText();
    }

    private function extractDocxText(string $filePath): string
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('Unable to open the Word file.');
        }

        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        if ($xml === false) {
            throw new RuntimeException('This Word file has no readable content.');
        }

        $dom = new \DOMDocument();
        if (!$dom->loadXML($xml, LIBXML_NONET)) {
            throw new RuntimeException('Unable to read the Word file.');
        }

        $xp = new \DOMXPath($dom);
        $xp->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $text = '';

        // Every paragraph, including those inside tables and lists
        foreach ($xp->query('//w:p') as $paragraph) {
            $line = '';
            foreach ($xp->query('.//w:t|.//w:tab|.//w:br', $paragraph) as $node) {
                $line .= $node->localName === 't' ? $node->textContent : ' ';
            }
            $line = trim($line);
            if ($line !== '') {
                $text .= $line . "\n";
            }
        }

        return $text;
    }

    private function extractPptxText(string $filePath): string
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('Unable to open the PowerPoint file.');
        }

        $slides = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (preg_match('/^ppt\/slides\/slide(\d+)\.xml$/', $name, $m)) {
                $slides[(int) $m[1]] = $name;
            }
        }
        ksort($slides);   // slide order 1, 2, 3 … 10

        $text = '';
        foreach ($slides as $name) {
            $xml = $zip->getFromName($name);
            if ($xml === false) {
                continue;
            }

            $dom = new \DOMDocument();
            if (!$dom->loadXML($xml, LIBXML_NONET)) {
                continue;
            }

            $xp = new \DOMXPath($dom);
            $xp->registerNamespace('a', 'http://schemas.openxmlformats.org/drawingml/2006/main');

            foreach ($xp->query('//a:t') as $node) {
                $value = trim($node->textContent);
                if ($value !== '') {
                    $text .= $value . ' ';
                }
            }
            $text .= "\n";
        }

        $zip->close();
        return $text;
    }

    private function extractTxtText(string $filePath): string
    {
        $raw = file_get_contents($filePath);
        if ($raw === false) {
            throw new RuntimeException('Unable to read the text file.');
        }

        if (str_starts_with($raw, "\xEF\xBB\xBF")) {
            $raw = substr($raw, 3);
        } elseif (str_starts_with($raw, "\xFF\xFE")) {
            $raw = mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16LE');
        } elseif (str_starts_with($raw, "\xFE\xFF")) {
            $raw = mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16BE');
        } elseif (!mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1256'); // common for Urdu/Arabic
        }

        return $raw;
    }

    /** Guarantees valid UTF-8 and removes junk characters. */
    private function clean(string $text): string
    {
        $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');   // drops invalid bytes
        $text = str_replace("\0", '', $text);
        $text = preg_replace('/[^\P{Cc}\n\t]+/u', ' ', $text) ?? '';  // keeps ZWNJ/ZWJ used in Urdu
        $text = preg_replace('/[ \t]+/u', ' ', $text) ?? '';
        $text = preg_replace('/\n{3,}/', "\n\n", $text) ?? '';

        return trim($text);
    }

    private function looksGarbled(string $text): bool
    {
        $sample = mb_substr(preg_replace('/\s+/u', '', $text), 0, 5000);
        $total = mb_strlen($sample);

        if ($total === 0) {
            return true;
        }

        $readable = preg_match_all('/[\p{L}\p{N}]/u', $sample);
        $broken = substr_count($sample, "\u{FFFD}");

        return ($readable / $total) < 0.5 || ($broken / $total) > 0.05;
    }
}