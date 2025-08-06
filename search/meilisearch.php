<?php

namespace MyModule\Custom\Service\Search;

use Bitrix\Main\Error;
use Bitrix\Main\Result;
use Meilisearch\Client;
use Meilisearch\Contracts\MultiSearchFederation;
use Meilisearch\Contracts\SearchQuery;
use Meilisearch\Endpoints\Indexes;

/**
 *
 */
class MeiliSearch extends Search
{
	public const PACKAGE_SIZE = 50;
	public ?Client $client = null;

	/**
	 * @throws \Bitrix\Main\ArgumentException
	 */
	public function __construct()
	{
		parent::__construct();
		$this->client = $this->getClient();
	}

	/**
	 * @return Client
	 */
	protected function getClient(): Client
	{
		if ($this->client) {
			return $this->client;
		}
		$host = $this->host . ':' . $this->port;
		return new Client($host, $this->apiKey, new \GuzzleHttp\Client(['timeout' => 5]));
	}

	/**
	 * @return array
	 */
	public function getSearchParams(): array
	{
		return [];
	}

	/**
	 *
	 * @param string|null $primaryKey
	 *
	 * @return Result
	 */
	public function createIndex(?string $primaryKey = null): Result
	{
		$result = new Result();
		try {
			$result->setData(
				$this->client->createIndex($this->getIndexName(), ['primaryKey' => $primaryKey]),
			);
			$this->index()->updateTypoTolerance([
				'enabled' => true,
				'minWordSizeForTypos' => [
					'oneTypo' => 6,
					'twoTypos' => 12,
				],
			]);
			$this->index()->updatePrefixSearch(false);
		} catch (\Throwable $exception) {
			$result->addError((new Error($exception->getMessage())));
		}
		return $result;
	}
	/**
	 * @return Indexes
	 */
	protected function index(): Indexes
	{
		return $this->getClient()->index($this->getIndexName());
	}

	/**
	 * Удалить индекс.
	 *
	 * @return \Bitrix\Main\Result
	 */
	public function deleteIndex(): Result
	{
		$result = new Result();
		try {
			$result->setData($this->index()->delete());
		} catch (\Throwable $exception) {
			$result->addError((new Error($exception->getMessage())));
		}
		return $result;
	}

	/**
	 * @param array $documents
	 * @param string|null $primaryKey
	 *
	 * @return \Bitrix\Main\Result
	 */
	public function addDocuments(array $documents, ?string $primaryKey = null): Result
	{
		$result = new Result();
		if (!$documents) {
			$result->addError((new Error('Empty documents')));
			return $result;
		}
		$packages = array_chunk($documents, static::PACKAGE_SIZE);
		try {
			$resultAdd = [];
			foreach ($packages as $package) {
				$resultAdd[] = $this->index()->addDocuments($package, $primaryKey);
			}
			$result->setData($resultAdd);
		} catch (\Throwable $exception) {
			$result->addError((new Error($exception->getMessage())));
		}
		return $result;
	}

	/**
	 * Обновить документы.
	 *
	 * @param array $documents
	 * @param string|null $primaryKey
	 *
	 * @return \Bitrix\Main\Result
	 */
	public function updateDocuments(array $documents, ?string $primaryKey = null): Result
	{
		return $this->addDocuments($documents, $primaryKey);
	}

	/**
	 *
	 * @param array $ids
	 *
	 * @return \Bitrix\Main\Result
	 * @throws \Exception
	 */
	public function deleteDocuments(array $ids): Result
	{
		$result = new Result();
		try {
			$result->setData($this->index()->deleteDocuments($ids));
		} catch (\Throwable $exception) {
			$result->addError((new Error($exception->getMessage())));
		}
		return $result;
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
		$result = new Result();
		try {
			$searchResult = $this->index()->search($query, $searchParams, $options);
			$result->setData($searchResult->toArray());
		} catch (\Throwable $exception) {
			$result->addError((new Error($exception->getMessage())));
		}
		return $result;
	}

	/**
	 * @param array $options
	 * @param MultiSearchFederation|null $federation
	 *
	 * @return Result
	 */
	public function multiSearch(array $options, ?MultiSearchFederation $federation = null): Result
	{
		$result = new Result();
		try {
			$list = $this->client->multiSearch($options, $federation);
			$result->setData($list);
		} catch (\Throwable $exception) {
			$result->addError((new Error($exception->getMessage())));
		}
		return $result;
	}

	/**
	 * @return string
	 * @throws \Exception
	 */
	public function getEntityName(): string
	{
		throw new \Exception('Not implemented');
	}

	/**
	 * @throws \Exception
	 */
	public function getSearchQuery(string $query): SearchQuery
	{
		$searchQuery = new SearchQuery();
		$searchQuery->setQuery($query);
		$searchQuery->setIndexUid($this->getIndexName());
		$params = $this->getSearchParams();
		$mappings = [
			'attributesToSearchOn' => 'setAttributesToSearchOn',
			'filter' => 'setFilter',
			'sort' => 'setSort',
			'attributesToRetrieve' => 'setAttributesToRetrieve',
			'showRankingScore' => 'setShowRankingScore',
			'rankingScoreThreshold' => 'setRankingScoreThreshold',
		];
		foreach ($mappings as $param => $method) {
			if (!empty($params[$param])) {
				$searchQuery->$method($params[$param]);
			}
		}
		return $searchQuery;
	}
}