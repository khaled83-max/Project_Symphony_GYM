<?php

namespace App\Security;

use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Per-request nonce shared by the templates and the Content-Security-Policy header.
 */
final readonly class CspNonce
{
    private const ATTRIBUTE = '_csp_nonce';

    public function __construct(private RequestStack $requestStack)
    {
    }

    public function get(): string
    {
        $attributes = $this->requestStack->getMainRequest()?->attributes;
        if (!$attributes?->has(self::ATTRIBUTE)) {
            $attributes?->set(self::ATTRIBUTE, base64_encode(random_bytes(16)));
        }

        return $attributes?->get(self::ATTRIBUTE) ?? '';
    }
}
