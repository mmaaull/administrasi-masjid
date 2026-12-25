<?php

namespace App\Support;

final class AuditRedactor
{
    public static function redact(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }
        $result = [];
        foreach ($value as $key => $item) {
            $result[$key] = is_string($key) && preg_match('/password|token|secret|credential|authorization|api[_-]?key|account_number/i', $key)
                ? '[DIRAHASIAKAN]' : self::redact($item);
        }

        return $result;
    }
}
