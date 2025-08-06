<?php

namespace MyModule\Custom\Service\Search;

use Bitrix\Main\LoaderException;
use MyModule\Custom\Service\Search\Indexer\DocumentIndexer;
use MyModule\Custom\Service\Search\Indexer\IIndexer;
use MyModule\Custom\Service\Search\Indexer\ProductIndexer;
use MyModule\Custom\Service\Search\Indexer\SystemIndexer;
use MyModule\Custom\Utils\Config;

/**
 *
 */
class EventHandler
{

	/**
	 * @param array $fields
	 *
	 * @return void
	 * @throws LoaderException
	 */
	public static function updateSearchDocument(array $fields)
	{
		$entity = static::getEntityClass($fields);
		$id = static::getCorrectId($fields);
		$entity?->index([$id]);
	}


	/**
	 * @param array $fields
	 *
	 * @return void
	 * @throws LoaderException
	 */
	public static function deleteSearchDocument(array $fields)
	{
		$catalogIblockId = Config::get('CATALOG_IBLOCK_ID');
		$documentsIblockId = Config::get('DOCUMENTS_IBLOCK_ID');
		$systemIblockId = Config::get('SYSTEM_IBLOCK_ID');
		$indexIblocks = [$catalogIblockId, $documentsIblockId, $systemIblockId];
		if(in_array($fields['IBLOCK_ID'],$indexIblocks )) {
			$entity = static::getEntityClass($fields);
			$entity?->delete([$fields['ID']]);
		}
	}


	/**
	 * @param $fields
	 * @return int
	 */
	protected static function getCorrectId($fields): int
	{
		$correctId = $fields['ID'];
		if(static::isSku($fields['IBLOCK_ID'])){
			$correctId = static::getParentId($fields['IBLOCK_ID'], $fields['ID']);
		}
		return $correctId;
	}


	/**
	 * @param int $iblockId
	 * @param int $id
	 * @return mixed
	 */
	protected static function getParentId(int $iblockId, int $id)
	{
		$parent = \CIBlockElement::GetList([], [
			'IBLOCK_ID' => $iblockId,
			'ID' => $id,
		], false, false, [
			'ID', 'IBLOCK_ID', 'PROPERTY_CML2_LINK'
		])->Fetch();
		return $parent['PROPERTY_CML2_LINK_VALUE'];
	}


	/**
	 * @param int $iblockId
	 * @return bool
	 */
	protected static function isSku(int $iblockId): bool
	{
		$skuIblockId = Config::get('SKU_IBLOCK_ID');
		return $iblockId == $skuIblockId;
	}


	/**
	 * @param $fields
	 *
	 * @return IIndexer|null
	 * @throws \Bitrix\Main\LoaderException
	 */
	protected static function getEntityClass($fields): ?IIndexer
	{
		/** @var IIndexer $entity */
		$entity = null;
		$catalogIblockId = Config::get('CATALOG_IBLOCK_ID');
		$skuIblockId = Config::get('SKU_IBLOCK_ID');
		$documentsIblockId = Config::get('DOCUMENTS_IBLOCK_ID');
		$systemIblockId = Config::get('SYSTEM_IBLOCK_ID');
		switch ($fields['IBLOCK_ID']) {
			case $skuIblockId:
			case $catalogIblockId:
				$entity = new ProductIndexer($catalogIblockId, $skuIblockId);
				break;
			case $documentsIblockId:
				$entity = new DocumentIndexer($documentsIblockId);
				break;
			case $systemIblockId:
				$entity = new SystemIndexer($systemIblockId);
		}
		return $entity;
	}
}