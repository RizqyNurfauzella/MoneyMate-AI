<?php

namespace App\Infrastructure\GoogleSheets;

use Google\Client;
use Google\Service\Sheets;
use Google\Service\Sheets\BatchUpdateSpreadsheetRequest;
use Google\Service\Sheets\ClearValuesRequest;
use Google\Service\Sheets\ValueRange;

final readonly class GoogleSheetsDashboardBuilder
{
    public function build(?string $spreadsheetId = null): void
    {
        $spreadsheetId ??= (string) config('services.google_sheets.spreadsheet_id');

        $client = new Client();
        $client->setApplicationName('MoneyMate AI Dashboard');
        $client->setAuthConfig((string) config('services.google_sheets.credentials'));
        $client->setScopes([Sheets::SPREADSHEETS]);

        $service = new Sheets($client);

        $transactionSheetId = $this->sheetId($service, $spreadsheetId, 'Transactions');
        $this->clearExtraTransactionColumns($service, $spreadsheetId);
        $this->recreateDashboardSheet($service, $spreadsheetId);
        $dashboardSheetId = $this->sheetId($service, $spreadsheetId, 'Dashboard');
        $transactions = $this->readTransactions($service, $spreadsheetId);

        $service->spreadsheets_values->update(
            $spreadsheetId,
            'Dashboard!A1:Q42',
            new ValueRange([
                'values' => $this->dashboardValues($transactions),
            ]),
            ['valueInputOption' => 'RAW'],
        );

        $service->spreadsheets->batchUpdate(
            $spreadsheetId,
            new BatchUpdateSpreadsheetRequest([
                'requests' => array_merge(
                    $this->transactionFormattingRequests($transactionSheetId),
                    $this->dashboardFormattingRequests($dashboardSheetId),
                    $this->chartRequests($dashboardSheetId),
                ),
            ]),
        );
    }

    private function dashboardValues(array $transactions): array
    {
        $today = now('Asia/Jakarta')->format('Y-m-d');
        $month = now('Asia/Jakarta')->format('Y-m');

        $monthIncome = 0;
        $monthExpense = 0;
        $todayIncome = 0;
        $todayExpense = 0;
        $monthCount = 0;
        $todayCount = 0;
        $categoryExpense = [];

        foreach ($transactions as $transaction) {
            $date = (string) ($transaction['date'] ?? '');
            $type = (string) ($transaction['type'] ?? '');
            $amount = (int) ($transaction['amount'] ?? 0);
            $category = (string) ($transaction['category'] ?: 'Lainnya');

            if (str_starts_with($date, $month)) {
                $monthCount++;

                if ($type === 'income') {
                    $monthIncome += $amount;
                }

                if ($type === 'expense') {
                    $monthExpense += $amount;
                    $categoryExpense[$category] = ($categoryExpense[$category] ?? 0) + $amount;
                }
            }

            if ($date === $today) {
                $todayCount++;

                if ($type === 'income') {
                    $todayIncome += $amount;
                }

                if ($type === 'expense') {
                    $todayExpense += $amount;
                }
            }
        }

        arsort($categoryExpense);

        $monthStatus = $this->monthStatus($monthIncome, $monthExpense);
        $todayStatus = $this->todayStatus($todayExpense);
        $categoryRows = $this->tableRows($categoryExpense, 10, ['Belum ada data', 0]);
        $cashflowRows = [
            ['Pemasukan', $monthIncome],
            ['Pengeluaran', $monthExpense],
        ];

        $rows = [
            ['MoneyMate AI Dashboard'],
            ['Update otomatis', now('Asia/Jakarta')->format('Y-m-d H:i:s'), 'Periode', $this->monthLabel()],
            [],
            ['Pemasukan Bulan Ini', '', 'Pengeluaran Bulan Ini', '', 'Saldo Bulan Ini', '', 'Status Bulan Ini'],
            [$monthIncome, '', $monthExpense, '', $monthIncome - $monthExpense, '', $monthStatus],
            ['Saran Bulan Ini', $this->monthAdvice($monthStatus)],
            [],
            ['Pemasukan Hari Ini', '', 'Pengeluaran Hari Ini', '', 'Status Hari Ini', '', 'Transaksi Bulan Ini'],
            [$todayIncome, '', $todayExpense, '', $todayStatus, '', $monthCount],
            ['Saran Hari Ini', $this->todayAdvice($todayStatus)],
            [],
            ['Ringkasan Cepat'],
            ['Bulan ini', "Kondisi {$monthStatus}. Pengeluaran {$this->rupiah($monthExpense)}, saldo {$this->rupiah($monthIncome - $monthExpense)}."],
            ['Hari ini', "Kondisi {$todayStatus}. Pengeluaran {$this->rupiah($todayExpense)} dari {$todayCount} transaksi."],
            [],
            ['Kategori Pengeluaran Bulan Ini', 'Total'],
        ];

        foreach ($categoryRows as $row) {
            $rows[] = $row;
        }

        $rows[] = [];
        $rows[] = ['Cashflow Bulan Ini', 'Total'];

        foreach ($cashflowRows as $row) {
            $rows[] = $row;
        }

        return $rows;
    }

    private function clearExtraTransactionColumns(Sheets $service, string $spreadsheetId): void
    {
        $service->spreadsheets_values->clear(
            $spreadsheetId,
            'Transactions!L:Z',
            new ClearValuesRequest(),
        );
    }

    private function recreateDashboardSheet(Sheets $service, string $spreadsheetId): void
    {
        $spreadsheet = $service->spreadsheets->get($spreadsheetId);
        $dashboardId = null;

        foreach ($spreadsheet->getSheets() as $sheet) {
            if ($sheet->getProperties()?->getTitle() === 'Dashboard') {
                $dashboardId = $sheet->getProperties()?->getSheetId();
                break;
            }
        }

        $requests = [];
        if ($dashboardId !== null) {
            $requests[] = ['deleteSheet' => ['sheetId' => $dashboardId]];
        }

        $requests[] = [
            'addSheet' => [
                'properties' => [
                    'title' => 'Dashboard',
                    'gridProperties' => [
                        'rowCount' => 40,
                        'columnCount' => 18,
                        'hideGridlines' => true,
                    ],
                ],
            ],
        ];

        $service->spreadsheets->batchUpdate($spreadsheetId, new BatchUpdateSpreadsheetRequest([
            'requests' => $requests,
        ]));
    }

    private function transactionFormattingRequests(int $sheetId): array
    {
        return [
            [
                'updateSheetProperties' => [
                    'properties' => [
                        'sheetId' => $sheetId,
                        'tabColor' => ['red' => 0.02, 'green' => 0.53, 'blue' => 0.42],
                    ],
                    'fields' => 'tabColor',
                ],
            ],
            [
                'updateSheetProperties' => [
                    'properties' => [
                        'sheetId' => $sheetId,
                        'gridProperties' => [
                            'frozenRowCount' => 1,
                            'columnCount' => 11,
                        ],
                    ],
                    'fields' => 'gridProperties(frozenRowCount,columnCount)',
                ],
            ],
            [
                'repeatCell' => [
                    'range' => ['sheetId' => $sheetId, 'startRowIndex' => 0, 'endRowIndex' => 1],
                    'cell' => [
                        'userEnteredFormat' => [
                            'backgroundColor' => ['red' => 0.03, 'green' => 0.22, 'blue' => 0.31],
                            'horizontalAlignment' => 'CENTER',
                            'verticalAlignment' => 'MIDDLE',
                            'textFormat' => [
                                'foregroundColor' => ['red' => 1, 'green' => 1, 'blue' => 1],
                                'bold' => true,
                            ],
                        ],
                    ],
                    'fields' => 'userEnteredFormat(backgroundColor,textFormat,horizontalAlignment,verticalAlignment)',
                ],
            ],
            [
                'repeatCell' => [
                    'range' => ['sheetId' => $sheetId, 'startColumnIndex' => 4, 'endColumnIndex' => 5],
                    'cell' => [
                        'userEnteredFormat' => [
                            'numberFormat' => ['type' => 'CURRENCY', 'pattern' => '"Rp"#,##0'],
                            'horizontalAlignment' => 'RIGHT',
                        ],
                    ],
                    'fields' => 'userEnteredFormat(numberFormat,horizontalAlignment)',
                ],
            ],
            [
                'repeatCell' => [
                    'range' => ['sheetId' => $sheetId, 'startRowIndex' => 1, 'startColumnIndex' => 0, 'endColumnIndex' => 11],
                    'cell' => [
                        'userEnteredFormat' => [
                            'textFormat' => [
                                'fontFamily' => 'Arial',
                                'fontSize' => 10,
                            ],
                            'verticalAlignment' => 'MIDDLE',
                        ],
                    ],
                    'fields' => 'userEnteredFormat(textFormat,verticalAlignment)',
                ],
            ],
            [
                'repeatCell' => [
                    'range' => ['sheetId' => $sheetId, 'startRowIndex' => 1, 'startColumnIndex' => 1, 'endColumnIndex' => 11],
                    'cell' => [
                        'userEnteredFormat' => [
                            'backgroundColor' => ['red' => 0.98, 'green' => 0.99, 'blue' => 1],
                        ],
                    ],
                    'fields' => 'userEnteredFormat.backgroundColor',
                ],
            ],
            [
                'setBasicFilter' => [
                    'filter' => [
                        'range' => ['sheetId' => $sheetId, 'startRowIndex' => 0, 'startColumnIndex' => 1, 'endColumnIndex' => 11],
                    ],
                ],
            ],
            [
                'updateDimensionProperties' => [
                    'range' => ['sheetId' => $sheetId, 'dimension' => 'COLUMNS', 'startIndex' => 0, 'endIndex' => 1],
                    'properties' => ['hiddenByUser' => true],
                    'fields' => 'hiddenByUser',
                ],
            ],
            [
                'updateDimensionProperties' => [
                    'range' => ['sheetId' => $sheetId, 'dimension' => 'COLUMNS', 'startIndex' => 1, 'endIndex' => 11],
                    'properties' => ['pixelSize' => 130],
                    'fields' => 'pixelSize',
                ],
            ],
            [
                'updateDimensionProperties' => [
                    'range' => ['sheetId' => $sheetId, 'dimension' => 'COLUMNS', 'startIndex' => 5, 'endIndex' => 6],
                    'properties' => ['pixelSize' => 220],
                    'fields' => 'pixelSize',
                ],
            ],
            [
                'updateDimensionProperties' => [
                    'range' => ['sheetId' => $sheetId, 'dimension' => 'COLUMNS', 'startIndex' => 7, 'endIndex' => 8],
                    'properties' => ['pixelSize' => 150],
                    'fields' => 'pixelSize',
                ],
            ],
            [
                'updateBorders' => [
                    'range' => ['sheetId' => $sheetId, 'startRowIndex' => 0, 'startColumnIndex' => 1, 'endColumnIndex' => 11],
                    'innerHorizontal' => ['style' => 'SOLID', 'width' => 1, 'color' => ['red' => 0.87, 'green' => 0.91, 'blue' => 0.94]],
                    'innerVertical' => ['style' => 'SOLID', 'width' => 1, 'color' => ['red' => 0.92, 'green' => 0.95, 'blue' => 0.97]],
                    'bottom' => ['style' => 'SOLID_MEDIUM', 'width' => 2, 'color' => ['red' => 0.03, 'green' => 0.22, 'blue' => 0.31]],
                ],
            ],
            [
                'addConditionalFormatRule' => [
                    'rule' => [
                        'ranges' => [['sheetId' => $sheetId, 'startRowIndex' => 1, 'startColumnIndex' => 3, 'endColumnIndex' => 4]],
                        'booleanRule' => [
                            'condition' => ['type' => 'TEXT_EQ', 'values' => [['userEnteredValue' => 'Pemasukan']]],
                            'format' => [
                                'backgroundColor' => ['red' => 0.86, 'green' => 0.96, 'blue' => 0.90],
                                'textFormat' => ['foregroundColor' => ['red' => 0.05, 'green' => 0.45, 'blue' => 0.20], 'bold' => true],
                            ],
                        ],
                    ],
                    'index' => 0,
                ],
            ],
            [
                'addConditionalFormatRule' => [
                    'rule' => [
                        'ranges' => [['sheetId' => $sheetId, 'startRowIndex' => 1, 'startColumnIndex' => 3, 'endColumnIndex' => 4]],
                        'booleanRule' => [
                            'condition' => ['type' => 'TEXT_EQ', 'values' => [['userEnteredValue' => 'Pengeluaran']]],
                            'format' => [
                                'backgroundColor' => ['red' => 0.99, 'green' => 0.89, 'blue' => 0.87],
                                'textFormat' => ['foregroundColor' => ['red' => 0.72, 'green' => 0.15, 'blue' => 0.12], 'bold' => true],
                            ],
                        ],
                    ],
                    'index' => 0,
                ],
            ],
        ];
    }

    private function dashboardFormattingRequests(int $sheetId): array
    {
        return [
            [
                'mergeCells' => [
                    'range' => ['sheetId' => $sheetId, 'startRowIndex' => 0, 'endRowIndex' => 1, 'startColumnIndex' => 0, 'endColumnIndex' => 8],
                    'mergeType' => 'MERGE_ALL',
                ],
            ],
            [
                'mergeCells' => [
                    'range' => ['sheetId' => $sheetId, 'startRowIndex' => 5, 'endRowIndex' => 6, 'startColumnIndex' => 1, 'endColumnIndex' => 8],
                    'mergeType' => 'MERGE_ALL',
                ],
            ],
            [
                'mergeCells' => [
                    'range' => ['sheetId' => $sheetId, 'startRowIndex' => 9, 'endRowIndex' => 10, 'startColumnIndex' => 1, 'endColumnIndex' => 8],
                    'mergeType' => 'MERGE_ALL',
                ],
            ],
            [
                'mergeCells' => [
                    'range' => ['sheetId' => $sheetId, 'startRowIndex' => 12, 'endRowIndex' => 13, 'startColumnIndex' => 1, 'endColumnIndex' => 8],
                    'mergeType' => 'MERGE_ALL',
                ],
            ],
            [
                'mergeCells' => [
                    'range' => ['sheetId' => $sheetId, 'startRowIndex' => 13, 'endRowIndex' => 14, 'startColumnIndex' => 1, 'endColumnIndex' => 8],
                    'mergeType' => 'MERGE_ALL',
                ],
            ],
            [
                'repeatCell' => [
                    'range' => ['sheetId' => $sheetId, 'startRowIndex' => 0, 'endRowIndex' => 1, 'startColumnIndex' => 0, 'endColumnIndex' => 8],
                    'cell' => [
                        'userEnteredFormat' => [
                            'backgroundColor' => ['red' => 0.04, 'green' => 0.16, 'blue' => 0.27],
                            'textFormat' => [
                                'foregroundColor' => ['red' => 1, 'green' => 1, 'blue' => 1],
                                'fontSize' => 18,
                                'bold' => true,
                            ],
                            'horizontalAlignment' => 'LEFT',
                            'verticalAlignment' => 'MIDDLE',
                        ],
                    ],
                    'fields' => 'userEnteredFormat(backgroundColor,textFormat,horizontalAlignment,verticalAlignment)',
                ],
            ],
            [
                'repeatCell' => [
                    'range' => ['sheetId' => $sheetId, 'startRowIndex' => 3, 'endRowIndex' => 10, 'startColumnIndex' => 0, 'endColumnIndex' => 8],
                    'cell' => [
                        'userEnteredFormat' => [
                            'backgroundColor' => ['red' => 0.96, 'green' => 0.99, 'blue' => 0.98],
                            'textFormat' => ['fontFamily' => 'Arial', 'fontSize' => 10],
                            'verticalAlignment' => 'MIDDLE',
                        ],
                    ],
                    'fields' => 'userEnteredFormat(backgroundColor,textFormat,verticalAlignment)',
                ],
            ],
            [
                'repeatCell' => [
                    'range' => ['sheetId' => $sheetId, 'startRowIndex' => 4, 'endRowIndex' => 5, 'startColumnIndex' => 0, 'endColumnIndex' => 1],
                    'cell' => [
                        'userEnteredFormat' => [
                            'numberFormat' => ['type' => 'CURRENCY', 'pattern' => '"Rp"#,##0'],
                            'textFormat' => ['bold' => true, 'fontSize' => 13],
                        ],
                    ],
                    'fields' => 'userEnteredFormat(numberFormat,textFormat)',
                ],
            ],
            [
                'repeatCell' => [
                    'range' => ['sheetId' => $sheetId, 'startRowIndex' => 4, 'endRowIndex' => 5, 'startColumnIndex' => 2, 'endColumnIndex' => 3],
                    'cell' => [
                        'userEnteredFormat' => [
                            'numberFormat' => ['type' => 'CURRENCY', 'pattern' => '"Rp"#,##0'],
                            'textFormat' => ['bold' => true, 'fontSize' => 13],
                        ],
                    ],
                    'fields' => 'userEnteredFormat(numberFormat,textFormat)',
                ],
            ],
            [
                'repeatCell' => [
                    'range' => ['sheetId' => $sheetId, 'startRowIndex' => 4, 'endRowIndex' => 5, 'startColumnIndex' => 4, 'endColumnIndex' => 5],
                    'cell' => [
                        'userEnteredFormat' => [
                            'numberFormat' => ['type' => 'CURRENCY', 'pattern' => '"Rp"#,##0'],
                            'textFormat' => ['bold' => true, 'fontSize' => 13],
                        ],
                    ],
                    'fields' => 'userEnteredFormat(numberFormat,textFormat)',
                ],
            ],
            [
                'repeatCell' => [
                    'range' => ['sheetId' => $sheetId, 'startRowIndex' => 8, 'endRowIndex' => 9, 'startColumnIndex' => 0, 'endColumnIndex' => 1],
                    'cell' => [
                        'userEnteredFormat' => [
                            'numberFormat' => ['type' => 'CURRENCY', 'pattern' => '"Rp"#,##0'],
                            'textFormat' => ['bold' => true],
                        ],
                    ],
                    'fields' => 'userEnteredFormat(numberFormat,textFormat)',
                ],
            ],
            [
                'repeatCell' => [
                    'range' => ['sheetId' => $sheetId, 'startRowIndex' => 8, 'endRowIndex' => 9, 'startColumnIndex' => 2, 'endColumnIndex' => 3],
                    'cell' => [
                        'userEnteredFormat' => [
                            'numberFormat' => ['type' => 'CURRENCY', 'pattern' => '"Rp"#,##0'],
                            'textFormat' => ['bold' => true],
                        ],
                    ],
                    'fields' => 'userEnteredFormat(numberFormat,textFormat)',
                ],
            ],
            [
                'repeatCell' => [
                    'range' => ['sheetId' => $sheetId, 'startRowIndex' => 11, 'endRowIndex' => 14, 'startColumnIndex' => 0, 'endColumnIndex' => 8],
                    'cell' => [
                        'userEnteredFormat' => [
                            'backgroundColor' => ['red' => 1, 'green' => 0.98, 'blue' => 0.88],
                            'wrapStrategy' => 'WRAP',
                        ],
                    ],
                    'fields' => 'userEnteredFormat(backgroundColor,wrapStrategy)',
                ],
            ],
            [
                'repeatCell' => [
                    'range' => ['sheetId' => $sheetId, 'startRowIndex' => 15, 'endRowIndex' => 29, 'startColumnIndex' => 0, 'endColumnIndex' => 5],
                    'cell' => [
                        'userEnteredFormat' => [
                            'backgroundColor' => ['red' => 0.97, 'green' => 0.99, 'blue' => 1],
                            'verticalAlignment' => 'MIDDLE',
                        ],
                    ],
                    'fields' => 'userEnteredFormat(backgroundColor,verticalAlignment)',
                ],
            ],
            [
                'repeatCell' => [
                    'range' => ['sheetId' => $sheetId, 'startRowIndex' => 15, 'endRowIndex' => 16, 'startColumnIndex' => 0, 'endColumnIndex' => 2],
                    'cell' => [
                        'userEnteredFormat' => [
                            'backgroundColor' => ['red' => 0.03, 'green' => 0.22, 'blue' => 0.31],
                            'textFormat' => ['foregroundColor' => ['red' => 1, 'green' => 1, 'blue' => 1], 'bold' => true],
                        ],
                    ],
                    'fields' => 'userEnteredFormat(backgroundColor,textFormat)',
                ],
            ],
            [
                'repeatCell' => [
                    'range' => ['sheetId' => $sheetId, 'startRowIndex' => 27, 'endRowIndex' => 28, 'startColumnIndex' => 0, 'endColumnIndex' => 2],
                    'cell' => [
                        'userEnteredFormat' => [
                            'backgroundColor' => ['red' => 0.03, 'green' => 0.22, 'blue' => 0.31],
                            'textFormat' => ['foregroundColor' => ['red' => 1, 'green' => 1, 'blue' => 1], 'bold' => true],
                        ],
                    ],
                    'fields' => 'userEnteredFormat(backgroundColor,textFormat)',
                ],
            ],
            [
                'repeatCell' => [
                    'range' => ['sheetId' => $sheetId, 'startRowIndex' => 16, 'endRowIndex' => 30, 'startColumnIndex' => 1, 'endColumnIndex' => 2],
                    'cell' => [
                        'userEnteredFormat' => [
                            'numberFormat' => ['type' => 'CURRENCY', 'pattern' => '"Rp"#,##0'],
                            'horizontalAlignment' => 'RIGHT',
                        ],
                    ],
                    'fields' => 'userEnteredFormat(numberFormat,horizontalAlignment)',
                ],
            ],
            [
                'repeatCell' => [
                    'range' => ['sheetId' => $sheetId, 'startRowIndex' => 12, 'endRowIndex' => 14, 'startColumnIndex' => 3, 'endColumnIndex' => 4],
                    'cell' => [
                        'userEnteredFormat' => [
                            'numberFormat' => ['type' => 'CURRENCY', 'pattern' => '"Rp"#,##0'],
                            'horizontalAlignment' => 'RIGHT',
                        ],
                    ],
                    'fields' => 'userEnteredFormat(numberFormat,horizontalAlignment)',
                ],
            ],
            [
                'updateDimensionProperties' => [
                    'range' => ['sheetId' => $sheetId, 'dimension' => 'COLUMNS', 'startIndex' => 0, 'endIndex' => 8],
                    'properties' => ['pixelSize' => 155],
                    'fields' => 'pixelSize',
                ],
            ],
            [
                'updateDimensionProperties' => [
                    'range' => ['sheetId' => $sheetId, 'dimension' => 'COLUMNS', 'startIndex' => 8, 'endIndex' => 17],
                    'properties' => ['pixelSize' => 115],
                    'fields' => 'pixelSize',
                ],
            ],
        ];
    }

    private function chartRequests(int $dashboardSheetId): array
    {
        return [
            [
                'addChart' => [
                    'chart' => [
                        'spec' => [
                            'title' => 'Pengeluaran per Kategori',
                            'pieChart' => [
                                'legendPosition' => 'RIGHT_LEGEND',
                                'domain' => [
                                    'sourceRange' => [
                                        'sources' => [[
                                            'sheetId' => $dashboardSheetId,
                                                'startRowIndex' => 16,
                                                'endRowIndex' => 26,
                                                'startColumnIndex' => 0,
                                                'endColumnIndex' => 1,
                                        ]],
                                    ],
                                ],
                                'series' => [
                                    'sourceRange' => [
                                        'sources' => [[
                                            'sheetId' => $dashboardSheetId,
                                                'startRowIndex' => 16,
                                                'endRowIndex' => 26,
                                                'startColumnIndex' => 1,
                                                'endColumnIndex' => 2,
                                        ]],
                                    ],
                                ],
                            ],
                        ],
                        'position' => [
                            'overlayPosition' => [
                                'anchorCell' => ['sheetId' => $dashboardSheetId, 'rowIndex' => 3, 'columnIndex' => 9],
                                'offsetXPixels' => 10,
                                'offsetYPixels' => 10,
                                'widthPixels' => 520,
                                'heightPixels' => 320,
                            ],
                        ],
                    ],
                ],
            ],
            [
                'addChart' => [
                    'chart' => [
                        'spec' => [
                            'title' => 'Pemasukan vs Pengeluaran',
                            'basicChart' => [
                                'chartType' => 'COLUMN',
                                'legendPosition' => 'BOTTOM_LEGEND',
                                'axis' => [
                                    ['position' => 'BOTTOM_AXIS', 'title' => 'Tipe'],
                                    ['position' => 'LEFT_AXIS', 'title' => 'Total'],
                                ],
                                'domains' => [[
                                    'domain' => [
                                        'sourceRange' => [
                                            'sources' => [[
                                                'sheetId' => $dashboardSheetId,
                                                'startRowIndex' => 28,
                                                'endRowIndex' => 30,
                                                'startColumnIndex' => 0,
                                                'endColumnIndex' => 1,
                                            ]],
                                        ],
                                    ],
                                ]],
                                'series' => [[
                                    'series' => [
                                        'sourceRange' => [
                                            'sources' => [[
                                                'sheetId' => $dashboardSheetId,
                                                'startRowIndex' => 28,
                                                'endRowIndex' => 30,
                                                'startColumnIndex' => 1,
                                                'endColumnIndex' => 2,
                                            ]],
                                        ],
                                    ],
                                    'targetAxis' => 'LEFT_AXIS',
                                ]],
                                'headerCount' => 0,
                            ],
                        ],
                        'position' => [
                            'overlayPosition' => [
                                'anchorCell' => ['sheetId' => $dashboardSheetId, 'rowIndex' => 20, 'columnIndex' => 9],
                                'offsetXPixels' => 10,
                                'offsetYPixels' => 10,
                                'widthPixels' => 520,
                                'heightPixels' => 320,
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    private function sheetId(Sheets $service, string $spreadsheetId, string $title): int
    {
        $spreadsheet = $service->spreadsheets->get($spreadsheetId);

        foreach ($spreadsheet->getSheets() as $sheet) {
            if ($sheet->getProperties()?->getTitle() === $title) {
                return (int) $sheet->getProperties()?->getSheetId();
            }
        }

        throw new \RuntimeException("Sheet {$title} not found.");
    }

    private function readTransactions(Sheets $service, string $spreadsheetId): array
    {
        $values = $service->spreadsheets_values->get($spreadsheetId, 'Transactions!A2:K', [
            'valueRenderOption' => 'UNFORMATTED_VALUE',
            'dateTimeRenderOption' => 'FORMATTED_STRING',
        ])->getValues() ?? [];

        return array_map(fn (array $row): array => [
            'date' => (string) ($row[2] ?? ''),
            'type' => $this->normalizeType((string) ($row[3] ?? '')),
            'amount' => (int) ($row[4] ?? 0),
            'category' => (string) ($row[6] ?? ''),
        ], $values);
    }

    private function normalizeType(string $type): string
    {
        return match (mb_strtolower(trim($type), 'UTF-8')) {
            'income', 'pemasukan' => 'income',
            'expense', 'pengeluaran' => 'expense',
            default => $type,
        };
    }

    private function monthStatus(int $income, int $expense): string
    {
        if ($expense === 0) {
            return 'Belum ada pengeluaran';
        }

        if ($income === 0) {
            return $expense <= 1000000 ? 'Aman' : 'Perlu perhatian';
        }

        if ($expense <= $income * 0.5) {
            return 'Hemat';
        }

        return $expense <= $income ? 'Aman' : 'Boros';
    }

    private function monthLabel(): string
    {
        $months = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        $date = now('Asia/Jakarta');

        return $months[(int) $date->format('n')].' '.$date->format('Y');
    }

    private function rupiah(int $amount): string
    {
        return 'Rp'.number_format($amount, 0, ',', '.');
    }

    private function monthAdvice(string $status): string
    {
        return match ($status) {
            'Hemat' => 'Keren, pengeluaran bulan ini masih ringan. Pertahankan ritmenya.',
            'Aman' => 'Masih aman. Tetap pantau kategori terbesar agar tidak kebablasan.',
            'Boros', 'Perlu perhatian' => 'Mulai rem pengeluaran variabel. Cek kategori terbesar dan tetapkan batas harian.',
            default => 'Mulai catat transaksi harian agar MoneyMate bisa membaca polanya.',
        };
    }

    private function todayStatus(int $expense): string
    {
        if ($expense === 0) {
            return 'Belum ada pengeluaran hari ini';
        }

        if ($expense <= 100000) {
            return 'Hemat hari ini';
        }

        return $expense <= 250000 ? 'Masih wajar' : 'Boros hari ini';
    }

    private function todayAdvice(string $status): string
    {
        return match ($status) {
            'Hemat hari ini' => 'Bagus, hari ini masih hemat.',
            'Masih wajar' => 'Masih wajar. Hindari transaksi impulsif sampai malam.',
            'Boros hari ini' => 'Hari ini agak boros. Coba tahan belanja non-prioritas.',
            default => 'Belum ada pengeluaran hari ini. Pertahankan kalau memang sedang no-spend day.',
        };
    }

    private function tableRows(array $rows, int $limit, array $fallback): array
    {
        if ($rows === []) {
            $rows = [$fallback];
        } else {
            $rows = array_map(
                fn (string $key, int $value): array => [$key, $value],
                array_keys(array_slice($rows, 0, $limit, true)),
                array_values(array_slice($rows, 0, $limit, true)),
            );
        }

        return array_pad($rows, $limit, ['', '']);
    }
}
