<?php

use App\Models\BlacklistDomain;
use App\Services\ShortLinkService;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

it('blocks blacklisted domain regardless of hostname casing', function () {
    BlacklistDomain::create(['domain' => 'spam.test']);
    $svc = new ShortLinkService();

    expect(fn () => $svc->create(null, 'https://SPAM.TEST/phish'))
        ->toThrow(\RuntimeException::class, 'blacklisted');
});

it('blocks blacklisted domain even when stored in mixed case', function () {
    BlacklistDomain::create(['domain' => 'BadSite.Example']);
    $svc = new ShortLinkService();

    expect(fn () => $svc->create(null, 'https://badsite.example/login'))
        ->toThrow(\RuntimeException::class, 'blacklisted');
});

it('blocks subdomains of a blacklisted domain', function () {
    BlacklistDomain::create(['domain' => 'spam.test']);
    $svc = new ShortLinkService();

    expect(fn () => $svc->create(null, 'https://www.spam.test/offer'))
        ->toThrow(\RuntimeException::class, 'blacklisted');

    expect(fn () => $svc->create(null, 'https://a.b.spam.test/deep'))
        ->toThrow(\RuntimeException::class, 'blacklisted');
});

it('blocks blacklisted domain with a trailing FQDN dot', function () {
    BlacklistDomain::create(['domain' => 'spam.test']);
    $svc = new ShortLinkService();

    expect(fn () => $svc->create(null, 'https://spam.test./foo'))
        ->toThrow(\RuntimeException::class, 'blacklisted');

    expect(fn () => $svc->create(null, 'https://sub.SPAM.TEST./bar'))
        ->toThrow(\RuntimeException::class, 'blacklisted');
});

it('allows unrelated domains that only share a trailing string suffix', function () {
    BlacklistDomain::create(['domain' => 'spam.test']);
    $svc = new ShortLinkService();

    $link1 = $svc->create(null, 'https://notspam.test/ok');
    $link2 = $svc->create(null, 'https://my-spam.test/ok');

    expect($link1->original_url)->toBe('https://notspam.test/ok');
    expect($link2->original_url)->toBe('https://my-spam.test/ok');
});
