<?php

declare(strict_types=1);

use App\Actions\Post\FinalizePostPublication;
use App\Enums\Post\PublishStatus;
use App\Jobs\Alerts\SendAlert;
use App\Models\Post;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    config(['trypost.alerts.webhook_url' => 'https://hooks.example.test/alerts']);

    $this->owner = User::factory()->create();
    $this->workspace = Workspace::factory()->create(['user_id' => $this->owner->id]);
    $this->workspace->members()->attach($this->owner->id, membershipPivot('admin'));
    $this->account = SocialAccount::factory()->facebook()->create([
        'workspace_id' => $this->workspace->id,
        'username' => 'jonspage',
    ]);
});

test('a failed publish queues one alert naming the channel and the reason', function () {
    Queue::fake();
    $post = Post::factory()->forAccount($this->account)->facebook()->scheduled()->create([
        'user_id' => $this->owner->id,
        'publish_status' => PublishStatus::Failed,
        'error_message' => 'The video is too long for a Reel.',
    ]);

    app(FinalizePostPublication::class)->handle($post);

    Queue::assertPushed(SendAlert::class, 1);
    Queue::assertPushed(SendAlert::class, fn (SendAlert $alert): bool => str_contains($alert->text, '@jonspage')
        && str_contains($alert->text, 'The video is too long for a Reel.')
        && str_contains($alert->text, route('app.posts.edit', $post)));
});

test('a published post sends no alert', function () {
    Queue::fake();
    $post = Post::factory()->forAccount($this->account)->facebook()->scheduled()->create([
        'user_id' => $this->owner->id,
        'publish_status' => PublishStatus::Published,
    ]);

    app(FinalizePostPublication::class)->handle($post);

    Queue::assertNotPushed(SendAlert::class);
});

test('a channel whose token expires queues an alert once', function () {
    Queue::fake();

    $this->account->markAsTokenExpired('Token revoked by Facebook');
    $this->account->markAsTokenExpired('Token revoked by Facebook');

    Queue::assertPushed(SendAlert::class, 1);
    Queue::assertPushed(SendAlert::class, fn (SendAlert $alert): bool => str_contains($alert->text, 'needs to be reconnected')
        && str_contains($alert->text, 'Token revoked by Facebook'));
});

test('nothing is queued without a webhook url', function () {
    config(['trypost.alerts.webhook_url' => null]);
    Queue::fake();

    $this->account->markAsTokenExpired('Token revoked by Facebook');

    Queue::assertNotPushed(SendAlert::class);
});

test('the alert is posted as slack compatible json', function () {
    Http::fake(['hooks.example.test/*' => Http::response('ok')]);

    (new SendAlert('TryPost: hello'))->handle();

    Http::assertSent(fn ($request): bool => $request->url() === 'https://hooks.example.test/alerts'
        && $request['text'] === 'TryPost: hello');
});
