<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\Model\Resolver;

use Magento\Framework\GraphQl\Query\Uid;
use MageOS\Blog\Model\Resolver\UidCodec;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class UidCodecTest extends TestCase
{
    #[Test]
    public function the_same_key_has_a_distinct_id_for_each_type(): void
    {
        $codec = $this->codec();
        $post = $codec->encode(UidCodec::POST, 42);
        self::assertSame(base64_encode('blogpost/42'), $post);
        self::assertNull($codec->decode(UidCodec::CATEGORY, $post));
        self::assertNull($codec->decode(UidCodec::POST, 'NDI='));
    }

    #[Test]
    #[DataProvider('valid_ids')]
    public function it_round_trips_valid_ids(int $id): void
    {
        foreach (UidCodec::REWRITE_TYPES as $type) {
            self::assertSame($id, $this->codec()->decode($type, $this->codec()->encode($type, $id)));
        }
    }

    /**
     * @return array<string, array{int}>
     */
    public static function valid_ids(): array
    {
        return [
            'one' => [1],
            'two digits' => [42],
            'large' => [123456789],
            'int32 max' => [2147483647],
            'above signed int32' => [2147483648],
            'unsigned int32 max' => [4294967295],
        ];
    }

    #[Test]
    #[DataProvider('invalid_uids')]
    public function it_returns_null_for_anything_that_is_not_a_canonical_uid_of_a_positive_int(string $uid): void
    {
        self::assertNull($this->codec()->decode(UidCodec::POST, $uid));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalid_uids(): array
    {
        return [
            'empty' => [''],
            'not base64' => ['!!!'],
            'plain number' => ['42'],
            'malformed base64 chars' => ['NDI$'],
            'missing padding' => ['NDI'],
            'extra padding' => ['NDI=='],
            'padding in the middle' => ['ND=I'],
            'url safe alphabet' => ['Pz8_'],
            'leading space' => [' NDI='],
            'trailing space' => ['NDI= '],
            'trailing newline' => ["NDI=\n"],
            'inner whitespace' => ['ND I='],
            'non numeric' => [base64_encode('blogpost/abc')],
            'zero' => [base64_encode('blogpost/0')],
            'negative' => [base64_encode('blogpost/-5')],
            'decimal' => [base64_encode('blogpost/4.2')],
            'exponent' => [base64_encode('blogpost/1e3')],
            'leading zero' => [base64_encode('blogpost/042')],
            'leading plus' => [base64_encode('blogpost/+42')],
            'padded with spaces' => [base64_encode('blogpost/ 42')],
            'hex' => [base64_encode('blogpost/0x2A')],
            'above unsigned int32' => [base64_encode('blogpost/4294967296')],
            'huge number' => [base64_encode('blogpost/99999999999999999999999999')],
            'huge input' => [str_repeat('QQ==', 100000)],
            'huge digits' => [base64_encode(str_repeat('9', 100000))],
            'nul byte' => [base64_encode("blogpost/4\0")],
            'binary' => [base64_encode("blogpost/\xff\xfe")],
        ];
    }

    private function codec(): UidCodec
    {
        return new UidCodec(new Uid());
    }
}
