<?php

namespace App\Http\Controllers;

use App\Models\MembershipPlan;
use App\Models\SystemSetting;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('welcome', [
            'plans' => MembershipPlan::query()
                ->where('plan_status', 'Active')
                ->orderBy('plan_name')
                ->get(),
            'gymInformation' => SystemSetting::query()->whereIn('setting_key', ['gym_address', 'gym_phone', 'gym_email', 'gym_maps_url'])->pluck('setting_value', 'setting_key'),
        ]);
    }
}
