<?php

namespace app\components;

use Yii;
use yii\base\Component;

class JwtAuth extends Component
{
    public $secretKey = 'your-secret-key-change-in-production-2025';
    public $expireTime = 3600 * 24; // 24 hours

    /**
     * Generate JWT token
     * @param int $userId
     * @return string
     */
    public function generateToken($userId)
    {
        $header = $this->base64UrlEncode(json_encode(['typ' => 'JWT', 'alg' => 'HS256']));
        
        $issuedAt = time();
        $expire = $issuedAt + $this->expireTime;

        $payload = [
            'iat' => $issuedAt,
            'exp' => $expire,
            'user_id' => $userId,
        ];
        
        $payloadEncoded = $this->base64UrlEncode(json_encode($payload));
        
        $signature = $this->base64UrlEncode(
            hash_hmac('sha256', "$header.$payloadEncoded", $this->secretKey, true)
        );
        
        return "$header.$payloadEncoded.$signature";
    }

    /**
     * Validate and decode JWT token
     * @param string $token
     * @return object|null
     */
    public function validateToken($token)
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        list($header, $payload, $signature) = $parts;

        $expectedSignature = $this->base64UrlEncode(
            hash_hmac('sha256', "$header.$payload", $this->secretKey, true)
        );

        if (!hash_equals($signature, $expectedSignature)) {
            return null;
        }

        $decoded = json_decode($this->base64UrlDecode($payload));
        
        if (!$decoded || isset($decoded->exp) && $decoded->exp < time()) {
            return null;
        }

        return $decoded;
    }

    /**
     * Get user ID from token
     * @param string $token
     * @return int|null
     */
    public function getUserIdFromToken($token)
    {
        $decoded = $this->validateToken($token);
        return $decoded && isset($decoded->user_id) ? $decoded->user_id : null;
    }

    /**
     * Base64 URL encode
     */
    private function base64UrlEncode($data)
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Base64 URL decode
     */
    private function base64UrlDecode($data)
    {
        return base64_decode(strtr($data, '-_', '+/'));
    }
}
