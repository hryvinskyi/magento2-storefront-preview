<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Model\Address;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\StorefrontPreview\Api\Data\PreviewVisitInterface;
use Hryvinskyi\StorefrontPreview\Api\Data\SignedPreviewInterface;
use Hryvinskyi\StorefrontPreview\Api\DraftAddressInterface;
use Hryvinskyi\StorefrontPreview\Api\Exception\InvalidPreviewFactException;
use Hryvinskyi\StorefrontPreview\Api\Exception\InvalidPreviewVisitException;
use Hryvinskyi\StorefrontPreview\Api\PreviewVisitFactoryInterface;
use Hryvinskyi\StorefrontPreview\Api\SignedAddressInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Addresses signed with the installation's encryption key
 *
 * The signature covers one text: a line `name=value` for each fact, in one fixed order, with an empty value for a fact
 * the address leaves out. A line break in a value would let two different sets of facts share that text, so such a
 * value is refused before it is signed. Nothing of a request is believed before its signature is compared.
 *
 * The signature covers the facts and not the route, so every route of one preview shares one permission.
 */
class SignedAddress implements SignedAddressInterface
{
    private const STORE = 'store';
    private const ORIGIN = 'origin';
    private const UNTIL = 'until';
    private const CUSTOMER_GROUP = 'group';
    private const DAY = 'day';
    private const SIGNATURE = 'sig';

    private const AN_ORIGIN = '#^https?://[A-Za-z0-9.-]+(?::[0-9]{1,5})?$#D';
    private const LONGEST_ORIGIN = 255;

    /**
     * @param UrlInterface $urls The storefront's address builder, not shared
     * @param EncryptorInterface $encryptor
     * @param UtcClockInterface $clock
     * @param StoreManagerInterface $stores
     * @param PreviewVisitFactoryInterface $visits
     * @param SignedPreviewFactoryInterface $previews
     * @param DraftAddressInterface $drafts
     * @param string $route The route of the page
     * @param string $subjectName The name of the subject in the address
     * @param string[] $factNames The names of the consumer's own facts, in the order they are signed in
     * @param int $lifetime How long an address opens the page, in seconds
     * @throws \InvalidArgumentException when two facts would have one name
     */
    public function __construct(
        private readonly UrlInterface $urls,
        private readonly EncryptorInterface $encryptor,
        private readonly UtcClockInterface $clock,
        private readonly StoreManagerInterface $stores,
        private readonly PreviewVisitFactoryInterface $visits,
        private readonly SignedPreviewFactoryInterface $previews,
        private readonly DraftAddressInterface $drafts,
        private readonly string $route,
        private readonly string $subjectName,
        private readonly array $factNames = [],
        private readonly int $lifetime = 43200
    ) {
        $names = [...$this->names(), self::SIGNATURE, DraftAddress::PARAMETER];
        if (count(array_unique($names)) !== count($names)) {
            throw new \InvalidArgumentException('Two facts of a signed address have one name.');
        }
    }

    /**
     * @inheritDoc
     */
    public function urlOf(
        int $subjectId,
        int $storeId,
        string $editorOrigin,
        ?PreviewVisitInterface $visit = null,
        array $facts = []
    ): string {
        $written = array_fill_keys($this->names(), '');
        $written[$this->subjectName] = (string)$subjectId;
        $written[self::STORE] = (string)$storeId;
        $written[self::ORIGIN] = $editorOrigin;
        $written[self::UNTIL] = (string)($this->clock->now()->getTimestamp() + $this->lifetime);
        $written[self::CUSTOMER_GROUP] = $visit === null ? '' : (string)$visit->getCustomerGroupId();
        $written[self::DAY] = $visit === null ? '' : $visit->getDay();
        foreach ($facts as $name => $value) {
            if (!in_array($name, $this->factNames, true)) {
                throw new InvalidPreviewFactException($name, 'The preview has no fact of this name.');
            }
            $written[$name] = (string)$value;
        }
        foreach ($written as $name => $value) {
            if (str_contains($value, "\n")) {
                throw new InvalidPreviewFactException($name, 'A fact of a signed address is one line.');
            }
        }

        return $this->urlWith($this->route, $written, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function read(RequestInterface $request, int $storeId): ?SignedPreviewInterface
    {
        $facts = $this->signedFacts($request);
        if ($facts === null
            || (int)$facts[self::STORE] !== $storeId
            || (int)$facts[self::UNTIL] < $this->clock->now()->getTimestamp()
            || (int)$facts[$this->subjectName] < 0
            || !$this->isOrigin($facts[self::ORIGIN])
        ) {
            return null;
        }
        try {
            $visit = $this->visitOf($facts);
        } catch (InvalidPreviewVisitException) {
            return null;
        }

        return $this->previews->create(
            (int)$facts[$this->subjectName],
            $storeId,
            $facts[self::ORIGIN],
            $visit,
            $this->present(array_intersect_key($facts, array_flip($this->factNames)))
        );
    }

    /**
     * @inheritDoc
     */
    public function urlAt(string $route, RequestInterface $request, int $storeId): ?string
    {
        $facts = $this->signedFacts($request);

        return $facts === null || $this->read($request, $storeId) === null
            ? null
            : $this->urlWith($route, $facts, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function withDraft(string $address, string $token): string
    {
        return $this->drafts->withDraft($address, $token);
    }

    /**
     * @inheritDoc
     */
    public function draftOf(RequestInterface $request): ?string
    {
        return $this->drafts->draftOf($request);
    }

    /**
     * The names of the signed facts, in the order they are signed in
     *
     * @return list<string>
     */
    private function names(): array
    {
        return [
            $this->subjectName,
            self::STORE,
            self::ORIGIN,
            self::UNTIL,
            self::CUSTOMER_GROUP,
            self::DAY,
            ...array_values($this->factNames),
        ];
    }

    /**
     * The facts of a request whose signature is this installation's; null for any other
     *
     * @param RequestInterface $request
     * @return array<string, string>|null every fact by name, '' for one the address leaves out
     */
    private function signedFacts(RequestInterface $request): ?array
    {
        $facts = [];
        foreach ($this->names() as $name) {
            $value = $request->getParam($name, '');
            if (!is_string($value)) {
                return null;
            }
            $facts[$name] = $value;
        }
        $signature = $request->getParam(self::SIGNATURE);

        return is_string($signature) && hash_equals($this->signatureOf($facts), $signature) ? $facts : null;
    }

    /**
     * The signature of facts
     *
     * @param array<string,string> $facts every fact by name, in the order they are signed in
     * @return string
     */
    private function signatureOf(array $facts): string
    {
        $lines = [];
        foreach ($facts as $name => $value) {
            $lines[] = $name . '=' . $value;
        }

        return $this->encryptor->hash(implode("\n", $lines));
    }

    /**
     * The address of a route in a store view, whichever store view and area writes it
     *
     * @param string $route
     * @param array<string,string> $facts every fact by name, in the order they are signed in
     * @param int $storeId
     * @return string
     */
    private function urlWith(string $route, array $facts, int $storeId): string
    {
        return $this->urls->getUrl($route, [
            '_query' => $this->present($facts) + [self::SIGNATURE => $this->signatureOf($facts)],
            '_nosid' => true,
            '_scope' => $this->stores->getStore($storeId),
            '_scope_to_url' => true,
        ]);
    }

    /**
     * The facts an address says
     *
     * @param array<string,string> $facts
     * @return array<string, string> without the facts that are left out
     */
    private function present(array $facts): array
    {
        return array_filter($facts, static fn (string $value): bool => $value !== '');
    }

    /**
     * The visit the facts name
     *
     * @param array<string,string> $facts
     * @return PreviewVisitInterface|null null when the facts name no visit
     * @throws InvalidPreviewVisitException when nobody can make the visit
     */
    private function visitOf(array $facts): ?PreviewVisitInterface
    {
        return $facts[self::CUSTOMER_GROUP] === ''
            ? null
            : $this->visits->create((int)$facts[self::CUSTOMER_GROUP], $facts[self::DAY]);
    }

    /**
     * Whether a text names one origin a message can be posted to
     *
     * @param string $origin
     * @return bool
     */
    private function isOrigin(string $origin): bool
    {
        return strlen($origin) <= self::LONGEST_ORIGIN && preg_match(self::AN_ORIGIN, $origin) === 1;
    }
}
