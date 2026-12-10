<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Spryker Marketplace License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\ProductMerchantPortalGui\Communication\Form;

use ArrayObject;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\MerchantTransfer;
use Generated\Shared\Transfer\MerchantUserTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
use Generated\Shared\Transfer\ProductImageSetTransfer;
use Generated\Shared\Transfer\ProductImageTransfer;
use Spryker\Zed\ProductMerchantPortalGui\ProductMerchantPortalGuiDependencyProvider;
use SprykerTest\Zed\ProductMerchantPortalGui\ProductMerchantPortalGuiCommunicationTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group ProductMerchantPortalGui
 * @group Communication
 * @group Form
 * @group ProductConcreteFormImageSetOwnershipTest
 * Add your own group annotations below this line
 */
class ProductConcreteFormImageSetOwnershipTest extends Unit
{
    protected const int ID_PRODUCT_CONCRETE = 2147483405;

    protected const int ID_PRODUCT_ABSTRACT = 2147483406;

    protected const int ID_OWNED_PRODUCT_IMAGE_SET = 2147483401;

    protected const int ID_OWNED_PRODUCT_IMAGE = 2147483402;

    protected const int ID_FOREIGN_PRODUCT_IMAGE_SET = 2147483403;

    protected const int ID_FOREIGN_PRODUCT_IMAGE = 2147483404;

    protected const string IMAGE_SET_NAME_OWNED = 'owned';

    protected const string IMAGE_SET_NAME_FOREIGN = 'foreign';

    protected const string FIELD_PRODUCT_CONCRETE = 'productConcrete';

    protected const string OPTION_SEARCHABILITY_CHOICES = 'OPTION_SEARCHABILITY_CHOICES';

    protected ProductMerchantPortalGuiCommunicationTester $tester;

    public function testSubmitKeepsOwnedImageSetIdsAndRemovesImageSetIdsOfAnotherProduct(): void
    {
        // Arrange
        $this->setCurrentMerchantOwningProduct();
        $productConcreteEditForm = $this->tester->getFactory()->createProductConcreteEditForm(
            [static::FIELD_PRODUCT_CONCRETE => $this->createStoredProductConcreteTransfer()],
            [static::OPTION_SEARCHABILITY_CHOICES => []],
        );

        // Act
        $productConcreteEditForm->submit([static::FIELD_PRODUCT_CONCRETE => $this->createImageSetsPayload()], false);

        // Assert
        $productImageSetTransfers = $this->indexImageSetsByName($productConcreteEditForm->get(static::FIELD_PRODUCT_CONCRETE)->getData()->getImageSets());
        $this->assertSame(static::ID_OWNED_PRODUCT_IMAGE_SET, (int)$productImageSetTransfers[static::IMAGE_SET_NAME_OWNED]->getIdProductImageSet());
        $this->assertSame(static::ID_OWNED_PRODUCT_IMAGE, (int)$productImageSetTransfers[static::IMAGE_SET_NAME_OWNED]->getProductImages()->offsetGet(0)->getIdProductImage());
        $this->assertEmpty($productImageSetTransfers[static::IMAGE_SET_NAME_FOREIGN]->getIdProductImageSet());
        $this->assertEmpty($productImageSetTransfers[static::IMAGE_SET_NAME_FOREIGN]->getProductImages()->offsetGet(0)->getIdProductImage());
    }

    protected function setCurrentMerchantOwningProduct(): void
    {
        $this->tester->setDependency(
            ProductMerchantPortalGuiDependencyProvider::FACADE_MERCHANT_USER,
            $this->tester->createMerchantUserFacadeMock([
                'getCurrentMerchantUser' => fn (): MerchantUserTransfer => (new MerchantUserTransfer())->setMerchant(new MerchantTransfer()),
            ]),
        );
        $this->tester->setDependency(
            ProductMerchantPortalGuiDependencyProvider::FACADE_MERCHANT_PRODUCT,
            $this->tester->createMerchantProductFacadeMock(['isProductConcreteOwnedByMerchant' => fn (): bool => true]),
        );
    }

    protected function createStoredProductConcreteTransfer(): ProductConcreteTransfer
    {
        return (new ProductConcreteTransfer())
            ->setIdProductConcrete(static::ID_PRODUCT_CONCRETE)
            ->setFkProductAbstract(static::ID_PRODUCT_ABSTRACT)
            ->setImageSets(new ArrayObject([
            (new ProductImageSetTransfer())
                ->setIdProductImageSet(static::ID_OWNED_PRODUCT_IMAGE_SET)
                ->setName(static::IMAGE_SET_NAME_OWNED)
                ->addProductImage((new ProductImageTransfer())->setIdProductImage(static::ID_OWNED_PRODUCT_IMAGE)),
        ]));
    }

    /**
     * @return array<string, mixed>
     */
    protected function createImageSetsPayload(): array
    {
        return [
            'imageSetsFront' => [
                [
                    $this->createImageSetPayload(static::IMAGE_SET_NAME_OWNED, static::ID_OWNED_PRODUCT_IMAGE_SET, static::ID_OWNED_PRODUCT_IMAGE, 0),
                    $this->createImageSetPayload(static::IMAGE_SET_NAME_FOREIGN, static::ID_FOREIGN_PRODUCT_IMAGE_SET, static::ID_FOREIGN_PRODUCT_IMAGE, 1),
                    'idLocale' => '',
                    'localeName' => 'Default',
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function createImageSetPayload(string $name, int $idProductImageSet, int $idProductImage, int $originalIndex): array
    {
        return [
            'name' => $name,
            'idProductImageSet' => (string)$idProductImageSet,
            'originalIndex' => (string)$originalIndex,
            'productImages' => [
                [
                    'sortOrder' => '0',
                    'idProductImage' => (string)$idProductImage,
                    'externalUrlSmall' => 'https://example.com/small.jpg',
                    'externalUrlLarge' => 'https://example.com/large.jpg',
                ],
            ],
        ];
    }

    /**
     * @param \ArrayObject<int, \Generated\Shared\Transfer\ProductImageSetTransfer> $productImageSetTransfers
     *
     * @return array<string, \Generated\Shared\Transfer\ProductImageSetTransfer>
     */
    protected function indexImageSetsByName(ArrayObject $productImageSetTransfers): array
    {
        $indexedProductImageSetTransfers = [];
        foreach ($productImageSetTransfers as $productImageSetTransfer) {
            $indexedProductImageSetTransfers[$productImageSetTransfer->getNameOrFail()] = $productImageSetTransfer;
        }

        return $indexedProductImageSetTransfers;
    }
}
