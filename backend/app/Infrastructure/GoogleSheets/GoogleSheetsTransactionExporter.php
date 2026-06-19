<?php

namespace App\Infrastructure\GoogleSheets;

use App\Models\Transaction;
use App\Jobs\RefreshGoogleSheetsDashboardJob;
use Google\Client;
use Google\Service\Sheets;
use Google\Service\Sheets\ValueRange;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

final readonly class GoogleSheetsTransactionExporter
{
    public function export(Transaction $transaction): bool
    {
        if (! (bool) config('services.google_sheets.enabled')) {
            Log::info('Google Sheets sync skipped because integration is disabled.', [
                'transaction_id' => $transaction->id,
            ]);

            return false;
        }

        $credentials = (string) config('services.google_sheets.credentials');
        if ($credentials === '' || ! is_file($credentials)) {
            Log::warning('Google Sheets sync skipped because credentials file is missing.', [
                'transaction_id' => $transaction->id,
                'credentials' => $credentials,
            ]);

            return false;
        }

        $spreadsheetId = $transaction->user?->sheet_id ?: config('services.google_sheets.spreadsheet_id');
        if (! $spreadsheetId) {
            Log::warning('Google Sheets sync skipped because spreadsheet id is missing.', [
                'transaction_id' => $transaction->id,
                'user_id' => $transaction->user_id,
            ]);

            return false;
        }

        try {
            return Cache::lock("google-sheets:sync:{$spreadsheetId}", 30)
                ->block(10, function () use ($credentials, $spreadsheetId, $transaction): bool {
                    $client = new Client();
                    $client->setApplicationName('MoneyMate AI');
                    $client->setAuthConfig($credentials);
                    $client->setScopes([Sheets::SPREADSHEETS]);

                    $service = new Sheets($client);
                    $sheetName = $this->sheetName();
                    $this->ensureWorksheet($service, $spreadsheetId, $sheetName);

                    if ($this->alreadySynced($service, $spreadsheetId, $sheetName, $transaction->id)) {
                        Log::info('Google Sheets sync skipped because transaction already exists.', [
                            'transaction_id' => $transaction->id,
                            'spreadsheet_id' => $spreadsheetId,
                        ]);

                        return false;
                    }

                    $nextRow = $this->nextRow($service, $spreadsheetId, $sheetName);

                    $service->spreadsheets_values->update(
                        $spreadsheetId,
                        "{$sheetName}!A{$nextRow}:K{$nextRow}",
                        new ValueRange([
                            'values' => [$this->row($transaction)],
                        ]),
                        [
                            'valueInputOption' => 'RAW',
                        ],
                    );

                    Log::info('Transaction synced to Google Sheets.', [
                        'transaction_id' => $transaction->id,
                        'spreadsheet_id' => $spreadsheetId,
                    ]);

                    $this->refreshDashboard($spreadsheetId);

                    return true;
                });
        } catch (\Throwable $exception) {
            Log::error('Google Sheets sync failed.', [
                'transaction_id' => $transaction->id,
                'message' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    private function alreadySynced(Sheets $service, string $spreadsheetId, string $sheetName, string $transactionId): bool
    {
        $existing = $service->spreadsheets_values->get($spreadsheetId, "{$sheetName}!A:A")->getValues() ?? [];

        foreach ($existing as $row) {
            if (($row[0] ?? null) === $transactionId) {
                return true;
            }
        }

        return false;
    }

    private function nextRow(Sheets $service, string $spreadsheetId, string $sheetName): int
    {
        $existing = $service->spreadsheets_values->get($spreadsheetId, "{$sheetName}!A:A")->getValues() ?? [];

        return max(2, count($existing) + 1);
    }

    private function refreshDashboard(string $spreadsheetId): void
    {
        RefreshGoogleSheetsDashboardJob::dispatch($spreadsheetId)
            ->delay(now()->addSeconds(15));
    }

    private function ensureWorksheet(Sheets $service, string $spreadsheetId, string $sheetName): void
    {
        $spreadsheet = $service->spreadsheets->get($spreadsheetId);
        $sheetExists = collect($spreadsheet->getSheets())
            ->contains(fn ($sheet): bool => $sheet->getProperties()?->getTitle() === $sheetName);

        if (! $sheetExists) {
            $service->spreadsheets->batchUpdate($spreadsheetId, new Sheets\BatchUpdateSpreadsheetRequest([
                'requests' => [[
                    'addSheet' => [
                        'properties' => [
                            'title' => $sheetName,
                        ],
                    ],
                ]],
            ]));
        }

        $service->spreadsheets_values->update(
            $spreadsheetId,
            "{$sheetName}!A1:K1",
            new ValueRange([
                'values' => [[
                    'ID Internal',
                    'Kode',
                    'Tanggal',
                    'Tipe',
                    'Nominal',
                    'Deskripsi',
                    'Kategori',
                    'Merchant',
                    'Wallet',
                    'Sumber',
                    'Dibuat Pada',
                ]],
            ]),
            ['valueInputOption' => 'RAW'],
        );
    }

    private function sheetName(): string
    {
        $range = (string) config('services.google_sheets.range');

        return str_contains($range, '!')
            ? explode('!', $range, 2)[0]
            : 'Transactions';
    }

    private function row(Transaction $transaction): array
    {
        return array_values(array_map(
            fn ($value): string|int => $value ?? '',
            [
            $transaction->id,
            $this->shortCode($transaction->id),
            $transaction->transaction_date?->timezone('Asia/Jakarta')->format('Y-m-d'),
            $this->displayType($transaction->type),
            $transaction->amount,
            $this->displayText($transaction->description),
            $this->displayCategory($transaction->category?->name),
            $this->displayText($transaction->merchant?->name) ?: '-',
            $this->displayWallet($transaction->wallet?->name),
            $this->displaySource($transaction->source),
            $transaction->created_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
            ],
        ));
    }

    private function shortCode(string $id): string
    {
        return 'MM-'.strtoupper(substr(str_replace('-', '', $id), -6));
    }

    private function displayType(string $type): string
    {
        return match ($type) {
            'income' => 'Pemasukan',
            'expense' => 'Pengeluaran',
            default => $this->displayText($type),
        };
    }

    private function displayCategory(?string $category): string
    {
        return match ($category) {
            'Food' => 'Makanan & Minuman',
            'Transport' => 'Transportasi',
            'Bills' => 'Tagihan',
            'Salary' => 'Gaji',
            'Shopping' => 'Belanja',
            default => $this->displayText($category) ?: 'Lainnya',
        };
    }

    private function displayWallet(?string $wallet): string
    {
        return match ($wallet) {
            'Default', null, '' => 'Dompet Utama',
            default => $this->displayText($wallet),
        };
    }

    private function displaySource(?string $source): string
    {
        return match ($source) {
            'whatsapp_text' => 'WhatsApp',
            'whatsapp_image' => 'WhatsApp Struk',
            'whatsapp_receipt' => 'WhatsApp Struk',
            default => $this->displayText(str_replace('_', ' ', (string) $source)),
        };
    }

    private function displayText(?string $value): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }

        return mb_convert_case($value, MB_CASE_TITLE, 'UTF-8');
    }
}
