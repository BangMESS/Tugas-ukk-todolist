<?php

namespace App\Services;

use App\Exceptions\InvalidFirebaseIdToken;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class FirebaseIdTokenVerifier
{
    private const SIGNING_KEYS_URL = 'https://www.googleapis.com/service_accounts/v1/jwk/securetoken@system.gserviceaccount.com';

    public function verify(string $idToken): array
    {
        $projectId = config('firebase.project_id');
        $keySet = Cache::remember(
            "firebase.id-token-signing-keys.{$projectId}",
            now()->addHour(),
            fn (): array => Http::acceptJson()
                ->timeout(10)
                ->get(self::SIGNING_KEYS_URL)
                ->throw()
                ->json()
        );

        if (! isset($keySet['keys']) || ! is_array($keySet['keys'])) {
            throw new \RuntimeException('Firebase returned an invalid signing key set.');
        }

        try {
            $claims = get_object_vars(JWT::decode($idToken, JWK::parseKeySet($keySet, 'RS256')));
        } catch (\DomainException|\InvalidArgumentException|\UnexpectedValueException $exception) {
            throw new InvalidFirebaseIdToken('Firebase ID token is invalid.', previous: $exception);
        }

        $audience = $claims['aud'] ?? null;
        $issuer = $claims['iss'] ?? null;
        $uid = $claims['sub'] ?? null;

        if (
            $audience !== $projectId
            || $issuer !== "https://securetoken.google.com/{$projectId}"
            || ! is_string($uid)
            || $uid === ''
            || strlen($uid) > 128
            || ! is_int($claims['exp'] ?? null)
            || ! is_int($claims['iat'] ?? null)
            || ! is_int($claims['auth_time'] ?? null)
            || $claims['iat'] > now()->timestamp + 60
            || $claims['auth_time'] > $claims['iat']
        ) {
            throw new InvalidFirebaseIdToken('Firebase ID token claims are invalid.');
        }

        return $claims;
    }
}
