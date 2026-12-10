<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Spryker Marketplace License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\ProductMerchantPortalGui\Communication\Controller;

use Codeception\Stub;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\MerchantProductTransfer;
use Generated\Shared\Transfer\MerchantUserTransfer;
use Generated\Shared\Transfer\ProductAbstractTransfer;
use Generated\Shared\Transfer\ProductImageSetTransfer;
use Generated\Shared\Transfer\ValidationResponseTransfer;
use Spryker\Service\Container\Container;
use Spryker\Zed\GuiTable\Communication\GuiTableCommunicationFactory;
use Spryker\Zed\Product\ProductDependencyProvider;
use Spryker\Zed\ProductImage\Communication\Plugin\ProductAbstractAfterUpdatePlugin;
use Spryker\Zed\ProductMerchantPortalGui\Communication\Controller\UpdateProductAbstractController;
use Spryker\Zed\ProductMerchantPortalGui\ProductMerchantPortalGuiDependencyProvider;
use SprykerTest\Zed\ProductMerchantPortalGui\ProductMerchantPortalGuiCommunicationTester;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Twig\Environment;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group ProductMerchantPortalGui
 * @group Communication
 * @group Controller
 * @group UpdateProductAbstractControllerImageSetOwnershipTest
 * Add your own group annotations below this line
 */
class UpdateProductAbstractControllerImageSetOwnershipTest extends Unit
{
    protected const int ID_MERCHANT = 2147483000;

    protected const string SERVICE_TWIG = 'twig';

    protected const string IMAGE_SET_NAME_INJECTED = 'stolen';

    protected const string EXTERNAL_URL_SMALL_INJECTED = 'https://attacker.example/small.jpg';

    protected const string EXTERNAL_URL_LARGE_INJECTED = 'https://attacker.example/large.jpg';

    protected const string RESPONSE_MESSAGE_SUCCESS = 'The Product is saved.';

    protected ProductMerchantPortalGuiCommunicationTester $tester;

    public function testIndexActionSavesInjectedImageSetAsNewSetOfOwnProductAndKeepsImageSetOfAnotherProduct(): void
    {
        // Arrange
        $this->setProductAbstractImageSetUpdatePlugin();
        $attackerProductTransfer = $this->tester->haveProductAbstract([], true);
        $victimImageSetTransfer = $this->haveImageSetForOtherProduct();
        $this->setControllerDependencies($attackerProductTransfer);

        // Act
        $response = (new UpdateProductAbstractController())
            ->setApplication($this->createApplicationWithTwigStub())
            ->indexAction($this->createSaveRequestInjectingImageSet($attackerProductTransfer, $victimImageSetTransfer));

        // Assert
        $this->assertResponseReportsSuccess($response);
        $this->assertInjectedImageSetIsCreatedForProductAbstract($attackerProductTransfer, $victimImageSetTransfer);
        $this->assertImageSetBelongsToProductAbstract($victimImageSetTransfer);
        $this->assertProductImageIsUnchanged($victimImageSetTransfer);
    }

    protected function haveImageSetForOtherProduct(): ProductImageSetTransfer
    {
        $victimProductTransfer = $this->tester->haveProductAbstract([], true);

        return $this->tester->haveProductImageSet([
            ProductImageSetTransfer::NAME => 'victim-set',
            ProductImageSetTransfer::ID_PRODUCT_ABSTRACT => $victimProductTransfer->getIdProductAbstract(),
        ]);
    }

    protected function setControllerDependencies(ProductAbstractTransfer $ownedProductTransfer): void
    {
        $this->setCurrentMerchant($ownedProductTransfer);
        $this->tester->setZedUiFactory();
        $this->tester->setDependency(
            ProductMerchantPortalGuiDependencyProvider::SERVICE_GUI_TABLE_FACTORY,
            (new GuiTableCommunicationFactory())->createGuiTableFactory(),
        );
    }

    protected function setProductAbstractImageSetUpdatePlugin(): void
    {
        $this->tester->setDependency(
            ProductDependencyProvider::PRODUCT_ABSTRACT_PLUGINS_AFTER_UPDATE,
            [new ProductAbstractAfterUpdatePlugin()],
        );
    }

    protected function setCurrentMerchant(ProductAbstractTransfer $ownedProductTransfer): void
    {
        $this->tester->setDependency(
            ProductMerchantPortalGuiDependencyProvider::FACADE_MERCHANT_USER,
            $this->tester->createMerchantUserFacadeMock([
                'getCurrentMerchantUser' => (new MerchantUserTransfer())->setIdMerchant(static::ID_MERCHANT),
            ]),
        );
        $this->tester->setDependency(
            ProductMerchantPortalGuiDependencyProvider::FACADE_MERCHANT_PRODUCT,
            $this->tester->createMerchantProductFacadeMock([
                'findMerchantProduct' => (new MerchantProductTransfer())
                    ->setIdMerchant(static::ID_MERCHANT)
                    ->setProductAbstract($ownedProductTransfer),
                'validateMerchantProduct' => (new ValidationResponseTransfer())->setIsSuccess(true),
                'isProductAbstractOwnedByMerchant' => true,
            ]),
        );
    }

    protected function createApplicationWithTwigStub(): Container
    {
        $container = new Container();
        $container->set(static::SERVICE_TWIG, Stub::makeEmpty(Environment::class, ['render' => '']));

        return $container;
    }

    protected function createSaveRequestInjectingImageSet(
        ProductAbstractTransfer $attackerProductTransfer,
        ProductImageSetTransfer $victimImageSetTransfer
    ): Request {
        $productImageTransfer = $victimImageSetTransfer->getProductImages()->offsetGet(0);
        $localeTransfer = $victimImageSetTransfer->getLocaleOrFail();

        $payload = [
            ProductAbstractTransfer::ATTRIBUTES => '[]',
            ProductAbstractTransfer::PRICES => '[]',
            'imageSetsFront' => [
                ['idLocale' => '0', 'localeName' => 'Default'],
                [
                    [
                        'name' => static::IMAGE_SET_NAME_INJECTED,
                        'idProductImageSet' => (string)$victimImageSetTransfer->getIdProductImageSetOrFail(),
                        'originalIndex' => '0',
                        'productImages' => [
                            [
                                'sortOrder' => '0',
                                'idProductImage' => (string)$productImageTransfer->getIdProductImageOrFail(),
                                'externalUrlSmall' => static::EXTERNAL_URL_SMALL_INJECTED,
                                'externalUrlLarge' => static::EXTERNAL_URL_LARGE_INJECTED,
                            ],
                        ],
                    ],
                    'idLocale' => (string)$localeTransfer->getIdLocaleOrFail(),
                    'localeName' => $localeTransfer->getLocaleName(),
                ],
            ],
            'localizedAttributes' => $this->mapLocalizedAttributesToPayload($attackerProductTransfer),
        ];

        return Request::create('/', 'POST', [
            'product-abstract-id' => $attackerProductTransfer->getIdProductAbstract(),
            'productAbstract' => $payload,
        ]);
    }

    /**
     * @return array<int, array<string, string>>
     */
    protected function mapLocalizedAttributesToPayload(ProductAbstractTransfer $productAbstractTransfer): array
    {
        $localizedAttributesPayload = [];
        foreach ($productAbstractTransfer->getLocalizedAttributes() as $localizedAttributesTransfer) {
            $localizedAttributesPayload[] = [
                'name' => $localizedAttributesTransfer->getNameOrFail(),
                'locale' => (string)$localizedAttributesTransfer->getLocaleOrFail()->getIdLocaleOrFail(),
            ];
        }

        return $localizedAttributesPayload;
    }

    protected function assertResponseReportsSuccess(JsonResponse $response): void
    {
        $this->assertStringContainsString(static::RESPONSE_MESSAGE_SUCCESS, (string)$response->getContent());
    }

    protected function assertInjectedImageSetIsCreatedForProductAbstract(
        ProductAbstractTransfer $productAbstractTransfer,
        ProductImageSetTransfer $victimImageSetTransfer
    ): void {
        $productImageSetTransfers = $this->tester->getLocator()->productImage()->facade()
            ->getProductImagesSetCollectionByProductAbstractId($productAbstractTransfer->getIdProductAbstractOrFail());

        $this->assertCount(1, $productImageSetTransfers);
        $productImageSetTransfer = $productImageSetTransfers[0];
        $this->assertSame(static::IMAGE_SET_NAME_INJECTED, $productImageSetTransfer->getName());
        $this->assertNotSame($victimImageSetTransfer->getIdProductImageSetOrFail(), $productImageSetTransfer->getIdProductImageSet());
        $this->assertCount(1, $productImageSetTransfer->getProductImages());
        $this->assertSame(static::EXTERNAL_URL_SMALL_INJECTED, $productImageSetTransfer->getProductImages()->offsetGet(0)->getExternalUrlSmall());
    }

    protected function assertImageSetBelongsToProductAbstract(ProductImageSetTransfer $expectedImageSetTransfer): void
    {
        $productImageSetTransfer = $this->tester->getLocator()->productImage()->facade()
            ->findProductImageSetById($expectedImageSetTransfer->getIdProductImageSetOrFail());

        $this->assertSame($expectedImageSetTransfer->getIdProductAbstract(), $productImageSetTransfer->getIdProductAbstract());
    }

    protected function assertProductImageIsUnchanged(ProductImageSetTransfer $expectedImageSetTransfer): void
    {
        $expectedProductImageTransfer = $expectedImageSetTransfer->getProductImages()->offsetGet(0);
        $productImageSetTransfer = $this->tester->getLocator()->productImage()->facade()
            ->findProductImageSetById($expectedImageSetTransfer->getIdProductImageSetOrFail());

        $this->assertCount(1, $productImageSetTransfer->getProductImages());
        $this->assertSame(
            $expectedProductImageTransfer->getExternalUrlSmall(),
            $productImageSetTransfer->getProductImages()->offsetGet(0)->getExternalUrlSmall(),
        );
    }
}
