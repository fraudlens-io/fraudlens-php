<?php

declare(strict_types=1);

namespace Frod;

/**
 * FraudLens Antifraud server client. Use a secret key (fk_sk_*).
 * Browser collection uses fk_pk_* via frod.js — never put sk_ in JS.
 */
final class Client
{
    private string $apiKey;
    private string $baseUrl;

    public function __construct(string $secretKey, string $baseUrl = 'https://fraudlens.io')
    {
        if ($secretKey === '') {
            throw new \InvalidArgumentException('secretKey (fk_sk_*) required');
        }
        if (str_starts_with($secretKey, 'fk_pk_')) {
            throw new \InvalidArgumentException('Publishable keys cannot call the server SDK');
        }
        $this->apiKey = $secretKey;
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    /**
     * @param array<string, mixed> $input email, session_id, ip, user_id, context, policy
     * @return array<string, mixed>
     */
    public function assess(array $input, ?string $idempotencyKey = null): array
    {
        $headers = [];
        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $headers['Idempotency-Key'] = $idempotencyKey;
        }
        return $this->request('POST', '/v1/assess', $input, $headers);
    }

    /** @return array<string, mixed> */
    public function email(string $address): array
    {
        return $this->request('GET', '/v1/email/' . rawurlencode($address));
    }

    /** @return array<string, mixed> */
    public function createNetworkSession(string $policy = 'balanced'): array
    {
        return $this->request('POST', '/v1/network/sessions', ['policy' => $policy]);
    }

    /** @return array<string, mixed> */
    public function networkSession(string $sessionId): array
    {
        return $this->request('GET', '/v1/network/sessions/' . rawurlencode($sessionId));
    }

    /** @return array<string, mixed> */
    public function health(): array
    {
        return $this->request('GET', '/v1/health');
    }

    /**
     * @param array<string, mixed>|null $body
     * @param array<string, string> $extraHeaders
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, ?array $body = null, array $extraHeaders = []): array
    {
        $ch = curl_init($this->baseUrl . $path);
        if ($ch === false) {
            throw new FrodError('curl_init failed');
        }

        $headers = [
            'X-Api-Key: ' . $this->apiKey,
            'Accept: application/json',
        ];
        foreach ($extraHeaders as $k => $v) {
            $headers[] = $k . ': ' . $v;
        }

        $opts = [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => $headers,
        ];

        if ($body !== null) {
            $headers[] = 'Content-Type: application/json';
            $opts[CURLOPT_HTTPHEADER] = $headers;
            $opts[CURLOPT_POSTFIELDS] = json_encode($body, JSON_THROW_ON_ERROR);
        }

        curl_setopt_array($ch, $opts);
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            throw new FrodError($err !== '' ? $err : 'request failed');
        }

        /** @var array<string, mixed> $data */
        $data = json_decode($raw, true) ?? [];
        if ($status >= 400) {
            $error = is_array($data['error'] ?? null) ? $data['error'] : [];
            throw new FrodError(
                (string) ($error['message'] ?? 'http_error'),
                $status,
                isset($error['code']) ? (string) $error['code'] : null,
                $data,
            );
        }
        return $data;
    }
}
