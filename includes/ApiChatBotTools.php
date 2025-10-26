<?php
/**
 * ChatBot Tools API模块 - 定义 LLM 可以调用的 MediaWiki 工具
 * 
 * @file
 * @ingroup Extensions
 */

namespace MediaWiki\Extension\ChatBot;

use MediaWiki\MediaWikiServices;

class ApiChatBotTools {
	
	/**
	 * 获取所有可用的 Tools 定义列表（OpenAI Function Calling 格式）
	 */
	public static function getToolsDefinition() {
		return [
			[
				'type' => 'function',
				'function' => [
					'name' => 'search_pages',
					'description' => '在 MediaWiki 中搜索页面标题。返回匹配的页面标题列表。',
					'parameters' => [
						'type' => 'object',
						'properties' => [
							'search' => [
								'type' => 'string',
								'description' => '要搜索的页面标题关键词'
							],
							'limit' => [
								'type' => 'number',
								'description' => '返回结果的最大数量（默认 10）',
								'default' => 10
							]
						],
						'required' => ['search']
					]
				]
			],
			[
				'type' => 'function',
				'function' => [
					'name' => 'get_page_content',
					'description' => '获取指定页面的原始内容（Wikitext 格式）。',
					'parameters' => [
						'type' => 'object',
						'properties' => [
							'title' => [
								'type' => 'string',
								'description' => '页面标题'
							]
						],
						'required' => ['title']
					]
				]
			],
			[
				'type' => 'function',
				'function' => [
					'name' => 'get_page_rendered',
					'description' => '获取指定页面的渲染后的 HTML 内容。',
					'parameters' => [
						'type' => 'object',
						'properties' => [
							'title' => [
								'type' => 'string',
								'description' => '页面标题'
							]
						],
						'required' => ['title']
					]
				]
			],
			[
				'type' => 'function',
				'function' => [
					'name' => 'search_content',
					'description' => '在页面内容中搜索关键词。返回包含该关键词的页面列表。',
					'parameters' => [
						'type' => 'object',
						'properties' => [
							'search' => [
								'type' => 'string',
								'description' => '要搜索的内容关键词'
							],
							'limit' => [
								'type' => 'number',
								'description' => '返回结果的最大数量（默认 10）',
								'default' => 10
							]
						],
						'required' => ['search']
					]
				]
			],
			[
				'type' => 'function',
				'function' => [
					'name' => 'get_recent_changes',
					'description' => '获取最近的页面更改列表。',
					'parameters' => [
						'type' => 'object',
						'properties' => [
							'limit' => [
								'type' => 'number',
								'description' => '返回结果的最大数量（默认 50）',
								'default' => 50
							]
						]
					]
				]
			],
			[
				'type' => 'function',
				'function' => [
					'name' => 'get_categories',
					'description' => '获取页面的所有分类标签。',
					'parameters' => [
						'type' => 'object',
						'properties' => [
							'title' => [
								'type' => 'string',
								'description' => '页面标题'
							]
						],
						'required' => ['title']
					]
				]
			],
			[
				'type' => 'function',
				'function' => [
					'name' => 'get_all_categories',
					'description' => '获取 wiki 中所有可用的分类标签列表。',
					'parameters' => [
						'type' => 'object',
						'properties' => [
							'limit' => [
								'type' => 'number',
								'description' => '返回结果的最大数量（默认 100）',
								'default' => 100
							]
						]
					]
				]
			],
			[
				'type' => 'function',
				'function' => [
					'name' => 'get_user_info',
					'description' => '获取当前登录用户的信息。',
					'parameters' => [
						'type' => 'object',
						'properties' => [
							'info' => [
								'type' => 'string',
								'description' => '占位参数（此工具无需参数）'
							]
						]
					]
				]
			],
			[
				'type' => 'function',
				'function' => [
					'name' => 'get_all_pages',
					'description' => '获取 wiki 中所有页面的标题列表。',
					'parameters' => [
						'type' => 'object',
						'properties' => [
							'limit' => [
								'type' => 'number',
								'description' => '返回结果的最大数量（默认 100）',
								'default' => 100
							],
							'offset' => [
								'type' => 'number',
								'description' => '起始位置（从 0 开始，默认 0）',
								'default' => 0
							],
							'namespace' => [
								'type' => 'number',
								'description' => '命名空间（0=主命名空间，默认 -1 表示所有命名空间）',
								'default' => -1
							]
						]
					]
				]
			],
			[
				'type' => 'function',
				'function' => [
					'name' => 'get_subpages',
					'description' => '获取指定页面的所有子页面。子页面是指标题以"父页面/"开头的页面。',
					'parameters' => [
						'type' => 'object',
						'properties' => [
							'title' => [
								'type' => 'string',
								'description' => '父页面标题'
							],
							'limit' => [
								'type' => 'number',
								'description' => '返回结果的最大数量（默认 100）',
								'default' => 100
							]
						],
						'required' => ['title']
					]
				]
			]
		];
	}
	
	/**
	 * 执行 Tool 调用
	 */
	public static function executeTool($toolName, $arguments) {
		$services = MediaWikiServices::getInstance();
		
		switch ($toolName) {
			case 'search_pages':
				return self::searchPages($services, $arguments);
			
			case 'get_page_content':
				return self::getPageContent($services, $arguments);
			
			case 'get_page_rendered':
				return self::getPageRendered($services, $arguments);
			
			case 'search_content':
				return self::searchContent($services, $arguments);
			
			case 'get_recent_changes':
				return self::getRecentChanges($services, $arguments);
			
			case 'get_categories':
				return self::getCategories($services, $arguments);
			
			case 'get_all_categories':
				return self::getAllCategories($services, $arguments);
			
			case 'get_user_info':
				return self::getUserInfo($services, $arguments);
			
		case 'get_all_pages':
			return self::getAllPages($services, $arguments);
		
		case 'get_subpages':
			return self::getSubpages($services, $arguments);
		
		default:
			return [
				'error' => 'Unknown tool: ' . $toolName
			];
		}
	}
	
	/**
	 * 搜索页面
	 */
	private static function searchPages($services, $arguments) {
		$search = $arguments['search'] ?? '';
		$limit = $arguments['limit'] ?? 10;
		
		// 首先尝试精确匹配标题
		$titleFactory = $services->getTitleFactory();
		$titleObj = $titleFactory->newFromText($search);
		
		if ($titleObj && $titleObj->exists()) {
			return [
				'results' => [[
					'title' => $titleObj->getText(),
					'url' => $titleObj->getFullURL(),
				]]
			];
		}
		
		// 如果精确匹配失败，尝试模糊搜索
		// 去掉特殊字符进行搜索
		$searchCleaned = preg_replace('/[\/:：]/', ' ', $search);
		
		// 使用 SearchEngine API 进行搜索
		$searchEngineFactory = $services->getSearchEngineFactory();
		$searchEngine = $searchEngineFactory->create();
		$searchEngine->setLimitOffset($limit, 0);
		$searchEngine->setNamespaces([NS_MAIN]);
		
		// 搜索标题和内容
		$results = $searchEngine->searchText($searchCleaned);
		
		if (!$results || !($results instanceof \ISearchResultSet)) {
			return ['error' => 'Search failed'];
		}
		
		$pages = [];
		$i = 0;
		foreach ($results->getIterator() as $result) {
			if ($i >= $limit) {
				break;
			}
			
			$title = $result->getTitle();
			if ($title && $title->exists()) {
				$pages[] = [
					'title' => $title->getText(),
					'url' => $title->getFullURL(),
				];
				$i++;
			}
		}
		
		return count($pages) > 0 ? ['results' => $pages] : ['error' => 'No results found'];
	}
	
	/**
	 * 获取页面原始内容
	 */
	private static function getPageContent($services, $arguments) {
		$title = $arguments['title'] ?? '';
		
		if (empty($title)) {
			return ['error' => 'Title is required'];
		}
		
		$titleFactory = $services->getTitleFactory();
		$wikiPageFactory = $services->getWikiPageFactory();
		
		// 尝试多种标题格式
		$titleVariants = [
			$title,
			str_replace('/', '_', $title),  // 替换斜杠
			str_replace('：', ':', $title),  // 替换中文冒号
		];
		
		$titleObj = null;
		foreach ($titleVariants as $variant) {
			$titleObj = $titleFactory->newFromText($variant);
			if ($titleObj && $titleObj->exists()) {
				break;
			}
		}
		
		if (!$titleObj || !$titleObj->exists()) {
			return ['error' => 'Page not found: ' . $title];
		}
		
		$page = $wikiPageFactory->newFromTitle($titleObj);
		$revision = $page->getRevisionRecord();
		
		if (!$revision) {
			return ['error' => 'No revision found'];
		}
		
		$content = $revision->getContent(\MediaWiki\Revision\SlotRecord::MAIN);
		if (!$content) {
			return ['error' => 'No content found'];
		}
		
		return [
			'title' => $titleObj->getFullText(),
			'content' => $content->getText()
		];
	}
	
	/**
	 * 获取页面渲染后的内容
	 */
	private static function getPageRendered($services, $arguments) {
		$title = $arguments['title'] ?? '';
		
		if (empty($title)) {
			return ['error' => 'Title is required'];
		}
		
		$titleFactory = $services->getTitleFactory();
		$wikiPageFactory = $services->getWikiPageFactory();
		$parser = $services->getParser();
		
		$titleObj = $titleFactory->newFromText($title);
		if (!$titleObj || !$titleObj->exists()) {
			return ['error' => 'Page not found: ' . $title];
		}
		
		$page = $wikiPageFactory->newFromTitle($titleObj);
		$revision = $page->getRevisionRecord();
		
		if (!$revision) {
			return ['error' => 'No revision found'];
		}
		
		$content = $revision->getContent(\MediaWiki\Revision\SlotRecord::MAIN);
		if (!$content) {
			return ['error' => 'No content found'];
		}
		
		// 解析并渲染内容
		$options = \ParserOptions::newFromUserAndLang(
			\MediaWikiServices::getInstance()->getUserFactory()->newAnonymous(),
			\MediaWikiServices::getInstance()->getContentLanguage()
		);
		
		$output = $parser->parse($content->getText(), $titleObj, $options);
		
		return [
			'title' => $title,
			'html' => $output->getText()
		];
	}
	
	/**
	 * 在内容中搜索
	 */
	private static function searchContent($services, $arguments) {
		// 使用相同的搜索逻辑
		return self::searchPages($services, $arguments);
	}
	
	/**
	 * 获取最近更改
	 */
	private static function getRecentChanges($services, $arguments) {
		$limit = intval($arguments['limit'] ?? 50);
		
		// 使用 MediaWiki 内部 API
		$changes = [];
		
		// 使用 PageSelectQueryBuilder 获取最近更新的页面
		$pageStore = $services->getPageStore();
		$db = $services->getDBLoadBalancer()->getConnectionRef(DB_REPLICA);
		
		// 获取最近更新的页面 ID
		$res = $db->newSelectQueryBuilder()
			->select(['page_id', 'page_title', 'page_namespace'])
			->from('page')
			->join('revision', null, 'rev_page=page_id')
			->where(['rev_id = page_latest'])
			->orderBy('rev_timestamp', 'DESC')
			->limit($limit)
			->caller(__METHOD__)
			->fetchResultSet();
		
		$titleFactory = $services->getTitleFactory();
		foreach ($res as $row) {
			$title = $titleFactory->newFromID($row->page_id);
			if ($title && $title->exists()) {
				$changes[] = [
					'title' => $title->getPrefixedText(),
					'url' => $title->getFullURL()
				];
			}
		}
		
		return count($changes) > 0 ? ['changes' => $changes, 'count' => count($changes)] : ['error' => 'No recent changes found'];
	}
	
	/**
	 * 获取页面的分类
	 */
	private static function getCategories($services, $arguments) {
		$title = $arguments['title'] ?? '';
		
		if (empty($title)) {
			return ['error' => 'Title is required'];
		}
		
		$titleFactory = $services->getTitleFactory();
		$wikiPageFactory = $services->getWikiPageFactory();
		
		// 尝试多种标题格式
		$titleVariants = [
			$title,
			str_replace('/', '_', $title),
			str_replace('：', ':', $title),
		];
		
		$titleObj = null;
		foreach ($titleVariants as $variant) {
			$titleObj = $titleFactory->newFromText($variant);
			if ($titleObj && $titleObj->exists()) {
				break;
			}
		}
		
		if (!$titleObj || !$titleObj->exists()) {
			return ['error' => 'Page not found: ' . $title];
		}
		
		// 使用 WikiPage::getCategories() API
		$page = $wikiPageFactory->newFromTitle($titleObj);
		$categories = $page->getCategories();
		
		$categoryList = [];
		foreach ($categories as $category) {
			if ($category->getNamespace() === NS_CATEGORY) {
				$categoryList[] = $category->getText();
			}
		}
		
		return ['categories' => $categoryList, 'count' => count($categoryList)];
	}
	
	/**
	 * 获取所有分类
	 */
	private static function getAllCategories($services, $arguments) {
		$limit = intval($arguments['limit'] ?? 100);
		
		// 使用 PageStore API
		$pageStore = $services->getPageStore();
		$titleFactory = $services->getTitleFactory();
		
		// 使用 PageSelectQueryBuilder 查询分类命名空间
		$pages = $pageStore->newSelectQueryBuilder()
			->whereNamespace(NS_CATEGORY)
			->orderByPageId()
			->limit($limit)
			->caller(__METHOD__)
			->fetchPageRecords();
		
		$categories = [];
		foreach ($pages as $page) {
			$title = $titleFactory->castFromPageIdentity($page);
			if ($title) {
				$categories[] = $title->getText();
			}
		}
		
		return ['categories' => $categories, 'total' => count($categories)];
	}
	
	/**
	 * 获取用户信息
	 */
	private static function getUserInfo($services, $arguments) {
		global $wgUser;
		
		if (!$wgUser || $wgUser->isAnon()) {
			return [
				'user' => [
					'id' => 0,
					'name' => 'Anonymous',
					'groups' => []
				]
			];
		}
		
		return [
			'user' => [
				'id' => $wgUser->getId(),
				'name' => $wgUser->getName(),
				'groups' => $wgUser->getGroups(),
				'editcount' => $wgUser->getEditCount()
			]
		];
	}
	
	/**
	 * 获取所有页面标题
	 */
	private static function getAllPages($services, $arguments) {
		$limit = intval($arguments['limit'] ?? 100);
		$namespace = intval($arguments['namespace'] ?? -1);
		
		// 使用 PageStore API
		$pageStore = $services->getPageStore();
		$titleFactory = $services->getTitleFactory();
		$namespaceInfo = $services->getNamespaceInfo();
		
		$queryBuilder = $pageStore->newSelectQueryBuilder()
			->orderByPageId()
			->limit($limit)
			->caller(__METHOD__);
		
		// 如果指定了命名空间，添加过滤条件
		if ($namespace >= 0) {
			$queryBuilder->whereNamespace($namespace);
		}
		
		$pages = $queryBuilder->fetchPageRecords();
		
		$pageList = [];
		foreach ($pages as $page) {
			$title = $titleFactory->castFromPageIdentity($page);
			if ($title) {
				$pageList[] = $title->getPrefixedText();
			}
		}
		
		return [
			'pages' => $pageList,
			'total' => count($pageList),
			'limit' => $limit,
			'namespace' => $namespace
		];
	}
	
	/**
	 * 获取页面的所有子页面
	 */
	private static function getSubpages($services, $arguments) {
		$title = $arguments['title'] ?? '';
		$limit = intval($arguments['limit'] ?? 100);
		
		if (empty($title)) {
			return ['error' => 'Title is required'];
		}
		
		$titleFactory = $services->getTitleFactory();
		$pageStore = $services->getPageStore();
		
		// 尝试获取父标题对象
		$titleVariants = [
			$title,
			str_replace('/', '_', $title),  // 替换斜杠
			str_replace('：', ':', $title),  // 替换中文冒号
		];
		
		$parentTitleObj = null;
		foreach ($titleVariants as $variant) {
			$parentTitleObj = $titleFactory->newFromText($variant);
			if ($parentTitleObj && $parentTitleObj->exists()) {
				break;
			}
		}
		
		if (!$parentTitleObj || !$parentTitleObj->exists()) {
			return ['error' => 'Page not found: ' . $title];
		}
		
		// 使用 PageStore::getSubpages() API
		$parentPage = $pageStore->getPageByTitle($parentTitleObj);
		if (!$parentPage) {
			return ['error' => 'Failed to load parent page'];
		}
		
		$subpageRecords = $pageStore->getSubpages($parentPage, $limit);
		$subpages = [];
		
		foreach ($subpageRecords as $subpageRecord) {
			$subpageTitle = $titleFactory->castFromPageIdentity($subpageRecord);
			if ($subpageTitle) {
				$subpages[] = [
					'title' => $subpageTitle->getFullText(),
					'url' => $subpageTitle->getFullURL(),
				];
			}
		}
		
		return [
			'parent' => $parentTitleObj->getFullText(),
			'subpages' => $subpages,
			'count' => count($subpages)
		];
	}
	
}
