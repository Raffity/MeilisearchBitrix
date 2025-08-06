<?php

namespace MyModule\Custom\Service\Search\Entity;

use MyModule\Custom\Service\Search\MeiliSearch;

/**
 *
 */
class Page extends MeiliSearch
{
	/**
	 * @return string
	 */
	public function getEntityName(): string
	{
		return 'page';
	}

	/**
	 * @return array
	 */
	public function getSearchParams(): array
	{
		return [
			'attributesToSearchOn' => ['TITLE', 'BODY'],
			'attributesToRetrieve' => ['ID', 'TITLE', 'URL'],
		];
	}
}