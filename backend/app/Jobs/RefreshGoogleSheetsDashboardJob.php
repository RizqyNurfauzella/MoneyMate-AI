<?php

namespace App\Jobs;

use App\Infrastructure\GoogleSheets\GoogleSheetsDashboardBuilder;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

final class RefreshGoogleSheetsDashboardJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 60;

    public function __construct(
        public readonly string $spreadsheetId,
    ) {
    }

    public function handle(GoogleSheetsDashboardBuilder $dashboard): void
    {
        try {
            $dashboard->build($this->spreadsheetId);
        } catch (\Throwable $exception) {
            Log::warning('Google Sheets dashboard refresh failed.', [
                'spreadsheet_id' => $this->spreadsheetId,
                'message' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    public function uniqueId(): string
    {
        return $this->spreadsheetId;
    }
}
