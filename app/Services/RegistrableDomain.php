<?php

namespace App\Services;

use App\Models\RedirectDomain;

class RegistrableDomain
{
    private static ?array $rules = null;

    public static function fromHost(string $host): ?string
    {
        $host = RedirectDomain::normalizeHostname($host);
        if ($host === null) {
            return null;
        }

        $rules = self::$rules ??= self::loadRules();
        $labels = explode('.', $host);
        $suffixLength = 1;
        $suffix = '';
        foreach (array_reverse($labels) as $index => $label) {
            $length = $index + 1;
            if ($suffix !== '' && isset($rules['*.'.$suffix])) {
                $suffixLength = $length;
            }
            $suffix = $suffix === '' ? $label : $label.'.'.$suffix;
            if (isset($rules['!'.$suffix])) {
                $suffixLength = $length - 1;
                break;
            }
            if (isset($rules[$suffix])) {
                $suffixLength = $length;
            }
        }

        return count($labels) > $suffixLength
            ? implode('.', array_slice($labels, -($suffixLength + 1)))
            : null;
    }

    private static function loadRules(): array
    {
        $rules = [];
        foreach (file(resource_path('public_suffix_list.dat'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            if (str_starts_with($line, '//')) {
                continue;
            }

            $rule = strtok($line, " \t");
            if ($rule === false) {
                continue;
            }
            if (preg_match('/[^\x00-\x7F]/', $rule)) {
                $suffix = ltrim($rule, '!*.');
                $ascii = idn_to_ascii($suffix, IDNA_NONTRANSITIONAL_TO_ASCII, INTL_IDNA_VARIANT_UTS46);
                if ($ascii === false) {
                    continue;
                }
                $rule = substr($rule, 0, strlen($rule) - strlen($suffix)).$ascii;
            }
            $rules[$rule] = true;
        }

        return $rules;
    }
}
