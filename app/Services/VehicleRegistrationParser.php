<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Str;

class VehicleRegistrationParser
{
    /** @var array<string, list<string>> */
    private const DOCUMENT_FIELDS = [
        'or_document' => ['or_number'],
        'cr_document' => ['cr_number', 'registration_issue_date', 'engine_number', 'chassis_number'],
        'insurance_document' => ['insurance_provider', 'insurance_policy_number', 'insurance_issue_date', 'insurance_expiry_date'],
    ];

    /**
     * @param  array{text?: string, lines?: list<string>, key_values?: list<array{key?: string, value?: string}>}  $payload
     * @return array{
     *     fields: array<string, string|null>,
     *     filled: list<string>,
     *     missing: list<string>
     * }
     */
    public static function parse(string $documentType, array $payload): array
    {
        $targets = self::DOCUMENT_FIELDS[$documentType] ?? [];
        $text = self::buildCorpus($payload);

        $extracted = match ($documentType) {
            'or_document' => self::parseOr($text, $payload),
            'cr_document' => self::parseCr($text, $payload),
            'insurance_document' => self::parseInsurance($payload),
            default => [],
        };


        $fields = [];
        $filled = [];
        $missing = [];

        foreach ($targets as $field) {
            $value = isset($extracted[$field]) ? trim((string) $extracted[$field]) : null;
            $fields[$field] = $value !== '' ? $value : null;

            if (filled($fields[$field])) {
                $filled[] = $field;
            } else {
                $missing[] = $field;
            }
        }

        // Include auxiliary fields without counting them in filled/missing for the UI
        foreach (['mv_file_number', 'conduction_sticker'] as $auxField) {
            if (isset($extracted[$auxField]) && trim((string) $extracted[$auxField]) !== '') {
                $fields[$auxField] = trim((string) $extracted[$auxField]);
            }
        }

        return compact('fields', 'filled', 'missing');
    }

    /**
     * @param  array{text?: string, lines?: list<string>, key_values?: list<array{key?: string, value?: string}>}  $payload
     */
    private static function buildCorpus(array $payload): string
    {
        $parts = [];

        if (! empty($payload['text'])) {
            $parts[] = (string) $payload['text'];
        }

        foreach ($payload['lines'] ?? [] as $line) {
            $parts[] = (string) $line;
        }

        foreach ($payload['key_values'] ?? [] as $pair) {
            $key = trim((string) ($pair['key'] ?? ''));
            $value = trim((string) ($pair['value'] ?? ''));
            if ($key !== '' || $value !== '') {
                $parts[] = trim("{$key} {$value}");
            }
        }

        return Str::upper(preg_replace('/\s+/u', ' ', implode("\n", $parts)) ?? '');
    }

    /**
     * @param  array{text?: string, lines?: list<string>, key_values?: list<array{key?: string, value?: string}>}  $payload
     * @return array<string, string|null>
     */
    private static function parseOr(string $text, array $payload): array
    {
        $orNumber = self::matchFromKeyValues($payload, ['OR', 'O.R.', 'O.R', 'OR NO', 'OR NUMBER', 'O.R. NO', 'O.R. NUMBER', 'OFFICIAL RECEIPT', 'OFFICIAL RECEIPT NO'], true)
            ?? self::matchPattern($text, [
                '/\b(?:OR|O\.R\.?)\s*(?:NO\.?|NUMBER|#)?\s*[:\-]?\s*(?:[A-Z]+\s+){0,3}([A-Z0-9\-\/\.]*\d[A-Z0-9\-\/\.]*)/',
                '/\bOFFICIAL\s+RECEIPT\s*(?:NO\.?|NUMBER)?\s*[:\-]?\s*(?:[A-Z]+\s+){0,3}([A-Z0-9\-\/\.]*\d[A-Z0-9\-\/\.]*)/',
            ]);

        return [
            'or_number' => self::normalizeRegistrationNumber($orNumber),
        ];
    }

    /**
     * @param  array{text?: string, lines?: list<string>, key_values?: list<array{key?: string, value?: string}>}  $payload
     * @return array<string, string|null>
     */
    private static function parseCr(string $text, array $payload): array
    {
        // Philippine CRs show the registration number as MV FILE NO or CR NO
        $crNumber = self::matchFromKeyValues($payload, ['MV FILE', 'MV FILE NO', 'MV FILE NUMBER', 'CR', 'CR NO', 'CR NUMBER', 'C.R.', 'C.R. NO', 'C.R. NUMBER'], fn($v) => preg_match('/\d/', $v))
            ?? self::matchPattern($text, [
                '/\b(?:MV\s*FILE|CR|C\.R\.?)\s*(?:NO\.?|NUMBER|#)?\s*[:\-]?\s*(?:[A-Z\.]+\s+){0,6}([A-Z0-9\-\/\.]*\d[A-Z0-9\-\/\.]*)/',
            ], fn($v) => preg_match('/\d/', $v));

        $issueDate = self::matchFromKeyValues($payload, ['DATE ISSUED', 'DATE', 'ISSUE DATE', 'REGISTRATION DATE', 'REG DATE', 'REG. DATE'])
            ?? self::matchPattern($text, [
                '/\b(?:DATE\s*ISSUED|ISSUE\s*DATE|REG(?:ISTRATION)?\s*DATE)\s*[:\-]?\s*(?:[A-Z\.]+\s+){0,3}([0-9]{1,2}[\/\-\.][A-Z0-9]{1,9}[\/\-\.][0-9]{2,4})/',
                '/\b(?:DATE\s*ISSUED|ISSUE\s*DATE|REG(?:ISTRATION)?\s*DATE)\s*[:\-]?\s*(?:[A-Z\.]+\s+){0,3}([A-Z]{3,9}\s+[0-9]{1,2},?\s+[0-9]{4})/',
                '/\bDATE\s*[:\-]?\s*(?:[A-Z\.]+\s+){0,3}([0-9]{1,2}[\/\-\.][0-9]{1,2}[\/\-\.][0-9]{2,4})/',
            ]);

        $isNotMvFile = fn($v) => preg_match('/\d/', $v) && !preg_match('/^\d{4}-\d{6,}$/', $v);

        $engine = self::matchFromKeyValues($payload, ['ENGINE', 'ENGINE NO', 'ENGINE NUMBER', 'MOTOR', 'MOTOR NO', 'MOTOR NUMBER'], $isNotMvFile)
            ?? self::matchPattern($text, [
                '/\b(?:ENGINE|MOTOR)\s*(?:NO\.?|NUMBER|#)?\s*[:\-]?\s*(?:[A-Z\.]+\s+){0,6}(?:\d{4}-\d+\s+)?([A-Z0-9\-\/\.]*\d[A-Z0-9\-\/\.]*)/',
            ], $isNotMvFile);

        $chassis = self::matchFromKeyValues($payload, ['CHASSIS', 'CHASSIS NO', 'CHASSIS NUMBER', 'VIN', 'SERIAL', 'SERIAL NO', 'SERIAL NUMBER'], $isNotMvFile)
            ?? self::matchPattern($text, [
                '/\b(?:CHASSIS|VIN)\s*(?:NO\.?|NUMBER|#)?\s*[:\-]?\s*(?:[A-Z\.]+\s+){0,6}(?:\d{4}-\d+\s+)?([A-Z0-9\-\/\.]*\d[A-Z0-9\-\/\.]*)/',
                '/\bSERIAL\s*(?:NO\.?|NUMBER|#)?\s*[:\-]?\s*(?:[A-Z\.]+\s+){0,6}(?:\d{4}-\d+\s+)?([A-Z0-9\-\/\.]*\d[A-Z0-9\-\/\.]*)/',
            ], $isNotMvFile);

        // Fallback: If chassis is still missing, look for any 17-character alphanumeric string (Standard VIN)
        if (!$chassis) {
            if (preg_match('/\b([A-HJ-NPR-Z0-9]{17})\b/', $text, $matches)) {
                $chassis = $matches[1];
            }
        }

        $mvFileNumber = self::matchFromKeyValues($payload, ['MV FILE', 'MV FILE NO', 'MV FILE NUMBER'], fn($v) => preg_match('/\d/', $v))
            ?? self::matchPattern($text, [
                '/\b(?:MV\s*FILE)\s*(?:NO\.?|NUMBER|#)?\s*[:\-]?\s*(?:[A-Z\.]+\s+){0,6}([A-Z0-9\-\/\.]*\d[A-Z0-9\-\/\.]*)/',
            ], fn($v) => preg_match('/\d/', $v));

        $conductionSticker = self::matchFromKeyValues($payload, ['CONDUCTION', 'CONDUCTION STICKER'], fn($v) => preg_match('/\d/', $v))
            ?? self::matchPattern($text, [
                '/\b(?:CONDUCTION)\s*(?:STICKER)?\s*(?:NO\.?|NUMBER|#)?\s*[:\-]?\s*(?:[A-Z\.]+\s+){0,6}([A-Z0-9\-\/\.]*\d[A-Z0-9\-\/\.]*)/',
            ], fn($v) => preg_match('/\d/', $v));

        return [
            'cr_number'               => self::normalizeRegistrationNumber($crNumber),
            'registration_issue_date' => self::normalizeDate($issueDate),
            'engine_number'           => self::normalizeRegistrationNumber($engine),
            'chassis_number'          => self::normalizeRegistrationNumber($chassis),
            'mv_file_number'          => self::normalizeRegistrationNumber($mvFileNumber),
            'conduction_sticker'      => self::normalizeRegistrationNumber($conductionSticker),
        ];
    }

    /** @return array<string, string|null> */
    private static function parseInsurance(array $payload): array
    {
        return [
            'insurance_provider' => self::matchFromKeyValues($payload, ['INSURANCE PROVIDER']),
            'insurance_policy_number' => self::matchFromKeyValues($payload, ['INSURANCE POLICY NUMBER']),
            'insurance_issue_date' => self::normalizeDate(self::matchFromKeyValues($payload, ['INSURANCE ISSUE DATE'])),
            'insurance_expiry_date' => self::normalizeDate(self::matchFromKeyValues($payload, ['INSURANCE EXPIRY DATE'])),
        ];
    }

    /**
     * @param  list<string>  $labels
     * @param  callable|bool  $validator
     */
    private static function matchFromKeyValues(array $payload, array $labels, $validator = false): ?string
    {
        foreach ($payload['key_values'] ?? [] as $pair) {
            $key = Str::upper(trim((string) ($pair['key'] ?? '')));
            $value = trim((string) ($pair['value'] ?? ''));

            if ($key === '' || $value === '') {
                continue;
            }

            if (is_bool($validator) && $validator && !preg_match('/\d/', $value)) {
                continue;
            } elseif (is_callable($validator) && !$validator($value)) {
                continue;
            }

            foreach ($labels as $label) {
                if (Str::contains($key, Str::upper($label))) {
                    return $value;
                }
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $patterns
     * @param  callable|bool  $validator
     */
    private static function matchPattern(string $text, array $patterns, $validator = false): ?string
    {
        foreach ($patterns as $pattern) {
            if (preg_match_all($pattern, $text, $matches)) {
                foreach ($matches[1] as $match) {
                    $val = trim($match);
                    
                    if (is_bool($validator) && $validator && !preg_match('/\d/', $val)) {
                        continue;
                    } elseif (is_callable($validator) && !$validator($val)) {
                        continue;
                    }
                    
                    return $val;
                }
            }
        }

        return null;
    }

    private static function normalizeRegistrationNumber(?string $value): ?string
    {
        if (! filled($value)) {
            return null;
        }

        $normalized = preg_replace('/\s+/u', ' ', trim($value)) ?? trim($value);
        $normalized = preg_replace('/^(?:NO\.?|NUMBER|#)\s*/i', '', $normalized) ?? $normalized;

        return trim($normalized) !== '' ? trim($normalized) : null;
    }

    private static function normalizeDate(?string $value): ?string
    {
        if (! filled($value)) {
            return null;
        }

        $value = trim(str_replace(['.', ','], ['/', ''], $value));

        $formats = [
            'm/d/Y', 'n/j/Y', 'm-d-Y', 'd/m/Y', 'j/n/Y', 'd-m-Y',
            'M j Y', 'M j/ Y', 'F j Y', 'F j/ Y', 'Y-m-d',
        ];

        foreach ($formats as $format) {
            try {
                return Carbon::createFromFormat($format, $value)->format('Y-m-d');
            } catch (\Throwable) {
                // try next format
            }
        }

        try {
            return Carbon::parse($value)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }
}
