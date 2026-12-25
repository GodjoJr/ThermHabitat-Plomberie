<?php

namespace App\Tests\Functional\Security;

use App\Entity\User;
use App\Tests\Support\AdminTestCase;
use Symfony\Component\Yaml\Yaml;

final class HeadersTest extends AdminTestCase
{
    public function testSecurityHeaders(): void
    {
        $this->client->request('GET', 'https://localhost/');
        self::assertResponseHeaderSame('X-Content-Type-Options', 'nosniff');
        self::assertResponseHeaderSame('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers = $this->client->getResponse()->headers;
        self::assertStringContainsString('camera=()', (string) $headers->get('Permissions-Policy'));
        $csp = (string) $headers->get('Content-Security-Policy');
        foreach (["default-src 'self'", "frame-ancestors 'none'", "object-src 'none'", "form-action 'self'"] as $rule) {
            self::assertStringContainsString($rule, $csp);
        }
        self::assertStringNotContainsString('unsafe-inline', $csp);
        self::assertStringNotContainsString('unsafe-eval', $csp);
    }

    public function testProductionForcesHttps(): void
    {
        $config = Yaml::parseFile(\dirname(__DIR__, 3).'/config/packages/nelmio_security.yaml');
        self::assertSame(['enabled' => true, 'hsts_max_age' => 31536000], \array_slice($config['when@prod']['nelmio_security']['forced_ssl'], 0, 2));
    }

    public function testInlineScriptsHaveTheNonce(): void
    {
        foreach (['/', '/gestion'] as $url) {
            if ('/gestion' === $url) {
                $this->loginAs(User::ROLE_ADMIN);
            }
            $crawler = $this->client->request('GET', $url);
            $csp = (string) $this->client->getResponse()->headers->get('Content-Security-Policy');
            foreach ($crawler->filter('script:not([src])') as $script) {
                $nonce = $script instanceof \DOMElement ? $script->getAttribute('nonce') : '';
                self::assertNotSame('', $nonce, $url);
                self::assertStringContainsString("'nonce-$nonce'", $csp);
            }
        }
    }
}
