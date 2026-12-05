<?php

use App\Models\BlacklistDomain;
use App\Services\ShortLinkService;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

it('blocks subdomains, uppercase hosts, and trailing-dot FQDNs of blacklisted domains', function (string $url) {
    BlacklistDomain::create(['domain' => 'spam.test']);
    $svc = new ShortLinkService();

    expect(fn () => $svc->assertOriginalUrlAllowed($url))
        ->toThrow(\RuntimeException::class, 'Domain bị chặn (blacklisted).');
})->with([
    'exact host' => ['https://spam.test/path'],
    'uppercase host' => ['https://SPAM.TEST/path'],
    'mixed-case host' => ['https://Spam.Test/path'],
    'trailing dot FQDN' => ['https://spam.test./path'],
    'www subdomain' => ['https://www.spam.test/path'],
    'nested subdomain' => ['https://login.sub.spam.test/phish'],
    'uppercase subdomain with trailing dot' => ['https://WWW.SPAM.TEST./phish'],
]);

it('allows unrelated domains that only share a string suffix with a blacklisted domain', function (string $url) {
    BlacklistDomain::create(['domain' => 'spam.test']);
    $svc = new ShortLinkService();

    expect(fn () => $svc->assertOriginalUrlAllowed($url))->not->toThrow(\RuntimeException::class);
})->with([
    'suffix lookalike' => ['https://notspam.test/path'],
    'blacklisted domain only in path' => ['https://example.com/spam.test'],
]);
