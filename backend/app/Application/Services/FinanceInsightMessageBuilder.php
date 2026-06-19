<?php

namespace App\Application\Services;

use App\Models\Transaction;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final readonly class FinanceInsightMessageBuilder
{
    /**
     * @param  array<int, string>  $transactionIds
     */
    public function build(array $transactionIds): ?string
    {
        $transactions = Transaction::query()
            ->with(['category', 'merchant', 'user'])
            ->whereIn('id', array_values(array_unique($transactionIds)))
            ->get();

        if ($transactions->isEmpty()) {
            return null;
        }

        $userId = (string) $transactions->first()->user_id;
        $now = CarbonImmutable::now('Asia/Jakarta');
        $today = $now->startOfDay();
        $yesterday = $today->subDay();
        $monthStart = $now->startOfMonth();
        $monthEnd = $now->endOfMonth();

        $monthTransactions = Transaction::query()
            ->where('user_id', $userId)
            ->whereBetween('transaction_date', [$monthStart, $monthEnd])
            ->get();

        $todayExpense = $this->sum($monthTransactions, 'expense', $today, $today->endOfDay());
        $yesterdayExpense = $this->sum($monthTransactions, 'expense', $yesterday, $yesterday->endOfDay());
        $monthExpense = $this->sum($monthTransactions, 'expense');
        $monthIncome = $this->sum($monthTransactions, 'income');
        $currentExpense = $transactions->where('type', 'expense')->sum('amount');
        $currentIncome = $transactions->where('type', 'income')->sum('amount');

        $lines = [
            $this->headline($transactions, $currentExpense, $currentIncome),
            '',
            $this->transactionSummary($transactions),
            '',
            $this->monthlyInsight($monthIncome, $monthExpense),
            $this->dailyTrend($todayExpense, $yesterdayExpense),
        ];

        $sheetUrl = $this->sheetUrl($transactions->first()?->user?->sheet_id);
        if ($sheetUrl) {
            $lines[] = '';
            $lines[] = "Cek dashboard keuangan kamu di sini: {$sheetUrl}";
        }

        $lines[] = '';
        $lines[] = $this->friendlySuggestion($monthIncome, $monthExpense, $todayExpense);

        return implode("\n", array_filter($lines, fn (?string $line): bool => $line !== null));
    }

    /**
     * @param  Collection<int, Transaction>  $transactions
     */
    private function headline(Collection $transactions, int $currentExpense, int $currentIncome): string
    {
        if ($transactions->count() > 1) {
            $total = $currentExpense + $currentIncome;

            return "Siap, {$transactions->count()} transaksi sudah tercatat. Total input: {$this->rupiah($total)}.";
        }

        $transaction = $transactions->first();
        $type = $transaction?->type === 'income' ? 'pemasukan' : 'pengeluaran';

        return "Siap, {$type} {$this->rupiah((int) $transaction?->amount)} sudah tercatat.";
    }

    /**
     * @param  Collection<int, Transaction>  $transactions
     */
    private function transactionSummary(Collection $transactions): string
    {
        $items = $transactions
            ->take(3)
            ->map(function (Transaction $transaction): string {
                $type = $transaction->type === 'income' ? 'Pemasukan' : 'Pengeluaran';
                $description = $this->displayText($transaction->description ?: $transaction->merchant?->name ?: 'Transaksi');
                $category = $this->displayCategory($transaction->category?->name);

                return "- {$type}: {$this->rupiah($transaction->amount)} untuk {$description} ({$category})";
            })
            ->implode("\n");

        if ($transactions->count() <= 3) {
            return "Detail:\n{$items}";
        }

        $remaining = $transactions->count() - 3;

        return "Detail:\n{$items}\n- Dan {$remaining} transaksi lainnya";
    }

    private function monthlyInsight(int $income, int $expense): string
    {
        if ($income <= 0 && $expense > 0) {
            return "Bulan ini pengeluaran kamu sudah {$this->rupiah($expense)}. Belum ada pemasukan yang tercatat, jadi MoneyMate akan bantu pantau lebih ketat.";
        }

        if ($income <= 0) {
            return 'Bulan ini belum ada cashflow besar. Mulai catat transaksi kecil juga biar polanya kebaca.';
        }

        $ratio = $expense / $income;
        $percent = number_format($ratio * 100, 1, ',', '.');

        if ($ratio <= 0.5) {
            return "Hebat, kamu masih hemat. Pengeluaran bulan ini {$this->rupiah($expense)} atau {$percent}% dari pemasukan.";
        }

        if ($ratio <= 0.8) {
            return "Masih aman, tapi mulai dijaga. Pengeluaran bulan ini sudah {$percent}% dari pemasukan.";
        }

        return "Perhatian, pengeluaran kamu sudah tinggi: {$percent}% dari pemasukan bulan ini.";
    }

    private function dailyTrend(int $todayExpense, int $yesterdayExpense): string
    {
        if ($todayExpense <= 0) {
            return 'Hari ini belum ada pengeluaran tercatat. Bagus kalau memang sedang no-spend day.';
        }

        if ($yesterdayExpense <= 0) {
            return "Pengeluaran hari ini sementara {$this->rupiah($todayExpense)}. Aku akan pantau kalau nanti mulai naik.";
        }

        $difference = $todayExpense - $yesterdayExpense;

        if ($difference > 0) {
            return "Pengeluaran kamu hari ini naik {$this->rupiah($difference)} dibanding kemarin.";
        }

        if ($difference < 0) {
            return "Bagus, hari ini kamu lebih hemat {$this->rupiah(abs($difference))} dibanding kemarin.";
        }

        return 'Pengeluaran hari ini sama seperti kemarin. Stabil, tapi tetap pantau transaksi impulsif.';
    }

    private function friendlySuggestion(int $income, int $expense, int $todayExpense): string
    {
        if ($todayExpense > 250000) {
            return 'Saran MoneyMate: hari ini agak boros. Coba tahan dulu belanja non-prioritas sampai besok.';
        }

        if ($income > 0 && $expense <= $income * 0.5) {
            return 'Saran MoneyMate: pertahankan ritme ini. Kalau bisa, sisihkan sebagian saldo untuk tabungan atau dana darurat.';
        }

        return 'Saran MoneyMate: lanjut catat semua transaksi. Makin lengkap datanya, makin tajam saran keuangannya.';
    }

    /**
     * @param  Collection<int, Transaction>  $transactions
     */
    private function sum(Collection $transactions, string $type, ?CarbonImmutable $from = null, ?CarbonImmutable $to = null): int
    {
        return (int) $transactions
            ->filter(fn (Transaction $transaction): bool => $transaction->type === $type)
            ->filter(function (Transaction $transaction) use ($from, $to): bool {
                if ($from === null || $to === null) {
                    return true;
                }

                $date = $transaction->transaction_date?->timezone('Asia/Jakarta');

                return $date !== null && $date->betweenIncluded($from, $to);
            })
            ->sum('amount');
    }

    private function sheetUrl(?string $sheetId): ?string
    {
        $sheetId = $sheetId ?: (string) config('services.google_sheets.spreadsheet_id');

        if ($sheetId === '') {
            return null;
        }

        return "https://docs.google.com/spreadsheets/d/{$sheetId}/edit";
    }

    private function displayCategory(?string $category): string
    {
        return match ($category) {
            'Food' => 'Makanan & Minuman',
            'Transport' => 'Transportasi',
            'Bills' => 'Tagihan',
            'Salary' => 'Gaji',
            'Shopping' => 'Belanja',
            null, '' => 'Lainnya',
            default => $this->displayText($category),
        };
    }

    private function displayText(?string $value): string
    {
        $value = trim((string) $value);

        return $value === '' ? '' : mb_convert_case($value, MB_CASE_TITLE, 'UTF-8');
    }

    private function rupiah(int $amount): string
    {
        return 'Rp'.number_format($amount, 0, ',', '.');
    }
}
