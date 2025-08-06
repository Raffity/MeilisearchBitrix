<?php

namespace MyModule\Custom\Service\search;

use Bitrix\Main\ArgumentException;
use Bitrix\Main\Config\Option;
use Bitrix\Main\Result;
use MyModule\Custom\Logger\Logger;

/**
 *
 */
abstract class Search
{
    use Logger;

    protected string $host = '';
    protected int $port = 0;
    protected string $apiKey = '';
    protected string $indexPrefix = '';


    /**
     * @throws ArgumentException
     */
    public function __construct()
    {
        $this->initParams();
    }

    /** @return string */
    abstract public function getEntityName(): string;

    /**
     * @param array $documents
     * @param string|null $primaryKey
     * @return mixed
     */
    abstract public function addDocuments(array $documents, ?string $primaryKey = null): Result;

    /**
     * @param array $ids
     * @return mixed
     */
    abstract public function deleteDocuments(array $ids): Result;

    /**
     * @param array $documents
     * @param string|null $primaryKey
     * @return Result
     */
    abstract public function updateDocuments(array $documents, ?string $primaryKey = null): Result;

    /**
     * @param string $query
     * @param array $searchParams
     * @param array $options
     *
     * @return Result
     */
    abstract public function search(string $query, array $searchParams = [], array $options = []): Result;

    /**
     * @param string|null $primaryKey
     * @return Result
     */
    abstract public function createIndex(?string $primaryKey = 'id'): Result;

    /** @return Result */
    abstract public function deleteIndex(): Result;


    /**
     * @return void
     * @throws ArgumentException
     */
    protected function initParams()
    {
        $this->host = Option::get('MyModule.custom', 'search_host');
        $this->port = Option::get('MyModule.custom', 'search_port');
        $this->apiKey = Option::get('MyModule.custom', 'search_api_key');
        $this->indexPrefix = Option::get('MyModule.custom', 'search_prefix_index');
        if (empty($this->host) || empty($this->port)) {
            throw new ArgumentException('Empty required params');
        }
    }

    /**
     * @return string
     */
    public function getIndexName(): string
    {
        return $this->indexPrefix . '_' . $this->getEntityName();
    }
}