<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateWhatsAppSettingsRequest;
use App\Http\Requests\Admin\ValidateWhatsAppNumberRequest;
use App\Services\WhatsApp\WhatsAppPhoneNormalizer;
use App\Services\WhatsApp\WhatsAppSettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class WhatsAppSettingsController extends Controller
{
    public function __construct(
        private readonly WhatsAppPhoneNormalizer $phoneNormalizer,
        private readonly WhatsAppSettingsService $settingsService,
    ) {}

    public function index(): View
    {
        $normalizedConfigured = $this->settingsService->getNormalizedNumber();
        $nationalNumber = $this->settingsService->getNationalNumberForInput();

        $configuredName = trim((string) config('whatsapp.business_name', ''));
        $businessName = ($configuredName === '' || $configuredName === 'Laravel')
            ? 'Dapoer Malika Banyuwangi'
            : $configuredName;

        return view('pages.admin.whatsapp-settings.index', [
            'isConfigured' => $normalizedConfigured !== null,
            'canonicalNumber' => $normalizedConfigured,
            'nationalNumber' => $nationalNumber,
            'businessName' => $businessName,
            'maxUrlLength' => (int) config('whatsapp.max_url_length', 2048),
        ]);
    }

    public function update(UpdateWhatsAppSettingsRequest $request): RedirectResponse
    {
        $setting = $this->settingsService->saveBusinessNumber(
            (string) $request->validated('phone_number'),
        );

        return redirect()
            ->route('admin.whatsapp-settings.index')
            ->with('status', "Nomor WhatsApp Bisnis berhasil disimpan (+62 {$this->phoneNormalizer->toNationalInput($setting->phone_number)}).");
    }

    public function validateNumber(ValidateWhatsAppNumberRequest $request): RedirectResponse
    {
        $normalized = $this->phoneNormalizer->normalize((string) $request->validated('phone_number'));

        return back()
            ->withInput()
            ->with('validated_number', $normalized)
            ->with('status', "Format nomor WhatsApp valid ({$normalized}).");
    }
}
