<?php

namespace App\Support;

use DomainException;
use XMLReader;
use ZipArchive;

/** Tek sayfalık Excel dosyası yazar; Excel, Google E-Tablolar ve LibreOffice dosyalarının ilk sayfasını ve CSV'yi okur. */
class Xlsx
{
    private const MAX_ROWS = 20000;

    private const MAX_XML = 80 * 1024 * 1024;

    /**
     * @param  string[]  $headers
     * @param  iterable<array>  $rows
     * @param  array<int,string[]>  $choices  sütun sırası => hücrede açılan listedeki seçenekler
     * @param  int[]  $text  metin biçimindeki sütunlar (baştaki sıfırı kaybolmasın)
     * @return string geçici dosyanın yolu
     */
    public static function write(string $sheet, array $headers, iterable $rows, array $choices = [], array $text = []): string
    {
        $width = fn ($i) => min(40, max(12, mb_strlen($headers[$i]) + 4));
        $xml = '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>';
        foreach (array_keys($headers) as $i) {
            $xml .= '<col min="'.($i + 1).'" max="'.($i + 1).'" width="'.$width($i).'" customWidth="1" style="'.(in_array($i, $text) ? 2 : 0).'"/>';
        }
        $xml .= '</cols><sheetData>'.self::row(1, $headers, array_fill(0, count($headers), 1));

        $n = 1;
        foreach ($rows as $row) {
            $xml .= self::row(++$n, array_values($row), array_map(fn ($i) => in_array($i, $text) ? 2 : 0, array_keys($headers)));
        }
        $xml .= '</sheetData>';

        $lists = array_values(array_filter($choices));
        $validations = '';
        foreach (array_keys(array_filter($choices)) as $i => $column) {
            [$cell, $list] = [self::column($column), self::column($i)];
            $validations .= "<dataValidation type=\"list\" allowBlank=\"1\" showErrorMessage=\"0\" sqref=\"{$cell}2:{$cell}".self::MAX_ROWS."\"><formula1>Listeler!\${$list}\$1:\${$list}\$".count($lists[$i]).'</formula1></dataValidation>';
        }
        if ($validations) {
            $xml .= '<dataValidations count="'.count($lists).'">'.$validations.'</dataValidations>';
        }
        $xml .= '</worksheet>';

        $listXml = '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
        for ($i = 0, $max = $lists ? max(array_map('count', $lists)) : 0; $i < $max; $i++) {
            $listXml .= self::row($i + 1, array_map(fn ($list) => array_values($list)[$i] ?? null, $lists), []);
        }
        $listXml .= '</sheetData></worksheet>';

        $head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $main = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $office = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $type = 'application/vnd.openxmlformats-officedocument.spreadsheetml';
        $files = [
            '[Content_Types].xml' => '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
                ."<Override PartName=\"/xl/workbook.xml\" ContentType=\"$type.sheet.main+xml\"/><Override PartName=\"/xl/worksheets/sheet1.xml\" ContentType=\"$type.worksheet+xml\"/><Override PartName=\"/xl/worksheets/sheet2.xml\" ContentType=\"$type.worksheet+xml\"/><Override PartName=\"/xl/styles.xml\" ContentType=\"$type.styles+xml\"/></Types>",
            '_rels/.rels' => "<Relationships xmlns=\"http://schemas.openxmlformats.org/package/2006/relationships\"><Relationship Id=\"rId1\" Type=\"$office/officeDocument\" Target=\"xl/workbook.xml\"/></Relationships>",
            'xl/workbook.xml' => "<workbook xmlns=\"$main\" xmlns:r=\"$office\"><sheets><sheet name=\"".self::escape($sheet).'" sheetId="1" r:id="rId1"/><sheet name="Listeler" sheetId="2" state="hidden" r:id="rId2"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => "<Relationships xmlns=\"http://schemas.openxmlformats.org/package/2006/relationships\"><Relationship Id=\"rId1\" Type=\"$office/worksheet\" Target=\"worksheets/sheet1.xml\"/><Relationship Id=\"rId2\" Type=\"$office/worksheet\" Target=\"worksheets/sheet2.xml\"/><Relationship Id=\"rId3\" Type=\"$office/styles\" Target=\"styles.xml\"/></Relationships>",
            'xl/styles.xml' => "<styleSheet xmlns=\"$main\"><fonts count=\"2\"><font><sz val=\"11\"/><name val=\"Calibri\"/></font><font><b/><sz val=\"11\"/><name val=\"Calibri\"/></font></fonts>"
                .'<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFE7EDFB"/></patternFill></fill></fills>'
                .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/><xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/></cellXfs></styleSheet>',
            'xl/worksheets/sheet1.xml' => $xml,
            'xl/worksheets/sheet2.xml' => $listXml,
        ];

        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        foreach ($files as $name => $content) {
            $zip->addFromString($name, $head.$content);
        }
        $zip->close();

        return $path;
    }

    /** @return array<int,array<int,string>> satır numarası => hücreler (sütun sırası => metin); boş satırlar atlanır */
    public static function read(string $path): array
    {
        $start = (string) file_get_contents($path, length: 8);

        if (str_starts_with($start, "\xD0\xCF\x11\xE0")) {
            throw new DomainException('Bu eski biçimde (.xls) veya şifreli bir dosya. Excel\'de "Farklı kaydet" ile .xlsx olarak kaydedin.');
        }

        return str_starts_with($start, 'PK') ? self::readXlsx($path) : self::readCsv($path);
    }

    private static function readXlsx(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new DomainException('Excel dosyası açılamadı, bozuk olabilir.');
        }

        try {
            $sheet = self::firstSheet($zip);
            $shared = $zip->locateName('xl/sharedStrings.xml') === false ? [] : self::sharedStrings(self::part($zip, 'xl/sharedStrings.xml'));

            return self::cells(self::part($zip, $sheet), $shared);
        } finally {
            $zip->close();
        }
    }

    private static function firstSheet(ZipArchive $zip): string
    {
        $book = simplexml_load_string(self::part($zip, 'xl/workbook.xml'), options: LIBXML_NONET);
        $rels = simplexml_load_string(self::part($zip, 'xl/_rels/workbook.xml.rels'), options: LIBXML_NONET);
        $sheets = $book ? $book->xpath('//*[local-name()="sheet"]') : [];
        $id = $sheets ? (string) ($sheets[0]->xpath('@*[local-name()="id"]')[0] ?? '') : '';

        foreach ($rels ? $rels->xpath('//*[local-name()="Relationship"]') : [] as $rel) {
            if ((string) $rel['Id'] === $id) {
                $target = (string) $rel['Target'];

                return str_starts_with($target, '/') ? ltrim($target, '/') : 'xl/'.$target;
            }
        }

        throw new DomainException('Dosyada sayfa bulunamadı.');
    }

    private static function part(ZipArchive $zip, string $name): string
    {
        $stat = $zip->statName($name);
        if (! $stat) {
            throw new DomainException('Bu bir Excel dosyası değil.');
        }
        if ($stat['size'] > self::MAX_XML) {
            throw new DomainException('Dosya çok büyük, parçalara bölün.');
        }

        $xml = (string) $zip->getFromName($name);
        if (stripos($xml, '<!DOCTYPE') !== false) {
            throw new DomainException('Dosya okunamadı.');
        }

        return $xml;
    }

    /** @return string[] */
    private static function sharedStrings(string $xml): array
    {
        $strings = [];
        $reader = XMLReader::XML($xml, null, LIBXML_NONET);
        $current = null;
        $phonetic = false;
        while (@$reader->read()) {
            $name = $reader->localName;
            if ($name === 'si') {
                if ($reader->nodeType === XMLReader::ELEMENT) {
                    $current = '';
                    if ($reader->isEmptyElement) {
                        $strings[] = '';
                    }
                } else {
                    $strings[] = $current;
                }
            } elseif ($name === 'rPh') {
                $phonetic = $reader->nodeType === XMLReader::ELEMENT;
            } elseif ($name === 't' && $reader->nodeType === XMLReader::ELEMENT && ! $phonetic) {
                $current .= $reader->readString();
            }
        }

        return $strings;
    }

    private static function cells(string $xml, array $shared): array
    {
        $rows = [];
        $reader = XMLReader::XML($xml, null, LIBXML_NONET);
        $row = 0;
        $column = -1;
        $type = '';
        while (@$reader->read()) {
            if ($reader->nodeType !== XMLReader::ELEMENT) {
                continue;
            }
            switch ($reader->localName) {
                case 'row':
                    $row = (int) ($reader->getAttribute('r') ?: $row + 1);
                    $column = -1;
                    break;
                case 'c':
                    $column = preg_match('/^([A-Z]+)/', (string) $reader->getAttribute('r'), $m) ? self::index($m[1]) : $column + 1;
                    $type = (string) $reader->getAttribute('t');
                    break;
                case 'v':
                case 'is':
                    $value = $reader->readString();
                    $value = match ($type) {
                        's' => $shared[(int) $value] ?? '',
                        'b' => $value === '1' ? 'evet' : 'hayır',
                        'e' => '',
                        // 8.6912345678901E+12 biçimindeki barkodlar tam sayıya çevrilir.
                        'n', '' => self::numeric($value),
                        default => $value,
                    };
                    if (trim($value) !== '' && $column < 100) {
                        $rows[$row][$column] = trim($value);
                    }
                    break;
            }
            if (count($rows) > self::MAX_ROWS) {
                throw new DomainException('En çok '.number_format(self::MAX_ROWS, 0, ',', '.').' satır yüklenebilir, dosyayı bölün.');
            }
        }

        return $rows;
    }

    /** Sayı hücresindeki 124.125, metin olarak yazılmış 1.500 (bin beş yüz) ile karışmasın diye dördüncü ondalık eklenir. */
    private static function numeric(string $value): string
    {
        if (is_numeric($value) && stripos($value, 'e') !== false) {
            $value = rtrim(rtrim(number_format((float) $value, 6, '.', ''), '0'), '.');
        }

        return preg_match('/\.\d{3}$/', $value) ? $value.'0' : $value;
    }

    private static function readCsv(string $path): array
    {
        $text = (string) file_get_contents($path);
        if (str_contains(substr($text, 0, 1000), "\0")) {
            throw new DomainException('Dosya biçimi tanınmadı. .xlsx veya .csv yükleyin.');
        }
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
        if (! mb_check_encoding($text, 'UTF-8')) {
            $text = iconv('Windows-1254', 'UTF-8//IGNORE', $text);
        }

        $first = strtok($text, "\r\n") ?: '';
        $counts = array_map(fn ($d) => substr_count($first, $d), [';' => ';', ',' => ',', "\t" => "\t"]);
        $delimiter = array_search(max($counts), $counts);

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $text);
        rewind($stream);
        $rows = [];
        for ($n = 1; ($cells = fgetcsv($stream, null, $delimiter, escape: '')) !== false; $n++) {
            // Kendi CSV çıktımızda formül koruması için konan kesme işareti geri alınır.
            $cells = array_filter(array_map(fn ($v) => trim(preg_replace("/^'(?=[=+\\-@])/", '', (string) $v)), $cells), fn ($v) => $v !== '');
            if ($cells) {
                $rows[$n] = $cells;
            }
            if (count($rows) > self::MAX_ROWS) {
                throw new DomainException('En çok '.number_format(self::MAX_ROWS, 0, ',', '.').' satır yüklenebilir, dosyayı bölün.');
            }
        }

        return $rows;
    }

    private static function row(int $n, array $values, array $styles): string
    {
        $xml = "<row r=\"$n\">";
        foreach ($values as $i => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $cell = 'r="'.self::column($i).$n.'"'.(($styles[$i] ?? 0) ? ' s="'.$styles[$i].'"' : '');
            $xml .= is_int($value) || is_float($value)
                ? "<c $cell><v>$value</v></c>"
                : "<c $cell t=\"inlineStr\"><is><t xml:space=\"preserve\">".self::escape((string) $value).'</t></is></c>';
        }

        return $xml.'</row>';
    }

    private static function escape(string $value): string
    {
        // XML'de geçersiz denetim karakterleri dosyayı açılmaz yapar.
        return htmlspecialchars(mb_substr(preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value), 0, 32000), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function column(int $index): string
    {
        $name = '';
        for ($index++; $index > 0; $index = intdiv($index - 1, 26)) {
            $name = chr(65 + ($index - 1) % 26).$name;
        }

        return $name;
    }

    private static function index(string $name): int
    {
        return array_reduce(str_split($name), fn ($sum, $char) => $sum * 26 + ord($char) - 64, 0) - 1;
    }
}
