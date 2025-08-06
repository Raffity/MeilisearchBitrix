<?php

namespace MyModule\Custom\Service\Search\Entity;

use Bitrix\Main\Result;
use MyModule\Custom\Service\Search\MeiliSearch;

class Document extends MeiliSearch
{
	/**
	 * @return string
	 */
	public function getEntityName(): string
	{
		return 'document';
	}


	/**
	 * @return array
	 */
	public function getSearchParams(): array
	{
		return [
			'attributesToSearchOn' => ['NAME'],
			'attributesToRetrieve' => ['ID'],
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
		$searchParams = [...$searchParams, ...$this->getSearchParams()];
		return parent::search(
			$query,
			$searchParams,
			$options,
		);
	}
}