<?php

namespace MyModule\Custom\Service\Search\Indexer;

use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use Bitrix\Main\Result;
use Exception;
use MyModule\Custom\Service\Search\Entity\System;
use MyModule\Custom\Service\Search\MeiliSearch;


/**
 *
 */
class SystemIndexer implements IIndexer
{
	/**
	 * @param int $systemIblockId
	 *
	 * @throws LoaderException
	 */
	public function __construct(
		protected int $systemIblockId,
	) {
		Loader::includeModule('iblock');
	}

	/**
	 * @return MeiliSearch
	 */
	public function getClient(): MeiliSearch
	{
		return new System();
	}

	/**
	 * @param array|int|null $id
	 *
	 * @return Result
	 * @throws Exception
	 */
	public function index(array|int|null $id = null): Result
	{
		$result = new Result();
		$documents = $this->getSystems((array)$id);
		$indexer = $this->getClient();
		if ($documents['ACTIVE']) {
			$activeResult = $indexer->addDocuments($documents['ACTIVE'], 'id');
		}
		if ($documents['DEACTIVATED']) {
			$deactivatedResult = $indexer->deleteDocuments($documents['DEACTIVATED']);
		}
		$result->setData([
			'ACTIVE' => $activeResult,
			'DEACTIVATED' => $deactivatedResult,
		]);
		return $result;
	}

	/**
	 * @param array|null $id
	 *
	 * @return array
	 */
	protected function getSystems(?array $id): array
	{
		$result = [];
		$filter = [
			'IBLOCK_ID' => $this->systemIblockId,
		];
		if ($id) {
			$filter['ID'] = $id;
		}
		$select = [
			'ID',
			'IBLOCK_ID',
			'NAME',
			'ACTIVE',
			'PREVIEW_TEXT',
			'DETAIL_TEXT',
			'PROPERTY_SYNONYMS',
			'PROPERTY_PRIORITY',
		];
		$elements = \CIBlockElement::GetList([], $filter, false, false, $select);
		while ($element = $elements->Fetch()) {
			$id = $element['ID'];
			if ($element['ACTIVE'] === 'Y') {
				$result['ACTIVE'][$id] = [
					'id' => $id,
					'ID' => $id,
					'NAME' => $element['NAME'],
					'PREVIEW_TEXT' => strip_tags($element['PREVIEW_TEXT']),
					'DETAIL_TEXT' => strip_tags($element['DETAIL_TEXT']),
					'SYNONYMS' => $element['PROPERTY_SYNONYMS_VALUE'],
					'priority' => $element['PROPERTY_PRIORITY_VALUE'],
				];
			} else {
				$result['DEACTIVATED'][] = $id;
			}
		}
		return $result;
	}

	/**
	 * @param array $id
	 *
	 * @return Result
	 * @throws Exception
	 */
	public function delete(array $id): Result
	{
		return $this->getClient()->deleteDocuments($id);
	}
}