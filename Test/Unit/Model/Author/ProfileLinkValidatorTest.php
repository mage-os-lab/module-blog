<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\Model\Author;

use Magento\Framework\Exception\InputException;
use MageOS\Blog\Model\Author;
use MageOS\Blog\Model\Author\ProfileLinkValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ProfileLinkValidatorTest extends TestCase
{
    /**
     * @dataProvider accepted
     */
    #[Test]
    #[DataProvider('accepted')]
    #[DoesNotPerformAssertions]
    public function a_full_address_or_nothing_is_accepted(?string $value): void
    {
        foreach (['twitter', 'linkedin', 'website'] as $field) {
            $this->validate([$field => $value]);
        }
    }

    /**
     * @return array<string, array{?string}>
     */
    public static function accepted(): array
    {
        return [
            'not set' => [null],
            'empty' => [''],
            'path' => ['https://x.com/jane'],
            'name only' => ['https://example.com'],
            'query and anchor' => ['https://example.com?a=1&b=2#top'],
            'port' => ['https://example.com:8443/'],
            'capitals' => ['HTTPS://Example.com/'],
            'accents' => ['https://müller.de/über'],
        ];
    }

    /**
     * @dataProvider refused
     */
    #[Test]
    #[DataProvider('refused')]
    public function anything_else_is_refused_in_every_field(string $value): void
    {
        foreach (['twitter' => 'Twitter', 'linkedin' => 'LinkedIn', 'website' => 'Website'] as $field => $label) {
            try {
                $this->validate([$field => $value]);
                self::fail($label);
            } catch (InputException $e) {
                self::assertStringStartsWith('"' . $label . '" must be a full address', $e->getMessage());
            }
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function refused(): array
    {
        return [
            'handle' => ['@jane'],
            'no scheme' => ['example.com/jane'],
            'http' => ['http://example.com'],
            'script' => ['javascript:alert(1)//https://example.com'],
            'two slashes' => ['//example.com'],
            'scheme only' => ['https://'],
            'no dot' => ['https://jane'],
            'empty part' => ['https://example..com'],
            'space in it' => ['https://example.com/jane doe'],
            'line break at the end' => ["https://example.com/\n"],
            'blank' => [' '],
            'broken text' => ["https://example.com/\xff"],
        ];
    }

    #[Test]
    #[DoesNotPerformAssertions]
    public function a_value_that_is_stored_already_is_accepted(): void
    {
        $this->validate(['twitter' => '@jane'], ['twitter' => '@jane']);
    }

    #[Test]
    public function another_wrong_value_is_refused_also_when_a_wrong_one_is_stored(): void
    {
        $this->expectException(InputException::class);

        $this->validate(['twitter' => '@janedoe'], ['twitter' => '@jane']);
    }

    /**
     * @param array<string, ?string> $data
     * @param array<string, ?string> $stored
     */
    private function validate(array $data, array $stored = []): void
    {
        $author = $this->createStub(Author::class);
        $author->method('getData')->willReturnCallback(static fn (string $key): ?string => $data[$key] ?? null);
        $author->method('getOrigData')->willReturnCallback(static fn (string $key): ?string => $stored[$key] ?? null);

        (new ProfileLinkValidator())->validate($author);
    }
}
