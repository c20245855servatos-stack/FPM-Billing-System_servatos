<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateTaxSettingsRequest;
use App\Services\TaxSettingsService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TaxSettingsController extends Controller
{
    public function __construct(private TaxSettingsService $settings) {}

    public function edit(): Response
    {
        return Inertia::render('settings/tax', [
            'taxPercent' => $this->settings->currentRate() * 100,
        ]);
    }

    public function update(UpdateTaxSettingsRequest $request): RedirectResponse
    {
        $taxPercent = (float) $request->validated('tax_percent');
        $this->settings->updateRate(round($taxPercent / 100, 4));

        return to_route('settings.tax')->with('success', 'Tax rate updated. Existing invoices keep their original tax.');
    }
}
