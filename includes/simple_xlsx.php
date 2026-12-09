<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Simple XLSX & CSV Parser and Exporter
 * Tanpa dependensi Composer - Murni PHP Native (ZipArchive & XML)
 */

class DuitkuSpreadsheet {

    /**
     * Membaca file CSV menjadi array baris
     */
    public static function readCSV($filepath) {
        $rows = [];
        if (!file_exists($filepath)) {
            return false;
        }

        // Buka file
        $handle = @fopen($filepath, 'r');
        if (!$handle) return false;

        $first_line = fgets($handle);
        rewind($handle);

        $delimiter = ',';
        if (substr_count($first_line, ';') > substr_count($first_line, ',')) {
            $delimiter = ';';
        }

        // Hapus BOM UTF-8 jika ada
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        while (($data = fgetcsv($handle, 4096, $delimiter)) !== FALSE) {
            // Bersihkan whitespace di setiap sel
            $clean_row = array_map(function($val) {
                return trim($val);
            }, $data);
            if (!empty(array_filter($clean_row))) {
                $rows[] = $clean_row;
            }
        }
        fclose($handle);

        return $rows;
    }

    /**
     * Membaca file Excel .XLSX murni menggunakan ZipArchive & SimpleXML
     */
    public static function readXLSX($filepath) {
        if (!file_exists($filepath)) {
            return false;
        }

        if (!class_exists('ZipArchive')) {
            // Fallback jika ZipArchive tidak tersedia
            return false;
        }

        $zip = new ZipArchive();
        if ($zip->open($filepath) !== TRUE) {
            return false;
        }

        // 1. Baca sharedStrings.xml untuk membaca teks
        $shared_strings = [];
        $shared_xml_content = $zip->getFromName('xl/sharedStrings.xml');
        if ($shared_xml_content !== false) {
            $xml = simplexml_load_string($shared_xml_content);
            if ($xml) {
                foreach ($xml->si as $val) {
                    if (isset($val->t)) {
                        $shared_strings[] = (string)$val->t;
                    } elseif (isset($val->r)) {
                        $t = '';
                        foreach ($val->r as $r) {
                            $t .= (string)$r->t;
                        }
                        $shared_strings[] = $t;
                    } else {
                        $shared_strings[] = '';
                    }
                }
            }
        }

        // 2. Baca sheet1.xml
        $sheet_xml_content = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheet_xml_content === false) {
            // Coba alternatif nama sheet
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (strpos($stat['name'], 'xl/worksheets/sheet') === 0) {
                    $sheet_xml_content = $zip->getFromIndex($i);
                    break;
                }
            }
        }

        if ($sheet_xml_content === false) {
            $zip->close();
            return false;
        }

        $sheet_xml = simplexml_load_string($sheet_xml_content);
        $zip->close();

        if (!$sheet_xml || !isset($sheet_xml->sheetData)) {
            return false;
        }

        $rows = [];
        foreach ($sheet_xml->sheetData->row as $row) {
            $current_row = [];
            foreach ($row->c as $cell) {
                $type = (string)$cell['t'];
                $val = (string)$cell->v;

                if ($type === 's') {
                    // Shared string index
                    $val_index = (int)$val;
                    $cell_value = $shared_strings[$val_index] ?? '';
                } elseif ($type === 'b') {
                    $cell_value = ($val == '1') ? 'TRUE' : 'FALSE';
                } elseif ($type === 'inlineStr' && isset($cell->is->t)) {
                    $cell_value = (string)$cell->is->t;
                } else {
                    $cell_value = $val;
                }

                $current_row[] = trim($cell_value);
            }
            if (!empty(array_filter($current_row))) {
                $rows[] = $current_row;
            }
        }

        return $rows;
    }

    /**
     * Membaca file baik CSV maupun XLSX
     */
    public static function readFile($filepath, $extension) {
        $ext = strtolower($extension);
        if ($ext === 'csv') {
            return self::readCSV($filepath);
        } elseif ($ext === 'xlsx') {
            return self::readXLSX($filepath);
        }
        return false;
    }

    /**
     * Export data ke CSV dengan UTF-8 BOM
     */
    public static function exportCSV($filename, $headers, $data) {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen('php://output', 'w');
        // Tulis UTF-8 BOM agar Excel di Windows membaca karakter dengan baik
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

        if (!empty($headers)) {
            fputcsv($output, $headers, ';');
        }

        foreach ($data as $row) {
            fputcsv($output, $row, ';');
        }

        fclose($output);
        exit;
    }

    /**
     * Export data ke format Excel XLS dengan styling Luxury
     */
    public static function exportExcel($filename, $title, $headers, $data) {
        header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
        echo '<head><meta http-equiv="Content-Type" content="text/html; charset=UTF-8">';
        echo '<style>
            table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; }
            th { background-color: #800020; color: #FFFFFF; font-weight: bold; border: 1px solid #C5A253; padding: 10px; font-size: 12px; }
            td { border: 1px solid #D8D2C4; padding: 8px 10px; font-size: 11px; }
            .title { font-size: 16px; font-weight: bold; color: #800020; text-align: left; padding: 10px 0; }
            .num { mso-number-format:"\#\,\#\#0"; text-align: right; }
            .date { mso-number-format:"yyyy-mm-dd"; text-align: center; }
            .income { color: #2E7D32; font-weight: bold; }
            .expense { color: #C62828; font-weight: bold; }
        </style>';
        echo '</head><body>';
        echo '<div class="title">' . htmlspecialchars($title) . '</div>';
        echo '<table border="1">';
        echo '<thead><tr>';
        foreach ($headers as $h) {
            echo '<th>' . htmlspecialchars($h) . '</th>';
        }
        echo '</tr></thead><tbody>';

        foreach ($data as $row) {
            echo '<tr>';
            foreach ($row as $key => $cell) {
                $class = '';
                if ($key === 'nominal') {
                    $class = 'class="num"';
                } elseif ($key === 'tanggal') {
                    $class = 'class="date"';
                } elseif ($cell === 'Pemasukan' || $cell === 'income') {
                    $class = 'class="income"';
                } elseif ($cell === 'Pengeluaran' || $cell === 'expense') {
                    $class = 'class="expense"';
                }
                echo '<td ' . $class . '>' . htmlspecialchars((string)$cell) . '</td>';
            }
            echo '</tr>';
        }

        echo '</tbody></table></body></html>';
        exit;
    }
}
