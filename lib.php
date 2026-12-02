<?php
// lib.php - logika olah data sadix -> output insentif (NON FDR & FDR)

function toMinutes($t) {
    if (!is_string($t)) return null;
    if (!preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', trim($t), $m)) return null;
    return (int)$m[1] * 60 + (int)$m[2] + (isset($m[3]) && $m[3] !== '' ? (int)$m[3] / 60 : 0);
}

// Parse Duration column: MM:SS (2 parts) -> minutes, or HH:MM:SS (3 parts) -> minutes
function toDurationMinutes($t) {
    if (is_numeric($t)) {
        // Fallback if stored as Excel time fraction
        return (float)$t * 24 * 60;
    }
    if (!is_string($t)) return null;
    $t = trim($t);
    if (preg_match('/^(\d{1,2}):(\d{2}):(\d{2})$/', $t, $m)) {
        return (int)$m[1] * 60 + (int)$m[2] + (int)$m[3] / 60;
    }
    if (preg_match('/^(\d{1,2}):(\d{2})$/', $t, $m)) {
        return (int)$m[1] + (int)$m[2] / 60;
    }
    return null;
}

function toFraction($t) {
    if (is_numeric($t)) return (float)$t;
    if (!is_string($t)) return null;
    if (!preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', trim($t), $m)) return null;
    $secs = (int)$m[1] * 3600 + (int)$m[2] * 60 + (isset($m[3]) && $m[3] !== '' ? (int)$m[3] : 0);
    return $secs / 86400;
}

function toExcelDate($dateVal) {
    if (is_int($dateVal) || is_float($dateVal)) return (float)$dateVal;
    if (!is_string($dateVal)) return null;
    $dateStr = trim($dateVal);
    if ($dateStr === '') return null;
    if (is_numeric($dateStr)) return (float)$dateStr;
    $excelEpoch = gmmktime(0, 0, 0, 12, 30, 1899);
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $dateStr, $m)) {
        $ts = gmmktime(0, 0, 0, (int)$m[2], (int)$m[3], (int)$m[1]);
        return ($ts - $excelEpoch) / 86400;
    }
    if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $dateStr, $m)) {
        $ts = gmmktime(0, 0, 0, (int)$m[2], (int)$m[1], (int)$m[3]);
        return ($ts - $excelEpoch) / 86400;
    }
    return null;
}

function excelSerialToTimestamp($serial) {
    return (int)round(((float)$serial - 25569) * 86400);
}

function isSpvSalesman($salesman) {
    return stripos((string)$salesman, 'SPV') !== false;
}

function isFdrSalesman($salesman) {
    $s = (string)$salesman;
    return stripos($s, '-FDR-') !== false || preg_match('/\bFDR\b/i', $s) === 1;
}

function isDemoSalesman($salesman) {
    return stripos((string)$salesman, 'IT DEMO') !== false;
}

// Map nama bulan lengkap (dari deteksi SADIX) ke short name yang dipakai sheet absen (Contoh: September -> Sept, Oktober -> Okt)
function monthTitleToShort($title) {
    $map = [
        'Januari'   => 'Jan',
        'Februari'  => 'Feb',
        'Maret'     => 'Mar',
        'April'     => 'April',
        'Mei'       => 'Mei',
        'Juni'      => 'Juni',
        'Juli'      => 'July',
        'Agustus'   => 'Agt',
        'September' => 'Sept',
        'Oktober'   => 'Okt',
        'November'  => 'Nov',
        'Desember'  => 'Des',
    ];
    return $map[$title] ?? $title;
}

function parseSpreadsheetML($file, $errLabel) {
    $raw = file_get_contents($file);
    if ($raw === false) throw new Exception("Gagal membaca file $errLabel.");

    // Check if SpreadsheetML XML
    if (stripos($raw, '<?xml') !== false || stripos($raw, '<Workbook') !== false) {
        $xml = preg_replace('/&(?!(?:amp|lt|gt|quot|apos|#\d+|#x[0-9a-fA-F]+);)/', '&amp;', $raw);
        $prev = libxml_use_internal_errors(true);
        $sx = simplexml_load_string($xml);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if ($sx === false) throw new Exception("Gagal membaca XML $errLabel.");

        $ns = 'urn:schemas-microsoft-com:office:spreadsheet';
        $sx->registerXPathNamespace('ss', $ns);
        $rows = [];
        foreach ($sx->Worksheet as $ws) {
            foreach ($ws->Table->Row as $row) {
                $cells = [];
                foreach ($row->Cell as $cell) {
                    $attrs = $cell->attributes($ns);
                    if (isset($attrs['Index'])) {
                        $targetIdx = (int)$attrs['Index'] - 1;
                        while (count($cells) < $targetIdx) $cells[] = null;
                    }
                    $data = $cell->Data;
                    $val = $data === null ? null : (string)$data;
                    $cells[] = $val;
                }
                $rows[] = $cells;
            }
            break;
        }
        return $rows;
    }

    // Fallback to PhpSpreadsheet for .xlsx or binary .xls
    require_once __DIR__ . '/vendor/autoload.php';
    $ss = \PhpOffice\PhpSpreadsheet\IOFactory::load($file);
    $ws = $ss->getActiveSheet();
    return $ws->toArray(null, false, false, false);
}

function parseSadix($file) {
    return parseSpreadsheetML($file, 'sadix');
}

function parseSalesNote($file) {
    return parseSpreadsheetML($file, 'sales note');
}

function detectPeriodInfo($sadixRows, $dataRows) {
    $monthsUpper = [
        1 => 'JANUARI', 2 => 'FEBRUARI', 3 => 'MARET', 4 => 'APRIL',
        5 => 'MEI', 6 => 'JUNI', 7 => 'JULI', 8 => 'AGUSTUS',
        9 => 'SEPTEMBER', 10 => 'OKTOBER', 11 => 'NOVEMBER', 12 => 'DESEMBER',
    ];
    $monthsTitle = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    $fromStr = isset($sadixRows[2][1]) ? trim((string)$sadixRows[2][1]) : '';
    $toStr = isset($sadixRows[3][1]) ? trim((string)$sadixRows[3][1]) : '';

    $serial = toExcelDate($fromStr);
    if ($serial === null) {
        foreach ($dataRows as $r) {
            $serial = toExcelDate($r[1] ?? null);
            if ($serial !== null) break;
        }
    }
    if ($serial === null) {
        $mo = (int)date('n');
        $yr = (int)date('Y');
    } else {
        $ts = excelSerialToTimestamp($serial);
        $mo = (int)gmdate('n', $ts);
        $yr = (int)gmdate('Y', $ts);
    }

    $lastDay = (int)gmdate('t', gmmktime(0, 0, 0, $mo, 1, $yr));
    $moPad = str_pad((string)$mo, 2, '0', STR_PAD_LEFT);
    if ($fromStr === '') $fromStr = "01/$moPad/$yr";
    if ($toStr === '') $toStr = "$lastDay/$moPad/$yr";

    return [
        'month' => $mo,
        'year' => $yr,
        'monthUpper' => $monthsUpper[$mo] ?? 'AGUSTUS',
        'monthTitle' => $monthsTitle[$mo] ?? 'Agustus',
        'lastDay' => $lastDay,
        'fromDate' => $fromStr,
        'toDate' => $toStr,
    ];
}

function setColW($sheet, $col, $w) {
    $sheet->getColumnDimension($col)->setWidth($w);
}

function putRow($sheet, $rowIdx, $values, $style, $dateCols = [], $jamCols = [], $offset = 0) {
    foreach ($values as $c => $val) {
        $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c + 1 + $offset);
        $cell = $sheet->getCell($colLetter . $rowIdx);
        if ($val !== null && $val !== '') $cell->setValue($val);
        $st = $style;
        if (in_array($c, $dateCols, true)) {
            $st['numberFormat'] = ['formatCode' => 'dd/mm/yyyy'];
        }
        if (in_array($c, $jamCols, true)) {
            $st['numberFormat'] = ['formatCode' => 'h:mm'];
        }
        if (!empty($st)) {
            $sheet->getStyle($colLetter . $rowIdx)->applyFromArray($st);
        }
    }
}

function putSignatureFooter($sheet, $startRow, $colA, $colB, $colC, $mode, $fontStyle) {
    $managerLabel = $mode === 'FDR' ? 'Manager FDR' : 'Manager Non FDR';
    $managerName = $mode === 'FDR' ? 'Ferry' : 'Miptah';

    $sheet->setCellValue($colA . $startRow, 'Mengajukan');
    $sheet->setCellValue($colB . $startRow, 'Menyetujui');
    $sheet->setCellValue($colC . $startRow, 'Menyetujui');

    $nameRow = $startRow + 6;
    $sheet->setCellValue($colB . $nameRow, $managerName);
    $sheet->setCellValue($colC . $nameRow, 'Justin Tenardi');

    $roleRow = $startRow + 7;
    $sheet->setCellValue($colA . $roleRow, '  IT');
    $sheet->setCellValue($colB . $roleRow, $managerLabel);
    $sheet->setCellValue($colC . $roleRow, 'General Manager');

    foreach ([$startRow, $nameRow, $roleRow] as $rr) {
        foreach ([$colA, $colB, $colC] as $cc) {
            $sheet->getStyle($cc . $rr)->applyFromArray($fontStyle);
        }
    }
}

function buildOutput($sadixRows, $salesNotePath, $outPath, $mode = 'NON_FDR', $bulanInsentif = 0, $autoPeriod = null, $absenData = null) {
    $mode = strtoupper(trim((string)$mode)) === 'FDR' ? 'FDR' : 'NON_FDR';
    $HEADER = $sadixRows[4] ?? [];

    // Filter data rows by mode (NON_FDR vs FDR) and exclude demo accounts
    $rawDataRows = [];
    for ($i = 5; $i < count($sadixRows); $i++) {
        $r = $sadixRows[$i];
        if (!is_array($r) || count($r) === 0) continue;
        if (!isset($r[0]) || $r[0] === null || $r[0] === '') continue;
        $sm = trim((string)($r[17] ?? ''));
        if ($sm === '' || isDemoSalesman($sm)) continue;
        $isFdr = isFdrSalesman($sm);
        if ($mode === 'FDR' && !$isFdr) continue;
        if ($mode === 'NON_FDR' && $isFdr) continue;
        $rawDataRows[] = $r;
    }

    // --- Aturan Offset Bulan SADIX ---
    // Non-FDR: 3 bulan belakang dari bulan insentif
    // FDR: 2 bulan belakang dari bulan insentif
    // Jika $autoPeriod disediakan (deteksi otomatis dari file SADIX), gunakan langsung
    // agar periode output selalu cocok dengan data yang ada di file.
    $bulanSadix = 0;
    $tahunSadix = 0;
    if ($autoPeriod !== null && isset($autoPeriod['month'], $autoPeriod['year'])) {
        $bulanSadix = (int)$autoPeriod['month'];
        $tahunSadix = (int)$autoPeriod['year'];
    } elseif ($bulanInsentif >= 1 && $bulanInsentif <= 12) {
        $offset = ($mode === 'FDR') ? 2 : 3;
        $bulanSadix = $bulanInsentif - $offset;
        $tahunSadix = (int)date('Y');
        while ($bulanSadix <= 0) {
            $bulanSadix += 12;
            $tahunSadix--;
        }
    } else {
        // Fallback: deteksi dari file Sadix jika bulan insentif tidak valid
        $periodFallback = detectPeriodInfo($sadixRows, $rawDataRows);
        $bulanSadix = $periodFallback['month'];
        $tahunSadix = $periodFallback['year'];
    }

    $monthsUpper = [
        1 => 'JANUARI', 2 => 'FEBRUARI', 3 => 'MARET', 4 => 'APRIL',
        5 => 'MEI', 6 => 'JUNI', 7 => 'JULI', 8 => 'AGUSTUS',
        9 => 'SEPTEMBER', 10 => 'OKTOBER', 11 => 'NOVEMBER', 12 => 'DESEMBER',
    ];
    $monthsTitle = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $bulanSadixUpper = $monthsUpper[$bulanSadix] ?? 'AGUSTUS';
    $bulanSadixTitle = $monthsTitle[$bulanSadix] ?? 'Agustus';

    // Periode untuk output (gunakan bulan SADIX sebagai referensi)
    $period = [
        'month' => $bulanSadix,
        'year' => $tahunSadix,
        'monthUpper' => $bulanSadixUpper,
        'monthTitle' => $bulanSadixTitle,
        'lastDay' => (int)gmdate('t', gmmktime(0, 0, 0, $bulanSadix, 1, $tahunSadix)),
        'fromDate' => '01/' . str_pad((string)$bulanSadix, 2, '0', STR_PAD_LEFT) . '/' . $tahunSadix,
        'toDate' => '',
    ];
    $period['lastDay'] = (int)gmdate('t', gmmktime(0, 0, 0, $bulanSadix, 1, $tahunSadix));
    $period['toDate'] = $period['lastDay'] . '/' . str_pad((string)$bulanSadix, 2, '0', STR_PAD_LEFT) . '/' . $tahunSadix;

    $bulanUpper = $period['monthUpper'];
    $bulanTitle = $period['monthTitle'];
    $year = $period['year'];
    $lastDay = $period['lastDay'];
    $divLabel = $mode === 'FDR' ? 'FDR' : 'NON FDR';

    // Parse sales note if provided
    $salesNoteRows = ($salesNotePath && file_exists($salesNotePath)) ? parseSalesNote($salesNotePath) : [];

    // Build Sales Note excuse index for CHECK OUT < 16:00: [salesman][excelDate] => description
    $salesNoteExcuses = [];
    foreach ($salesNoteRows as $row) {
        if (!is_array($row) || count($row) < 6) continue;
        if (trim((string)$row[0]) === 'No' || trim((string)$row[0]) === '') continue;
        $dSerial = toExcelDate($row[1] ?? null);
        $smName = trim((string)($row[2] ?? ''));
        $type = strtoupper(trim((string)($row[3] ?? '')));
        $desc = trim((string)($row[5] ?? ''));
        if ($dSerial === null || $smName === '') continue;
        $isExcuse = ($type === 'MEETING')
            || preg_match('/\b(meeting|meetting|fullday|full\s*day|cuti|sakit|izin)\b/i', $desc) === 1;
        if ($isExcuse) {
            $dKey = (string)(int)round($dSerial);
            $shortDesc = preg_split('/\r?\n/', $desc)[0];
            if (!isset($salesNoteExcuses[$smName][$dKey])) {
                $salesNoteExcuses[$smName][$dKey] = $shortDesc !== '' ? $shortDesc : $type;
            }
        }
    }

    // Collect salesmen & compute MAX Check Out per Salesman per Date
    // Pivot Calls Status filter: ONLY Call, Effective Call, Extra Call, Invalid Call (exclude Direct Call & Not visited)
    $allowedCheckoutStatuses = [
        'call' => true,
        'effective call' => true,
        'extra call' => true,
        'invalid call' => true,
    ];

    $pivotData = []; // [salesman][excelDateInt] => maxFraction
    foreach ($rawDataRows as $r) {
        $sm = trim((string)($r[17] ?? ''));
        $status = strtolower(trim((string)($r[7] ?? '')));
        if ($sm === '' || !isset($allowedCheckoutStatuses[$status])) continue;
        $excelDate = toExcelDate($r[1] ?? null);
        $frac = toFraction($r[5] ?? null);
        if ($excelDate === null || $frac === null) continue;
        $dKey = (int)round($excelDate);
        if (!isset($pivotData[$sm][$dKey]) || $frac > $pivotData[$sm][$dKey]) {
            $pivotData[$sm][$dKey] = $frac;
        }
    }

    // Sort salesmen alphabetically (matching PivotTable1 in 26-08 NON FDR - Copy & 26-09 FDR)
    $salesmenOrder = array_keys($pivotData);
    sort($salesmenOrder, SORT_STRING);

    require_once __DIR__ . '/vendor/autoload.php';
    $ss = new \PhpOffice\PhpSpreadsheet\Spreadsheet();

    $headerStyle = [
        'font' => ['name' => 'Consolas', 'size' => 8, 'bold' => true, 'color' => ['rgb' => \PhpOffice\PhpSpreadsheet\Style\Color::COLOR_WHITE]],
        'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FF336390']],
        'borders' => [
            'top' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THICK, 'color' => ['rgb' => 'FF336390']],
            'bottom' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THICK, 'color' => ['rgb' => 'FF336390']],
        ],
        'alignment' => ['vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
    ];
    $dataStyle = [
        'font' => ['name' => 'Consolas', 'size' => 8],
        'borders' => ['bottom' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_DASHED, 'color' => ['rgb' => 'FF969696']]],
    ];
    $pivotHeaderStyle = [
        'font' => ['name' => 'Calibri', 'size' => 11, 'bold' => true],
        'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFD9E1F2']],
        'borders' => [
            'top' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'FF8EA9DB']],
            'bottom' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'FF8EA9DB']],
        ],
    ];
    $pivotGroupStyle = [
        'font' => ['name' => 'Calibri', 'size' => 11, 'bold' => true],
    ];
    $pivotChildStyle = [
        'font' => ['name' => 'Calibri', 'size' => 11],
    ];
    $pivotTotalStyle = [
        'font' => ['name' => 'Calibri', 'size' => 11, 'bold' => true],
        'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFD9E1F2']],
        'borders' => [
            'top' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'FF8EA9DB']],
            'bottom' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_DOUBLE, 'color' => ['rgb' => 'FF8EA9DB']],
        ],
    ];
    $titleFont = ['font' => ['name' => 'Arial', 'size' => 12, 'bold' => true]];
    $subFont = ['font' => ['name' => 'Arial', 'size' => 10, 'bold' => true]];
    $subFont2 = ['font' => ['name' => 'Arial', 'size' => 10]];
    $footerFont = ['font' => ['name' => 'Consolas', 'size' => 8, 'bold' => true]];
    $sigFont = ['font' => ['name' => 'Consolas', 'size' => 8]];

    // ================= Sheet3 (Pivot Max of Jam Check Out) =================
    $sh = $ss->getActiveSheet();
    $sh->setTitle('Sheet3');
    setColW($sh, 'A', 46.14);
    setColW($sh, 'B', 21.43);
    putRow($sh, 1, ['Calls Status', '(Multiple Items)'], $pivotChildStyle);
    putRow($sh, 3, ['Row Labels', 'Max of Jam Check Out'], $pivotHeaderStyle);
    $rIdx = 4;
    $grandMax = 0.0;
    foreach ($salesmenOrder as $sm) {
        $byDate = $pivotData[$sm];
        ksort($byDate, SORT_NUMERIC);
        $smMax = max($byDate);
        if ($smMax > $grandMax) $grandMax = $smMax;
        putRow($sh, $rIdx++, [$sm, $smMax], $pivotGroupStyle, [], [1]);
        foreach ($byDate as $dSerial => $maxFrac) {
            putRow($sh, $rIdx++, [$dSerial, $maxFrac], $pivotChildStyle, [0], [1]);
        }
    }
    putRow($sh, $rIdx++, ['Grand Total', $grandMax], $pivotTotalStyle, [], [1]);

    // ================= CHECK OUT DIBAWAH 1600 =================
    $sh = $ss->createSheet();
    $sh->setTitle('CHECK OUT DIBAWAH 1600');
    setColW($sh, 'B', 44.14);
    setColW($sh, 'C', 44.14);
    setColW($sh, 'D', 12);
    setColW($sh, 'E', 26.57);
    setColW($sh, 'F', 11);
    putRow($sh, 1, ['CHECK OUT DIBAWAH 16:00'], $titleFont, [], [], 1);
    putRow($sh, 2, [$divLabel], $subFont, [], [], 1);
    putRow($sh, 3, ['PERIODE ' . $bulanUpper], $subFont2, [], [], 1);
    $coNameCol = $mode === 'FDR' ? 'SALESMAN' : 'NAMA';
    putRow($sh, 5, [$coNameCol, 'TANGGAL', 'JAM', 'KET IT', ' KET SALES'], $headerStyle, [], [], 1);

    $cutoff1600 = 16 / 24; // 0.66666666666666663
    $rIdx = 6;
    $weekdayDates = [];
    $totalCheckOut = 0;

    foreach ($salesmenOrder as $sm) {
        $byDate = $pivotData[$sm];
        ksort($byDate, SORT_NUMERIC);
        foreach ($byDate as $dSerial => $maxFrac) {
            $ts = excelSerialToTimestamp($dSerial);
            $dow = (int)gmdate('N', $ts); // 1=Mon .. 5=Fri, 6=Sat, 7=Sun
            $isWeekday = ($dow >= 1 && $dow <= 5);
            if ($isWeekday) {
                $weekdayDates[$dSerial] = $ts;
            }
            $isUnder16 = ($maxFrac < $cutoff1600);
            $isVisible = ($isWeekday && $isUnder16);

            $ketIt = null;
            if ($isVisible) {
                if (isSpvSalesman($sm)) {
                    $ketIt = 'SPV';
                } elseif (isset($salesNoteExcuses[$sm][(string)$dSerial])) {
                    $ketIt = $salesNoteExcuses[$sm][(string)$dSerial];
                } else {
                    $totalCheckOut++;
                }
            }

            putRow($sh, $rIdx, [$sm, $dSerial, $maxFrac, $ketIt, null], $dataStyle, [1], [2], 1);
            if (!$isVisible) {
                $sh->getRowDimension($rIdx)->setVisible(false);
            }
            $rIdx++;
        }
    }

    $lastCoRow = $rIdx - 1;
    if ($lastCoRow >= 6) {
        $af = $sh->getAutoFilter();
        $af->setRange('B5:D' . $lastCoRow);

        // Date filter: include only weekday (Mon-Fri) dates (exclude Saturday/Sunday)
        if (!empty($weekdayDates)) {
            ksort($weekdayDates, SORT_NUMERIC);
            $colDate = $af->getColumn('C');
            $colDate->setFilterType(\PhpOffice\PhpSpreadsheet\Worksheet\AutoFilter\Column::AUTOFILTER_FILTERTYPE_FILTER);
            foreach ($weekdayDates as $ts) {
                $colDate->createRule()
                    ->setRule(
                        \PhpOffice\PhpSpreadsheet\Worksheet\AutoFilter\Column\Rule::AUTOFILTER_COLUMN_RULE_EQUAL,
                        [
                            'year' => (int)gmdate('Y', $ts),
                            'month' => (int)gmdate('n', $ts),
                            'day' => (int)gmdate('j', $ts),
                        ]
                    )
                    ->setRuleType(\PhpOffice\PhpSpreadsheet\Worksheet\AutoFilter\Column\Rule::AUTOFILTER_RULETYPE_DATEGROUP);
            }
        }

        // Jam filter: CustomFilter lessThan 16:00 (0.66666666666666663)
        $colJam = $af->getColumn('D');
        $colJam->setFilterType(\PhpOffice\PhpSpreadsheet\Worksheet\AutoFilter\Column::AUTOFILTER_FILTERTYPE_CUSTOMFILTER);
        $colJam->createRule()
            ->setRule(
                \PhpOffice\PhpSpreadsheet\Worksheet\AutoFilter\Column\Rule::AUTOFILTER_COLUMN_RULE_LESSTHAN,
                $cutoff1600
            )
            ->setRuleType(\PhpOffice\PhpSpreadsheet\Worksheet\AutoFilter\Column\Rule::AUTOFILTER_RULETYPE_CUSTOMFILTER);
    }

    // Footer Total & Signatures
    $rFooter = $lastCoRow + 2;
    $sh->setCellValue('B' . $rFooter, 'Total Check Out: ' . $totalCheckOut);
    $sh->getStyle('B' . $rFooter)->applyFromArray($footerFont);
    putSignatureFooter($sh, $rFooter + 2, 'B', 'C', 'E', $mode, $sigFont);

    // ================= NOT VISIT =================
    $sh = $ss->createSheet();
    $sh->setTitle('NOT VISIT');
    setColW($sh, 'C', 26.57);
    setColW($sh, 'D', 13.14);
    setColW($sh, 'E', 12);
    setColW($sh, 'F', 32.71);
    setColW($sh, 'G', 21.43);
    setColW($sh, 'H', 16);
    setColW($sh, 'I', 10);
    putRow($sh, 1, ['NOT VISIT'], $titleFont, [], [], 2);
    putRow($sh, 2, [$divLabel], $subFont, [], [], 2);
    putRow($sh, 3, ['PERIODE ' . $bulanUpper], $subFont2, [], [], 2);
    putRow($sh, 5, ['Date', 'Calls Status', 'Customer Id', 'Name', 'Salesman', 'KET IT', 'KET SALES'], $headerStyle, [], [], 2);
    $rIdx = 6;
    $nvCount = 0;
    foreach ($rawDataRows as $r) {
        if (strcasecmp(trim((string)($r[7] ?? '')), 'Not visited') !== 0) continue;
        $excelDate = toExcelDate($r[1] ?? null);
        putRow($sh, $rIdx++, [$excelDate, $r[7], $r[8] ?? null, $r[9] ?? null, $r[17] ?? null, null, null], $dataStyle, [0], [], 2);
        $nvCount++;
    }
    $lastNvRow = $rIdx - 1;
    if ($lastNvRow >= 6) {
        $sh->getAutoFilter()->setRange('C5:G' . $lastNvRow);
    }
    $rFooter = $lastNvRow + 2;
    $sh->setCellValue('C' . $rFooter, 'Total Not Visit: ' . $nvCount);
    $sh->getStyle('C' . $rFooter)->applyFromArray($footerFont);
    putSignatureFooter($sh, $rFooter + 2, 'C', 'D', 'F', $mode, $sigFont);

    // ================= Durasi dibawah 8 Menit =================
    $sh = $ss->createSheet();
    $sh->setTitle('Durasi dibawah 8 Menit');
    setColW($sh, 'C', 27.57);
    setColW($sh, 'D', 9);
    setColW($sh, 'E', 13.14);
    setColW($sh, 'F', 12);
    setColW($sh, 'G', 27.57);
    setColW($sh, 'H', 44.14);
    setColW($sh, 'I', 21.43);
    putRow($sh, 1, ['DURASI DIBAWAH 8 MENIT'], $titleFont, [], [], 2);
    putRow($sh, 2, [$divLabel], $subFont, [], [], 2);
    putRow($sh, 3, ['PERIODE ' . $bulanUpper], $subFont2, [], [], 2);
    putRow($sh, 5, ['Date', 'Duration', 'Calls Status', 'Customer Id', 'Name', 'Salesman', 'Ket IT'], $headerStyle, [], [], 2);

    $durMatches = [];
    foreach ($rawDataRows as $r) {
        if (strcasecmp(trim((string)($r[7] ?? '')), 'Call') !== 0) continue;
        $durMins = toDurationMinutes($r[6] ?? null);
        if ($durMins !== null && $durMins < 8) {
            $durMatches[] = ['mins' => $durMins, 'row' => $r];
        }
    }
    usort($durMatches, function ($a, $b) {
        return $a['mins'] <=> $b['mins'];
    });

    $rIdx = 6;
    foreach ($durMatches as $item) {
        $r = $item['row'];
        $excelDate = toExcelDate($r[1] ?? null);
        putRow($sh, $rIdx++, [$excelDate, $r[6], $r[7], $r[8] ?? null, $r[9] ?? null, $r[17] ?? null, null], $dataStyle, [0], [], 2);
    }
    $lastDurRow = $rIdx - 1;
    $rFooter = $lastDurRow + 2;
    $sh->setCellValue('C' . $rFooter, 'Total Durasi dibawah 8 Menit: ' . count($durMatches));
    $sh->getStyle('C' . $rFooter)->applyFromArray($footerFont);
    putSignatureFooter($sh, $rFooter + 2, 'C', 'F', 'H', $mode, $sigFont);

    // ================= IZIN (empty template matching 26-08) =================
    $sh = $ss->createSheet();
    $sh->setTitle('IZIN');
    setColW($sh, 'A', 5);
    setColW($sh, 'B', 6);
    setColW($sh, 'C', 29.29);
    setColW($sh, 'D', 16.86);
    setColW($sh, 'E', 18.29);
    setColW($sh, 'F', 34.57);
    putRow($sh, 2, ['Absen team sales'], $titleFont, [], [], 1);
    putRow($sh, 3, ["periode 1 s/d $lastDay $bulanTitle $year"], $subFont, [], [], 1);

    $izinHdrStyle = [
        'font' => ['name' => 'Arial', 'size' => 10, 'bold' => true],
        'alignment' => [
            'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
            'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
        ],
        'borders' => [
            'allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN],
        ],
    ];
    $sh->setCellValue('B5', 'No');
    $sh->setCellValue('C5', 'Nama');
    $sh->setCellValue('D5', 'Absen');
    $sh->setCellValue('F5', 'Keterangan');
    $sh->setCellValue('D6', 'Cuti');
    $sh->setCellValue('E6', 'Sakit');
    $sh->mergeCells('B5:B6');
    $sh->mergeCells('C5:C6');
    $sh->mergeCells('D5:E5');
    $sh->mergeCells('F5:F6');
    $sh->getStyle('B5:F6')->applyFromArray($izinHdrStyle);

    // Isi data absen jika file absen di-upload dan sheet bulan ditemukan
    $rIdx = 7;
    if (!empty($absenData) && is_array($absenData)) {
        foreach ($absenData as $abs) {
            $sh->setCellValue('B' . $rIdx, $abs['no']);
            $sh->setCellValue('C' . $rIdx, $abs['nama']);
            $sh->setCellValue('D' . $rIdx, $abs['cuti']);
            $sh->setCellValue('E' . $rIdx, $abs['sakit']);
            $sh->setCellValue('F' . $rIdx, $abs['keterangan']);
            $rIdx++;
        }
    }

    // ================= Sheet2 (Sales Note) =================
    $sh = $ss->createSheet();
    $sh->setTitle('Sheet2');
    setColW($sh, 'A', 6);
    setColW($sh, 'B', 13.43);
    setColW($sh, 'C', 44.14);
    setColW($sh, 'D', 10);
    setColW($sh, 'E', 10);
    setColW($sh, 'F', 120);

    $snDateRange = isset($salesNoteRows[1][1]) && trim((string)$salesNoteRows[1][1]) !== ''
        ? $salesNoteRows[1][1]
        : sprintf('%04d-%02d-01 s/d %04d-%02d-%02d ', $year, $period['month'], $year, $period['month'], $lastDay);

    putRow($sh, 1, ['Sales Note'], $titleFont);
    putRow($sh, 2, ['Date:', $snDateRange], $subFont);
    putRow($sh, 3, ['Filter:', ''], $subFont);
    putRow($sh, 4, ['No', 'Date Note', 'Salesman Name', 'Type', 'Jam', 'Description'], $headerStyle);

    $rIdx = 5;
    foreach ($salesNoteRows as $row) {
        if (!is_array($row) || count($row) < 6) continue;
        $first = trim((string)($row[0] ?? ''));
        if ($first === '' || $first === 'No') continue;
        putRow($sh, $rIdx++, [$row[0], $row[1] ?? null, $row[2] ?? null, $row[3] ?? null, $row[4] ?? null, $row[5] ?? null], $dataStyle, [], [4]);
    }
    if ($rIdx - 1 >= 5) {
        $sh->getAutoFilter()->setRange('A4:F' . ($rIdx - 1));
    }

    // ================= Sheet1 (data + helper Jam Check Out at col G) =================
    $sh = $ss->createSheet();
    $sh->setTitle('Sheet1');
    setColW($sh, 'A', 16.43);
    putRow($sh, 1, ['Order Calls'], $titleFont);
    putRow($sh, 2, [$mode === 'FDR' ? 'FDR' : 'NON FDR 2W'], $subFont);
    putRow($sh, 3, ['From Date:', $period['fromDate']], $subFont2);
    putRow($sh, 4, ['To Date:', $period['toDate']], $subFont2);

    $hdr = [];
    foreach ($HEADER as $i => $h) {
        $hdr[] = $h;
        if ($i === 5) $hdr[] = 'Jam Check Out';
    }
    putRow($sh, 5, $hdr, $headerStyle);

    $rIdx = 6;
    foreach ($rawDataRows as $r) {
        $out = [];
        for ($i = 0; $i < count($HEADER); $i++) {
            if ($i === 1) {
                $dVal = toExcelDate($r[1] ?? null);
                $out[] = $dVal !== null ? $dVal : ($r[1] ?? null);
            } else {
                $out[] = isset($r[$i]) ? $r[$i] : null;
            }
            if ($i === 5) {
                $out[] = toFraction(isset($r[5]) ? $r[5] : null);
            }
        }
        putRow($sh, $rIdx++, $out, $dataStyle, [1], [6]);
    }
    if ($rIdx - 1 >= 6) {
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($hdr));
        $sh->getAutoFilter()->setRange('A5:' . $lastCol . ($rIdx - 1));
    }

    // Reorder sheets to match 26-08 NON FDR - Copy
    $order = ['Sheet3', 'CHECK OUT DIBAWAH 1600', 'NOT VISIT', 'Durasi dibawah 8 Menit', 'IZIN', 'Sheet2', 'Sheet1'];
    $map = [];
    foreach ($ss->getAllSheets() as $i => $s) {
        $map[$s->getTitle()] = $i;
    }
    $sorted = [];
    foreach ($order as $name) {
        if (isset($map[$name])) $sorted[] = $ss->getSheet($map[$name]);
    }
    foreach ($ss->getAllSheets() as $s) {
        $ss->removeSheetByIndex($ss->getIndex($s));
    }
    foreach ($sorted as $s) {
        $ss->addSheet($s);
    }
    $ss->setActiveSheetIndex(0);

    $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($ss);
    $writer->save($outPath);

    return [
        'grandMax' => $grandMax,
        'period' => $period,
        'mode' => $mode,
        'bulanInsentif' => $bulanInsentif,
        'bulanSadix' => $bulanSadix,
        'tahunSadix' => $tahunSadix,
        'bulanSadixUpper' => $bulanSadixUpper,
        'totalCheckOut' => $totalCheckOut,
        'notVisitCount' => $nvCount,
        'durasiCount' => count($durMatches),
        'sheet1Rows' => count($rawDataRows),
        'salesmenCount' => count($salesmenOrder),
    ];
}
