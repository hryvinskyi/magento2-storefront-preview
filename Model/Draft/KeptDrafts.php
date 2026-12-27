<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Model\Draft;

use Hryvinskyi\StorefrontPreview\Api\Exception\DraftNotKeptException;
use Hryvinskyi\StorefrontPreview\Api\KeptDraftsInterface;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\Math\Random;
use Magento\Framework\Serialize\Serializer\Json;

/**
 * Drafts in the application cache, each under a token nobody can guess
 *
 * An entry holds the subject it was kept for beside the text, so a token is read for that subject alone. A newer draft
 * is stored before the one it replaces is removed: whatever fails, the editor holds one token that reads.
 */
class KeptDrafts implements KeptDraftsInterface
{
    private const CACHE_TAG = 'STOREFRONT_PREVIEW';
    private const KEY_PREFIX = 'STOREFRONT_PREVIEW_';
    private const LIFETIME = 900;
    private const TOKEN_LENGTH = 64;
    private const TOKEN_CHARACTERS = Random::CHARS_DIGITS . 'abcdef';
    private const TOKEN = '/^[0-9a-f]{64}$/D';

    /**
     * @param CacheInterface $cache
     * @param Json $json
     * @param Random $random
     */
    public function __construct(
        private readonly CacheInterface $cache,
        private readonly Json $json,
        private readonly Random $random
    ) {
    }

    /**
     * @inheritDoc
     */
    public function keep(string $subjectType, int $subjectId, string $text, ?string $replacing = null): string
    {
        $token = $this->random->getRandomString(self::TOKEN_LENGTH, self::TOKEN_CHARACTERS);
        $entry = (string)$this->json->serialize(['type' => $subjectType, 'id' => $subjectId, 'text' => $text]);
        if (!$this->cache->save($entry, self::KEY_PREFIX . $token, [self::CACHE_TAG], self::LIFETIME)) {
            throw new DraftNotKeptException('Could not store the preview draft.');
        }
        if ($replacing === null || $this->textOf($subjectType, $subjectId, $replacing) === null) {
            return $token;
        }
        if (!$this->cache->remove(self::KEY_PREFIX . $replacing)
            && $this->textOf($subjectType, $subjectId, $replacing) !== null
        ) {
            $this->cache->remove(self::KEY_PREFIX . $token);
            throw new DraftNotKeptException('Could not replace the preview draft.');
        }

        return $token;
    }

    /**
     * @inheritDoc
     *
     * @phpstan-impure an entry disappears by itself
     */
    public function textOf(string $subjectType, int $subjectId, string $token): ?string
    {
        if (preg_match(self::TOKEN, $token) !== 1) {
            return null;
        }
        try {
            $entry = $this->json->unserialize((string)$this->cache->load(self::KEY_PREFIX . $token));
        } catch (\InvalidArgumentException) {
            return null;
        }
        if (!is_array($entry) || ($entry['type'] ?? null) !== $subjectType || ($entry['id'] ?? null) !== $subjectId) {
            return null;
        }
        $text = $entry['text'] ?? null;

        return is_string($text) ? $text : null;
    }
}
