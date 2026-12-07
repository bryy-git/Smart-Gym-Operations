<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\SystemSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class GymInformationController extends Controller
{
    public function edit(): View
    {
        $settings = SystemSetting::query()->whereIn('setting_key', ['gym_address', 'gym_phone', 'gym_email', 'gym_maps_url'])->pluck('setting_value', 'setting_key');
        $team = \App\Models\User::query()->whereIn('role', ['Admin', 'Staff'])->orderBy('role')->orderBy('first_name')->get()->sortByDesc(fn ($user) => $user->user_id === auth()->id())->values();
        return view('settings.gym-information', compact('settings', 'team'));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'gym_address' => ['required', 'string', 'max:500'],
            'gym_phone' => ['required', 'string', 'max:80'],
            'gym_email' => ['required', 'email', 'max:190'],
            'gym_maps_url' => ['required', 'url', 'max:1000'],
        ]);
        DB::transaction(function () use ($request, $data): void {
            $labels = [
                'gym_address' => 'Gym address',
                'gym_phone' => 'Gym phone',
                'gym_email' => 'Gym email',
                'gym_maps_url' => 'Maps link',
            ];
            $changes = [];
            foreach ($data as $key => $value) {
                $setting = SystemSetting::query()->updateOrCreate(['setting_key' => $key], ['setting_value' => trim($value), 'updated_by' => $request->user()->user_id, 'updated_at' => now()]);
                if ($setting->wasRecentlyCreated || $setting->wasChanged('setting_value')) {
                    $changes[$labels[$key]] = $setting->setting_value;
                }
            }
            if ($changes !== []) {
                ActivityLog::record($request, 'Gym information updated', 'Gym settings', ActivityLog::details($changes));
            }
        });
        return back()->with('status', 'Gym information updated successfully.');
    }
}
