<?php

namespace App\EventSubscriber;

use App\Security\CspNonce;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Adds defense-in-depth security headers to every response.
 */
class SecurityHeadersSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly CspNonce $nonce)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::RESPONSE => 'onKernelResponse',
        ];
    }

    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $defaults = [
            'X-Frame-Options' => 'DENY',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
            'Content-Security-Policy' => $this->buildCsp(),
        ];

        // Browsers ignore HSTS over plain HTTP, so only send it when the request is secure.
        if ($event->getRequest()->isSecure()) {
            $defaults['Strict-Transport-Security'] = 'max-age=31536000';
        }

        $headers = $event->getResponse()->headers;
        foreach ($defaults as $name => $value) {
            if (!$headers->has($name)) {
                $headers->set($name, $value);
            }
        }
    }

    private function buildCsp(): string
    {
        return implode('; ', [
            "default-src 'self'",
            // The import map and its entry point are inline scripts, allowed by nonce only.
            sprintf("script-src 'self' 'nonce-%s'", $this->nonce->get()),
            // Stylesheets come from this site and Google Fonts (@import in app.css).
            "style-src 'self' https://fonts.googleapis.com",
            // style="" attributes are used in templates; inline <style> blocks stay blocked.
            "style-src-attr 'unsafe-inline'",
            "font-src 'self' https://fonts.gstatic.com",
            // data: is needed by the SVG favicon and Bootstrap's embedded icons.
            "img-src 'self' data:",
            "connect-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
    }
}
