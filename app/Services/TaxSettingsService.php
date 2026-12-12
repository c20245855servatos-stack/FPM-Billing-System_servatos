<?php

namespace App\Services;

use App\Models\GlobalSetting;

class TaxSettingsService
{
    public function currentRate(): float
    {
        return (float) GlobalSetting::query()->findOrFail(1)->tax_rate;
    }

    public function updateRate(float $rate): GlobalSetting
    {
        $settings = GlobalSetting::query()->findOrFail(1);
        $settings->update(['tax_rate' => $rate]);

        return $settings->refresh();
    }
}
