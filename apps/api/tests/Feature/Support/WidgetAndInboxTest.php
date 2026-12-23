<?php

use App\Models\Bot;
use App\Models\Conversation;
use App\Models\Membership;
use App\Models\User;

it('starts a widget session, streams an answer and stores feedback (CHAT-1, CHAT-3)', function () {
    $owner = User::factory()->create();
    $organization = organizationOwnedBy($owner, ['plan_key' => 'business']);
    $bot = Bot::factory()->create(['organization_id' => $organization->id, 'allowed_domains' => ['localhost']]);

    $this->actingAs($owner)->postJson('/api/v1/organizations/'.$organization->slug.'/bots/'.$bot->id.'/sources', [
        'type' => 'faq',
        'question' => 'When is support available?',
        'answer' => 'Human support is available Monday to Friday, 9am to 6pm Eastern Time.',
    ])->assertCreated();

    $session = $this->postJson('/widget/v1/conversations', [
        'public_key' => $bot->public_key,
        'parent_origin' => 'http://localhost:3000',
    ])->assertCreated()->json('data');

    $stream = $this->withHeader('Authorization', 'Bearer '.$session['token'])
        ->post('/widget/v1/conversations/'.$session['conversation_id'].'/messages', [
            'content' => 'When is support available?',
            'client_message_id' => 'msg-1',
        ]);

    $stream->assertOk();
    expect($stream->streamedContent())->toContain('event: done');

    $history = $this->withHeader('Authorization', 'Bearer '.$session['token'])
        ->getJson('/widget/v1/conversations/'.$session['conversation_id'])
        ->assertOk();

    $ai = collect($history->json('data.messages'))->firstWhere('role', 'ai');
    expect($ai)->not->toBeNull();

    $this->postJson('/widget/v1/messages/'.$ai['id'].'/feedback', [
        'token' => $session['token'],
        'rating' => 'up',
    ])->assertOk();
});

it('lets an agent take over so the AI stops replying (HND-1, HND-2)', function () {
    $owner = User::factory()->create();
    $organization = organizationOwnedBy($owner, ['plan_key' => 'business']);
    $agent = User::factory()->create();
    addMember($organization, $agent, Membership::ROLE_AGENT);
    $bot = Bot::factory()->create(['organization_id' => $organization->id]);

    $session = $this->postJson('/widget/v1/conversations', [
        'public_key' => $bot->public_key,
        'parent_origin' => 'http://localhost:3000',
    ])->assertCreated()->json('data');

    $this->actingAs($agent)
        ->patchJson('/api/v1/organizations/'.$organization->slug.'/conversations/'.$session['conversation_id'], [
            'takeover' => true,
        ])
        ->assertOk();

    $this->actingAs($agent)
        ->postJson('/api/v1/organizations/'.$organization->slug.'/conversations/'.$session['conversation_id'].'/reply', [
            'content' => 'Hi, I am a human agent.',
        ])
        ->assertCreated();

    $response = $this->withHeader('Authorization', 'Bearer '.$session['token'])
        ->postJson('/widget/v1/conversations/'.$session['conversation_id'].'/messages', [
            'content' => 'Are you still the AI?',
        ])
        ->assertOk();

    expect($response->json('data.ai_stopped'))->toBeTrue();
    expect(Conversation::query()->find($session['conversation_id'])->assigned_to)->toBe($agent->id);
});

it('collects email with consent for offline handoff (HND-3)', function () {
    $owner = User::factory()->create();
    $organization = organizationOwnedBy($owner, ['plan_key' => 'business']);
    $bot = Bot::factory()->create(['organization_id' => $organization->id]);

    $session = $this->postJson('/widget/v1/conversations', [
        'public_key' => $bot->public_key,
        'parent_origin' => 'http://localhost:3000',
    ])->json('data');

    $this->withHeader('Authorization', 'Bearer '.$session['token'])
        ->postJson('/widget/v1/conversations/'.$session['conversation_id'].'/handoff', [
            'email' => 'visitor@example.com',
            'consent' => false,
        ])
        ->assertStatus(422);

    $this->withHeader('Authorization', 'Bearer '.$session['token'])
        ->postJson('/widget/v1/conversations/'.$session['conversation_id'].'/handoff', [
            'email' => 'visitor@example.com',
            'consent' => true,
        ])
        ->assertOk();
});

it('returns analytics for owners (ANA-1)', function () {
    $owner = User::factory()->create();
    $organization = organizationOwnedBy($owner, ['plan_key' => 'business']);

    $this->actingAs($owner)
        ->getJson('/api/v1/organizations/'.$organization->slug.'/analytics')
        ->assertOk()
        ->assertJsonPath('data.volume', 0);
});

it('enforces bot plan limits (BIL-1)', function () {
    $owner = User::factory()->create();
    $organization = organizationOwnedBy($owner, ['plan_key' => 'free']);
    Bot::factory()->create(['organization_id' => $organization->id]);

    $this->actingAs($owner)
        ->postJson('/api/v1/organizations/'.$organization->slug.'/bots', ['name' => 'Second bot'])
        ->assertStatus(402);
});
