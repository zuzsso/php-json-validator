<?php

declare(strict_types=1);

namespace JsonValidator\UseCase;

use JsonValidator\Exception\EntryEmptyException;
use JsonValidator\Exception\EntryMissingException;
use JsonValidator\Exception\JsonPayloadValidatorUnmanagedException;
use JsonValidator\Exception\ValueNotAStringException;
use JsonValidator\Exception\ValueNotInListException;

interface CheckKeyEnum
{
    /**
     * @throws JsonPayloadValidatorUnmanagedException
     * @throws ValueNotAStringException
     * @throws ValueNotInListException
     * @throws EntryEmptyException
     * @throws EntryMissingException
     */
    public function isEnum(
        string $key,
        array $payload,
        array $validValues,
        bool $required = true,
        bool $caseSensitive = true
    ): self;

    public function extractRequiredEnumLabel(
        string $key,
        array $payload,
        array $validValues,
        bool $caseSensitive = true
    ): string;

    public function extractOptionalEnumLabel(
        string $key,
        array $payload,
        array $validValues,
        bool $caseSensitive = true
    ): ?string;
}
