<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Api;

use Hryvinskyi\StorefrontPreview\Api\Data\PreviewVisitInterface;
use Hryvinskyi\StorefrontPreview\Api\Data\SignedPreviewInterface;
use Hryvinskyi\StorefrontPreview\Api\Exception\InvalidPreviewFactException;
use Magento\Framework\App\RequestInterface;

/**
 * The addresses of one consumer's preview: a page of the storefront that opens only by an address this installation
 * signed, until the address expires
 *
 * Which preview it is comes with its configuration (a virtual type of `Model\Address\SignedAddress`, or
 * SignedAddressFactoryInterface): the route of the page, the name the subject has in the address, and the names of the
 * consumer's own facts, in the order they are signed in. Changing one of these names, or their order, ends every
 * address that is open at that moment.
 *
 * @api
 */
interface SignedAddressInterface extends DraftAddressInterface
{
    /**
     * Get the address of the page that draws a subject
     *
     * @param int $subjectId 0 for one that is not saved yet
     * @param int $storeId the store view whose theme and content the page has
     * @param string $editorOrigin the origin of the editor that shows the page, for example `https://admin.example.com`
     * @param PreviewVisitInterface|null $visit null for the visit the page has without one
     * @param array<string,string|null> $facts the consumer's own facts by name; null and '' leave a fact out
     * @return string
     * @throws InvalidPreviewFactException when a value holds a line break or a name is not one of the consumer's
     */
    public function urlOf(
        int $subjectId,
        int $storeId,
        string $editorOrigin,
        ?PreviewVisitInterface $visit = null,
        array $facts = []
    ): string;

    /**
     * Read what a request asks for
     *
     * @param RequestInterface $request
     * @param int $storeId the store view that answers the request
     * @return SignedPreviewInterface|null null when this installation did not sign the address, when it expired, or
     *         when it is for another store view
     */
    public function read(RequestInterface $request, int $storeId): ?SignedPreviewInterface;

    /**
     * Get the address of another route that is allowed what this request is allowed, for as long as it is
     *
     * @param string $route
     * @param RequestInterface $request
     * @param int $storeId the store view that answers the request
     * @return string|null without the token of a draft; null when read() refuses the request
     */
    public function urlAt(string $route, RequestInterface $request, int $storeId): ?string;
}
