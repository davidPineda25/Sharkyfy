<?php

namespace App\Http;

use Symfony\Component\HttpFoundation\Cookie;

/** The browser keeps the access token here. Scripts cannot read it, and EncryptCookies encrypts it with APP_KEY. */
final class SessionCookie
{
    public const NAME = 'sharkyfy_session';

    private const PATH = '/api';

    public static function with(string $token): Cookie
    {
        return cookie(
            self::NAME, $token, config('store.session_days') * 24 * 60, self::PATH,
            secure: request()->isSecure(), httpOnly: true, sameSite: 'strict',
        );
    }

    public static function forget(): Cookie
    {
        return cookie()->forget(self::NAME, self::PATH);
    }
}
