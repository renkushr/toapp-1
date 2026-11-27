<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\AgentApplicant;
use App\Models\AgentApplication;
use App\Models\AgentApplicationFile;
use App\Models\AgentLanguage;
use App\Models\AgentLicenseState;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AgentApplyController extends Controller
{
    public function opportunities()
    {
        $pageTitle = __('Opportunities');

        return view('Template::opportunities', compact('pageTitle'));
    }

    public function create()
    {
        $pageTitle = __('Agent application');
        $states = AgentLicenseState::active()->get();
        $languages = AgentLanguage::active()->get();
        $step1 = session('agent_apply_step1', []);

        return view('Template::agent_apply', compact('pageTitle', 'states', 'languages', 'step1'));
    }

    public function storeStep1(Request $request)
    {
        $licenseNumbersInput = collect($request->input('license_numbers', []));
        $licenseExpiriesInput = collect($request->input('license_expiries', []));

        $licensePairs = $licenseNumbersInput
            ->values()
            ->map(function ($number, $index) use ($licenseExpiriesInput) {
                $number = is_string($number) ? trim($number) : '';
                $expiry = trim((string) ($licenseExpiriesInput[$index] ?? ''));

                return [
                    'number' => $number,
                    'expiry' => $expiry,
                ];
            })
            ->filter(fn ($pair) => $pair['number'] !== '')
            ->unique('number')
            ->values();

        $licenseNumbers = $licensePairs->pluck('number')->all();
        $licenseExpiries = $licensePairs->pluck('expiry')->all();
        $primaryExpiry = $licensePairs
            ->pluck('expiry')
            ->filter()
            ->sort()
            ->first();

        $request->merge([
            'license_numbers' => $licenseNumbers,
            'license_expiries' => $licenseExpiries,
            'license_number' => implode(', ', $licenseNumbers),
            'license_expiry' => $primaryExpiry,
            'license_states' => collect($request->input('license_states', []))
                ->filter(fn ($id) => $id !== null && $id !== '')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all(),
            'languages' => collect($request->input('languages', []))
                ->filter(fn ($id) => $id !== null && $id !== '')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all(),
        ]);

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:120'],
            'middle_name' => ['nullable', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'license_numbers' => ['required', 'array', 'min:1'],
            'license_numbers.*' => ['required', 'string', 'max:80'],
            'license_expiries' => ['required', 'array', 'min:1'],
            'license_expiries.*' => ['required', 'date', 'after:today'],
            'license_number' => ['required', 'string', 'max:500'],
            'license_expiry' => ['required', 'date', 'after:today'],
            'license_states' => ['required', 'array', 'min:1'],
            'license_states.*' => ['integer', Rule::exists('agent_license_states', 'id')->where('is_active', 1)],
            'phone' => ['required', 'string', 'max:40'],
            'languages' => ['required', 'array', 'min:1'],
            'languages.*' => ['integer', Rule::exists('agent_languages', 'id')->where('is_active', 1)],
            'address' => ['required', 'string', 'max:2000'],
            'licenses' => ['required', 'array', 'min:1', 'max:5'],
            'licenses.*' => ['file', 'max:10240', 'mimes:jpg,jpeg,png,pdf,webp'],
        ]);

        unset($data['license_numbers'], $data['license_expiries']);
        $data['license_expiries'] = $licenseExpiries;

        $storedFiles = [];
        $path = getFilePath('agentApplication');
        foreach ($request->file('licenses', []) as $file) {
            $storedFiles[] = [
                'original_name' => $file->getClientOriginalName(),
                'file' => fileUploader($file, $path),
                'mime' => $file->getClientMimeType(),
                'size' => $file->getSize() ?: 0,
            ];
        }

        unset($data['licenses']);
        $data['license_files'] = $storedFiles;

        session(['agent_apply_step1' => $data]);

        return redirect()->route('agent.apply.step2');
    }

    public function createStep2()
    {
        if (!session()->has('agent_apply_step1')) {
            return redirect()->route('agent.apply')->withErrors(['first_name' => __('Please complete step 1 first.')]);
        }

        $pageTitle = __('Create account');

        return view('Template::agent_apply_step2', compact('pageTitle'));
    }

    public function store(Request $request)
    {
        $step1 = session('agent_apply_step1');
        if (!$step1) {
            return redirect()->route('agent.apply')->withErrors(['first_name' => __('Please complete step 1 first.')]);
        }

        $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $email = strtolower(trim($request->email));

        if (AgentApplicant::where('email', $email)->exists() || Agent::where('email', $email)->exists()) {
            return back()
                ->withInput()
                ->withErrors(['email' => __('This email cannot be used to apply again.')]);
        }

        $applicant = null;

        DB::transaction(function () use ($request, $step1, $email, &$applicant) {
            $applicant = AgentApplicant::create([
                'email' => $email,
                'password' => Hash::make($request->password),
                'status' => AgentApplicant::STATUS_PENDING_INTERVIEW,
            ]);

            $application = AgentApplication::create([
                'applicant_id' => $applicant->id,
                'first_name' => $step1['first_name'],
                'middle_name' => $step1['middle_name'] ?? null,
                'last_name' => $step1['last_name'],
                'date_of_birth' => $step1['date_of_birth'],
                'license_number' => $step1['license_number'],
                'license_expiry' => $step1['license_expiry'],
                'phone' => $step1['phone'],
                'address' => $step1['address'],
                'status' => AgentApplication::STATUS_PENDING,
            ]);

            $application->licenseStates()->sync($step1['license_states'] ?? []);
            $application->languages()->sync($step1['languages'] ?? []);

            foreach ($step1['license_files'] ?? [] as $file) {
                AgentApplicationFile::create([
                    'application_id' => $application->id,
                    'original_name' => $file['original_name'],
                    'file' => $file['file'],
                    'mime' => $file['mime'] ?? null,
                    'size' => $file['size'] ?? 0,
                ]);
            }
        });

        session()->forget('agent_apply_step1');

        Auth::guard('agent_applicant')->login($applicant);
        $request->session()->regenerate();

        return redirect()
            ->route('agent.applicant.chat')
            ->with('status', __('Application submitted. You can chat with our team here for your interview.'));
    }
}
