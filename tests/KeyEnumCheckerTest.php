<?php

declare(strict_types=1);

namespace JsonValidator\Tests;

use DI\DependencyException;
use DI\NotFoundException;
use JsonValidator\Exception\EntryEmptyException;
use JsonValidator\Exception\EntryMissingException;
use JsonValidator\Exception\JsonPayloadValidatorUnmanagedException;
use JsonValidator\Exception\ValueNotAStringException;
use JsonValidator\Exception\ValueNotInListException;
use JsonValidator\Service\KeyEnumChecker;
use JsonValidator\UseCase\CheckKeyPresence;
use PHPUnit\Framework\Attributes\DataProvider;

class KeyEnumCheckerTest extends CustomTestCase
{
    private KeyEnumChecker $sut;

    /**
     * @throws DependencyException
     * @throws NotFoundException
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->sut = new KeyEnumChecker(
            $this->diContainer->get(CheckKeyPresence::class)
        );
    }

    public static function shouldPassValidationDataProvider(): array
    {
        $key = 'myKey';
        $validValues1 = ["1", "2", "3"];
        $validValues2 = ['a', 'b', 'c'];

        $variable = [true, false];

        $variableTests = [];

        foreach ($variable as $v) {
            $variableTests[] = [$key, [$key => '2'], $validValues1, $v];
            $variableTests[] = [$key, [$key => 'a'], $validValues2, $v];
        }

        return $variableTests;
    }

    /**
     * @throws EntryEmptyException
     * @throws EntryMissingException
     * @throws ValueNotInListException
     * @throws JsonPayloadValidatorUnmanagedException
     * @throws ValueNotAStringException
     */
    #[DataProvider('shouldPassValidationDataProvider')]
    public function testShouldPassValidation(string $key, array $payload, array $validValues, bool $required): void
    {
        $this->sut->isEnum($key, $payload, $validValues, $required);
        $this->expectNotToPerformAssertions();
    }

    public static function shouldFailValidationDataProvider(): array
    {
        $key = 'myKey';
        $validValues2 = ['a', 'b', 'c'];
        $m7 = "The key 'myKey' can only be one of the following: [a | b | c], but it is 'A'";

        $variableTests = [];

        $variables = [true, false];

        foreach ($variables as $v) {
            // Case-sensitive
            $variableTests[] = [$key, [$key => "A"], $validValues2, $v, ValueNotInListException::class, $m7];
        }

        return $variableTests;
    }

    /**
     * @throws EntryEmptyException
     * @throws EntryMissingException
     * @throws ValueNotInListException
     * @throws JsonPayloadValidatorUnmanagedException
     * @throws ValueNotAStringException
     */
    #[DataProvider('shouldFailValidationDataProvider')]
    public function testShouldFailValidation(
        string $key,
        array $payload,
        array $validValues,
        bool $required,
        string $expectedException,
        string $expectedMessage
    ): void {
        $this->expectException($expectedException);
        $this->expectExceptionMessage($expectedMessage);
        $this->sut->isEnum($key, $payload, $validValues, $required);
    }

    public static function shouldFailIfEnumNotStringBasedLabelsDataProvider(): array
    {
        $variableTests = [];
        $key = 'myKey';
        $exceptionClass = JsonPayloadValidatorUnmanagedException::class;
        $exceptionMsg001 = "Incorrect enum definition: only string labels are allowed";
        $exceptionMsg002 = "Enum not properly configured: no tag list provided";
        $exceptionMsg003 = "Enum not properly configured: repeated tags";
        $exceptionMsg004 = "Enum not properly configured: null tags";
        $exceptionMsg005 = "Incorrect enum definition: tags with leading or trailing spaces: ' a'";
        $exceptionMsg006 = "Incorrect enum definition: tags with leading or trailing spaces: 'a '";
        $exceptionMsg007 = "Incorrect enum definition: tags with leading or trailing spaces: ' a '";
        $exceptionMsg008 = "Incorrect enum definition: tags with leading or trailing spaces: '    a     '";

        $payload = ['myKey' => "A"];

        $variables = [true, false];

        $tagList001 = [1, 2, 3];
        $tagList002 = ["A", 3, "b", 3.33, true, false];
        $tagList003 = [1.1, 2.2];
        $tagList004 = [true, false];
        $tagList005 = [[]];

        $tagList006 = [];

        $tagList007 = ["a", "a", "b"];

        $tagList008 = ["a", "b", null, "c"];

        $tagList009 = [" a", "b"];
        $tagList010 = ["a ", "b"];
        $tagList011 = [" a ", "b"];
        $tagList012 = ["    a     ", "b"];

        foreach ($variables as $v) {
            $variableTests[] = [$key, $payload, $tagList001, $v, $exceptionClass, $exceptionMsg001];
            $variableTests[] = [$key, $payload, $tagList002, $v, $exceptionClass, $exceptionMsg001];
            $variableTests[] = [$key, $payload, $tagList003, $v, $exceptionClass, $exceptionMsg001];
            $variableTests[] = [$key, $payload, $tagList004, $v, $exceptionClass, $exceptionMsg001];
            $variableTests[] = [$key, $payload, $tagList005, $v, $exceptionClass, $exceptionMsg001];
            $variableTests[] = [$key, $payload, $tagList006, $v, $exceptionClass, $exceptionMsg002];
            $variableTests[] = [$key, $payload, $tagList007, $v, $exceptionClass, $exceptionMsg003];
            $variableTests[] = [$key, $payload, $tagList008, $v, $exceptionClass, $exceptionMsg004];
            $variableTests[] = [$key, $payload, $tagList009, $v, $exceptionClass, $exceptionMsg005];
            $variableTests[] = [$key, $payload, $tagList010, $v, $exceptionClass, $exceptionMsg006];
            $variableTests[] = [$key, $payload, $tagList011, $v, $exceptionClass, $exceptionMsg007];
            $variableTests[] = [$key, $payload, $tagList012, $v, $exceptionClass, $exceptionMsg008];
        }

        return $variableTests;
    }

    /**
     * @throws EntryEmptyException
     * @throws EntryMissingException
     * @throws JsonPayloadValidatorUnmanagedException
     * @throws ValueNotInListException
     * @throws ValueNotAStringException
     */
    #[DataProvider('shouldFailIfEnumNotStringBasedLabelsDataProvider')]
    public function testShouldFailIfEnumNotStringBasedLabels(
        string $key,
        array $payload,
        array $tagList,
        bool $required,
        string $expectedException,
        string $expectedMessage
    ): void {
        $this->expectException($expectedException);
        $this->expectExceptionMessage($expectedMessage);
        $this->sut->isEnum($key, $payload, $tagList, $required);
    }

    /**
     * @throws EntryEmptyException
     * @throws EntryMissingException
     * @throws JsonPayloadValidatorUnmanagedException
     * @throws ValueNotAStringException
     * @throws ValueNotInListException
     */
    public function testSanityCheckWithImplicitTypeCoercionRequiredKey(): void
    {
        $this->expectException(ValueNotAStringException::class);
        $this->expectExceptionMessage("The entry 'myKey' is not a string");
        $this->sut->isEnum('myKey', ['myKey' => 1], ["1", "2"]);
    }

    /**
     * @throws EntryEmptyException
     * @throws EntryMissingException
     * @throws JsonPayloadValidatorUnmanagedException
     * @throws ValueNotAStringException
     * @throws ValueNotInListException
     */
    public function testSanityCheckWithImplicitTypeCoercionOptionalKey(): void
    {
        $this->expectException(ValueNotAStringException::class);
        $this->expectExceptionMessage("The entry 'myKey' is not a string");
        $this->sut->isEnum('myKey', ['myKey' => 1], ["1", "2"], false);
    }

    /**
     * @throws EntryEmptyException
     * @throws EntryMissingException
     * @throws JsonPayloadValidatorUnmanagedException
     * @throws ValueNotAStringException
     * @throws ValueNotInListException
     */
    public function testExtractsRequiredKey(): void
    {
        $actual = $this
            ->sut
            ->extractRequiredEnumLabel(
                'myKey',
                ['myKey' => "option2"],
                ["option1", "option2", "option3"]
            );

        $this->assertEquals("option2", $actual);
    }

    public static function extractOptionalKeyDataProvider(): array
    {
        $validOptions = ["option1", "option2", "option3"];

        return [
            ['myKey', ['myKey' => null], $validOptions, null],
            ['myKey', [], $validOptions, null],
            ['myKey', ['myKey' => "option2"], $validOptions, "option2"]
        ];
    }

    /**
     * @throws EntryEmptyException
     * @throws EntryMissingException
     * @throws JsonPayloadValidatorUnmanagedException
     * @throws ValueNotAStringException
     * @throws ValueNotInListException
     */
    #[DataProvider("extractOptionalKeyDataProvider")]
    public function testExtractOptionalKey(
        string $key,
        array $payload,
        array $tagList,
        ?string $expectedValues
    ): void {
        $actual = $this
            ->sut
            ->extractOptionalEnumLabel(
                $key,
                $payload,
                $tagList
            );

        $this->assertSame($expectedValues, $actual);
    }
}
