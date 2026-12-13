<?php

namespace Tests\Unit;

use App\Exceptions\InvalidFirebaseIdToken;
use App\Services\FirebaseIdTokenVerifier;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FirebaseIdTokenVerifierTest extends TestCase
{
    private const SIGNING_KEYS_URL = 'https://www.googleapis.com/service_accounts/v1/jwk/securetoken@system.gserviceaccount.com';

    public function test_it_accepts_a_signed_token_from_the_configured_firebase_project(): void
    {
        [$privateKey, $keySet] = $this->createSigningKeys();
        $this->fakeSigningKeys($keySet);
        $token = JWT::encode($this->claims(), $privateKey, 'RS256', 'test-key');

        $claims = app(FirebaseIdTokenVerifier::class)->verify($token);

        $this->assertSame('firebase-user-123', $claims['sub']);
        $this->assertSame(config('firebase.project_id'), $claims['aud']);
    }

    public function test_it_rejects_a_token_for_a_different_project(): void
    {
        [$privateKey, $keySet] = $this->createSigningKeys();
        $this->fakeSigningKeys($keySet);
        $claims = $this->claims();
        $claims['aud'] = 'another-project';
        $token = JWT::encode($claims, $privateKey, 'RS256', 'test-key');

        $this->expectException(InvalidFirebaseIdToken::class);

        app(FirebaseIdTokenVerifier::class)->verify($token);
    }

    private function createSigningKeys(): array
    {
        $key = openssl_pkey_new([
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
            'private_key_bits' => 2048,
        ]);
        $this->assertNotFalse($key);
        $this->assertTrue(openssl_pkey_export($key, $privateKey));
        $details = openssl_pkey_get_details($key);
        $this->assertIsArray($details);

        return [
            $privateKey,
            ['keys' => [[
                'kid' => 'test-key',
                'kty' => 'RSA',
                'alg' => 'RS256',
                'use' => 'sig',
                'n' => $this->base64UrlEncode($details['rsa']['n']),
                'e' => $this->base64UrlEncode($details['rsa']['e']),
            ]]],
        ];
    }

    private function fakeSigningKeys(array $keySet): void
    {
        Cache::flush();
        Http::fake([
            self::SIGNING_KEYS_URL => Http::response($keySet, 200),
        ]);
    }

    private function claims(): array
    {
        $now = now()->timestamp;
        $projectId = config('firebase.project_id');

        return [
            'iss' => "https://securetoken.google.com/{$projectId}",
            'aud' => $projectId,
            'sub' => 'firebase-user-123',
            'iat' => $now - 30,
            'auth_time' => $now - 60,
            'exp' => $now + 3600,
            'email' => 'siswa@example.com',
            'email_verified' => true,
        ];
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
