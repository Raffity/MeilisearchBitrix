<?php

namespace MyModule\Custom\Service\Search\Indexer;

use Bitrix\Landing\Internals\BlockTable;
use Bitrix\Landing\Internals\EO_Landing;
use Bitrix\Landing\Landing;
use Bitrix\Main\ArgumentException;
use Bitrix\Main\Entity\ReferenceField;
use Bitrix\Main\Error;
use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Event as OrmEvent;
use Bitrix\Main\ORM\Fields\ExpressionField;
use Bitrix\Main\ORM\Fields\Relations\OneToMany;
use Bitrix\Main\ORM\Objectify\EntityObject as OrmEntityObject;
use Bitrix\Main\ORM\Query\Filter\Condition;
use Bitrix\Main\ORM\Query\Join;
use Bitrix\Main\ORM\Query\Query;
use Bitrix\Main\Result;
use Bitrix\Main\SystemException;
use MyModule\Custom\Logger\Logger;
use MyModule\Custom\Service\Search\Entity\Page;
use MyModule\Custom\Service\Search\MeiliSearch;

/**
 *
 */
class PageIndexer implements IIndexer
{
	use Logger;

	/**
	 * @var string[]
	 */
	public array $selectForQuery = [
		'ID',
		'SITE.SMN_SITE_ID',
		'TITLE',
		'DATE_PUBLIC',
		'BLOCKS.ID',
		'BLOCKS.LID',
		'BLOCKS.SEARCH_CONTENT',
	];

	/**
	 * @param class-string<DataManager> $dataClass
	 */
	public function __construct(
		public string $dataClass = '\Bitrix\Landing\Internals\LandingTable',
		protected ?MeiliSearch $pageEntity = null,
	) {
		$this->pageEntity = $this->getClient();
	}

	/**
	 * @return MeiliSearch
	 */
	public function getClient(): MeiliSearch
	{
		return new Page();
	}

	/**
	 * @param array|int|null $id
	 *
	 * @return Result
	 * @throws ArgumentException
	 * @throws LoaderException
	 * @throws SystemException
	 * @throws ObjectPropertyException
	 */
	public function index(array|int|null $id = null): Result
	{
		if (!($result = $this->checkIncludesModule())->isSuccess()) {
			return $result;
		}
		$landingPagesRes = $this->getQueryPublicPage($id)->exec();
		$indexData = [];
		while ($landingPage = $landingPagesRes->fetchObject()) {
			if($data = static::getPageData($landingPage)){
				$indexData[] = $data;
			}
		}
		return $this->pageEntity->addDocuments($indexData, 'id');
	}


	/**
	 * @param array $id
	 *
	 * @return Result
	 * @throws \Exception
	 */
	public function delete(array $id): Result
	{
		return $this->pageEntity->deleteDocuments($id);
	}

	/**
	 * @param int|null $idLandingPage
	 *
	 * @return string|null
	 */
	public function getIndexItemId(?int $idLandingPage): ?string
	{
		return $idLandingPage ? ('page_' . $idLandingPage) : null;
	}

	/**
	 * @param int|null $id
	 *
	 * @return Query
	 * @throws ArgumentException
	 * @throws SystemException
	 */
	public function getQueryPublicPage(?int $id = null): Query
	{
		if (!BlockTable::getEntity()->hasField('ACTIVE_LANDING')) {
			BlockTable::getEntity()->addField(
				new ReferenceField(
					'ACTIVE_LANDING',
					$this->dataClass,
					Join::on('this.LID', 'ref.ID')
						->where('this.ACTIVE', 'Y')
						->where('this.DELETED', 'N')
						->where('this.PUBLIC', 'Y'),
				),
			);
		}
		if (!$this->dataClass::getEntity()->hasField('BLOCKS')) {
			$this->dataClass::getEntity()->addField(
				new OneToMany(
					'BLOCKS',
					BlockTable::class,
					'ACTIVE_LANDING',
				),
			);
		}
		$query = ($this->dataClass)::query()
			->where('ACTIVE', 'Y')
			->where('DELETED', 'N')
			->whereNot('FOLDER_ID', null)
			->setSelect($this->selectForQuery);
		if ($id) {
			$query->where('ID', $id);
		}
		return $query;
	}

	/**
	 * @param OrmEntityObject|EO_Landing $landingPage
	 *
	 * @return array|null
	 * @throws ArgumentException
	 * @throws LoaderException
	 * @throws SystemException
	 */
	public function getPageData(OrmEntityObject|EO_Landing $landingPage): ?array
	{
		if (!$this->checkIncludesModule()->isSuccess()) {
			return null;
		}
		$landingPage->fill($this->selectForQuery);
		$landing = Landing::createInstance(0);
		$url = $landing->getPublicUrl($landingPage->getId(), false);
		$searchContent = [];
		foreach ($landingPage->get('BLOCKS') as $block) {
			$content = $block->get('SEARCH_CONTENT');
			if($content){
				$searchContent[] = $content;
			}
		}
		$id = $this->getIndexItemId($landingPage->getId());
		if(!$searchContent){
			return null;
		}
		return [
			'id' => $id,
			'ID' => $id,
			'TITLE' => $landingPage->get('TITLE'),
			'SITE_ID' => $landingPage->get('SITE')?->get('SMN_SITE_ID'),
			'URL' => $url,
			'BODY' => implode(PHP_EOL, $searchContent),
		];
	}

	/**
	 * @param int $idLandingPage
	 *
	 * @return Result
	 * @throws LoaderException
	 * @throws \Exception
	 */
	public function deletePageIndex(int $idLandingPage): Result
	{
		if (!($result = $this->checkIncludesModule())->isSuccess()) {
			return $result;
		}
		$this->pageEntity->deleteDocuments([$this->getIndexItemId($idLandingPage)]);
		return $result;
	}

	/**
	 * @return Result
	 * @throws LoaderException
	 */
	public function setPageIndexing(): Result
	{
		if (!($result = $this->checkIncludesModule())->isSuccess()) {
			return $result;
		}
		foreach (
			[
				DataManager::EVENT_ON_AFTER_ADD,
				DataManager::EVENT_ON_AFTER_UPDATE,
				DataManager::EVENT_ON_AFTER_DELETE,
			] as $eventCode
		) {
			Landing::callback($eventCode, function (OrmEvent $event)
			{
				try {
					/** @var OrmEntityObject $ormEntityOb */
					$ormEntityOb = $event->getParameter('object');
					$landingSearch = new static();
					$customEntityOb = $landingSearch
						->getQueryPublicPage()
						->where('ID', $ormEntityOb->getId())
						->fetchObject();
					$needDelete = true;
					if ($customEntityOb) {
						$pageData = $landingSearch->getPageData($customEntityOb);
						if($pageData){
							$this->pageEntity->addDocuments([$pageData], 'id');
							$needDelete = false;
						}
					}
					if($needDelete) {
						$landingSearch->deletePageIndex($ormEntityOb->getId());
					}
				} catch (\Throwable $throwable) {
					static::$logger->error($throwable->getMessage());
				}
			});
		}
		return $result;
	}


	/**
	 * @return Result
	 * @throws LoaderException
	 */
	protected function checkIncludesModule(): Result
	{
		$result = new Result();
		if (!Loader::includeModule('landing')) {
			return $result->addError(new Error('Не удалось подключить модуль "landing"'));
		}
		return $result;
	}
}