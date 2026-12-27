<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\StorefrontPreview\Model\Answer;

use Hryvinskyi\StorefrontPreview\Api\PreviewAccessInterface;
use Hryvinskyi\StorefrontPreview\Api\PreviewHeadersInterface;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;

/**
 * What an address of a preview answers, decided in one place for every route of every consumer
 */
class PreviewAccess implements PreviewAccessInterface
{
    private const NOT_FOUND = 404;
    private const GONE = 410;

    /**
     * @param ResultFactory $results
     * @param PreviewHeadersInterface $headers
     */
    public function __construct(
        private readonly ResultFactory $results,
        private readonly PreviewHeadersInterface $headers
    ) {
    }

    /**
     * @inheritDoc
     */
    public function answer(?object $signed, callable $draw): ResultInterface
    {
        return $this->headers->applyTo(
            $signed === null ? $this->nothing(self::NOT_FOUND) : $draw($signed) ?? $this->nothing(self::GONE)
        );
    }

    /**
     * An answer without a body
     *
     * @param int $status
     * @return ResultInterface
     */
    private function nothing(int $status): ResultInterface
    {
        /** @var Raw $result */
        $result = $this->results->create(ResultFactory::TYPE_RAW);

        return $result->setContents('')->setHttpResponseCode($status);
    }
}
