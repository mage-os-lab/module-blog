<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Resolver;

use Magento\Framework\GraphQl\Query\Uid;

/**
 * Encodes and decodes the opaque uid the blog GraphQL types expose.
 *
 * The uid on the type returned by route and entity_uid on urlResolver both use Magento's
 * base64 encoding of the numeric ID.
 *
 * Unlike core, decode() never throws: a core-style "Value of uid is incorrect" error would tell a
 * visitor that a uid is malformed rather than merely unknown. Callers treat null exactly like an
 * id that does not exist.
 */
class UidCodec
{
    // All four blog primary keys are INT UNSIGNED. The legacy GraphQL Int is narrower.
    private const MAX_ID = 4294967295;

    public function __construct(private readonly Uid $uid)
    {
    }

    public function encode(int $id): string
    {
        return $this->uid->encode((string) $id);
    }

    /**
     * @return int|null The positive id, or null when the uid is not exactly what encode() produces
     */
    public function decode(string $uid): ?int
    {
        // An unsigned 32-bit id encodes to at most 16 characters.
        if ($uid === '' || \strlen($uid) > 16 || !$this->uid->isValidBase64($uid)) {
            return null;
        }

        $decoded = (string) $this->uid->decode($uid);

        if (preg_match('/\A[1-9][0-9]{0,9}\z/', $decoded) !== 1) {
            return null;
        }

        $id = (int) $decoded;

        return $id <= self::MAX_ID ? $id : null;
    }
}
