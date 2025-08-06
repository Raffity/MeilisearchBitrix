<?php

namespace MyModule\Custom\Service\Search\Entity;

use Bitrix\Main\Result;
use MyModule\Custom\Service\Search\MeiliSearch;

/**
 *
 */
class Product extends MeiliSearch
{
	/**
	 * @return string
	 */
	public function getEntityName(): string
	{
		return 'product';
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
		$this->index()->updateFilterableAttributes(['SD_GROUP']);
		return $parentResult;
	}


	/**
	 * @return array[]
	 */
	public function getSearchParams(): array
	{
		return [
			'attributesToSearchOn' => ['NAME', 'PREVIEW_TEXT', 'SYNONYMS'],
			'attributesToRetrieve' => ['ID'],
			'sort' => ['priority:desc'],
		];
	}

	/**
	 * @param string $query
	 * @param array $searchParams
	 * @param array $options
	 *
	 * @return Result
	 */
	public function search(string $query, array $searchParams = [], array $options = []): Result
	{
		return parent::search(
			$query,
			$searchParams,
			$options,
		);
	}
}