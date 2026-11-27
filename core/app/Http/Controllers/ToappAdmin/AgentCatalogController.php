<?php

namespace App\Http\Controllers\ToappAdmin;

use App\Http\Controllers\Controller;
use App\Models\AgentLanguage;
use App\Models\AgentLicenseState;
use App\Support\AdminAudit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AgentCatalogController extends Controller
{
    public function states()
    {
        $states = AgentLicenseState::query()->orderBy('sort_order')->orderBy('name')->get();

        return view('toapp_admin.agent_catalog.states', compact('states'));
    }

    public function storeState(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:10', 'alpha_dash', 'unique:agent_license_states,code'],
            'name' => ['required', 'string', 'max:120'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $state = AgentLicenseState::create([
            'code' => strtoupper($data['code']),
            'name' => $data['name'],
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active', true),
        ]);

        AdminAudit::record('agent_license_state.created', $state);

        return back()->with('status', __('License state added.'));
    }

    public function updateState(Request $request, AgentLicenseState $state)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:10', 'alpha_dash', Rule::unique('agent_license_states', 'code')->ignore($state->id)],
            'name' => ['required', 'string', 'max:120'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $state->update([
            'code' => strtoupper($data['code']),
            'name' => $data['name'],
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active'),
        ]);

        AdminAudit::record('agent_license_state.updated', $state);

        return back()->with('status', __('License state updated.'));
    }

    public function languages()
    {
        $languages = AgentLanguage::query()->orderBy('sort_order')->orderBy('name')->get();

        return view('toapp_admin.agent_catalog.languages', compact('languages'));
    }

    public function storeLanguage(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', 'alpha_dash', 'unique:agent_languages,code'],
            'name' => ['required', 'string', 'max:120'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $language = AgentLanguage::create([
            'code' => strtolower($data['code']),
            'name' => $data['name'],
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active', true),
        ]);

        AdminAudit::record('agent_language.created', $language);

        return back()->with('status', __('Language added.'));
    }

    public function updateLanguage(Request $request, AgentLanguage $language)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', 'alpha_dash', Rule::unique('agent_languages', 'code')->ignore($language->id)],
            'name' => ['required', 'string', 'max:120'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $language->update([
            'code' => strtolower($data['code']),
            'name' => $data['name'],
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active'),
        ]);

        AdminAudit::record('agent_language.updated', $language);

        return back()->with('status', __('Language updated.'));
    }
}
