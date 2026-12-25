<?php

declare(strict_types=1);

namespace JsonValidator\Service;

use JsonValidator\Exception\EntryEmptyException;
use JsonValidator\Exception\EntryMissingException;
use JsonValidator\Exception\ValueNotAStringException;
use JsonValidator\Exception\EntryForbiddenException;
use JsonValidator\Exception\JsonPayloadValidatorUnmanagedException;
use JsonValidator\Exception\ValueNotInListException;
use JsonValidator\UseCase\CheckKeyEnum;
use JsonValidator\UseCase\CheckKeyPresence;

class KeyEnumChecker extends AbstractJsonChecker implements CheckKeyEnum
{
    private CheckKeyPresence $checkPropertyPresence;

    public function __construct(
        CheckKeyPresence $checkPropertyPresence
    ) {
        $this->checkPropertyPresence = $checkPropertyPresence;
    }

    /**
     * @inheritDoc
     */
    public function isEnum(
        string $key,
        array $payload,
        array $validValues,
        bool $required = true,
        bool $caseSensitive = true
    ): self {
        if (!$required) {
            try {
                $this->checkPropertyPresence->forbidden($key, $payload);
                // The property does not exist in the payload, but is not required anyway, so return
                return $this;
            } catch (EntryForbiddenException) {
                // The property exists in the payload, so validate it
            }
        }

        // The property exists, but can be set to null. This should be OK if it is not required:
        $value = $payload[$key] ?? null;

        if (($value === null) && (!$required)) {
            return $this;
        }

        $this->checkTags($validValues, $caseSensitive);

        $this->checkPropertyPresence->required($key, $payload);

        if (!is_string($value)) {
            throw ValueNotAStringException::constructForStandardMessage($key);
        }

        $deferredValidValues = $validValues;
        $deferredValue = $value;

        if (!$caseSensitive) {
            $deferredValue = strtolower($deferredValue);
            $deferredValidValues = array_values(array_unique($deferredValidValues, SORT_STRING | SORT_FLAG_CASE));

            $deferredValidValues = array_map(static function (string $value): string {
                return strtolower(trim($value));
            }, $deferredValidValues);
        }

        if (!in_array($deferredValue, $deferredValidValues, true)) {
            throw ValueNotInListException::constructForList($key, $deferredValidValues, $value);
        }

        return $this;
    }

    /**
     * @throws JsonPayloadValidatorUnmanagedException
     */
    private function checkTags(array $listValues, bool $caseSensitive): void
    {
        $countOriginal = count($listValues);

        if ($countOriginal === 0) {
            throw new JsonPayloadValidatorUnmanagedException(
                "Enum not properly configured: no tag list provided"
            );
        }

        if ($caseSensitive) {
            $uniqueTags = array_values(array_unique($listValues));
        } else {
            $uniqueTags = array_values(array_unique($listValues, SORT_STRING | SORT_FLAG_CASE));
        }

        $countDeduplicated = count($uniqueTags);

        if ($countDeduplicated !== $countOriginal) {
            throw new JsonPayloadValidatorUnmanagedException("Enum not properly configured: repeated tags");
        }

        foreach ($listValues as $value) {
            if (is_null($value)) {
                throw new JsonPayloadValidatorUnmanagedException("Enum not properly configured: null tags");
            }

            if (!is_string($value)) {
                throw new JsonPayloadValidatorUnmanagedException(
                    "Incorrect enum definition: only string labels are allowed"
                );
            }

            $aux = trim($value);

            if ($aux !== $value) {
                throw new JsonPayloadValidatorUnmanagedException(
                    "Incorrect enum definition: tags with leading or trailing spaces: '$value'"
                );
            }
        }
    }

    /**
     * @throws JsonPayloadValidatorUnmanagedException
     * @throws ValueNotAStringException
     * @throws ValueNotInListException
     * @throws EntryEmptyException
     * @throws EntryMissingException
     */
    public function extractRequiredEnumLabel(
        string $key,
        array $payload,
        array $validValues,
        bool $caseSensitive = true
    ): string {
        $this->isEnum($key, $payload, $validValues, true, $caseSensitive);

        return $payload[$key];
    }

    /**
     * @throws EntryEmptyException
     * @throws EntryMissingException
     * @throws JsonPayloadValidatorUnmanagedException
     * @throws ValueNotAStringException
     * @throws ValueNotInListException
     */
    public function extractOptionalEnumLabel(
        string $key,
        array $payload,
        array $validValues,
        bool $caseSensitive = true
    ): ?string {
        $this->isEnum($key, $payload, $validValues, false, $caseSensitive);

        $value = $payload[$key] ?? null;

        return $value ?? null;
    }
}
