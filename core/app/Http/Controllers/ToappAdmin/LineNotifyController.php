<?php

namespace App\Http\Controllers\ToappAdmin;

use App\Services\LineTeamNotifyService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Throwable;

class LineNotifyController extends Controller
{
    public function edit(LineTeamNotifyService $line)
    {
        return view('toapp_admin.settings.line', [
            'pageTitle' => __('LINE team alerts'),
            'config' => $line->config(),
            'webhookUrl' => 'https://to-app.com/webhooks/line',
        ]);
    }

    public function update(Request $request, LineTeamNotifyService $line)
    {
        $data = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'channel_secret' => ['nullable', 'string', 'max:255'],
            'access_token' => ['nullable', 'string', 'max:2000'],
            'group_id' => ['nullable', 'string', 'max:80'],
        ]);

        $current = $line->config();
        $secret = trim((string) ($data['channel_secret'] ?? ''));
        $token = trim((string) ($data['access_token'] ?? ''));
        $groupId = trim((string) ($data['group_id'] ?? ''));

        $line->persist([
            'enabled' => $request->boolean('enabled'),
            'channel_secret' => $secret !== '' ? $secret : $current->channel_secret,
            'access_token' => $token !== '' ? $token : $current->access_token,
            'group_id' => $groupId !== '' ? $groupId : $current->group_id,
            'connected_at' => $groupId !== '' && $groupId !== $current->group_id
                ? now()->toIso8601String()
                : $current->connected_at,
        ]);

        return back()->with('status', __('LINE settings saved.'));
    }

    public function test(LineTeamNotifyService $line)
    {
        try {
            $line->sendTest();
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['line' => $e->getMessage()]);
        }

        return back()->with('status', __('Test message sent to the team group.'));
    }
}
