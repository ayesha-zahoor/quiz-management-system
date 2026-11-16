<?php
namespace App\Services\AI;

use Smalot\PdfParser\Parser;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpPresentation\IOFactory as PresentationIOFactory;
use PhpOffice\PhpPresentation\Shape\RichText;
use ZipArchive;
use RuntimeException;

class DocumentProcessingService
{
    public function extractText(string $filePath): string
    {
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        return match ($extension) {
            'pdf' => $this->extractPdfText($filePath),
            'docx' => $this->extractDocxText($filePath),
            'txt' => $this->extractTxtText($filePath),
            'pptx' => $this->extractPptxText($filePath),
            default => throw new RuntimeException('Unsupported file format.')
        };
    }

    private function extractPdfText(string $filePath): string
    {
        $parser = new Parser();

        $pdf = $parser->parseFile($filePath);

        return $pdf->getText();
    }
    
   private function extractPptxText(string $filePath): string
{
    $zip = new ZipArchive();

    if ($zip->open($filePath) !== true) {
        throw new RuntimeException('Unable to open the PowerPoint file.');
    }

    $text = '';

    for ($i = 0; $i < $zip->numFiles; $i++) {
        $fileName = $zip->getNameIndex($i);

        if (!preg_match('/^ppt\/slides\/slide\d+\.xml$/', $fileName)) {
            continue;
        }

        $xml = $zip->getFromIndex($i);

        if ($xml === false) {
            continue;
        }

        $document = new \DOMDocument();

        if (!$document->loadXML($xml)) {
            continue;
        }

        $xpath = new \DOMXPath($document);
        $xpath->registerNamespace(
            'a',
            'http://schemas.openxmlformats.org/drawingml/2006/main'
        );

        $textNodes = $xpath->query('//a:t');

        foreach ($textNodes as $node) {
            $value = trim($node->textContent);

            if ($value !== '') {
                $text .= $value . ' ';
            }
        }

        $text .= "\n";
    }

    $zip->close();

    $text = trim($text);

    if ($text === '') {
        throw new RuntimeException('No readable text found in the PowerPoint file.');
    }

    return $text; 
}
    private function extractDocxText(string $filePath): string
    {
        $document = IOFactory::load($filePath);

        $text = '';

        foreach ($document->getSections() as $section) {
            foreach ($section->getElements() as $element) {
                if (method_exists($element, 'getText')) {
                    $text .= $element->getText() . "\n";
                }
            }
        }

        return $text;
    }

    private function extractTxtText(string $filePath): string
    {
        $text = file_get_contents($filePath);

        if ($text === false) {
            throw new RuntimeException('Unable to read the text file.');
        }

        return $text;
    }
}
