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
    public function isEnum(string $key, array $payload, array $validValues, bool $required = true): self
    {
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

        $this->checkTags($validValues);

        $this->checkPropertyPresence->required($key, $payload);


        if (!is_string($value)) {
            throw ValueNotAStringException::constructForStandardMessage($key);
        }

        if (!in_array($value, $validValues, true)) {
            throw ValueNotInListException::constructForList($key, $validValues, $value);
        }

        return $this;
    }

    /**
     * @throws JsonPayloadValidatorUnmanagedException
     */
    private function checkTags(array $listValues): void
    {
        $countOriginal = count($listValues);

        if ($countOriginal === 0) {
            throw new JsonPayloadValidatorUnmanagedException(
                "Enum not properly configured: no tag list provided"
            );
        }

        $uniqueTags = array_values(array_unique($listValues));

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
    public function extractRequiredEnumLabel(string $key, array $payload, array $validValues): string
    {
        $this->isEnum($key, $payload, $validValues);

        return $payload[$key];
    }

    /**
     * @throws EntryEmptyException
     * @throws EntryMissingException
     * @throws JsonPayloadValidatorUnmanagedException
     * @throws ValueNotAStringException
     * @throws ValueNotInListException
     */
    public function extractOptionalEnumLabel(string $key, array $payload, array $validValues): ?string
    {
        $this->isEnum($key, $payload, $validValues, false);

        $value = $payload[$key] ?? null;

        return $value ?? null;
    }
}
