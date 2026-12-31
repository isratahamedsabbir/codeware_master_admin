<?php

it('sets hardening headers and a report-only CSP on web responses', function () {
    $response = $this->get('/up');
    $response = $this->get('/login');

    expect($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($response->headers->get('X-Frame-Options'))->toBe('SAMEORIGIN')
        ->and($response->headers->get('Referrer-Policy'))->toBe('strict-origin-when-cross-origin')
        ->and($response->headers->get('Content-Security-Policy-Report-Only'))
        ->toContain("frame-ancestors 'self'")->toContain("object-src 'none'")->toContain("'nonce-");
});

it('enforces the harmless part of the CSP even while the rest is report-only', function () {
    expect($this->get('/login')->headers->get('Content-Security-Policy'))
        ->toContain("object-src 'none'")->toContain("base-uri 'self'")->toContain("frame-ancestors 'self'")
        ->not->toContain('script-src');
});

it('enforces the CSP when report-only is off', function () {
    config(['security.csp.report_only' => false]);

    $response = $this->get('/login');

    expect($response->headers->has('Content-Security-Policy'))->toBeTrue()
        ->and($response->headers->has('Content-Security-Policy-Report-Only'))->toBeFalse();
});

it('adds the headers to API responses', function () {
    $this->getJson('/api/v1/posts')->assertHeader('X-Content-Type-Options', 'nosniff');
});

it('keeps the whole API host out of search engines', function () {
    $noindex = 'noindex, nofollow, noarchive';

    $this->getJson('/api/v1/posts')->assertHeader('X-Robots-Tag', $noindex);

});

it('serves nothing but the API on the API host', function (string $path) {
    $this->get('https://'.config('app.api_host').$path)
        ->assertNotFound()
        ->assertExactJson(['message' => 'Not Found.'])
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
})->with(['/', '/login', '/shop', '/robots.txt', '/sitemap.xml', '/no-such-page']);

it('keeps the signed documents and the CSRF cookie reachable on the API host', function () {
    $host = 'https://'.config('app.api_host');

    $this->get($host.'/sanctum/csrf-cookie')->assertNoContent();

    // A 404 for want of the order is the route's own answer, not the host's.
    $this->get($host.'/invoices/NO-SUCH-ORDER')->assertDontSee('{"message":"Not Found."}', escape: false);
});

it('leaves the site indexable when the API shares its host', function () {
    config(['app.url' => 'https://codeware.test', 'app.api_host' => 'codeware.test']);

    $this->get('https://codeware.test/robots.txt')->assertHeader('X-Robots-Tag', 'index, follow');
});
