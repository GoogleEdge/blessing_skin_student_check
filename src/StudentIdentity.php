<?php

declare(strict_types=1);

namespace GoogleEdge\StudentCheck;

class StudentIdentity
{
    public const MAX_NAME_LENGTH = 64;

    /**
     * Validate and normalize the three values stored in an identity record.
     *
     * @param array<string, mixed> $input
     * @return array{data: array<string, string>|null, error: string|null}
     */
    public static function validate(array $input): array
    {
        $realName = self::normalize($input['real_name'] ?? null);
        if (
            $realName === null
            || $realName === ''
            || mb_strlen($realName, 'UTF-8') > self::MAX_NAME_LENGTH
        ) {
            return ['data' => null, 'error' => 'name'];
        }

        $classCode = self::normalize($input['class_code'] ?? null);
        if ($classCode === null || preg_match('/^[1-9][0-9]{2}$/D', $classCode) !== 1) {
            return ['data' => null, 'error' => 'class'];
        }

        $seatNumber = self::normalize($input['seat_number'] ?? null);
        if ($seatNumber === null || preg_match('/^[1-9][0-9]{0,2}$/D', $seatNumber) !== 1) {
            return ['data' => null, 'error' => 'seat'];
        }

        return [
            'data' => [
                'real_name' => $realName,
                'class_code' => $classCode,
                'seat_number' => $seatNumber,
            ],
            'error' => null,
        ];
    }

    public static function normalize($value): ?string
    {
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
            return null;
        }

        $trimmed = preg_replace('/^[\s\p{Z}]+|[\s\p{Z}]+$/u', '', $value);

        return is_string($trimmed) ? $trimmed : null;
    }
}
