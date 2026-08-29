<?php

declare(strict_types=1);

namespace GoogleEdge\StudentCheck;

use Blessing\Rejection;
use Illuminate\Http\Request;

class RegistrationFilter
{
    public const DEFAULT_MOTTO = '明德厚学笃行致远';

    private const MAX_NAME_LENGTH = 64;

    private Request $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    /**
     * Reject a registration unless the required student fields are valid.
     *
     * The filter runs before Blessing Skin creates the User model, so it is
     * also the security boundary for clients that do not use our JavaScript.
     *
     * @param mixed $can the value returned by earlier can_register filters
     *
     * @return mixed
     */
    public function filter($can)
    {
        if ($can instanceof Rejection) {
            return $can;
        }

        $motto = $this->inputString('student_motto');
        if ($motto === null || !$this->containsRequiredMottoCharacters($motto)) {
            return $this->reject('messages.motto');
        }

        $classCode = $this->inputString('class_code');
        if ($classCode === null || preg_match('/^[1-9][0-9]{2}$/D', $classCode) !== 1) {
            return $this->reject('messages.class');
        }

        $seatNumber = $this->inputString('seat_number');
        if ($seatNumber === null || preg_match('/^[1-9][0-9]{0,2}$/D', $seatNumber) !== 1) {
            return $this->reject('messages.seat');
        }

        $realName = $this->inputString('real_name');
        if (
            $realName === null
            || $realName === ''
            || mb_strlen($realName, 'UTF-8') > self::MAX_NAME_LENGTH
        ) {
            return $this->reject('messages.name');
        }

        $noticeValue = $this->request->input('qq_notice_char');
        if ($noticeValue === null || $noticeValue === '') {
            return $can;
        }

        if (!is_string($noticeValue) || !mb_check_encoding($noticeValue, 'UTF-8')) {
            return $this->reject('messages.qq');
        }

        $noticeChar = $this->trimUnicode($noticeValue);
        if ($noticeChar === '' || mb_strlen($noticeChar, 'UTF-8') !== 1) {
            return $this->reject('messages.qq');
        }

        $expected = option('student_check_qq_notice_char', '');
        if (!is_string($expected) || !mb_check_encoding($expected, 'UTF-8')) {
            return $this->reject('messages.qq');
        }

        $expected = $this->trimUnicode($expected);
        if (
            $expected === ''
            || mb_strlen($expected, 'UTF-8') !== 1
            || $noticeChar !== $expected
        ) {
            return $this->reject('messages.qq');
        }

        return $can;
    }

    private function reject(string $key): Rejection
    {
        return new Rejection(trans('GoogleEdge\\StudentCheck::'.$key));
    }

    private function inputString(string $key): ?string
    {
        $value = $this->request->input($key);
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
            return null;
        }

        return $this->trimUnicode($value);
    }

    private function containsRequiredMottoCharacters(string $value): bool
    {
        $normalizedValue = $this->normalizeText($value);
        if ($normalizedValue === '') {
            return false;
        }

        foreach ($this->requiredMottoCharacters() as $character) {
            if (mb_strpos($normalizedValue, $character, 0, 'UTF-8') === false) {
                return false;
            }
        }

        return true;
    }

    /**
     * Return the configured motto as unique, non-punctuation Unicode chars.
     * An unusable setting falls back to the required default motto.
     */
    private function requiredMottoCharacters(): array
    {
        $configured = option('student_check_motto', self::DEFAULT_MOTTO);
        if (!is_string($configured) || !mb_check_encoding($configured, 'UTF-8')) {
            $configured = self::DEFAULT_MOTTO;
        }

        $characters = $this->characters($this->normalizeText($configured));

        return $characters ?: $this->characters(self::DEFAULT_MOTTO);
    }

    private function normalizeText(string $value): string
    {
        $normalized = preg_replace('/[\s\p{Z}\p{P}\p{S}]+/u', '', $value);

        return is_string($normalized) ? $normalized : '';
    }

    private function trimUnicode(string $value): string
    {
        $trimmed = preg_replace('/^[\s\p{Z}]+|[\s\p{Z}]+$/u', '', $value);

        return is_string($trimmed) ? $trimmed : '';
    }

    private function characters(string $value): array
    {
        $characters = [];
        $length = mb_strlen($value, 'UTF-8');

        for ($index = 0; $index < $length; $index++) {
            $character = mb_substr($value, $index, 1, 'UTF-8');
            if ($character !== '' && !in_array($character, $characters, true)) {
                $characters[] = $character;
            }
        }

        return $characters;
    }
}
