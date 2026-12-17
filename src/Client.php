<?php

declare(strict_types=1);

namespace MentorSync\DateFirme;

/**
 * Client for GET /v1/firme/{cui} on api.mentorsync.ro.
 *
 *     $firme = new Client('ms_...');
 *     $firma = $firme->lookup('RO14399840');
 *     echo $firma['name'], ' ', $firma['trade_register'];
 */
final class Client
{
    public const DEFAULT_BASE_URL = 'https://api.mentorsync.ro/v1';

    /** Lookups left this month, from the last answer (X-Quota-Remaining); null before the first lookup. */
    private ?int $remaining = null;

    public function __construct(
        private readonly string $apiKey,
        private readonly string $baseUrl = self::DEFAULT_BASE_URL,
        private readonly int $timeout = 15,
    ) {
        if (!preg_match('/^ms_[0-9a-f]{40}$/', $apiKey)) {
            throw new \InvalidArgumentException('A MentorSync key looks like ms_ followed by 40 hex characters.');
        }
    }

    /**
     * Company data: cui, vat_code, name, trade_register, caen, registered_on, legal_form, vat_payer,
     * vat_on_collection, split_vat, e_invoice_registered, inactive, inactive_since, deleted, deleted_on,
     * address {street, number, details, city, county, county_code, postcode}, source, fetched_at, stale.
     *
     * @return array<string, mixed>
     * @throws DateFirmeException
     */
    public function lookup(string $cui): array
    {
        $code = Cui::normalize($cui);
        if (!Cui::isValid($code)) {
            // Checked here so a wrong code does not use up a lookup.
            throw new DateFirmeException('invalid_cui', 'CUI invalid: format greșit sau cifra de control nu se potrivește.', 400);
        }

        $headers = [];
        $ch = curl_init(rtrim($this->baseUrl, '/') . '/firme/' . $code);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $this->apiKey, 'Accept: application/json'],
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_USERAGENT => 'mentorsync-date-firme-php/1.0',
            CURLOPT_HEADERFUNCTION => function ($ch, string $line) use (&$headers): int {
                $parts = explode(':', $line, 2);
                if (count($parts) === 2) {
                    $headers[strtolower(trim($parts[0]))] = trim($parts[1]);
                }
                return strlen($line);
            },
        ]);
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            throw new DateFirmeException('network_error', 'Nu s-a putut contacta API-ul: ' . $curlError);
        }
        if (isset($headers['x-quota-remaining'])) {
            $this->remaining = (int) $headers['x-quota-remaining'];
        }
        $data = json_decode((string) $body, true);
        if (!is_array($data)) {
            throw new DateFirmeException('network_error', 'Răspuns neașteptat de la API (HTTP ' . $status . ').', $status);
        }
        if ($status !== 200) {
            throw new DateFirmeException((string) ($data['error'] ?? 'http_' . $status), (string) ($data['message'] ?? 'HTTP ' . $status), $status);
        }
        return $data;
    }

    public function remainingThisMonth(): ?int
    {
        return $this->remaining;
    }
}
