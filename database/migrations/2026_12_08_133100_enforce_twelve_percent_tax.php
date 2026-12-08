<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            DB::table('projects')->update([
                'default_tax_rate' => 0.12,
                'updated_at' => now(),
            ]);

            $paymentTotals = DB::table('invoice_payments')
                ->select('invoice_id')
                ->selectRaw('SUM(amount_paid) as amount_paid')
                ->groupBy('invoice_id');

            DB::table('invoices')
                ->join('project_milestones', 'project_milestones.id', '=', 'invoices.milestone_id')
                ->leftJoinSub($paymentTotals, 'payment_totals', fn ($join) => $join
                    ->on('payment_totals.invoice_id', '=', 'invoices.id'))
                ->select(
                    'invoices.id',
                    'invoices.milestone_id',
                    'project_milestones.amount',
                    'payment_totals.amount_paid',
                )
                ->orderBy('invoices.id')
                ->chunk(100, function ($invoices): void {
                    foreach ($invoices as $invoice) {
                        $subtotal = (float) $invoice->amount;
                        $taxAmount = round($subtotal * 0.12, 2);
                        $totalDue = round($subtotal + $taxAmount, 2);

                        if ($totalDue > 9999999999.99) {
                            throw new \RuntimeException("Invoice {$invoice->id} exceeds the supported total after applying 12% tax.");
                        }

                        $amountPaid = (float) $invoice->amount_paid;
                        $status = $amountPaid >= $totalDue
                            ? 'paid'
                            : ($amountPaid > 0 ? 'partial' : 'unpaid');

                        DB::table('invoices')
                            ->where('id', $invoice->id)
                            ->update([
                                'tax_rate' => 0.12,
                                'tax_amount' => $taxAmount,
                                'total_amount_due' => $totalDue,
                                'status' => $status,
                                'updated_at' => now(),
                            ]);

                        DB::table('project_milestones')
                            ->where('id', $invoice->milestone_id)
                            ->update(['status' => $status === 'paid' ? 'paid' : 'invoiced']);
                    }
                });
        });
    }

    public function down(): void
    {
        // Historical tax rates and totals cannot be safely reconstructed.
    }
};
