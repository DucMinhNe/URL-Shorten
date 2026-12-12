<?php

use App\Models\ShortLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('prevents link owner from unblocking or editing an admin-blocked link via update', function () {
    $user = User::factory()->create();
    $link = ShortLink::factory()->create([
        'user_id' => $user->id,
        'slug' => 'blocked01',
        'original_url' => 'https://example.com/flagged',
        'status' => 'blocked',
    ]);

    $this->actingAs($user)
        ->put(route('links.update', $link), [
            'original_url' => 'https://example.com/clean',
            'status' => 'active',
        ])
        ->assertSessionHasErrors('status');

    $link->refresh();
    expect($link->status)->toBe('blocked');
    expect($link->original_url)->toBe('https://example.com/flagged');
});

it('excludes admin-blocked links from bulk activate and disable actions while updating non-blocked links', function () {
    $user = User::factory()->create();
    $blocked = ShortLink::factory()->create([
        'user_id' => $user->id,
        'slug' => 'blocked02',
        'status' => 'blocked',
    ]);
    $disabled = ShortLink::factory()->create([
        'user_id' => $user->id,
        'slug' => 'disabled02',
        'status' => 'disabled',
    ]);

    $this->actingAs($user)
        ->post(route('links.bulk'), [
            'action' => 'activate',
            'ids' => [$blocked->id, $disabled->id],
        ])
        ->assertRedirect();

    expect($blocked->fresh()->status)->toBe('blocked');
    expect($disabled->fresh()->status)->toBe('active');

    $this->actingAs($user)
        ->post(route('links.bulk'), [
            'action' => 'disable',
            'ids' => [$blocked->id, $disabled->id],
        ])
        ->assertRedirect();

    expect($blocked->fresh()->status)->toBe('blocked');
    expect($disabled->fresh()->status)->toBe('disabled');
});

it('prevents cloning an admin-blocked link into an active link', function () {
    $user = User::factory()->create();
    $blocked = ShortLink::factory()->create([
        'user_id' => $user->id,
        'slug' => 'blocked03',
        'original_url' => 'https://example.com/flagged-clone',
        'status' => 'blocked',
    ]);

    $this->actingAs($user)
        ->post(route('links.clone', $blocked))
        ->assertSessionHasErrors('status');

    expect(ShortLink::where('user_id', $user->id)->count())->toBe(1);
});

it('still allows owner to update normal links and bulk-delete blocked links', function () {
    $user = User::factory()->create();
    $normal = ShortLink::factory()->create([
        'user_id' => $user->id,
        'slug' => 'normal01',
        'original_url' => 'https://example.com/old',
        'status' => 'active',
    ]);
    $blocked = ShortLink::factory()->create([
        'user_id' => $user->id,
        'slug' => 'blocked04',
        'status' => 'blocked',
    ]);

    $this->actingAs($user)
        ->put(route('links.update', $normal), [
            'original_url' => 'https://example.com/new',
            'status' => 'disabled',
        ])
        ->assertRedirect(route('links.index'))
        ->assertSessionHasNoErrors();

    expect($normal->fresh()->status)->toBe('disabled');
    expect($normal->fresh()->original_url)->toBe('https://example.com/new');

    $this->actingAs($user)
        ->post(route('links.bulk'), [
            'action' => 'delete',
            'ids' => [$blocked->id],
        ])
        ->assertRedirect();

    expect(ShortLink::find($blocked->id))->toBeNull();
});
