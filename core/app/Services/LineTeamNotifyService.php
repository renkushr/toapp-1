<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\AgentApplication;
use App\Models\GeneralSetting;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class LineTeamNotifyService
{
    public function config(): object
    {
        $config = gs('line_notify_config');
        if (is_string($config)) {
            $config = json_decode($config);
        }

        return (object) [
            'enabled' => (bool) ($config->enabled ?? false),
            'channel_secret' => (string) ($config->channel_secret ?? ''),
            'access_token' => (string) ($config->access_token ?? ''),
            'group_id' => (string) ($config->group_id ?? ''),
            'connected_at' => $config->connected_at ?? null,
            'quota_blocked_at' => $config->quota_blocked_at ?? null,
            'quota_alerted_at' => $config->quota_alerted_at ?? null,
        ];
    }

    public function secret(): string
    {
        return $this->config()->channel_secret;
    }

    public function rememberGroup(string $groupId): bool
    {
        $groupId = trim($groupId);
        if ($groupId === '') {
            return false;
        }

        $config = $this->config();
        if ($config->group_id === $groupId) {
            return false;
        }

        $this->persist([
            'enabled' => $config->enabled,
            'channel_secret' => $config->channel_secret,
            'access_token' => $config->access_token,
            'group_id' => $groupId,
            'connected_at' => now()->toIso8601String(),
        ]);

        return true;
    }

    public function notifyApplication(AgentApplication $application): void
    {
        $config = $this->config();
        if (!$config->enabled || $config->access_token === '' || $config->group_id === '') {
            return;
        }

        $this->push($config->access_token, $config->group_id, $this->applicationFlex($application));
    }

    public function sendTest(): void
    {
        $config = $this->config();
        if ($config->access_token === '' || $config->group_id === '') {
            throw new RuntimeException('Save the channel access token and connect the team group first.');
        }

        $latest = AgentApplication::query()->latest('id')->first();
        $message = $latest
            ? $this->applicationFlex($latest, true)
            : $this->emptyTestFlex();

        $this->push($config->access_token, $config->group_id, $message);
    }

    public function reply(string $replyToken, string $text): void
    {
        $token = $this->config()->access_token;
        if ($token === '' || $replyToken === '') {
            return;
        }

        $response = Http::withToken($token)
            ->timeout(10)
            ->acceptJson()
            ->post('https://api.line.me/v2/bot/message/reply', [
                'replyToken' => $replyToken,
                'messages' => [
                    ['type' => 'text', 'text' => $text],
                ],
            ]);

        if (!$response->successful()) {
            throw new RuntimeException('LINE reply failed: ' . $response->status());
        }
    }

    public function applicationFlex(AgentApplication $application, bool $test = false): array
    {
        $application->loadMissing(['applicant', 'primaryLicenseState', 'licenseStates', 'languages']);
        $state = $application->primaryLicenseState;
        $counts = $state ? $this->stateCounts((int) $state->id) : ['red' => 0, 'green' => 0];
        $when = $application->created_at
            ? $application->created_at->timezone('America/Los_Angeles')->format('Y-m-d H:i:s')
            : now('America/Los_Angeles')->format('Y-m-d H:i:s');
        $code = $state?->code;
        $link = adminPortalUrl('agent-applications' . ($code ? '?state=' . $code : ''));
        $name = $application->displayName() ?: 'ผู้สมัคร';

        $rows = array_values(array_filter([
            $this->flexRow('ชื่อ', $name),
            $this->flexRow('อีเมล', $application->displayValue($application->applicant?->email)),
            $this->flexRow('โทร', $application->displayValue($application->phone)),
            $this->flexRow('วันเกิด', optional($application->date_of_birth)->format('Y-m-d')),
            $this->flexRow('ที่อยู่', $application->displayAddress()),
            $this->flexRow('รัฐหลัก', $state ? $state->code . ' — ' . $state->name : null),
            $this->flexRow('รัฐใบอนุญาต', $application->licenseStates->map(fn ($item) => $item->code . ' — ' . $item->name)->implode(', ')),
            $this->flexRow('เลขใบอนุญาต', $application->displayLicenseNumber()),
            $this->flexRow('วันหมดอายุ', optional($application->license_expiry)->format('Y-m-d')),
            $this->flexRow('ภาษา', $application->languages->pluck('name')->filter(fn ($language) => !$application->isNotApplicable($language))->implode(', ')),
            $this->flexRow('สถานะ', $application->statusLabel()),
        ]));

        $header = [];
        if ($test) {
            $header[] = ['type' => 'text', 'text' => 'ทดสอบจากแอดมิน', 'color' => '#fef3c7', 'weight' => 'bold', 'size' => 'sm'];
        }
        $header[] = ['type' => 'text', 'text' => 'มีผู้สมัคร Agent ใหม่', 'color' => '#ffffff', 'weight' => 'bold', 'size' => 'lg', 'wrap' => true, 'margin' => $test ? 'sm' : 'none'];
        $header[] = ['type' => 'text', 'text' => $when . ' (LA)', 'color' => '#dbeafe', 'size' => 'sm', 'margin' => 'sm'];

        $body = [];
        foreach (array_chunk($rows, 8) as $index => $chunk) {
            if ($index > 0) {
                $body[] = ['type' => 'separator', 'margin' => 'md'];
            }
            $body[] = [
                'type' => 'box',
                'layout' => 'vertical',
                'spacing' => 'sm',
                'contents' => $chunk,
            ];
        }
        $body[] = ['type' => 'separator', 'margin' => 'lg'];
        $body[] = [
            'type' => 'text',
            'text' => 'สถานะในรัฐ ' . ($state?->code ?: '—'),
            'size' => 'sm',
            'color' => '#64748b',
            'margin' => 'lg',
        ];
        $body[] = [
            'type' => 'box',
            'layout' => 'horizontal',
            'spacing' => 'md',
            'margin' => 'md',
            'contents' => [
                $this->countBox((string) $counts['red'], '#fee2e2', '#b91c1c'),
                $this->countBox((string) $counts['green'], '#dcfce7', '#15803d'),
            ],
        ];

        $alt = ($test ? 'ทดสอบ: ' : '') . 'มีผู้สมัคร Agent ใหม่ — ' . $name . ' — ' . ($state?->code ?: '—') . ' — ' . $when . ' (LA)';

        return [
            'type' => 'flex',
            'altText' => mb_substr($alt, 0, 400),
            'contents' => [
                'type' => 'bubble',
                'header' => [
                    'type' => 'box',
                    'layout' => 'vertical',
                    'backgroundColor' => '#1268f3',
                    'paddingAll' => '16px',
                    'contents' => $header,
                ],
                'body' => [
                    'type' => 'box',
                    'layout' => 'vertical',
                    'paddingAll' => '16px',
                    'contents' => $body,
                ],
                'footer' => [
                    'type' => 'box',
                    'layout' => 'vertical',
                    'paddingAll' => '12px',
                    'contents' => [[
                        'type' => 'button',
                        'style' => 'primary',
                        'color' => '#1268f3',
                        'action' => [
                            'type' => 'uri',
                            'label' => 'เปิดบอร์ด',
                            'uri' => $link,
                        ],
                    ]],
                ],
            ],
        ];
    }

    private function emptyTestFlex(): array
    {
        $when = now('America/Los_Angeles')->format('Y-m-d H:i:s');

        return [
            'type' => 'flex',
            'altText' => 'ทดสอบจากแอดมิน ยังไม่มีใบสมัคร',
            'contents' => [
                'type' => 'bubble',
                'body' => [
                    'type' => 'box',
                    'layout' => 'vertical',
                    'spacing' => 'sm',
                    'contents' => [
                        ['type' => 'text', 'text' => 'ทดสอบจากแอดมิน', 'weight' => 'bold', 'wrap' => true],
                        ['type' => 'text', 'text' => $when . ' (LA)', 'size' => 'sm', 'color' => '#64748b'],
                        ['type' => 'text', 'text' => 'ยังไม่มีใบสมัครให้ใช้เป็นตัวอย่าง', 'wrap' => true, 'margin' => 'md'],
                    ],
                ],
            ],
        ];
    }

    private function flexRow(string $label, mixed $value): ?array
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        return [
            'type' => 'box',
            'layout' => 'baseline',
            'spacing' => 'sm',
            'contents' => [
                [
                    'type' => 'text',
                    'text' => $label,
                    'size' => 'sm',
                    'color' => '#64748b',
                    'flex' => 2,
                    'wrap' => true,
                ],
                [
                    'type' => 'text',
                    'text' => mb_substr($value, 0, 500),
                    'size' => 'sm',
                    'color' => '#0f172a',
                    'flex' => 5,
                    'wrap' => true,
                ],
            ],
        ];
    }

    private function countBox(string $count, string $background, string $color): array
    {
        return [
            'type' => 'box',
            'layout' => 'vertical',
            'backgroundColor' => $background,
            'cornerRadius' => '8px',
            'paddingAll' => '12px',
            'contents' => [
                ['type' => 'text', 'text' => $count, 'size' => 'xl', 'weight' => 'bold', 'color' => $color, 'align' => 'center'],
            ],
        ];
    }

    /**
     * @return array{red:int,green:int}
     */
    public function stateCounts(int $stateId): array
    {
        $rows = AgentApplication::query()
            ->selectRaw('status, count(*) as total')
            ->where('primary_license_state_id', $stateId)
            ->groupBy('status')
            ->get();

        $red = 0;
        $green = 0;
        foreach ($rows as $row) {
            $normalized = match ((string) $row->status) {
                'pending' => AgentApplication::STATUS_REGISTERED,
                'interviewing' => AgentApplication::STATUS_INTERVIEW_CONFIRMATION,
                'approved' => AgentApplication::STATUS_AGENT_CONFIRMED,
                default => (string) $row->status,
            };
            if (in_array($normalized, [AgentApplication::STATUS_AGENT_CONFIRMED, AgentApplication::STATUS_APPROVED], true)) {
                $green += (int) $row->total;
            } elseif ($normalized !== AgentApplication::STATUS_REJECTED
                && $normalized !== AgentApplication::STATUS_INTERVIEW_CONFIRMED) {
                $red += (int) $row->total;
            }
        }

        return ['red' => $red, 'green' => $green];
    }

    public function persist(array $config): void
    {
        $settings = GeneralSetting::query()->first();
        if (!$settings) {
            throw new RuntimeException('General settings are missing.');
        }

        $current = $settings->line_notify_config;
        if (is_string($current)) {
            $current = json_decode($current, true) ?: [];
        } elseif (is_object($current)) {
            $current = (array) $current;
        } else {
            $current = [];
        }

        $settings->line_notify_config = (object) array_merge($current, $config);
        $settings->save();
    }

    private function push(string $token, string $groupId, array $message): void
    {
        $response = Http::withToken($token)
            ->timeout(10)
            ->acceptJson()
            ->post('https://api.line.me/v2/bot/message/push', [
                'to' => $groupId,
                'messages' => [$message],
            ]);

        if (!$response->successful()) {
            $body = $response->body();
            if ($this->isMonthlyQuotaError($response->status(), $body)) {
                $this->alertQuotaExceeded();
            }

            throw new RuntimeException('LINE push failed: ' . $response->status() . ' ' . mb_substr($body, 0, 300));
        }
    }

    private function isMonthlyQuotaError(int $status, string $body): bool
    {
        $body = strtolower($body);

        return $status === 429 && str_contains($body, 'monthly limit');
    }

    private function alertQuotaExceeded(): void
    {
        $config = $this->config();
        $month = now('Asia/Bangkok')->format('Y-m');
        $alertedMonth = $config->quota_alerted_at
            ? \Carbon\Carbon::parse($config->quota_alerted_at)->timezone('Asia/Bangkok')->format('Y-m')
            : null;
        $now = now()->toIso8601String();

        $this->persist([
            'quota_blocked_at' => $now,
            'quota_alerted_at' => $alertedMonth === $month ? $config->quota_alerted_at : $now,
        ]);

        if ($alertedMonth === $month) {
            return;
        }

        $admins = Admin::query()
            ->where('status', 1)
            ->where('role', Admin::ROLE_SUPER_ADMIN)
            ->get();

        foreach ($admins as $admin) {
            try {
                app(AgentMailService::class)->send(
                    (string) $admin->email,
                    (string) ($admin->name ?: $admin->username),
                    'LINE quota is full for agent application alerts',
                    '<p>LINE ไม่สามารถส่งการ์ดแจ้งผู้สมัคร Agent เข้ากลุ่มได้แล้ว เพราะโควต้าข้อความของเดือนนี้เต็ม</p>'
                    . '<p>ใบสมัครยังถูกบันทึกในแอดมินตามปกติ ดูจำนวนที่ใช้ไปได้ที่ LINE Official Account Manager ใน Settings แล้วเลือก Dashboard</p>'
                );
            } catch (Throwable $e) {
                report($e);
            }
        }
    }
}
