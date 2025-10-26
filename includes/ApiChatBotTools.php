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
		
		// 使用 SearchEngine API 进行搜索
		$searchEngineFactory = $services->getSearchEngineFactory();
		$searchEngine = $searchEngineFactory->create();
		$searchEngine->setLimitOffset($limit, 0);
		$searchEngine->setNamespaces([NS_MAIN]);
		
		// 搜索标题和内容
		$results = $searchEngine->searchText($search);
		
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
		
		return [
			'title' => $title,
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
		
		// 使用 RecentChange 类获取最近更改
		$changes = [];
		$count = 0;
		
		// 通过数据库查询，但使用正确的 API
		$db = $services->getDBLoadBalancer()->getConnectionRef(DB_REPLICA);
		$res = $db->newSelectQueryBuilder()
			->select(['rc_title', 'rc_timestamp', 'rc_user_text', 'rc_comment_text'])
			->from('recentchanges')
			->where(['rc_type' => [RC_EDIT, RC_NEW]])
			->orderBy('rc_timestamp', 'DESC')
			->limit($limit)
			->caller(__METHOD__)
			->fetchResultSet();
		
		foreach ($res as $row) {
			$changes[] = [
				'title' => $row->rc_title,
				'timestamp' => $row->rc_timestamp,
				'user' => $row->rc_user_text,
				'comment' => $row->rc_comment_text
			];
			$count++;
		}
		
		return $count > 0 ? ['changes' => $changes] : ['error' => 'No recent changes found'];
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
		$titleObj = $titleFactory->newFromText($title);
		
		if (!$titleObj || !$titleObj->exists()) {
			return ['error' => 'Page not found: ' . $title];
		}
		
		$pageId = $titleObj->getArticleID();
		$db = $services->getDBLoadBalancer()->getConnectionRef(DB_REPLICA);
		
		$res = $db->select(
			'categorylinks',
			['cl_to'],
			['cl_from' => $pageId],
			__METHOD__,
			['LIMIT' => 50]
		);
		
		$categories = [];
		foreach ($res as $row) {
			$categories[] = $row->cl_to;
		}
		
		return ['categories' => $categories];
	}
	
	/**
	 * 获取所有分类
	 */
	private static function getAllCategories($services, $arguments) {
		$limit = intval($arguments['limit'] ?? 100);
		
		$db = $services->getDBLoadBalancer()->getConnectionRef(DB_REPLICA);
		
		// 查询所有分类（在 category 命名空间的页面）
		$res = $db->newSelectQueryBuilder()
			->select(['page_title'])
			->from('page')
			->where(['page_namespace' => NS_CATEGORY])
			->orderBy('page_title')
			->limit($limit)
			->caller(__METHOD__)
			->fetchResultSet();
		
		$categories = [];
		foreach ($res as $row) {
			$categories[] = str_replace('_', ' ', $row->page_title); // 将下划线替换为空格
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
		$offset = intval($arguments['offset'] ?? 0);
		$namespace = intval($arguments['namespace'] ?? -1);
		
		$db = $services->getDBLoadBalancer()->getConnectionRef(DB_REPLICA);
		
		$queryBuilder = $db->newSelectQueryBuilder()
			->select(['page_title', 'page_namespace'])
			->from('page')
			->orderBy('page_title')
			->limit($limit)
			->offset($offset)
			->caller(__METHOD__);
		
		// 如果指定了命名空间，添加过滤条件
		if ($namespace >= 0) {
			$queryBuilder->where(['page_namespace' => $namespace]);
		}
		
		$res = $queryBuilder->fetchResultSet();
		
		$pages = [];
		foreach ($res as $row) {
			$title = str_replace('_', ' ', $row->page_title); // 将下划线替换为空格
			
			// 如果需要显示命名空间
			if ($row->page_namespace == 0) {
				$pages[] = $title;
			} else {
				// 添加命名空间前缀
				$nsText = $services->getNamespaceInfo()->getCanonicalName($row->page_namespace);
				$pages[] = ($nsText ? $nsText . ':' : '') . $title;
			}
		}
		
		return [
			'pages' => $pages,
			'total' => count($pages),
			'limit' => $limit,
			'offset' => $offset,
			'namespace' => $namespace
		];
	}
	
}
