<?php

namespace MyModule\Custom\Service\Search\Entity;

use Bitrix\Main\Result;
use MyModule\Custom\Service\Search\MeiliSearch;


/**
 *
 */
class System extends MeiliSearch
{
	/**
	 * @return string
	 */
	public function getEntityName(): string
	{
		return 'system';
	}

	/**
	 * @return array[]
	 */
	public function getSearchParams(): array
	{
		return [
			'attributesToSearchOn' => ['NAME', 'PREVIEW_TEXT', 'DETAIL_TEXT', 'SYNONYMS'],
			'attributesToRetrieve' => ['ID', 'LINK_VALUE'],
			'sort' => ['priority:desc'],
		];
	}


	/**
	 * @param string|null $primaryKey
	 *
	 * @return Result
	 */
	public function createIndex(?string $primaryKey = null): Result
	{
		$parentResult = parent::createIndex($primaryKey);
		$this->index()->updateRankingRules([
			'exactness',
			'words',
			'typo',
			'proximity',
			'attribute',
			'attribute:priority:desc',
			'sort',
		]);
		$this->index()->updateSortableAttributes(['priority']);
		return $parentResult;
	}
}