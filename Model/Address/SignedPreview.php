<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Model\Address;

use Hryvinskyi\StorefrontPreview\Api\Data\PreviewVisitInterface;
use Hryvinskyi\StorefrontPreview\Api\Data\SignedPreviewInterface;

/**
 * What a signed address asks for, immutable
 *
 * Its values arrive through withPreview(), which answers a filled copy, so a generated factory is never handed a null
 * or the consumer's facts, whose names it could take for wiring of its own.
 */
class SignedPreview implements SignedPreviewInterface
{
    /**
     * @var int
     */
    private int $subjectId = 0;

    /**
     * @var int
     */
    private int $storeId = 0;

    /**
     * @var string
     */
    private string $editorOrigin = '';

    /**
     * @var PreviewVisitInterface|null
     */
    private ?PreviewVisitInterface $visit = null;

    /**
     * @var array<string, string>
     */
    private array $facts = [];

    /**
     * Get a copy holding these values
     *
     * @param int $subjectId
     * @param int $storeId
     * @param string $editorOrigin
     * @param PreviewVisitInterface|null $visit
     * @param array<string,string> $facts
     * @return self
     */
    public function withPreview(
        int $subjectId,
        int $storeId,
        string $editorOrigin,
        ?PreviewVisitInterface $visit,
        array $facts
    ): self {
        $copy = clone $this;
        $copy->subjectId = $subjectId;
        $copy->storeId = $storeId;
        $copy->editorOrigin = $editorOrigin;
        $copy->visit = $visit;
        $copy->facts = $facts;

        return $copy;
    }

    /**
     * @inheritDoc
     */
    public function getSubjectId(): int
    {
        return $this->subjectId;
    }

    /**
     * @inheritDoc
     */
    public function getStoreId(): int
    {
        return $this->storeId;
    }

    /**
     * @inheritDoc
     */
    public function getEditorOrigin(): string
    {
        return $this->editorOrigin;
    }

    /**
     * @inheritDoc
     */
    public function getVisit(): ?PreviewVisitInterface
    {
        return $this->visit;
    }

    /**
     * @inheritDoc
     */
    public function getFacts(): array
    {
        return $this->facts;
    }
}
