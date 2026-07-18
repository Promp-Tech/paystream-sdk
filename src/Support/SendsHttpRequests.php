<?php

namespace PayStream\Sdk\Support;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use PayStream\Sdk\Exceptions\ApiException;
use PayStream\Sdk\Exceptions\AuthenticationException;
use PayStream\Sdk\Exceptions\PayStreamException;
use PayStream\Sdk\Exceptions\ValidationException;

/**
 * Shared by every PayStream client class: sends a request through the
 * Guzzle client each one builds for itself, and translates non-2xx
 * responses into typed exceptions instead of leaking Guzzle internals.
 */
trait SendsHttpRequests
{
    private ClientInterface $http;

    /**
     * @param array<string, mixed>|null $json
     * @param array<string, string> $headers Per-request headers (e.g. a dynamic Authorization
     *                                        token that isn't baked into the Guzzle client).
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, ?array $json = null, array $headers = []): array
    {
        try {
            $options = ['headers' => $headers];

            if ($json !== null) {
                $options['json'] = array_filter($json, static fn ($value) => $value !== null);
            }

            $response = $this->http->request($method, $path, $options);
        } catch (GuzzleException $e) {
            throw new PayStreamException("Could not reach PayStream: {$e->getMessage()}", previous: $e);
        }

        $status = $response->getStatusCode();
        $body = json_decode((string) $response->getBody(), true) ?? [];

        return match (true) {
            $status >= 200 && $status < 300 => $body,
            $status === 401 => throw new AuthenticationException($body['message'] ?? 'Invalid or missing credentials.'),
            $status === 422 => throw new ValidationException($body['message'] ?? 'Validation failed.', $body['errors'] ?? []),
            default => throw new ApiException($body['message'] ?? "PayStream returned HTTP {$status}.", $status, $body),
        };
    }
}
