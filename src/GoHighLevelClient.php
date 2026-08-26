<?php

declare(strict_types=1);

namespace LeadCapture;

/**
 * Minimal GoHighLevel API v2 client covering exactly what a lead-capture
 * flow needs: create/upsert a contact, apply a source tag, and map
 * custom fields. No SDK dependency — just cURL, so it drops straight
 * into shared hosting.
 *
 * Docs: https://highlevel.stoplight.io/docs/integrations
 */
class GoHighLevelClient
{
    private string $apiKey;
    private string $locationId;
    private string $baseUrl = 'https://services.leadconnectorhq.com';

    public function __construct(string $apiKey, string $locationId)
    {
        $this->apiKey = $apiKey;
        $this->locationId = $locationId;
    }

    /**
     * Upserts a contact and returns the GHL contact ID.
     *
     * @param array<string, mixed> $customFieldMap  Maps GHL custom field keys to values,
     *                                               e.g. ['organization_type' => 'Agency']
     * @param string[] $tags
     */
    public function upsertContact(
        string $fullName,
        string $email,
        string $phone,
        string $source,
        array $customFieldMap = [],
        array $tags = []
    ): string {
        [$firstName, $lastName] = $this->splitName($fullName);

        $payload = [
            'locationId' => $this->locationId,
            'firstName'  => $firstName,
            'lastName'   => $lastName,
            'email'      => $email,
            'phone'      => $phone,
            'source'     => $source,
            'tags'       => $tags,
        ];

        if (!empty($customFieldMap)) {
            $payload['customFields'] = $this->formatCustomFields($customFieldMap);
        }

        $response = $this->request('POST', '/contacts/upsert', $payload);

        return $response['contact']['id'] ?? throw new \RuntimeException('GHL did not return a contact ID.');
    }

    /**
     * @param array<string, mixed> $map
     * @return array<int, array{key: string, field_value: mixed}>
     */
    private function formatCustomFields(array $map): array
    {
        $formatted = [];
        foreach ($map as $key => $value) {
            $formatted[] = ['key' => $key, 'field_value' => $value];
        }
        return $formatted;
    }

    private function splitName(string $fullName): array
    {
        $parts = preg_split('/\s+/', trim($fullName), 2);
        return [$parts[0] ?? '', $parts[1] ?? ''];
    }

    /**
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, array $body = []): array
    {
        $ch = curl_init($this->baseUrl . $path);

        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $this->apiKey,
                'Content-Type: application/json',
                'Version: 2021-07-28',
            ],
            CURLOPT_POSTFIELDS => json_encode($body, JSON_THROW_ON_ERROR),
        ]);

        $raw = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            throw new \RuntimeException("GHL request failed: $error");
        }

        $decoded = json_decode($raw, true) ?? [];

        if ($status >= 400) {
            error_log("GHL API error ($status): $raw");
            throw new \RuntimeException("GHL API returned HTTP $status");
        }

        return $decoded;
    }
}
