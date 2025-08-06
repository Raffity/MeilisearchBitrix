<?php

namespace MyModule\Custom\Service\Search\Indexer;

use Bitrix\Main\Result;
use MyModule\Custom\Service\Search\MeiliSearch;

/**
 *
 */
interface IIndexer
{
	/**
	 * @param int|array|null $id
	 *
	 * @return Result
	 */
	public function index(null|int|array $id = null): Result;

	/**
	 * @param array $id
	 *
	 * @return Result
	 */
	public function delete(array $id): Result;

	/**
	 * @return MeiliSearch
	 */
	public function getClient(): MeiliSearch;
}