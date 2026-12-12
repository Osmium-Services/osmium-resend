<?php

declare(strict_types=1);

namespace Osmium\Services\Resend\Models;

/**
 * Resend configuration.
 *
 * File-based config (app/config/services/resend.json.php), matching the
 * Xero/Stripe/PayPal/Turnstile convention. The From address and name are not
 * kept here: they stay on the core Email settings page, shared by every mail
 * provider.
 */
class ResendConfig
{
    /** @var \stdClass|null */
    private static ?object $config = null;
    private static string $configPath = 'app/config/services/resend.json.php';

    /** @return \stdClass */
    public static function get(): object
    {
        $cachedConfig = self::$config;
        $configLoaded = $cachedConfig !== null;
        if ($configLoaded) return $cachedConfig;

        $configFile = self::$configPath;

        $configExists = \file_exists($configFile);
        if (!$configExists) {
            self::$config = self::defaults();
            return self::$config;
        }

        $content = \file_get_contents($configFile);
        $unreadable = $content === false;
        if ($unreadable) {
            self::$config = self::defaults();
            return self::$config;
        }

        $jsonStart = \strpos(haystack: $content, needle: '{');

        $noJsonFound = $jsonStart === false;
        if ($noJsonFound) {
            self::$config = self::defaults();
            return self::$config;
        }

        $json = \substr(string: $content, offset: $jsonStart);
        $decoded = \json_decode($json);

        self::$config = (object) \array_merge((array) self::defaults(), (array) ($decoded->resend ?? []));

        return self::$config;
    }

    public static function clearCache(): void
    {
        self::$config = null;
    }

    /**
     * Can mail be sent right now - an API key is set.
     */
    public static function isReady(): bool
    {
        return (self::get()->apiKey ?? '') !== '';
    }

    /** @return \stdClass */
    private static function defaults(): object
    {
        return (object) [
            'apiKey' => '',
        ];
    }
}
