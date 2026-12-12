<?php

namespace App\Services;

use App\Models\Client;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ClientService
{
    public function createClient(array $data): Client
    {
        $data = $this->validateClientData($data);

        return DB::transaction(function () use ($data) {
            return Client::create($data);
        });
    }

    public function updateClient(Client $client, array $data): Client
    {
        $data = $this->validateClientData($data, $client);

        return DB::transaction(function () use ($data, $client) {
            $client->update($data);

            return $client->fresh();
        });
    }

    public function billingSummary(Client $client, float $taxRate): array
    {
        $subtotal = 0.0;
        $tax = 0.0;
        $totalDue = 0.0;
        $paid = 0.0;

        foreach ($client->projects as $project) {
            foreach ($project->milestones as $milestone) {
                $amount = (float) $milestone->amount;
                $invoice = $milestone->invoice;

                if ($invoice) {
                    $invoiceTax = (float) $invoice->tax_amount;
                    $invoiceTotal = (float) $invoice->total_amount_due;
                    $amountPaid = (float) $invoice->payments->sum('amount_paid');
                } else {
                    $invoiceTax = round($amount * $taxRate, 2);
                    $invoiceTotal = round($amount + $invoiceTax, 2);
                    $amountPaid = 0.0;
                }

                $subtotal += $amount;
                $tax += $invoiceTax;
                $totalDue += $invoiceTotal;
                $paid += $amountPaid;
            }
        }

        return [
            'subtotal' => round($subtotal, 2),
            'tax' => round($tax, 2),
            'total_due' => round($totalDue, 2),
            'paid' => round($paid, 2),
            'balance' => round($totalDue - $paid, 2),
        ];
    }

    public function sanitizeEmail(mixed $email): string
    {
        Validator::make(['email' => $email], [
            'email' => ['required', 'string'],
        ])->validate();
        if (! is_string($email)) {
            throw ValidationException::withMessages(['email' => ['The email address must be provided as text.']]);
        }

        $email = Str::lower(trim(strip_tags($email)));

        Validator::make(['email' => $email], [
            'email' => ['required', 'email:rfc,dns', 'max:150'],
        ])->validate();

        return $email;
    }

    private function validateClientData(array $data, ?Client $client = null): array
    {
        if (isset($data['company_name']) && is_string($data['company_name'])) {
            $data['company_name'] = trim(strip_tags($data['company_name']));
        }
        if (isset($data['email']) && is_string($data['email'])) {
            $data['email'] = $this->sanitizeEmail($data['email']);
        }

        $emailUnique = Rule::unique('clients', 'email');
        if ($client) {
            $emailUnique->ignore($client->id);
        }

        $rules = [
            'company_name' => [
                $client ? 'sometimes' : 'required',
                'string',
                'min:2',
                'max:150',
                'regex:/\pL/u',
            ],
            'email' => [
                $client ? 'sometimes' : 'required',
                'email:rfc,dns',
                'max:150',
                'lowercase',
                $emailUnique,
            ],
        ];

        return Validator::make($data, $rules)->validate();
    }
}
