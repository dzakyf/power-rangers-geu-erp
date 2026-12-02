<?php

namespace App\Services\GA;

use App\Services\NotificationService;
use Carbon\Carbon;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;

class ItMaintenanceReminderService
{
    const CHANNELS = ['EMAIL', 'WHATSAPP', 'TELEGRAM'];

    /** @var ItMaintenancePlanService */
    protected $plans;

    /** @var ItMaintenanceWorkOrderService */
    protected $workOrders;

    /** @var NotificationService */
    protected $inAppNotifications;

    public function __construct(
        ItMaintenancePlanService $plans,
        ItMaintenanceWorkOrderService $workOrders,
        NotificationService $inAppNotifications
    ) {
        $this->plans = $plans;
        $this->workOrders = $workOrders;
        $this->inAppNotifications = $inAppNotifications;
    }

    public function processDueSchedules(bool $force = false, $actor = null): array
    {
        $today = Carbon::today();
        $plans = DB::table('it_maintenance_plan')
            ->where('Is_Active', 1)
            ->whereNotNull('Next_Due_Date')
            ->orderBy('Next_Due_Date', 'asc')
            ->get();

        $stats = [
            'evaluated'             => 0,
            'wo_created_or_matched' => 0,
            'in_app'                => 0,
            'email'                 => 0,
            'whatsapp'              => 0,
            'telegram'              => 0,
            'skipped'               => 0,
            'failed'                => 0,
        ];

        foreach ($plans as $plan) {
            $stats['evaluated']++;
            $dueDate = Carbon::parse($plan->Next_Due_Date)->startOfDay();
            $daysUntil = $today->diffInDays($dueDate, false);
            $leadDays = max(0, (int) ($plan->Lead_Days ?? 7));

            if ($daysUntil > $leadDays) {
                continue;
            }

            $wo = $this->workOrders->createFromPlan((int) $plan->ID, (string) $plan->Next_Due_Date, $actor);
            if ($wo) {
                $stats['wo_created_or_matched']++;
            }

            $triggerKey = $this->resolveTriggerKey($daysUntil);
            $channels = $this->parseChannels((string) ($plan->Notify_Channels ?: 'IN_APP,EMAIL'));
            $recipients = $this->resolvePlanRecipientUsers($plan);

            $title = 'Reminder PM IT [' . $triggerKey . ']: ' . $plan->Plan_Name;
            $message = $this->buildReminderMessage($plan, $wo, $triggerKey, $daysUntil);

            foreach ($channels as $channel) {
                if ($force) {
                    DB::table('it_maintenance_reminder_log')
                        ->where('Plan_ID', (int) $plan->ID)
                        ->where('Due_Date', (string) $plan->Next_Due_Date)
                        ->where('Trigger_Key', $triggerKey)
                        ->where('Channel', $channel)
                        ->delete();
                }

                $recipientLabel = $this->resolveChannelRecipientLabel($channel, $plan, $recipients);
                $inserted = DB::table('it_maintenance_reminder_log')->insertOrIgnore([
                    'Plan_ID'         => (int) $plan->ID,
                    'WO_ID'           => $wo ? (int) $wo->ID : null,
                    'Due_Date'        => (string) $plan->Next_Due_Date,
                    'Trigger_Key'     => $triggerKey,
                    'Channel'         => $channel,
                    'Recipient'       => mb_substr($recipientLabel, 0, 150),
                    'Status'          => 'PENDING',
                    'Message_Preview' => mb_substr($message, 0, 500),
                    'Created_At'      => Carbon::now(),
                ]);

                if (!$inserted) {
                    $stats['skipped']++;
                    continue;
                }

                $status = 'SENT';
                $error = null;

                try {
                    if ($channel === 'IN_APP') {
                        $this->dispatchInApp($recipients, $title, $message, $plan, $wo);
                        $stats['in_app']++;
                    } elseif ($channel === 'EMAIL') {
                        $sent = $this->dispatchEmail($recipients, $title, $message);
                        if ($sent) {
                            $stats['email']++;
                        } else {
                            $status = 'SKIPPED';
                            $stats['skipped']++;
                        }
                    } elseif ($channel === 'WHATSAPP') {
                        $sent = $this->dispatchWhatsapp($plan->Whatsapp_Target ?: null, $message, [
                            'plan_code' => $plan->Plan_Code,
                            'plan_name' => $plan->Plan_Name,
                            'due_date'  => (string) $plan->Next_Due_Date,
                            'trigger'   => $triggerKey,
                            'wo_no'     => $wo ? $wo->WO_No : null,
                        ]);
                        if ($sent) {
                            $stats['whatsapp']++;
                        } else {
                            $status = 'SKIPPED';
                            $stats['skipped']++;
                        }
                    } elseif ($channel === 'TELEGRAM') {
                        $sent = $this->dispatchTelegram($plan->Telegram_Chat_ID ?: null, $message);
                        if ($sent) {
                            $stats['telegram']++;
                        } else {
                            $status = 'SKIPPED';
                            $stats['skipped']++;
                        }
                    }
                } catch (\Throwable $e) {
                    $status = 'FAILED';
                    $error = $this->sanitizeLogMessage($e->getMessage());
                    $stats['failed']++;
                    Log::warning('IT PM reminder dispatch failed', [
                        'plan_id' => (int) $plan->ID,
                        'channel' => $channel,
                        'trigger' => $triggerKey,
                        'error'   => $error,
                    ]);
                }

                DB::table('it_maintenance_reminder_log')
                    ->where('Plan_ID', (int) $plan->ID)
                    ->where('Due_Date', (string) $plan->Next_Due_Date)
                    ->where('Trigger_Key', $triggerKey)
                    ->where('Channel', $channel)
                    ->update([
                        'Status'        => $status,
                        'Error_Message' => $error,
                        'Sent_At'       => $status === 'SENT' ? Carbon::now() : null,
                    ]);
            }
        }

        return $stats;
    }

    public function getSettingsMasked(): array
    {
        $rows = DB::table('it_notification_setting')->get()->keyBy('Channel');
        $result = [];

        foreach (self::CHANNELS as $channel) {
            $row = $rows->get($channel);
            $rawToken = $this->resolveDecryptedToken($channel, $row);
            $rawSecret = $this->resolveDecryptedSecret($row);

            $endpointUrl = $row ? (string) ($row->Endpoint_Url ?? '') : '';
            $defaultTarget = $row ? (string) ($row->Default_Target ?? '') : '';
            $isEnabled = $row ? (bool) $row->Is_Enabled : false;
            $source = $row ? 'database' : 'env_fallback';

            if (!$row) {
                if ($channel === 'EMAIL') {
                    $isEnabled = (bool) config('ga.it_notifications.email_enabled', false);
                } elseif ($channel === 'WHATSAPP') {
                    $endpointUrl = (string) config('ga.it_notifications.whatsapp_webhook_url', '');
                    $isEnabled = $endpointUrl !== '' && $rawToken !== '';
                } elseif ($channel === 'TELEGRAM') {
                    $endpointUrl = 'https://api.telegram.org';
                    $defaultTarget = (string) config('ga.it_notifications.telegram_chat_id', '');
                    $isEnabled = $rawToken !== '' && $defaultTarget !== '';
                }
            } elseif ($channel === 'TELEGRAM') {
                $endpointUrl = 'https://api.telegram.org';
            }

            $extra = [];
            if ($row && !empty($row->Extra_Config)) {
                $decoded = json_decode((string) $row->Extra_Config, true);
                if (is_array($decoded)) {
                    unset($decoded['token'], $decoded['secret'], $decoded['api_key']);
                    $extra = $decoded;
                }
            }

            $result[$channel] = [
                'Channel'        => $channel,
                'Is_Enabled'     => $isEnabled,
                'Endpoint_Url'   => $endpointUrl,
                'has_token'      => $rawToken !== '',
                'masked_token'   => $this->maskSecret($rawToken),
                'has_secret'     => $rawSecret !== '',
                'masked_secret'  => $this->maskSecret($rawSecret),
                'Default_Target' => $defaultTarget,
                'Extra_Config'   => $extra,
                'Updated_By'     => $row ? $row->Updated_By : null,
                'Updated_At'     => $row ? $row->Updated_At : null,
                'source'         => $source,
            ];
        }

        return $result;
    }

    public function saveSettings(array $data, $user): array
    {
        $items = [];
        if (!empty($data['channels']) && is_array($data['channels'])) {
            $items = $data['channels'];
        } elseif (!empty($data['Channel'])) {
            $items = [$data];
        } else {
            foreach (self::CHANNELS as $ch) {
                if (isset($data[$ch]) && is_array($data[$ch])) {
                    $entry = $data[$ch];
                    $entry['Channel'] = $ch;
                    $items[] = $entry;
                }
            }
        }

        if (empty($items)) {
            throw new InvalidArgumentException('Data konfigurasi notifikasi tidak valid.');
        }

        $now = Carbon::now();
        $username = (string) ($user->username ?? 'admin');

        DB::transaction(function () use ($items, $now, $username) {
            foreach ($items as $item) {
                $channel = strtoupper(trim((string) ($item['Channel'] ?? '')));
                if (!in_array($channel, self::CHANNELS, true)) {
                    throw new InvalidArgumentException('Channel notifikasi tidak dikenal: ' . $channel);
                }

                $existing = DB::table('it_notification_setting')->where('Channel', $channel)->lockForUpdate()->first();
                $isEnabled = !empty($item['Is_Enabled']) ? 1 : 0;
                $endpointUrl = trim((string) ($item['Endpoint_Url'] ?? ($existing ? ($existing->Endpoint_Url ?? '') : '')));
                $defaultTarget = trim((string) ($item['Default_Target'] ?? ($existing ? ($existing->Default_Target ?? '') : '')));

                if ($channel === 'WHATSAPP') {
                    if ($endpointUrl !== '') {
                        $this->assertSafeExternalHttpsUrl($endpointUrl);
                    } elseif ($isEnabled === 1) {
                        throw new InvalidArgumentException('Endpoint_Url HTTPS wajib diisi saat mengaktifkan WhatsApp API.');
                    }
                } elseif ($channel === 'TELEGRAM') {
                    $endpointUrl = 'https://api.telegram.org';
                } elseif ($channel === 'EMAIL') {
                    $endpointUrl = '';
                }

                $encryptedToken = $existing ? $existing->Encrypted_Token : null;
                if (!empty($item['clear_token'])) {
                    $encryptedToken = null;
                } elseif (isset($item['Token'])) {
                    $rawToken = trim((string) $item['Token']);
                    if ($rawToken !== '' && strpos($rawToken, '****') !== 0) {
                        $encryptedToken = Crypt::encryptString($rawToken);
                    }
                }

                $encryptedSecret = $existing ? $existing->Encrypted_Secret : null;
                if (!empty($item['clear_secret'])) {
                    $encryptedSecret = null;
                } elseif (isset($item['Secret'])) {
                    $rawSecret = trim((string) $item['Secret']);
                    if ($rawSecret !== '' && strpos($rawSecret, '****') !== 0) {
                        $encryptedSecret = Crypt::encryptString($rawSecret);
                    }
                }

                if ($channel === 'TELEGRAM' && $isEnabled === 1) {
                    $hasToken = !empty($encryptedToken) || trim((string) config('ga.it_notifications.telegram_bot_token', '')) !== '';
                    if (!$hasToken) {
                        throw new InvalidArgumentException('Bot Token Telegram wajib diisi sebelum mengaktifkan channel TELEGRAM.');
                    }
                }

                $extraJson = $existing ? $existing->Extra_Config : null;
                if (isset($item['Extra_Config'])) {
                    $extra = is_array($item['Extra_Config']) ? $item['Extra_Config'] : json_decode((string) $item['Extra_Config'], true);
                    if (is_array($extra)) {
                        unset($extra['token'], $extra['secret'], $extra['api_key']);
                        $extraJson = json_encode($extra);
                    }
                }

                $payload = [
                    'Is_Enabled'       => $isEnabled,
                    'Endpoint_Url'     => $endpointUrl !== '' ? mb_substr($endpointUrl, 0, 500) : null,
                    'Encrypted_Token'  => $encryptedToken,
                    'Encrypted_Secret' => $encryptedSecret,
                    'Default_Target'   => $defaultTarget !== '' ? mb_substr($defaultTarget, 0, 150) : null,
                    'Extra_Config'     => $extraJson,
                    'Updated_By'       => mb_substr($username, 0, 100),
                    'Updated_At'       => $now,
                ];

                if ($existing) {
                    DB::table('it_notification_setting')->where('ID', (int) $existing->ID)->update($payload);
                } else {
                    $payload['Channel'] = $channel;
                    $payload['Created_At'] = $now;
                    DB::table('it_notification_setting')->insert($payload);
                }
            }
        });

        return $this->getSettingsMasked();
    }

    public function testChannel(string $channel, ?string $targetOverride = null, ?string $customMessage = null, $user = null): array
    {
        $channel = strtoupper(trim($channel));
        if (!in_array($channel, self::CHANNELS, true)) {
            throw new InvalidArgumentException('Channel harus EMAIL, WHATSAPP, atau TELEGRAM.');
        }

        $msg = trim((string) ($customMessage ?? ''));
        if ($msg === '') {
            $msg = '[TEST] Notifikasi otomatis IT Maintenance ERP PT. Narentha (' . Carbon::now()->toDateTimeString() . ')';
        }

        if ($channel === 'EMAIL') {
            $email = trim((string) ($targetOverride ?? ($user ? ($user->email ?? '') : '')));
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('Alamat email tujuan test tidak valid.');
            }
            if (!app()->environment('testing')) {
                Mail::raw($msg, function ($m) use ($email) {
                    $m->to($email)->subject('Test Notifikasi IT Maintenance ERP');
                });
            }
            return ['channel' => 'EMAIL', 'sent' => true, 'target' => $email];
        }

        if ($channel === 'WHATSAPP') {
            $sent = $this->dispatchWhatsapp($targetOverride, $msg, ['test' => true], true);
            return ['channel' => 'WHATSAPP', 'sent' => $sent];
        }

        $sent = $this->dispatchTelegram($targetOverride, $msg, true);
        return ['channel' => 'TELEGRAM', 'sent' => $sent];
    }

    public function buildManualWhatsappLink($planOrWo, ?string $phone = null): string
    {
        $rawPhone = $phone ?: ($planOrWo->Whatsapp_Target ?? '');
        $digits = preg_replace('/[^0-9]/', '', (string) $rawPhone);
        if (strpos($digits, '0') === 0) {
            $digits = '62' . substr($digits, 1);
        }

        $title = $planOrWo->Plan_Name ?? ($planOrWo->Title ?? 'Maintenance IT');
        $code = $planOrWo->Plan_Code ?? ($planOrWo->WO_No ?? '');
        $due = $planOrWo->Next_Due_Date ?? ($planOrWo->Due_Date ?? '-');
        $asset = $planOrWo->Asset_No ?? '-';

        $text = "Reminder Maintenance IT\n"
            . "Ref: {$code}\n"
            . "Judul: {$title}\n"
            . "Aset: {$asset}\n"
            . "Jatuh Tempo: {$due}";

        if ($digits !== '') {
            return 'https://wa.me/' . $digits . '?text=' . urlencode($text);
        }

        return 'https://wa.me/?text=' . urlencode($text);
    }

    /**
     * Validasi URL eksternal untuk mencegah SSRF (hanya HTTPS ke host/IP publik).
     */
    public function assertSafeExternalHttpsUrl(string $url): void
    {
        $parts = parse_url($url);
        if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
            throw new InvalidArgumentException('Endpoint_Url tidak valid.');
        }
        if (strtolower($parts['scheme']) !== 'https') {
            throw new InvalidArgumentException('Endpoint_Url wajib menggunakan protokol HTTPS.');
        }

        $host = strtolower(trim($parts['host'], '[]'));
        if ($host === '' || $host === 'localhost' || substr($host, -6) === '.local' || substr($host, -9) === '.internal') {
            throw new InvalidArgumentException('Endpoint_Url tidak boleh mengarah ke host internal/lokal.');
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            if (!filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new InvalidArgumentException('Endpoint_Url tidak boleh mengarah ke alamat IP private/reserved.');
            }
            return;
        }

        $ips = @gethostbynamel($host);
        if (empty($ips) || !is_array($ips)) {
            throw new InvalidArgumentException('Host Endpoint_Url gagal di-resolve.');
        }

        foreach ($ips as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new InvalidArgumentException('Endpoint_Url mengarah ke IP private/reserved yang diblokir.');
            }
        }
    }

    protected function dispatchInApp(array $userIds, string $title, string $message, $plan, $wo): void
    {
        $meta = [
            'Plan_ID'   => (int) $plan->ID,
            'Plan_Code' => $plan->Plan_Code,
            'WO_ID'     => $wo ? (int) $wo->ID : null,
            'WO_No'     => $wo ? $wo->WO_No : null,
            'Due_Date'  => (string) $plan->Next_Due_Date,
        ];

        foreach ($userIds as $uid) {
            $this->inAppNotifications->makeNotification(
                mb_substr($title, 0, 100),
                $message,
                'it_maintenance_pm',
                null,
                (string) $uid,
                'SENT',
                json_encode($meta)
            );
        }
    }

    protected function dispatchEmail(array $userIds, string $title, string $message): bool
    {
        if (app()->environment('testing')) {
            return false;
        }

        $row = DB::table('it_notification_setting')->where('Channel', 'EMAIL')->first();
        $enabled = $row ? (bool) $row->Is_Enabled : (bool) config('ga.it_notifications.email_enabled', false);
        if (!$enabled) {
            return false;
        }

        $emails = DB::table('users')
            ->whereIn('id', $userIds ?: [0])
            ->where('Status', 'ACTIVE')
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->pluck('email')
            ->filter(function ($em) {
                return filter_var($em, FILTER_VALIDATE_EMAIL);
            })
            ->unique()
            ->values()
            ->all();

        if (empty($emails)) {
            return false;
        }

        Mail::raw($message, function ($m) use ($emails, $title) {
            $m->to($emails)->subject(mb_substr($title, 0, 150));
        });

        return true;
    }

    protected function dispatchWhatsapp(?string $target, string $message, array $context = [], bool $requireEnabled = false): bool
    {
        $row = DB::table('it_notification_setting')->where('Channel', 'WHATSAPP')->first();
        $enabled = $row ? (bool) $row->Is_Enabled : false;
        if (!$row) {
            $fallbackUrl = (string) config('ga.it_notifications.whatsapp_webhook_url', '');
            $fallbackTok = (string) config('ga.it_notifications.whatsapp_token', '');
            $enabled = ($fallbackUrl !== '' && $fallbackTok !== '');
        }

        if (!$enabled) {
            if ($requireEnabled) {
                throw new InvalidArgumentException('Channel WhatsApp belum diaktifkan.');
            }
            return false;
        }

        $url = $row ? (string) ($row->Endpoint_Url ?? '') : (string) config('ga.it_notifications.whatsapp_webhook_url', '');
        if ($url === '') {
            if ($requireEnabled) {
                throw new InvalidArgumentException('Endpoint_Url WhatsApp belum dikonfigurasi.');
            }
            return false;
        }

        $this->assertSafeExternalHttpsUrl($url);

        $token = $this->resolveDecryptedToken('WHATSAPP', $row);
        $secret = $this->resolveDecryptedSecret($row);
        $resolvedTarget = trim((string) ($target ?: ($row ? ($row->Default_Target ?? '') : '')));

        if (app()->environment('testing')) {
            return true;
        }

        $headers = ['Accept' => 'application/json'];
        if ($token !== '') {
            $headers['Authorization'] = 'Bearer ' . $token;
        }
        if ($secret !== '') {
            $headers['X-Webhook-Signature'] = hash_hmac('sha256', $message, $secret);
        }

        $client = new Client([
            'timeout'         => (int) config('ga.it_notifications.http_timeout', 4),
            'connect_timeout' => 3,
            'allow_redirects' => false,
            'verify'          => true,
        ]);

        $client->post($url, [
            'headers' => $headers,
            'json'    => [
                'target'  => $resolvedTarget,
                'message' => $message,
                'context' => $context,
            ],
        ]);

        return true;
    }

    protected function dispatchTelegram(?string $chatId, string $message, bool $requireEnabled = false): bool
    {
        $row = DB::table('it_notification_setting')->where('Channel', 'TELEGRAM')->first();
        $token = $this->resolveDecryptedToken('TELEGRAM', $row);
        $resolvedChatId = trim((string) ($chatId ?: ($row ? ($row->Default_Target ?? '') : config('ga.it_notifications.telegram_chat_id', ''))));

        $enabled = $row ? (bool) $row->Is_Enabled : ($token !== '' && $resolvedChatId !== '');
        if (!$enabled) {
            if ($requireEnabled) {
                throw new InvalidArgumentException('Channel Telegram belum diaktifkan.');
            }
            return false;
        }

        if ($token === '' || $resolvedChatId === '') {
            if ($requireEnabled) {
                throw new InvalidArgumentException('Bot Token atau Chat ID Telegram belum lengkap.');
            }
            return false;
        }

        if (app()->environment('testing')) {
            return true;
        }

        $telegramUrl = 'https://api.telegram.org/bot' . $token . '/sendMessage';

        $client = new Client([
            'timeout'         => (int) config('ga.it_notifications.http_timeout', 4),
            'connect_timeout' => 3,
            'allow_redirects' => false,
            'verify'          => true,
        ]);

        try {
            $client->post($telegramUrl, [
                'json' => [
                    'chat_id' => $resolvedChatId,
                    'text'    => $message,
                ],
            ]);
        } catch (\Throwable $e) {
            $safeMsg = str_replace($token, '[REDACTED_TOKEN]', $e->getMessage());
            throw new \RuntimeException('Telegram API error: ' . $safeMsg, 0);
        }

        return true;
    }

    protected function resolveDecryptedToken(string $channel, $row): string
    {
        if ($row && !empty($row->Encrypted_Token)) {
            try {
                return (string) Crypt::decryptString((string) $row->Encrypted_Token);
            } catch (\Throwable $e) {
                Log::warning('Failed to decrypt IT notification token for channel ' . $channel);
                return '';
            }
        }

        if ($channel === 'WHATSAPP') {
            return (string) config('ga.it_notifications.whatsapp_token', '');
        }
        if ($channel === 'TELEGRAM') {
            return (string) config('ga.it_notifications.telegram_bot_token', '');
        }

        return '';
    }

    protected function resolveDecryptedSecret($row): string
    {
        if ($row && !empty($row->Encrypted_Secret)) {
            try {
                return (string) Crypt::decryptString((string) $row->Encrypted_Secret);
            } catch (\Throwable $e) {
                return '';
            }
        }

        return '';
    }

    protected function maskSecret(string $secret): string
    {
        if ($secret === '') {
            return '';
        }
        $len = strlen($secret);
        if ($len <= 4) {
            return '****';
        }

        return '****' . substr($secret, -4);
    }

    protected function sanitizeLogMessage(string $message): string
    {
        return preg_replace('/bot[0-9A-Za-z:_-]{10,}/', 'bot[REDACTED]', mb_substr($message, 0, 500));
    }

    protected function resolveTriggerKey(int $daysUntil): string
    {
        if ($daysUntil < 0) {
            return 'OVERDUE';
        }
        if ($daysUntil === 0) {
            return 'H-0';
        }
        if ($daysUntil === 1) {
            return 'H-1';
        }
        if ($daysUntil <= 3) {
            return 'H-3';
        }
        if ($daysUntil <= 7) {
            return 'H-7';
        }

        return 'H-' . $daysUntil;
    }

    protected function parseChannels(string $raw): array
    {
        $parts = array_filter(array_map(function ($v) {
            return strtoupper(trim($v));
        }, explode(',', $raw)));

        $valid = array_values(array_intersect(array_unique($parts), ['IN_APP', 'EMAIL', 'WHATSAPP', 'TELEGRAM']));

        return !empty($valid) ? $valid : ['IN_APP'];
    }

    protected function resolvePlanRecipientUsers($plan): array
    {
        $ids = [];
        if (!empty($plan->Pic_User_Id)) {
            $ids[] = (int) $plan->Pic_User_Id;
        }
        if (!empty($plan->Supervisor_User_Id)) {
            $ids[] = (int) $plan->Supervisor_User_Id;
        }
        if (!empty($plan->Supervisor_Position_ID) || !empty($plan->Supervisor_Position_Code)) {
            $supIds = $this->plans->resolveSupervisorUsers(
                $plan->Supervisor_Position_ID ? (int) $plan->Supervisor_Position_ID : null,
                $plan->Supervisor_Position_Code ?: null,
                null,
                []
            );
            $ids = array_merge($ids, $supIds);
        }
        if (empty($plan->Pic_User_Id) && !empty($plan->Team_ID)) {
            $teamUsers = DB::table('ga_team_member')
                ->where('Team_ID', (int) $plan->Team_ID)
                ->where('Status', 'ACTIVE')
                ->whereNotNull('User_Id')
                ->pluck('User_Id')
                ->all();
            $ids = array_merge($ids, $teamUsers);
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (empty($ids)) {
            return [];
        }

        return DB::table('users')
            ->whereIn('id', $ids)
            ->where('Status', 'ACTIVE')
            ->pluck('id')
            ->map(function ($id) {
                return (int) $id;
            })
            ->all();
    }

    protected function resolveChannelRecipientLabel(string $channel, $plan, array $userIds): string
    {
        if ($channel === 'WHATSAPP') {
            return (string) ($plan->Whatsapp_Target ?: 'DEFAULT_WA');
        }
        if ($channel === 'TELEGRAM') {
            return (string) ($plan->Telegram_Chat_ID ?: 'DEFAULT_TG');
        }

        return !empty($userIds) ? implode(',', $userIds) : 'NONE';
    }

    protected function buildReminderMessage($plan, $wo, string $triggerKey, int $daysUntil): string
    {
        $statusText = $daysUntil < 0
            ? 'TERLAMBAT ' . abs($daysUntil) . ' hari'
            : ($daysUntil === 0 ? 'JATUH TEMPO HARI INI' : 'H-' . $daysUntil . ' menuju jatuh tempo');

        $woNo = $wo ? $wo->WO_No : '-';
        $asset = $plan->Asset_No ?: '-';

        return "Reminder Preventive Maintenance IT ({$triggerKey} / {$statusText})\n"
            . "Plan: {$plan->Plan_Code} - {$plan->Plan_Name}\n"
            . "Aset: {$asset}\n"
            . "Due Date: {$plan->Next_Due_Date}\n"
            . "Work Order: {$woNo}";
    }
}
