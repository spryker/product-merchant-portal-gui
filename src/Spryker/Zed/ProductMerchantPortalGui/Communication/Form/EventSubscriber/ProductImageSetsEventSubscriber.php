<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Spryker Marketplace License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\ProductMerchantPortalGui\Communication\Form\EventSubscriber;

use ArrayObject;
use Generated\Shared\Transfer\ProductAbstractTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;

class ProductImageSetsEventSubscriber implements EventSubscriberInterface
{
    /**
     * @var string
     */
    protected const FIELD_IMAGE_SETS_FRONT = 'imageSetsFront';

    /**
     * @var string
     */
    protected const FIELD_IMAGE_SETS = 'imageSets';

    /**
     * @var string
     */
    protected const FIELD_IMAGE_SET_NAME = 'name';

    /**
     * @var string
     */
    protected const FIELD_ID_PRODUCT_IMAGE_SET = 'idProductImageSet';

    /**
     * @var string
     */
    protected const FIELD_PRODUCT_IMAGES = 'productImages';

    /**
     * @var string
     */
    protected const FIELD_LOCALE = 'locale';

    /**
     * @var string
     */
    protected const FIELD_ID_LOCALE = 'idLocale';

    /**
     * @var string
     */
    protected const FIELD_LOCALE_NAME = 'localeName';

    /**
     * @var string
     */
    protected const FIELD_ORIGINAL_INDEX = 'originalIndex';

    protected const string FIELD_ID_PRODUCT_IMAGE = 'idProductImage';

    /**
     * @return array<string, string>
     */
    public static function getSubscribedEvents(): array
    {
        return [
            FormEvents::PRE_SUBMIT => 'onPreSubmit',
        ];
    }

    public function onPreSubmit(FormEvent $event): void
    {
        $product = $event->getData();

        if (!$product) {
            return;
        }

        $frontImageSetsData = $this->removeNotOwnedIds(
            $product[static::FIELD_IMAGE_SETS_FRONT] ?? [],
            $this->getStoredImageSetTransfers($event->getForm()->getData()),
        );

        $newImageSets = $this->findNewImageSets($frontImageSetsData);
        $oldImageSets = $this->findOldImageSetsIndexedByOriginalIndex($frontImageSetsData);

        unset($product[static::FIELD_IMAGE_SETS_FRONT]);

        ksort($oldImageSets);
        $product[static::FIELD_IMAGE_SETS] = array_merge($oldImageSets, $newImageSets);

        $event->setData($product);
    }

    /**
     * @return \ArrayObject<int, \Generated\Shared\Transfer\ProductImageSetTransfer>
     */
    protected function getStoredImageSetTransfers(mixed $productTransfer): ArrayObject
    {
        if ($productTransfer instanceof ProductAbstractTransfer || $productTransfer instanceof ProductConcreteTransfer) {
            return $productTransfer->getImageSets();
        }

        return new ArrayObject();
    }

    /**
     * @param array<mixed> $imageSetsFront
     * @param \ArrayObject<int, \Generated\Shared\Transfer\ProductImageSetTransfer> $storedImageSetTransfers
     *
     * @return array<mixed>
     */
    protected function removeNotOwnedIds(array $imageSetsFront, ArrayObject $storedImageSetTransfers): array
    {
        $ownedImageSetIds = $this->getImageSetIds($storedImageSetTransfers);
        $ownedImageIds = $this->getImageIds($storedImageSetTransfers);

        foreach ($imageSetsFront as $localeIndex => $localeImageSets) {
            if (!is_array($localeImageSets)) {
                continue;
            }

            $imageSetsFront[$localeIndex] = $this->removeNotOwnedIdsFromLocaleImageSets($localeImageSets, $ownedImageSetIds, $ownedImageIds);
        }

        return $imageSetsFront;
    }

    /**
     * @param array<mixed> $localeImageSets
     * @param array<int, bool> $ownedImageSetIds
     * @param array<int, bool> $ownedImageIds
     *
     * @return array<mixed>
     */
    protected function removeNotOwnedIdsFromLocaleImageSets(array $localeImageSets, array $ownedImageSetIds, array $ownedImageIds): array
    {
        foreach ($localeImageSets as $imageSetIndex => $imageSet) {
            if (!is_array($imageSet)) {
                continue;
            }

            $localeImageSets[$imageSetIndex] = $this->removeNotOwnedIdsFromImageSet($imageSet, $ownedImageSetIds, $ownedImageIds);
        }

        return $localeImageSets;
    }

    /**
     * @param array<string, mixed> $imageSet
     * @param array<int, bool> $ownedImageSetIds
     * @param array<int, bool> $ownedImageIds
     *
     * @return array<string, mixed>
     */
    protected function removeNotOwnedIdsFromImageSet(array $imageSet, array $ownedImageSetIds, array $ownedImageIds): array
    {
        if (!$this->isOwnedId($imageSet[static::FIELD_ID_PRODUCT_IMAGE_SET] ?? null, $ownedImageSetIds)) {
            unset($imageSet[static::FIELD_ID_PRODUCT_IMAGE_SET]);
        }

        if (!is_array($imageSet[static::FIELD_PRODUCT_IMAGES] ?? null)) {
            return $imageSet;
        }

        foreach ($imageSet[static::FIELD_PRODUCT_IMAGES] as $imageIndex => $productImage) {
            if (!is_array($productImage) || $this->isOwnedId($productImage[static::FIELD_ID_PRODUCT_IMAGE] ?? null, $ownedImageIds)) {
                continue;
            }

            unset($imageSet[static::FIELD_PRODUCT_IMAGES][$imageIndex][static::FIELD_ID_PRODUCT_IMAGE]);
        }

        return $imageSet;
    }

    /**
     * @param array<int, bool> $ownedIds
     */
    protected function isOwnedId(mixed $id, array $ownedIds): bool
    {
        if ($id === null || $id === '') {
            return true;
        }

        return is_numeric($id) && isset($ownedIds[(int)$id]);
    }

    /**
     * @param \ArrayObject<int, \Generated\Shared\Transfer\ProductImageSetTransfer> $productImageSetTransfers
     *
     * @return array<int, bool>
     */
    protected function getImageSetIds(ArrayObject $productImageSetTransfers): array
    {
        $imageSetIds = [];

        foreach ($productImageSetTransfers as $productImageSetTransfer) {
            $imageSetIds[(int)$productImageSetTransfer->getIdProductImageSet()] = true;
        }

        unset($imageSetIds[0]);

        return $imageSetIds;
    }

    /**
     * @param \ArrayObject<int, \Generated\Shared\Transfer\ProductImageSetTransfer> $productImageSetTransfers
     *
     * @return array<int, bool>
     */
    protected function getImageIds(ArrayObject $productImageSetTransfers): array
    {
        $imageIds = [];

        foreach ($productImageSetTransfers as $productImageSetTransfer) {
            foreach ($productImageSetTransfer->getProductImages() as $productImageTransfer) {
                $imageIds[(int)$productImageTransfer->getIdProductImage()] = true;
            }
        }

        unset($imageIds[0]);

        return $imageIds;
    }

    /**
     * @param array<array<string, mixed>> $imageSetsFront
     *
     * @return array<array<string, mixed>>
     */
    protected function findNewImageSets(array $imageSetsFront): array
    {
        $newImageSets = [];

        foreach ($imageSetsFront as $imageSets) {
            [$idLocale, , $imageSets] = $this->parseFrontendImageSetsData($imageSets);

            foreach ($imageSets as $imageSet) {
                if (isset($imageSet[static::FIELD_ID_PRODUCT_IMAGE_SET])) {
                    continue;
                }

                $newImageSets[] = [
                    static::FIELD_IMAGE_SET_NAME => $imageSet[static::FIELD_IMAGE_SET_NAME],
                    static::FIELD_PRODUCT_IMAGES => $imageSet[static::FIELD_PRODUCT_IMAGES],
                    static::FIELD_LOCALE => $idLocale,
                ];
            }
        }

        return $newImageSets;
    }

    /**
     * @param array<array<string, mixed>> $imageSetsFront
     *
     * @return array<array<string, mixed>>
     */
    protected function findOldImageSetsIndexedByOriginalIndex(array $imageSetsFront): array
    {
        $oldImageSets = [];

        foreach ($imageSetsFront as $imageSets) {
            [$idLocale, , $imageSets] = $this->parseFrontendImageSetsData($imageSets);

            foreach ($imageSets as $imageSet) {
                if (!isset($imageSet[static::FIELD_ID_PRODUCT_IMAGE_SET])) {
                    continue;
                }

                $oldImageSets[$imageSet[static::FIELD_ORIGINAL_INDEX]] = [
                    static::FIELD_IMAGE_SET_NAME => $imageSet[static::FIELD_IMAGE_SET_NAME],
                    static::FIELD_ID_PRODUCT_IMAGE_SET => $imageSet[static::FIELD_ID_PRODUCT_IMAGE_SET],
                    static::FIELD_PRODUCT_IMAGES => $imageSet[static::FIELD_PRODUCT_IMAGES],
                    static::FIELD_LOCALE => $idLocale,
                ];
            }
        }

        return $oldImageSets;
    }

    /**
     * @param array<string, mixed> $imageSetsData
     *
     * @return array<mixed>
     */
    protected function parseFrontendImageSetsData(array $imageSetsData): array
    {
        $idLocale = $imageSetsData[static::FIELD_ID_LOCALE] ?? '';
        $localeName = $imageSetsData[static::FIELD_LOCALE_NAME] ?? '';

        unset($imageSetsData[static::FIELD_ID_LOCALE], $imageSetsData[static::FIELD_LOCALE_NAME]);

        return [$idLocale, $localeName, $imageSetsData];
    }
}
