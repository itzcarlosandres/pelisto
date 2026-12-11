<?php

namespace App\Support;

/**
 * Resolves a usable CA bundle for outbound HTTPS requests.
 *
 * Some Windows PHP builds ship without a CA bundle configured, which makes every
 * outbound TLS call fail with "unable to get local issuer certificate". When that
 * happens we fall back to the bundle shipped inside the project.
 */
class CertificateAuthority
{
    public static function path(): ?string
    {
        $configured = ini_get('curl.cainfo');
        if (is_string($configured) && $configured !== '' && is_file($configured)) {
            return $configured;
        }

        $bundled = base_path('resources/certs/cacert.pem');
        if (is_file($bundled)) {
            return $bundled;
        }

        return null;
    }

    public static function options(): array
    {
        $path = self::path();

        return $path ? ['verify' => $path] : [];
    }
}
