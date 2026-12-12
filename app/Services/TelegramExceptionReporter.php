<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Throwable;

class TelegramExceptionReporter
{
    public function send(Throwable $exception): void
    {
        $token = config('services.telegram.bot_token');
        $chatId = config('services.telegram.chat_id');

        // Telegram alerts remain disabled until both secrets are configured.
        if (! is_string($token) || $token === '' || ! is_string($chatId) || $chatId === '') {
            return;
        }

        try {
            $request = app()->bound('request') ? request() : null;
            $method = $request?->method() ?? 'CLI';
            $url = $this->requestUrl($request);
            $message = $this->safeMessage($exception);
            $signature = hash('sha256', implode('|', [
                $exception::class,
                $method,
                $url,
                $message,
            ]));

            // Avoid flooding the group with the same exception on every retry/request.
            if (! Cache::store('file')->add('telegram-exception:'.$signature, true, now()->addMinute())) {
                return;
            }

            $userName = $request?->user()?->name ?? 'Guest / system';
            $userAgent = $request?->userAgent() ?? '-';
            $environment = app()->environment();
            $errorMessage = $message !== '' ? $message : $exception::class;

            $text = implode("\n", [
                '🚨 New Exceptions from '.config('app.name', 'Laravel').' '.$environment.' 🚨',
                '',
                $errorMessage,
                '',
                '⚙️ Env • '.$environment,
                '🔗 URL • '.$method.' '.$url,
                '❗ File • '.$exception->getFile(),
                '🚀 Line • '.$exception->getLine(),
                '🕛 '.now()->toDateTimeString(),
                '📶 IP • '.($request?->ip() ?? '-'),
                '📱 '.Str::limit($this->singleLine($userAgent), 200),
                '🤵 '.Str::limit($this->singleLine((string) $userName), 120),
            ]);

            $payload = [
                'chat_id' => $chatId,
                'text' => Str::limit($text, 3800, '…'),
            ];

            $threadId = config('services.telegram.message_thread_id');
            if (is_numeric($threadId) && (int) $threadId > 0) {
                $payload['message_thread_id'] = (int) $threadId;
            }

            $response = Http::timeout(3)->post(
                'https://api.telegram.org/bot'.$token.'/sendMessage',
                $payload,
            );

            if (! $response->successful()) {
                Log::warning('Telegram exception alert was rejected.', ['status' => $response->status()]);
            }
        } catch (Throwable) {
            // Never let a failed alert delivery affect the original application response.
            Log::warning('Telegram exception alert delivery failed.');
        }
    }

    private function safeMessage(Throwable $exception): string
    {
        $message = $this->singleLine($exception->getMessage());

        foreach ([
            config('app.key'),
            config('database.connections.supabase.password'),
            config('database.connections.pgsql.password'),
            config('database.connections.mysql.password'),
            config('services.telegram.bot_token'),
            config('filesystems.disks.supabase.secret'),
            config('mail.mailers.smtp.password'),
        ] as $secret) {
            if (is_string($secret) && $secret !== '') {
                $message = str_replace($secret, '[redacted]', $message);
            }
        }

        return Str::limit($message, 500);
    }

    private function singleLine(string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $value));
    }

    private function requestUrl(?Request $request): string
    {
        if ($request === null) {
            return 'background/console';
        }

        $query = $request->query();

        return $request->url().($query === [] ? '' : '?'.http_build_query($this->redactQuery($query)));
    }

    private function redactQuery(array $query): array
    {
        foreach ($query as $key => $value) {
            if (preg_match('/email|phone|password|token|secret|authorization|api[_-]?key/i', (string) $key)) {
                $query[$key] = '[redacted]';
            } elseif (is_array($value)) {
                $query[$key] = $this->redactQuery($value);
            }
        }

        return $query;
    }
}
