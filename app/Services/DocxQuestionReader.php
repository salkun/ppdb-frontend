<?php

namespace App\Services;

use App\Models\ExamQuestion;
use App\Support\ExamContent;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Membaca tabel soal dari .docx, termasuk gambar, rumus (Equation Word), dan format teks.
 * Isi yang tidak dapat ditampilkan ditolak dengan pesan, bukan dibuang diam-diam.
 */
class DocxQuestionReader
{
    private const NS_W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
    private const NS_M = 'http://schemas.openxmlformats.org/officeDocument/2006/math';
    private const NS_R = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    private const NS_MC = 'http://schemas.openxmlformats.org/markup-compatibility/2006';

    private const MAX_IMAGE_BYTES = 1024 * 1024;
    private const MAX_TOTAL_IMAGE_BYTES = 6 * 1024 * 1024;

    private ZipArchive $zip;
    private DOMXPath $xpath;
    private array $relations = [];
    private int $imageBytes = 0;

    // Keadaan sel yang sedang dibaca.
    private bool $rich = false;
    private bool $hasObject = false;
    private string $plain = '';

    public function read(string $path): array
    {
        $this->zip = new ZipArchive();
        if ($this->zip->open($path) !== true) {
            throw new RuntimeException('File Word tidak dapat dibuka. Gunakan template .docx yang disediakan.');
        }
        $this->imageBytes = 0;

        try {
            return $this->readTables();
        } finally {
            $this->zip->close();
        }
    }

    private function readTables(): array
    {
        $stat = $this->zip->statName('word/document.xml');
        if (!$stat || $stat['size'] > 10 * 1024 * 1024) {
            throw new RuntimeException('Dokumen Word tidak valid atau ukurannya terlalu besar.');
        }

        $this->xpath = new DOMXPath($this->loadXml((string) $this->zip->getFromName('word/document.xml')));
        $this->xpath->registerNamespace('w', self::NS_W);
        $this->relations = $this->readRelations();

        $questions = [];
        $subjects = [];
        $foundTemplateTable = false;

        foreach ($this->xpath->query('//w:tbl') as $table) {
            $rows = $this->xpath->query('./w:tr', $table);
            if (!$rows || $rows->length < 2) {
                continue;
            }
            $header = array_map(
                fn (DOMElement $cell) => Str::lower(preg_replace('/[^a-z0-9]/i', '', $this->textOf($cell))),
                $this->cells($rows->item(0))
            );
            // Template lama tanpa kolom Mapel tetap diterima.
            $shift = ($header[1] ?? '') === 'mapel' ? 1 : 0;
            if (($header[0] ?? '') !== 'nomor'
                || array_slice($header, 1 + $shift, 6) !== ['pertanyaan', 'a', 'b', 'c', 'd', 'kunci']) {
                continue;
            }
            $foundTemplateTable = true;

            $seenQuestions = [];
            for ($rowIndex = 1; $rowIndex < $rows->length; $rowIndex++) {
                $row = $rowIndex + 1;
                $cells = $this->cells($rows->item($rowIndex));
                $values = [];
                foreach ($cells as $index => $cell) {
                    $values[] = $index >= 1 + $shift && $index <= 5 + $shift
                        ? $this->content($cell, $row)
                        : trim($this->textOf($cell));
                }

                if (count(array_filter($values, fn ($value) => $value !== '')) === 0) {
                    continue;
                }
                $columns = 7 + $shift;
                if (count($values) < $columns) {
                    throw new RuntimeException("Baris {$row} tidak memiliki {$columns} kolom lengkap.");
                }
                $subject = null;
                if ($shift) {
                    $subject = $this->subjectName($values[1], $subjects, $row);
                    array_splice($values, 1, 1);
                }
                [$number, $question] = $values;
                if (!ctype_digit($number) || (int) $number !== count($questions) + 1) {
                    throw new RuntimeException('Kolom Nomor harus berurutan mulai dari 1 dan tidak boleh duplikat.');
                }

                $options = ['A' => $values[2], 'B' => $values[3], 'C' => $values[4], 'D' => $values[5]];
                $correct = strtoupper($values[6]);
                if (ExamQuestion::isScaleSubject($subject)) {
                    // Word sering mengganti tanda minus dengan tanda pisah.
                    $correct = str_replace(['–', '—', '−'], '-', $correct);
                    // Menerima nama lengkap maupun singkatan lama (SS, S, TS, STS), harus berurutan.
                    $keys = array_map(function ($option) {
                        $label = Str::upper(trim(preg_replace('/\s+/', ' ', $option)));

                        return ExamQuestion::SCALE_ABBREVIATIONS[$label]
                            ?? array_search($label, array_map([Str::class, 'upper'], ExamQuestion::SCALE_LABELS), true);
                    }, array_values($options));
                    if ($question === '' || $keys !== ['A', 'B', 'C', 'D'] || !in_array($correct, ['+', '-'], true)) {
                        throw new RuntimeException("Baris {$row}: pernyataan kesiapan harus berpilihan Sangat Sesuai, Sesuai, Tidak Sesuai, Sangat Tidak Sesuai (urut) dengan kunci + atau -.");
                    }
                    $options = ExamQuestion::SCALE_LABELS;
                } elseif ($question === '' || in_array('', $options, true) || !array_key_exists($correct, $options)) {
                    throw new RuntimeException("Baris {$row} harus berisi soal, empat pilihan, dan kunci A/B/C/D.");
                }

                // Soal bergambar boleh berteks sama asalkan gambar atau pilihannya berbeda.
                $identity = Str::lower(preg_replace('/\s+/', ' ', $question));
                if (str_contains($question, '<img') || str_contains($question, '<math')) {
                    $identity .= '|' . implode('|', $options);
                }
                if (isset($seenQuestions[$identity])) {
                    throw new RuntimeException("Soal duplikat ditemukan pada baris {$row}.");
                }
                $seenQuestions[$identity] = true;

                $questions[] = ['subject' => $subject, 'question' => $question, 'options' => $options, 'correct_option' => $correct];
            }
        }

        if (!$foundTemplateTable || !$questions) {
            throw new RuntimeException('Tabel soal tidak ditemukan atau belum berisi soal. Unduh dan gunakan template Word resmi.');
        }

        return $questions;
    }

    /** Rapikan nama mapel; beda huruf besar/kecil dianggap mapel yang sama. */
    private function subjectName(string $value, array &$known, int $row): string
    {
        $name = trim(preg_replace('/\s+/u', ' ', $value));
        if (Str::startsWith(Str::lower($name), 'kesiapan')) {
            $aspect = trim(preg_replace('/^kesiapan\s*:?/iu', '', $name));
            $name = ExamQuestion::SCALE_PREFIX . ' ' . ($aspect !== '' ? $aspect : 'Umum');
        }
        if ($name === '' || mb_strlen($name) > 100) {
            throw new RuntimeException("Baris {$row}: kolom Mapel wajib diisi (maksimal 100 karakter).");
        }

        return $known[Str::lower($name)] ??= $name;
    }

    private function loadXml(string $xml): DOMDocument
    {
        $previous = libxml_use_internal_errors(true);
        $document = new DOMDocument();
        $loaded = $xml !== '' && $document->loadXML($xml, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (!$loaded) {
            throw new RuntimeException('Struktur dokumen Word tidak valid.');
        }

        return $document;
    }

    private function readRelations(): array
    {
        $xml = $this->zip->getFromName('word/_rels/document.xml.rels');
        if (!is_string($xml)) {
            return [];
        }
        $relations = [];
        foreach ($this->loadXml($xml)->getElementsByTagName('Relationship') as $relation) {
            if ($relation->getAttribute('TargetMode') !== 'External') {
                $relations[$relation->getAttribute('Id')] = $relation->getAttribute('Target');
            }
        }

        return $relations;
    }

    private function cells(\DOMNode $row): array
    {
        return iterator_to_array($this->xpath->query('./w:tc', $row));
    }

    private function textOf(DOMElement $cell): string
    {
        $text = '';
        foreach ($this->xpath->query('.//w:t', $cell) as $node) {
            $text .= $node->textContent;
        }

        return $text;
    }

    /** Teks biasa bila bisa, HTML bertanda MARKER bila ada gambar, rumus, atau format. */
    private function content(DOMElement $cell, int $row): string
    {
        $this->rich = false;
        $this->hasObject = false;
        $this->plain = '';

        if ($this->xpath->query('.//w:txbxContent', $cell)->length) {
            throw new RuntimeException("Baris {$row}: kotak teks (text box) tidak didukung. Ketik langsung di dalam sel.");
        }

        $paragraphs = [];
        foreach ($this->xpath->query('.//w:p', $cell) as $paragraph) {
            $paragraphs[] = $this->walk($paragraph, $row);
            $this->plain .= "\n";
        }
        while ($paragraphs && trim(end($paragraphs)) === '') {
            array_pop($paragraphs);
        }
        while ($paragraphs && trim($paragraphs[0]) === '') {
            array_shift($paragraphs);
        }

        $plain = trim($this->plain);
        if ($plain === '' && !$this->hasObject) {
            return '';
        }

        // Teks yang kebetulan diawali penanda tetap harus lewat jalur HTML yang sudah di-escape.
        $rich = $this->rich || count($paragraphs) > 1 || str_starts_with($plain, ExamContent::MARKER);

        return $rich ? ExamContent::MARKER . trim(implode('<br>', $paragraphs)) : $plain;
    }

    private function walk(DOMElement $node, int $row): string
    {
        $html = '';
        foreach ($this->elements($node) as $child) {
            if ($child->namespaceURI === self::NS_W) {
                if ($child->localName === 'r') {
                    $html .= $this->run($child, $row);
                } elseif (in_array($child->localName, ['hyperlink', 'ins', 'moveTo', 'smartTag', 'customXml', 'sdt', 'sdtContent', 'fldSimple'], true)) {
                    $html .= $this->walk($child, $row);
                }
            } elseif ($child->namespaceURI === self::NS_M) {
                if ($child->localName === 'oMathPara') {
                    $html .= $this->walk($child, $row);
                } elseif ($child->localName === 'oMath') {
                    $this->rich = $this->hasObject = true;
                    $html .= '<math xmlns="http://www.w3.org/1998/Math/MathML">' . $this->math($child, $row) . '</math>';
                }
            } elseif ($child->namespaceURI === self::NS_MC && $child->localName === 'AlternateContent') {
                $html .= $this->fallback($child, fn (DOMElement $fallback) => $this->walk($fallback, $row));
            }
        }

        return $html;
    }

    private function run(DOMElement $run, int $row): string
    {
        $html = '';
        foreach ($this->elements($run) as $child) {
            if ($child->namespaceURI === self::NS_MC && $child->localName === 'AlternateContent') {
                $html .= $this->fallback($child, fn (DOMElement $fallback) => $this->run($fallback, $row));
                continue;
            }
            if ($child->namespaceURI !== self::NS_W) {
                continue;
            }
            switch ($child->localName) {
                case 't':
                    $this->plain .= $child->textContent;
                    $html .= $this->escape($child->textContent);
                    break;
                case 'tab':
                    $this->plain .= ' ';
                    $html .= ' ';
                    break;
                case 'noBreakHyphen':
                    $this->plain .= '-';
                    $html .= '-';
                    break;
                case 'br':
                case 'cr':
                    $this->rich = true;
                    $this->plain .= "\n";
                    $html .= '<br>';
                    break;
                case 'drawing':
                case 'pict':
                    $html .= $this->image($child, $row);
                    break;
                case 'object':
                    throw new RuntimeException("Baris {$row}: rumus Equation 3.0/MathType atau objek sisipan tidak didukung. Gunakan menu Insert > Equation di Word.");
                case 'sym':
                    throw new RuntimeException("Baris {$row}: simbol dari font khusus tidak dapat dibaca. Sisipkan lewat Insert > Equation.");
            }
        }

        return $html === '' ? '' : $this->format($run, $html);
    }

    private function format(DOMElement $run, string $html): string
    {
        $properties = $this->child($run, self::NS_W, 'rPr');
        if (!$properties) {
            return $html;
        }

        $tags = [];
        foreach (['b' => 'b', 'i' => 'i', 'u' => 'u'] as $name => $tag) {
            $setting = $this->child($properties, self::NS_W, $name);
            if ($setting && !in_array($setting->getAttributeNS(self::NS_W, 'val'), ['0', 'false', 'none'], true)) {
                $tags[] = $tag;
            }
        }
        $align = $this->child($properties, self::NS_W, 'vertAlign')?->getAttributeNS(self::NS_W, 'val');
        if ($align === 'superscript') {
            $tags[] = 'sup';
        } elseif ($align === 'subscript') {
            $tags[] = 'sub';
        }

        foreach ($tags as $tag) {
            $this->rich = true;
            $html = "<{$tag}>{$html}</{$tag}>";
        }

        return $html;
    }

    private function image(DOMElement $node, int $row): string
    {
        $id = '';
        $width = 0;
        foreach ($node->getElementsByTagName('*') as $element) {
            if ($element->localName === 'blip') {
                $id = $element->getAttributeNS(self::NS_R, 'embed');
            } elseif ($element->localName === 'imagedata') {
                $id = $element->getAttributeNS(self::NS_R, 'id');
            } elseif ($element->localName === 'extent' && $element->hasAttribute('cx')) {
                $width = (int) round(((int) $element->getAttribute('cx')) / 9525); // EMU ke piksel
            }
        }

        $target = $this->relations[$id] ?? null;
        if (!$target) {
            throw new RuntimeException("Baris {$row}: bentuk, grafik, atau gambar tertaut tidak didukung. Sisipkan sebagai gambar (Insert > Pictures).");
        }
        $name = str_starts_with($target, '/') ? ltrim($target, '/') : 'word/' . $target;
        $stat = $this->zip->statName($name);
        if (!$stat) {
            throw new RuntimeException("Baris {$row}: berkas gambar tidak ditemukan di dalam dokumen.");
        }
        if ($stat['size'] > self::MAX_IMAGE_BYTES) {
            throw new RuntimeException("Baris {$row}: gambar lebih dari 1 MB. Perkecil dengan Picture Format > Compress Pictures.");
        }
        $this->imageBytes += $stat['size'];
        if ($this->imageBytes > self::MAX_TOTAL_IMAGE_BYTES) {
            throw new RuntimeException('Total gambar dalam satu dokumen lebih dari 6 MB. Kompres gambar terlebih dahulu.');
        }

        $bytes = (string) $this->zip->getFromName($name);
        $info = @getimagesizefromstring($bytes);
        if (!$info || !in_array($info['mime'], ['image/png', 'image/jpeg', 'image/gif'], true)) {
            throw new RuntimeException("Baris {$row}: format gambar tidak didukung. Gunakan PNG, JPG, atau GIF.");
        }

        $this->rich = $this->hasObject = true;
        $width = $width > 0 ? $width : $info[0];

        return '<img src="data:' . $info['mime'] . ';base64,' . base64_encode($bytes) . '" width="' . $width . '" alt="Gambar soal">';
    }

    /** Konversi rumus Word (OMML) ke MathML. */
    private function math(DOMElement $node, int $row): string
    {
        $html = '';
        foreach ($this->elements($node) as $child) {
            $html .= $this->mathElement($child, $row);
        }

        return $html;
    }

    private function mathElement(DOMElement $element, int $row): string
    {
        // Properti (fPr, ctrlPr, w:rPr, dan sejenisnya) bukan isi rumus.
        if (str_ends_with($element->localName, 'Pr')) {
            return '';
        }
        if ($element->namespaceURI === self::NS_W) {
            return in_array($element->localName, ['ins', 'moveTo', 'sdt', 'sdtContent'], true)
                ? $this->math($element, $row)
                : '';
        }
        if ($element->namespaceURI !== self::NS_M) {
            return '';
        }

        $part = function (string $name) use ($element, $row) {
            $child = $this->child($element, self::NS_M, $name);

            return '<mrow>' . ($child ? $this->math($child, $row) : '') . '</mrow>';
        };

        switch ($element->localName) {
            case 'r':
                return $this->mathRun($element);
            case 'f':
                $type = $this->mathProperty($element, 'type');
                if ($type === 'lin') {
                    return '<mrow>' . $part('num') . '<mo>/</mo>' . $part('den') . '</mrow>';
                }

                return ($type === 'noBar' ? '<mfrac linethickness="0">' : '<mfrac>') . $part('num') . $part('den') . '</mfrac>';
            case 'sSup':
                return '<msup>' . $part('e') . $part('sup') . '</msup>';
            case 'sSub':
                return '<msub>' . $part('e') . $part('sub') . '</msub>';
            case 'sSubSup':
                return '<msubsup>' . $part('e') . $part('sub') . $part('sup') . '</msubsup>';
            case 'sPre':
                return '<mmultiscripts>' . $part('e') . '<mprescripts/>' . $part('sub') . $part('sup') . '</mmultiscripts>';
            case 'rad':
                $degree = $this->child($element, self::NS_M, 'deg');
                $hidden = $this->isOn($this->mathProperty($element, 'degHide'));

                return $hidden || !$degree || trim($degree->textContent) === ''
                    ? '<msqrt>' . $part('e') . '</msqrt>'
                    : '<mroot>' . $part('e') . $part('deg') . '</mroot>';
            case 'd':
                $items = [];
                foreach ($this->elements($element) as $child) {
                    if ($child->localName === 'e') {
                        $items[] = '<mrow>' . $this->math($child, $row) . '</mrow>';
                    }
                }
                $separator = $this->operator($this->mathProperty($element, 'sepChr') ?? '|');

                return '<mrow>' . $this->operator($this->mathProperty($element, 'begChr') ?? '(')
                    . implode($separator, $items)
                    . $this->operator($this->mathProperty($element, 'endChr') ?? ')') . '</mrow>';
            case 'nary':
                $symbol = $this->operator($this->mathProperty($element, 'chr') ?? '∫');
                $sub = $this->isOn($this->mathProperty($element, 'subHide')) ? null : $part('sub');
                $sup = $this->isOn($this->mathProperty($element, 'supHide')) ? null : $part('sup');
                $under = $this->mathProperty($element, 'limLoc') === 'undOvr';
                if ($sub !== null && $sup !== null) {
                    $tag = $under ? 'munderover' : 'msubsup';
                    $symbol = "<{$tag}>{$symbol}{$sub}{$sup}</{$tag}>";
                } elseif ($sub !== null) {
                    $tag = $under ? 'munder' : 'msub';
                    $symbol = "<{$tag}>{$symbol}{$sub}</{$tag}>";
                } elseif ($sup !== null) {
                    $tag = $under ? 'mover' : 'msup';
                    $symbol = "<{$tag}>{$symbol}{$sup}</{$tag}>";
                }

                return '<mrow>' . $symbol . $part('e') . '</mrow>';
            case 'func':
                return '<mrow>' . $part('fName') . '<mo>&#x2061;</mo>' . $part('e') . '</mrow>';
            case 'limLow':
                return '<munder>' . $part('e') . $part('lim') . '</munder>';
            case 'limUpp':
                return '<mover>' . $part('e') . $part('lim') . '</mover>';
            case 'acc':
                $accent = $this->mathProperty($element, 'chr') ?? "\u{0302}";
                $accent = strtr($accent, ["\u{0302}" => '^', "\u{0303}" => '~', "\u{0305}" => '¯', "\u{0307}" => '˙', "\u{20D7}" => '→']);

                return '<mover accent="true">' . $part('e') . $this->operator($accent) . '</mover>';
            case 'bar':
                return $this->mathProperty($element, 'pos') === 'top'
                    ? '<mover accent="true">' . $part('e') . '<mo>¯</mo></mover>'
                    : '<munder accentunder="true">' . $part('e') . '<mo>_</mo></munder>';
            case 'groupChr':
                $symbol = $this->operator($this->mathProperty($element, 'chr') ?? '⏟');
                $tag = $this->mathProperty($element, 'pos') === 'top' ? 'mover' : 'munder';

                return "<{$tag}>" . $part('e') . $symbol . "</{$tag}>";
            case 'm':
            case 'eqArr':
                $rows = '';
                foreach ($this->elements($element) as $child) {
                    if ($child->localName === 'mr') {
                        $cells = '';
                        foreach ($this->elements($child) as $cell) {
                            if ($cell->localName === 'e') {
                                $cells .= '<mtd>' . $this->math($cell, $row) . '</mtd>';
                            }
                        }
                        $rows .= "<mtr>{$cells}</mtr>";
                    } elseif ($child->localName === 'e') {
                        $rows .= '<mtr><mtd>' . $this->math($child, $row) . '</mtd></mtr>';
                    }
                }

                return "<mtable>{$rows}</mtable>";
            case 'box':
            case 'borderBox':
                return $part('e');
            case 'oMath':
                return $this->math($element, $row);
            default:
                throw new RuntimeException("Baris {$row}: ada bagian rumus yang belum didukung ({$element->localName}). Sederhanakan rumus atau sisipkan sebagai gambar.");
        }
    }

    private function mathRun(DOMElement $run): string
    {
        $text = '';
        foreach ($this->elements($run) as $child) {
            if ($child->localName === 't') {
                $text .= $child->textContent;
            }
        }
        $this->plain .= $text;

        $properties = $this->child($run, self::NS_M, 'rPr');
        if ($properties && $this->child($properties, self::NS_M, 'nor')) {
            return '<mtext>' . $this->escape($text) . '</mtext>';
        }
        // Huruf tegak (misalnya nama fungsi "sin") tetap satu kata.
        $upright = $properties
            && $this->child($properties, self::NS_M, 'sty')?->getAttributeNS(self::NS_M, 'val') === 'p';

        preg_match_all($upright ? '/\d+(?:[.,]\d+)*|\p{L}+|\s+|./u' : '/\d+(?:[.,]\d+)*|\p{L}|\s+|./u', $text, $matches);
        $html = '';
        foreach ($matches[0] as $token) {
            if (trim($token) === '') {
                continue;
            }
            if (preg_match('/^\d/', $token)) {
                $html .= "<mn>{$token}</mn>";
            } elseif (preg_match('/^\p{L}/u', $token)) {
                $variant = $upright ? ' mathvariant="normal"' : '';
                $html .= "<mi{$variant}>" . $this->escape($token) . '</mi>';
            } else {
                $html .= $this->operator($token);
            }
        }

        return $html;
    }

    private function operator(string $symbol): string
    {
        $this->plain .= $symbol;

        return $symbol === '' ? '' : '<mo>' . $this->escape($symbol) . '</mo>';
    }

    private function mathProperty(DOMElement $element, string $name): ?string
    {
        $properties = $this->child($element, self::NS_M, $element->localName . 'Pr');
        $property = $properties ? $this->child($properties, self::NS_M, $name) : null;

        return $property?->getAttributeNS(self::NS_M, 'val');
    }

    private function isOn(?string $value): bool
    {
        return in_array($value, ['1', 'on', 'true'], true);
    }

    private function fallback(DOMElement $alternate, callable $read): string
    {
        $fallback = $this->child($alternate, self::NS_MC, 'Fallback');

        return $fallback ? $read($fallback) : '';
    }

    private function child(DOMElement $node, string $namespace, string $name): ?DOMElement
    {
        foreach ($this->elements($node) as $child) {
            if ($child->namespaceURI === $namespace && $child->localName === $name) {
                return $child;
            }
        }

        return null;
    }

    /** @return DOMElement[] */
    private function elements(DOMElement $node): array
    {
        return array_values(array_filter(
            iterator_to_array($node->childNodes),
            fn ($child) => $child instanceof DOMElement
        ));
    }

    private function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
