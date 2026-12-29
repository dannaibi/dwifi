<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        return view('admin.settings.index', ['settings' => Settings::all(), 'logoUrl' => Settings::logoUrl()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'brand_name' => ['required', 'string', 'max:40'],
            'brand_tagline' => ['nullable', 'string', 'max:80'],
            'support_phone' => ['nullable', 'string', 'max:40'],
            'whatsapp_phone' => ['nullable', 'string', 'max:40'],
            'portal_banner' => ['nullable', 'string', 'max:200'],
            'portal_welcome' => ['nullable', 'string', 'max:200'],
            'receipt_footer' => ['nullable', 'string', 'max:160'],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:1000'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,svg,webp', 'max:1024'],
        ]);

        $userId = $request->user()->id;
        foreach (['brand_name', 'brand_tagline', 'support_phone', 'whatsapp_phone', 'portal_banner', 'portal_welcome', 'receipt_footer', 'low_stock_threshold'] as $key) {
            Settings::set($key, isset($data[$key]) ? (string) $data[$key] : '', $userId);
        }

        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('branding', 'public');
            Settings::set('brand_logo', $path, $userId);
        }
        if ($request->boolean('remove_logo')) {
            Settings::set('brand_logo', '', $userId);
        }

        AuditLogger::log('settings.updated', 'system_settings', null, null, collect($data)->except('logo')->all());

        return back()->with('success', 'Settings saved. Portal branding is live.');
    }
}
