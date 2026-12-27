<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Api\Data;

/**
 * What a signed address asks for, as it was written into the address
 *
 * @api
 */
interface SignedPreviewInterface
{
    /**
     * Get the subject the preview is of
     *
     * @return int 0 for one that is not saved yet
     */
    public function getSubjectId(): int;

    /**
     * Get the store view the preview is drawn in
     *
     * @return int
     */
    public function getStoreId(): int;

    /**
     * Get the origin of the editor that shows the preview
     *
     * @return string for example `https://admin.example.com`
     */
    public function getEditorOrigin(): string;

    /**
     * Get the visit the preview is drawn for
     *
     * @return PreviewVisitInterface|null null when the address names none
     */
    public function getVisit(): ?PreviewVisitInterface;

    /**
     * Get the consumer's own facts, by name
     *
     * Their form is the consumer's to check; the block has only proven that they are the ones it signed.
     *
     * @return array<string, string> without the facts the address leaves out
     */
    public function getFacts(): array;
}
