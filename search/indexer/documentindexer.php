<?php

namespace MyModule\Custom\Service\Search\Indexer;

use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use Bitrix\Main\Result;
use MyModule\Custom\Service\Search\Entity\Document;
use MyModule\Custom\Service\Search\MeiliSearch;

/**
 *
 */
class DocumentIndexer implements IIndexer
{
	/**
	 * @param int $documentsIblockId
	 *
	 * @throws LoaderException
	 */
	public function __construct(
		protected int $documentsIblockId,
	) {
		Loader::includeModule('iblock');
	}

	/**
	 * @return MeiliSearch
	 */
	public function getClient(): MeiliSearch
	{
		return new Document();
	}

	/**
	 * @param array|int|null $id
	 *
	 * @return Result
	 * @throws \Exception
	 */
	public function index(null|array|int $id = null): Result
	{
		$result = new Result();
		$documents = $this->getDocuments((array)$id);
		$indexer = $this->getClient();
		if($documents['ACTIVE']){
			$activeResult = $indexer->addDocuments($documents['ACTIVE'], 'id');
		}
		if($documents['DEACTIVATED']){
			$deactivatedResult = $indexer->deleteDocuments($documents['DEACTIVATED']);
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
	 * @param array|null $id
	 *
	 * @return array
	 */
	protected function getDocuments(?array $id): array
	{
		$result = [];
		$filter = [
			'IBLOCK_ID' => $this->documentsIblockId,
			'!PROPERTY_FILES' => false,
		];
		if ($id) {
			$filter['ID'] = $id;
		}
		$select = [
			'ID', 'IBLOCK_ID', 'NAME', 'ACTIVE',
		];
		$elements = \CIBlockElement::GetList([], $filter, false, false, $select);
		while ($element = $elements->Fetch()) {
			if($element['ACTIVE'] === 'Y'){
				$element['id'] = $element['ID'];
				$result['ACTIVE'][$element['ID']] = $element;
			}
			else {
				$result['DEACTIVATED'][] = $element['ID'];
			}
		}
		return $result;
	}
}