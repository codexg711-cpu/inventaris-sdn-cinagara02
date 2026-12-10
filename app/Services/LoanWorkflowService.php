<?php

namespace App\Services;

use App\Models\Item;
use App\Models\ItemReturn;
use App\Models\Loan;
use App\Models\LoanDetail;
use App\Models\ReturnDetail;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LoanWorkflowService
{
    public function approve(int $loanId, int $approverId, ?string $notes = null): Loan
    {
        return DB::transaction(function () use ($loanId, $approverId, $notes) {
            $loan = Loan::query()->lockForUpdate()->findOrFail($loanId);

            if ($loan->status !== 'menunggu') {
                throw ValidationException::withMessages([
                    'loan' => 'Hanya pengajuan berstatus menunggu yang dapat disetujui.',
                ]);
            }

            $loan->forceFill([
                'approved_by' => $approverId,
                'status' => 'disetujui',
                'approval_notes' => $notes,
                'approved_at' => now(),
            ])->save();

            return $loan->refresh();
        });
    }

    public function reject(int $loanId, int $approverId, ?string $notes = null): Loan
    {
        return DB::transaction(function () use ($loanId, $approverId, $notes) {
            $loan = Loan::query()->lockForUpdate()->findOrFail($loanId);

            if ($loan->status !== 'menunggu') {
                throw ValidationException::withMessages([
                    'loan' => 'Hanya pengajuan berstatus menunggu yang dapat ditolak.',
                ]);
            }

            $loan->forceFill([
                'approved_by' => $approverId,
                'status' => 'ditolak',
                'approval_notes' => $notes,
                'approved_at' => now(),
            ])->save();

            return $loan->refresh();
        });
    }

    public function issue(int $loanId, ?\DateTimeInterface $issuedAt = null): Loan
    {
        return DB::transaction(function () use ($loanId, $issuedAt) {
            $loan = Loan::query()->lockForUpdate()->findOrFail($loanId);

            if ($loan->status !== 'disetujui') {
                throw ValidationException::withMessages([
                    'loan' => 'Peminjaman harus disetujui sebelum barang diserahkan.',
                ]);
            }

            $details = $loan->details()->orderBy('item_id')->lockForUpdate()->get();

            if ($details->isEmpty()) {
                throw ValidationException::withMessages([
                    'loan' => 'Peminjaman harus memiliki minimal satu barang.',
                ]);
            }

            $items = Item::query()
                ->whereIn('id', $details->pluck('item_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($items->count() !== $details->count() || $items->contains(fn (Item $item) => $item->status !== 'tersedia')) {
                throw ValidationException::withMessages([
                    'items' => 'Satu atau lebih barang tidak tersedia untuk dipinjam.',
                ]);
            }

            foreach ($details as $detail) {
                $item = $items->get($detail->item_id);
                $detail->forceFill(['condition_at_loan' => $item->condition])->save();
                $item->forceFill(['status' => 'dipinjam'])->save();
            }

            $loan->forceFill([
                'status' => 'berjalan',
                'issued_at' => $issuedAt ?? now(),
            ])->save();

            return $loan->refresh();
        });
    }

    /**
     * @param  array<int, array{loan_detail_id: int, condition_at_return: string, notes?: ?string}>  $details
     */
    public function recordReturn(
        int $loanId,
        string $returnCode,
        int $receivedBy,
        array $details,
        ?\DateTimeInterface $returnedAt = null,
        ?string $notes = null,
    ): ItemReturn {
        return DB::transaction(function () use ($loanId, $returnCode, $receivedBy, $details, $returnedAt, $notes) {
            $loan = Loan::query()->lockForUpdate()->findOrFail($loanId);

            if ($loan->status !== 'berjalan') {
                throw ValidationException::withMessages([
                    'loan' => 'Pengembalian hanya dapat dicatat untuk peminjaman yang sedang berjalan.',
                ]);
            }

            if ($details === []) {
                throw ValidationException::withMessages([
                    'details' => 'Transaksi pengembalian harus memuat minimal satu barang.',
                ]);
            }

            $detailIds = array_column($details, 'loan_detail_id');

            if (count($detailIds) !== count(array_unique($detailIds))) {
                throw ValidationException::withMessages([
                    'details' => 'Barang yang sama tidak boleh dicantumkan dua kali dalam satu pengembalian.',
                ]);
            }

            $loanDetails = LoanDetail::query()
                ->where('loan_id', $loan->id)
                ->whereIn('id', $detailIds)
                ->orderBy('item_id')
                ->lockForUpdate()
                ->get();

            if ($loanDetails->count() !== count($detailIds)) {
                throw ValidationException::withMessages([
                    'details' => 'Satu atau lebih detail barang tidak termasuk dalam peminjaman ini.',
                ]);
            }

            $alreadyReturned = ReturnDetail::query()
                ->whereIn('loan_detail_id', $detailIds)
                ->lockForUpdate()
                ->exists();

            if ($alreadyReturned) {
                throw ValidationException::withMessages([
                    'details' => 'Satu atau lebih barang sudah pernah dikembalikan.',
                ]);
            }

            $items = Item::query()
                ->whereIn('id', $loanDetails->pluck('item_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $return = ItemReturn::query()->create([
                'return_code' => $returnCode,
                'loan_id' => $loan->id,
                'received_by' => $receivedBy,
                'returned_at' => $returnedAt ?? Carbon::now(),
                'notes' => $notes,
            ]);

            $detailsById = collect($details)->keyBy('loan_detail_id');

            foreach ($loanDetails as $loanDetail) {
                $returnData = $detailsById->get($loanDetail->id);
                $condition = $returnData['condition_at_return'] ?? null;

                if (! in_array($condition, ['baik', 'rusak_ringan', 'rusak_berat'], true)) {
                    throw ValidationException::withMessages([
                        'details' => 'Kondisi barang yang diterima tidak valid.',
                    ]);
                }

                ReturnDetail::query()->create([
                    'return_id' => $return->id,
                    'loan_detail_id' => $loanDetail->id,
                    'condition_at_return' => $condition,
                    'notes' => $returnData['notes'] ?? null,
                ]);

                $items->get($loanDetail->item_id)->forceFill([
                    'condition' => $condition,
                    'status' => $condition === 'baik' ? 'tersedia' : 'pemeliharaan',
                ])->save();
            }

            $hasUnreturnedDetails = $loan->details()->whereDoesntHave('returnDetail')->exists();

            if (! $hasUnreturnedDetails) {
                $loan->forceFill(['status' => 'selesai'])->save();
            }

            return $return->load('details');
        });
    }
}
