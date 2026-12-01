<?php

it('sends a content security policy whose nonce matches the page scripts', function () {
    $response = $this->get('/login')->assertOk();

    $policy = $response->headers->get('Content-Security-Policy');

    expect($policy)->toContain("default-src 'self'")
        ->and(preg_match("/'nonce-([^']+)'/", $policy, $matches))->toBe(1);

    preg_match_all('/<script\b[^>]*>/', $response->getContent(), $scripts);

    expect($scripts[0])->not->toBeEmpty()
        ->each->toContain('nonce="'.$matches[1].'"');
});
