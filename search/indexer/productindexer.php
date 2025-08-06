<?php

namespace MyModule\Custom\Service\Search\Indexer;

use Bitrix\Main\ArgumentException;
use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use Bitrix\Main\Result;
use MyModule\Custom\Service\Search\Entity\Product;
use MyModule\Custom\Service\Search\MeiliSearch;

/**
 *
 */
class ProductIndexer implements IIndexer
{
	/**
	 *
	 */
	protected const array FIELDS = [
		'ID',
		'NAME',
		'PREVIEW_TEXT',
		'DETAIL_TEXT',
		'ACTIVE',
		'CML2_LINK',
	];

	/**
	 * @param int $catalogIblockId
	 * @param int $skuIblockId
	 *
	 * @throws LoaderException
	 */
	public function __construct(
		protected int $catalogIblockId,
		protected int $skuIblockId
	) {
		Loader::includeModule('iblock');
		Loader::includeModule('catalog');
	}

	/**
	 * @return MeiliSearch
	 */
	public function getClient(): MeiliSearch
	{
		return new Product();
	}

	/**
	 * @param array|int|null $id
	 *
	 * @return Result
	 * @throws ArgumentException
	 */
	public function index(null|array|int $id = null): Result
	{
		$result = new Result();
		$products = $this->getProducts((array)$id);
		$this->setSkuProducts($products);
		$indexer = $this->getClient();
		if ($products['ACTIVE']) {
			$activeResult = $indexer->addDocuments($products['ACTIVE'], 'id');
		}
		if ($products['DEACTIVATED']) {
			$deactivatedResult = $indexer->deleteDocuments($products['DEACTIVATED']);
		}
		$result->setData([
			'ACTIVE' => $activeResult,
			'DEACTIVATED' => $deactivatedResult,
		]);
		return $result;
	}


	/**
	 * @param array $id
	 *
	 * @return Result
	 * @throws \Exception
	 */
	public function delete(array $id): Result
	{
		return $this->getClient()->deleteDocuments($id);
	}


	/**
	 * @param array $product
	 *
	 * @return void
	 */
	protected function filterFields(array $product): array
	{
		foreach ($product as $key => $fieldValue) {
			if (!in_array($key, static::FIELDS)) {
				unset($product[$key]);
			} else {
				$product[$key] = strip_tags($fieldValue);
			}
		}
		return $product;
	}

	/**
	 * @param array $productIds
	 * @return array
	 */
	protected function getProducts(array $productIds = []): array
	{
		$filter = [
			'IBLOCK_ID' => $this->catalogIblockId,
		];
		if ($productIds) {
			$filter['ID'] = $productIds;
		}
		$select = [
			'ID',
			'ACTIVE',
			'IBLOCK_ID',
			'DETAIL_TEXT',
			'PREVIEW_TEXT',
			'NAME',
			'IBLOCK_SECTION_ID',
			'PROPERTY_*',
		];
		$result = [];
		$elements = \CIBlockElement::GetList([], $filter, false, false, $select);
		while ($element = $elements->GetNextElement()) {
			$productFields = (array)$element->GetFields();
			$productFields = $this->filterFields($productFields);
			$productProperties = (array)$element->GetProperties();
			$productProperties = $this->prepareProperties($productProperties);
			$productProperties['SYNONYMS'] = $productProperties['SYNONYMS'] ?? '';
			$productFields = array_merge($productFields, $productProperties);
			$productFields['id'] = $productFields['ID'];
			if ($productFields['ACTIVE'] === 'Y') {
				$result['ACTIVE'][$productFields['ID']] = $productFields;
			} else {
				$result['DEACTIVATED'][] = $productFields['ID'];
			}
		}

		return $result;
	}

	/**
	 * @param array $products
	 *
	 * @return void
	 * @throws ArgumentException
	 */
	protected function setSkuProducts(array &$products)
	{
		if (!$products['ACTIVE']) {
			return;
		}
		$productIds = array_keys($products['ACTIVE']);
		if (empty($productIds)) {
			throw new ArgumentException('Empty product ids after search by id', [
				'$products' => $products,
			]);
		}

		$filter = [
			'=IBLOCK_ID' => $this->skuIblockId,
			'=PROPERTY_CML2_LINK' => $productIds,
		];

		$select = [
			'IBLOCK_ID',
			'NAME',
			'ID',
			'PROPERTY_*',
		];

		$elements = \CIBlockElement::GetList([], $filter, false, false, $select);
		while ($element = $elements->GetNextElement()) {
			$productFields = (array)$element->GetFields();
			$productFields = $this->filterFields($productFields);
			$productPropertiesSource = (array)$element->GetProperties();
			$productProperties = $this->prepareProperties($productPropertiesSource);
			$productFields = array_merge($productFields, $productProperties);
			$productId = $productPropertiesSource['CML2_LINK']['VALUE'];
			$products['ACTIVE'][$productId]['SKU'][$productFields['ID']] = $productFields;
			$products['ACTIVE'][$productId]['SD_GROUP'] = array_merge(
				(array)$products['ACTIVE'][$productId]['SD_GROUP'],
				(array)$productProperties['SD_GROUP']
			);
			$products['ACTIVE'][$productId]['SD_GROUP'] = array_unique($products['ACTIVE'][$productId]['SD_GROUP']);
		}
	}


	/**
	 * @param array $properties
	 * @return array
	 */
	protected function prepareProperties(array $properties): array
	{
		$resultProperties = [];
		foreach ($properties as $property) {
			if (($property['USER_TYPE'] == 'MyModuleCheckbox') && (bool)$property['VALUE']) {
				$resultProperties[$property['CODE']] = $property['NAME'];
			} elseif ($property['CODE'] === 'PRIORITY') {
				$resultProperties[mb_strtolower($property['CODE'])] = $property['VALUE'];
			} elseif ($property['CODE'] === 'SD_GROUP') {
				$resultProperties[$property['CODE']] = $property['VALUE'];
			} elseif (is_numeric($property['VALUE'])) {
				continue;
			} elseif ($property['VALUE'] && ($property['USER_TYPE'] !== 'MyModuleCheckbox')) {
				if (is_array($property['VALUE'])) {
					$property['VALUE'] = implode(' ', $property['VALUE']);
				}
				$resultProperties[$property['CODE']] = $property['VALUE'];
			}
		}
		return $resultProperties;
	}
}