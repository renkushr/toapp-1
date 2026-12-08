<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\AgentApplicant;
use App\Models\AgentApplication;
use App\Models\AgentApplicationFile;
use App\Models\AgentLanguage;
use App\Models\AgentLicenseState;
use App\Support\UsZip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class AgentApplyController extends Controller
{
    public function opportunities(Request $request)
    {
        if (!isAgentPortalHost($request)) {
            return redirect()->away(agentSiteUrl('opportunities'), 302);
        }

        $pageTitle = __('Opportunities');

        return view('Template::opportunities', compact('pageTitle'));
    }

    public function create(Request $request)
    {
        if (!isAgentPortalHost($request)) {
            return redirect()->away(agentSiteUrl('agent/apply'), 302);
        }

        $pageTitle = __('Agent application');
        $states = AgentLicenseState::active()->get();
        $languages = AgentLanguage::active()->get();

        return view('Template::agent_apply', compact('pageTitle', 'states', 'languages'));
    }

    public function store(Request $request)
    {
        if (!isAgentPortalHost($request)) {
            return redirect()->away(agentSiteUrl('agent/apply'), 302);
        }

        $licenseNumbersInput = collect($request->input('license_numbers', []));
        $licenseExpiriesInput = collect($request->input('license_expiries', []));
        $licenseStatesInput = collect($request->input('license_states', []));

        $licenseGroups = $licenseNumbersInput
            ->values()
            ->map(function ($number, $index) use ($licenseExpiriesInput, $licenseStatesInput) {
                return [
                    'number' => is_string($number) ? trim($number) : '',
                    'expiry' => trim((string) ($licenseExpiriesInput[$index] ?? '')),
                    'state' => $licenseStatesInput[$index] ?? null,
                    'index' => $index,
                ];
            })
            ->filter(fn ($group) => $group['number'] !== '')
            ->unique('number')
            ->values();

        $licenseNumbers = $licenseGroups->pluck('number')->all();
        $licenseExpiries = $licenseGroups->pluck('expiry')->all();
        $licenseStates = $licenseGroups
            ->pluck('state')
            ->filter(fn ($id) => $id !== null && $id !== '')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
        $primaryExpiry = $licenseGroups->pluck('expiry')->filter()->sort()->first();
        $fileIndexes = $licenseGroups->pluck('index')->all();

        $middleName = trim((string) $request->input('middle_name', ''));
        if ($middleName === '') {
            $middleName = 'N/A';
        }

        $email = strtolower(trim((string) $request->input('email', '')));

        $request->merge([
            'email' => $email,
            'middle_name' => $middleName,
            'license_numbers' => $licenseNumbers,
            'license_expiries' => $licenseExpiries,
            'license_number' => implode(', ', $licenseNumbers),
            'license_expiry' => $primaryExpiry,
            'license_states' => $licenseStates,
            'languages' => collect($request->input('languages', []))
                ->filter(fn ($id) => $id !== null && $id !== '')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all(),
        ]);

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:120'],
            'middle_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'phone' => ['required', 'string', 'max:40'],
            'address_street' => ['required', 'string', 'max:200'],
            'address_unit' => ['nullable', 'string', 'max:100'],
            'address_city' => ['required', 'string', 'max:100'],
            'address_state_id' => ['required', 'integer', Rule::exists('agent_license_states', 'id')->where('is_active', 1)],
            'address_zip' => ['required', 'string', 'max:10'],
            'address_country' => ['required', 'in:USA'],
            'license_numbers' => ['required', 'array', 'min:1', 'max:5'],
            'license_numbers.*' => ['required', 'string', 'max:80'],
            'license_expiries' => ['required', 'array', 'min:1'],
            'license_expiries.*' => ['required', 'date', 'after:today'],
            'license_number' => ['required', 'string', 'max:500'],
            'license_expiry' => ['required', 'date', 'after:today'],
            'license_states' => ['required', 'array', 'min:1'],
            'license_states.*' => ['integer', Rule::exists('agent_license_states', 'id')->where('is_active', 1)],
            'languages' => ['required', 'array', 'min:1'],
            'languages.*' => ['integer', Rule::exists('agent_languages', 'id')->where('is_active', 1)],
            'licenses' => ['required', 'array', 'min:1'],
            'licenses.*' => ['nullable', 'file', 'max:10240', 'mimes:jpg,jpeg,png,pdf,webp'],
        ], [
            'middle_name.required' => __('Middle name is required. Enter N/A if you do not have one.'),
            'licenses.*.max' => __('Each file must be :maxMB or smaller.', ['maxMB' => '10MB']),
            'licenses.*.mimes' => __('Only PDF or image files are allowed (JPG, PNG, WEBP).'),
            'address_zip.required' => __('Enter a ZIP code.'),
        ]);

        $zip = UsZip::normalize($data['address_zip']);
        if (!$zip) {
            return back()
                ->withInput()
                ->withErrors(['address_zip' => __('Enter a valid US ZIP code.')]);
        }
        $data['address_zip'] = $zip;
        $data['address'] = $this->formatResidentialAddress($data);

        if (count($licenseStates) !== count($licenseNumbers)) {
            return back()
                ->withInput()
                ->withErrors(['license_states' => __('Each license needs a state.')]);
        }

        if (AgentApplicant::where('email', $email)->exists() || Agent::where('email', $email)->exists()) {
            return back()
                ->withInput()
                ->withErrors(['email' => __('This email cannot be used to apply again.')]);
        }

        $allLicenseFiles = $request->file('licenses', []);
        $selectedFiles = [];
        foreach ($fileIndexes as $index) {
            $file = $allLicenseFiles[$index] ?? null;
            if (!$file) {
                return back()
                    ->withInput()
                    ->withErrors(['licenses' => __('Please attach a license file for each license group.')]);
            }
            $selectedFiles[] = $file;
        }

        if (count($selectedFiles) > 5) {
            return back()
                ->withInput()
                ->withErrors(['licenses' => __('You can upload up to :max files.', ['max' => 5])]);
        }

        $storedFiles = [];
        $uploadDir = toapp_public_path(getFilePath('agentApplication'));
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
            return back()
                ->withInput()
                ->withErrors(['licenses' => __('Could not prepare upload folder. Please try again.')]);
        }
        @chmod($uploadDir, 0775);

        foreach ($selectedFiles as $file) {
            $originalName = $file->getClientOriginalName();
            $mime = $file->getClientMimeType();
            $size = $file->getSize() ?: 0;
            $extension = strtolower((string) $file->getClientOriginalExtension());
            $filename = uniqid('', true) . time() . ($extension !== '' ? '.' . $extension : '');

            try {
                $file->move($uploadDir, $filename);
            } catch (\Throwable $e) {
                report($e);

                return back()
                    ->withInput()
                    ->withErrors(['licenses' => __('Could not upload files. Please try smaller files or PDF.')]);
            }

            $storedFiles[] = [
                'original_name' => $originalName,
                'file' => $filename,
                'mime' => $mime,
                'size' => $size,
            ];
        }

        $application = null;

        DB::transaction(function () use ($data, $storedFiles, $email, &$application) {
            // Password is issued later by Admin after the full flow (Phase D).
            $applicant = AgentApplicant::create([
                'email' => $email,
                'password' => Hash::make(Str::random(64)),
                'status' => AgentApplicant::STATUS_PENDING_INTERVIEW,
            ]);

            $primaryStateId = (int) ($data['license_states'][0] ?? 0) ?: null;

            $application = AgentApplication::create([
                'applicant_id' => $applicant->id,
                'first_name' => $data['first_name'],
                'middle_name' => $data['middle_name'],
                'last_name' => $data['last_name'],
                'date_of_birth' => $data['date_of_birth'],
                'license_number' => $data['license_number'],
                'license_expiry' => $data['license_expiry'],
                'primary_license_state_id' => $primaryStateId,
                'phone' => $data['phone'],
                'address' => $data['address'],
                'status' => AgentApplication::STATUS_REGISTERED,
                'view_token' => Str::lower((string) Str::ulid()),
            ]);

            $application->licenseStates()->sync($data['license_states'] ?? []);
            $application->languages()->sync($data['languages'] ?? []);

            foreach ($storedFiles as $file) {
                AgentApplicationFile::create([
                    'application_id' => $application->id,
                    'original_name' => $file['original_name'],
                    'file' => $file['file'],
                    'mime' => $file['mime'] ?? null,
                    'size' => $file['size'] ?? 0,
                ]);
            }
        });

        $application = $application->fresh(['applicant', 'primaryLicenseState']);

        try {
            app(\App\Services\AgentRecruitmentMail::class)->applicationReceived($application);
        } catch (Throwable $e) {
            report($e);
        }

        try {
            app(\App\Services\LineTeamNotifyService::class)->notifyApplication($application);
        } catch (Throwable $e) {
            report($e);
        }

        return redirect()
            ->route('agent.apply.success')
            ->with('status', __('Application received. Our team will review your information shortly.'))
            ->with('meta_lead', true);
    }

    public function success(Request $request)
    {
        if (!isAgentPortalHost($request)) {
            $url = agentSiteUrl('agent/apply/success');
            if (session('meta_lead')) {
                $url .= '?lead=1';
            }

            return redirect()->away($url, 302);
        }

        $pageTitle = __('Application submitted');
        $trackLead = $request->boolean('lead') || (bool) session('meta_lead');

        return view('Template::agent_apply_success', compact('pageTitle', 'trackLead'));
    }

    private function formatResidentialAddress(array $data): string
    {
        $state = AgentLicenseState::query()->find($data['address_state_id']);
        $lines = [trim($data['address_street'])];
        $unit = trim((string) ($data['address_unit'] ?? ''));
        if ($unit !== '' && strcasecmp($unit, 'N/A') !== 0) {
            $lines[] = $unit;
        }
        $lines[] = trim($data['address_city']) . ', ' . ($state?->code ?: '') . ' ' . $data['address_zip'];
        $lines[] = 'USA';

        return implode("\n", array_filter($lines, fn ($line) => $line !== ''));
    }

    /** @deprecated Step account creation removed — keep redirect for old bookmarks. */
    public function createStep2(Request $request)
    {
        return redirect()->away(agentSiteUrl('agent/apply'), 302);
    }
}
