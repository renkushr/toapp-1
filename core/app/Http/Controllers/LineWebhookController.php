<?php

namespace App\Http\Controllers;

use App\Services\LineTeamNotifyService;
use Illuminate\Http\Request;
use Throwable;

class LineWebhookController extends Controller
{
    public function handle(Request $request, LineTeamNotifyService $line)
    {
        $secret = $line->secret();
        $body = $request->getContent();
        $signature = (string) $request->header('X-Line-Signature', '');

        if ($secret === '') {
            return response('ok', 200);
        }

        $expected = base64_encode(hash_hmac('sha256', $body, $secret, true));
        if ($signature === '' || !hash_equals($expected, $signature)) {
            return response('invalid signature', 400);
        }

        $payload = json_decode($body, true);
        foreach ($payload['events'] ?? [] as $event) {
            $source = $event['source'] ?? [];
            if (($source['type'] ?? '') !== 'group' || empty($source['groupId'])) {
                continue;
            }

            $isNew = $line->rememberGroup((string) $source['groupId']);
            if (!$isNew || empty($event['replyToken'])) {
                continue;
            }

            try {
                $line->reply((string) $event['replyToken'], 'เชื่อมกลุ่ม To-App แล้ว ใบสมัคร Agent ใหม่จะแจ้งที่นี่');
            } catch (Throwable $e) {
                report($e);
            }
        }

        return response('ok', 200);
    }
}
