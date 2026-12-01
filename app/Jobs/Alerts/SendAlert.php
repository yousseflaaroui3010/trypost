<?php

declare(strict_types=1);

namespace App\Jobs\Alerts;

use App\Models\Post;
use App\Models\SocialAccount;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Posts an operator alert as `{"text": …}` to ALERT_WEBHOOK_URL, the body a
 * Slack, Mattermost or Google Chat incoming webhook takes. Without the URL
 * nothing is queued, so an install without it keeps only the emails.
 */
class SendAlert implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    private const int MESSAGE_LIMIT = 300;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(public readonly string $text) {}

    public static function configured(): bool
    {
        return filled(config('trypost.alerts.webhook_url'));
    }

    public static function publishFailed(Post $post): void
    {
        $channel = self::channelName($post->platform?->label(), $post->platform_username ?? $post->socialAccount?->username);
        $reason = Str::limit((string) $post->error_message, self::MESSAGE_LIMIT);

        self::dispatchIf(
            self::configured(),
            "TryPost: a post to {$channel} failed to publish. {$reason}\n".route('app.posts.edit', $post),
        );
    }

    public static function channelNeedsReconnecting(SocialAccount $account): void
    {
        $channel = self::channelName($account->platform->label(), $account->username);
        $reason = Str::limit((string) $account->error_message, self::MESSAGE_LIMIT);

        self::dispatchIf(
            self::configured(),
            "TryPost: {$channel} needs to be reconnected before it can publish. {$reason}\n".route('app.workspace.channels'),
        );
    }

    public static function postsAtRisk(int $count): void
    {
        self::dispatchIf(
            self::configured(),
            "TryPost: {$count} upcoming post(s) are on a channel that needs to be reconnected.\n".route('app.workspace.channels'),
        );
    }

    public function handle(): void
    {
        Http::timeout(10)
            ->post(config('trypost.alerts.webhook_url'), ['text' => $this->text])
            ->throw();
    }

    private static function channelName(?string $network, ?string $username): string
    {
        if (blank($username)) {
            return $network ?? 'a channel';
        }

        return "{$network} (@{$username})";
    }
}
