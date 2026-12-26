<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Generator .xlsx ringan tanpa ekstensi zip maupun dependency tambahan.
 *
 * Semua nilai teks disimpan sebagai inline string (bukan formula), sehingga
 * nomor WhatsApp/NIM tetap utuh dan aman dari formula injection.
 */
class XlsxExport
{
    private const MIME = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    /**
     * @param  array<int, array{label: string, width?: int|float, wrap?: bool, text?: bool}>  $columns
     * @param  iterable<int, array<int, mixed>>  $rows
     */
    public static function download(string $filename, string $sheetName, array $columns, iterable $rows): StreamedResponse
    {
        $content = self::build($sheetName, $columns, $rows);

        return response()->streamDownload(function () use ($content) {
            echo $content;
        }, $filename, [
            'Content-Type' => self::MIME,
        ]);
    }

    /** Format waktu lokal (WIB) yang sama untuk semua ekspor Excel. */
    public static function localDateTime(?CarbonInterface $date): string
    {
        if (! $date) {
            return '';
        }

        return $date->copy()
            ->timezone(config('app.display_timezone', 'Asia/Jakarta'))
            ->format('Y-m-d H:i:s').' WIB';
    }

    /**
     * @param  array<int, array{label: string, width?: int|float, wrap?: bool, text?: bool}>  $columns
     * @param  iterable<int, array<int, mixed>>  $rows
     */
    public static function build(string $sheetName, array $columns, iterable $rows): string
    {
        $columns = array_values($columns) ?: [['label' => 'Data']];
        $sheetName = self::sheetName($sheetName);

        $sheetData = '<row r="1" ht="26" customHeight="1">';
        foreach ($columns as $index => $column) {
            $ref = self::columnLetter($index).'1';
            $sheetData .= '<c r="'.$ref.'" t="inlineStr" s="1"><is><t xml:space="preserve">'
                .self::xml((string) ($column['label'] ?? '')).'</t></is></c>';
        }
        $sheetData .= '</row>';

        $rowNumber = 1;
        foreach ($rows as $row) {
            $rowNumber++;
            $values = array_values(is_array($row) ? $row : (array) $row);

            $sheetData .= '<row r="'.$rowNumber.'">';
            foreach ($columns as $index => $column) {
                $value = $values[$index] ?? '';
                $ref = self::columnLetter($index).$rowNumber;
                $style = ! empty($column['text']) ? 4 : (! empty($column['wrap']) ? 3 : 2);

                if ((is_int($value) || is_float($value)) && empty($column['text'])) {
                    $sheetData .= '<c r="'.$ref.'" s="'.$style.'"><v>'.$value.'</v></c>';
                } else {
                    $sheetData .= '<c r="'.$ref.'" t="inlineStr" s="'.$style.'"><is><t xml:space="preserve">'
                        .self::xml((string) ($value ?? '')).'</t></is></c>';
                }
            }
            $sheetData .= '</row>';
        }

        $lastColumn = self::columnLetter(count($columns) - 1);
        $range = 'A1:'.$lastColumn.$rowNumber;

        $colsXml = '';
        foreach ($columns as $index => $column) {
            $width = max(4, min(80, (float) ($column['width'] ?? 18)));
            $colsXml .= '<col min="'.($index + 1).'" max="'.($index + 1).'" width="'
                .self::number($width).'" customWidth="1"/>';
        }

        $formulaSafe = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $mainNs = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $relNs = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $pkgRelNs = 'http://schemas.openxmlformats.org/package/2006/relationships';
        $ctNs = 'http://schemas.openxmlformats.org/package/2006/content-types';

        $sheetXml = $formulaSafe
            .'<worksheet xmlns="'.$mainNs.'">'
            .'<dimension ref="'.$range.'"/>'
            .'<sheetViews><sheetView workbookViewId="0">'
            .'<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>'
            .'</sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="18"/>'
            .'<cols>'.$colsXml.'</cols>'
            .'<sheetData>'.$sheetData.'</sheetData>'
            .'<autoFilter ref="'.$range.'"/>'
            .'</worksheet>';

        $stylesXml = $formulaSafe
            .'<styleSheet xmlns="'.$mainNs.'">'
            .'<fonts count="2">'
            .'<font><sz val="11"/><color rgb="FF0F172A"/><name val="Calibri"/><family val="2"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/><family val="2"/></font>'
            .'</fonts>'
            .'<fills count="3">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF0F172A"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="2">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border>'
            .'<left style="thin"><color rgb="FFE2E8F0"/></left>'
            .'<right style="thin"><color rgb="FFE2E8F0"/></right>'
            .'<top style="thin"><color rgb="FFE2E8F0"/></top>'
            .'<bottom style="thin"><color rgb="FFE2E8F0"/></bottom>'
            .'<diagonal/>'
            .'</border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="5">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">'
            .'<alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1">'
            .'<alignment vertical="top"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1">'
            .'<alignment vertical="top" wrapText="1"/></xf>'
            .'<xf numFmtId="49" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1">'
            .'<alignment vertical="top"/></xf>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';

        $workbookXml = $formulaSafe
            .'<workbook xmlns="'.$mainNs.'" xmlns:r="'.$relNs.'">'
            .'<bookViews><workbookView/></bookViews>'
            .'<sheets><sheet name="'.self::xml($sheetName).'" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';

        $workbookRels = $formulaSafe
            .'<Relationships xmlns="'.$pkgRelNs.'">'
            .'<Relationship Id="rId1" Type="'.$relNs.'/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="'.$relNs.'/styles" Target="styles.xml"/>'
            .'</Relationships>';

        $rootRels = $formulaSafe
            .'<Relationships xmlns="'.$pkgRelNs.'">'
            .'<Relationship Id="rId1" Type="'.$relNs.'/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';

        $contentTypes = $formulaSafe
            .'<Types xmlns="'.$ctNs.'">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';

        return self::zip([
            '[Content_Types].xml'        => $contentTypes,
            '_rels/.rels'                => $rootRels,
            'xl/workbook.xml'            => $workbookXml,
            'xl/_rels/workbook.xml.rels' => $workbookRels,
            'xl/styles.xml'              => $stylesXml,
            'xl/worksheets/sheet1.xml'   => $sheetXml,
        ]);
    }

    private static function sheetName(string $name): string
    {
        $name = preg_replace('/[\\\\\/\[\]:*?]/', ' ', $name) ?? '';
        $name = trim($name);

        return mb_substr($name !== '' ? $name : 'Data', 0, 31);
    }

    private static function columnLetter(int $index): string
    {
        $letter = '';
        $index++;

        while ($index > 0) {
            $index--;
            $letter = chr(65 + ($index % 26)).$letter;
            $index = intdiv($index, 26);
        }

        return $letter;
    }

    private static function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    private static function xml(string $value): string
    {
        $value = mb_scrub($value, 'UTF-8');
        $value = preg_replace('/[^\x09\x0A\x0D\x20-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value) ?? '';

        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /** @param array<string, string> $files */
    private static function zip(array $files): string
    {
        $now = getdate();
        $dosTime = (($now['hours'] & 0x1f) << 11) | (($now['minutes'] & 0x3f) << 5) | (($now['seconds'] >> 1) & 0x1f);
        $dosDate = (((($now['year'] - 1980) & 0x7f)) << 9) | (($now['mon'] & 0x0f) << 5) | ($now['mday'] & 0x1f);

        $local = '';
        $central = '';
        $offset = 0;
        $count = 0;

        foreach ($files as $name => $data) {
            $data = (string) $data;
            $crc = crc32($data);
            $method = 0;
            $compressed = $data;

            if (function_exists('gzdeflate')) {
                $deflated = gzdeflate($data, 6);
                if ($deflated !== false && strlen($deflated) < strlen($data)) {
                    $compressed = $deflated;
                    $method = 8;
                }
            }

            $flags = 0x0800;
            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034b50,
                20,
                $flags,
                $method,
                $dosTime,
                $dosDate,
                $crc,
                strlen($compressed),
                strlen($data),
                strlen($name),
                0
            );

            $centralHeader = pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014b50,
                20,
                20,
                $flags,
                $method,
                $dosTime,
                $dosDate,
                $crc,
                strlen($compressed),
                strlen($data),
                strlen($name),
                0,
                0,
                0,
                0,
                0,
                $offset
            );

            $local .= $localHeader.$name.$compressed;
            $central .= $centralHeader.$name;
            $offset += strlen($localHeader) + strlen($name) + strlen($compressed);
            $count++;
        }

        $end = pack(
            'VvvvvVVv',
            0x06054b50,
            0,
            0,
            $count,
            $count,
            strlen($central),
            strlen($local),
            0
        );

        return $local.$central.$end;
    }
}
