<?php
/**
 *
 * Board Announcements extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2023 phpBB Limited <https://www.phpbb.com>
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace phpbb\boardannouncements\controller;

use phpbb\boardannouncements\ext;

require_once __DIR__ . '/../../../../../includes/functions_acp.php';

class acp_controller_test extends \phpbb_test_case
{
	/** @var bool A return value for confirm_box() */
	public static $confirm = true;

	/** @var bool A return value for check_form_key() */
	public static $valid_form = false;

	/** @var array A return value for make_forum_select() */
	public static $forum_options = [];

	/** @var string|null URL passed to redirect() */
	public static $redirect_url;

	/** @var bool Whether the ACP move test captures redirects */
	public static $capture_redirect = false;

	/** @var bool Whether adm_back_link() returns the URL for assertions */
	public static $show_back_link_url = false;

	/** @var \PHPUnit\Framework\MockObject\MockObject|\phpbb\boardannouncements\manager\manager */
	protected $manager;

	/** @var \PHPUnit\Framework\MockObject\MockObject|\phpbb\db\driver\driver_interface */
	protected $db;

	/** @var string */
	protected $sql_layer = 'mysqli';

	/** @var \PHPUnit\Framework\MockObject\MockObject|\phpbb\config\config */
	protected $config;

	/** @var \PHPUnit\Framework\MockObject\MockObject|\phpbb\controller\helper */
	protected $controller_helper;

	/** @var \PHPUnit\Framework\MockObject\MockObject|\phpbb\group\helper */
	protected $group_helper;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \PHPUnit\Framework\MockObject\MockObject|\phpbb\log\log */
	protected $log;

	/** @var \PHPUnit\Framework\MockObject\MockObject|\phpbb\request\request */
	protected $request;

	/** @var \PHPUnit\Framework\MockObject\MockObject|\phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/** @var string root_path */
	protected $root_path;

	/** @var string php_ext */
	protected $php_ext;

	/** @var string Custom form action */
	protected $u_action;

	/**
	 * Setup test environment
	 */
	protected function setUp(): void
	{
		parent::setUp();
		self::$confirm = true;
		self::$valid_form = false;
		self::$forum_options = [];
		self::$redirect_url = null;
		self::$show_back_link_url = false;

		global $cache, $phpbb_container, $phpbb_dispatcher, $user, $phpbb_root_path, $phpEx;

		// This is needed to set up the s9e text formatter services
		$this->get_test_case_helpers()->set_s9e_services($phpbb_container);

		// Load/Mock classes required by the controller class
		$cache = new \phpbb_mock_cache;
		$lang_loader = new \phpbb\language\language_file_loader($phpbb_root_path, $phpEx);
		$this->language = new \phpbb\language\language($lang_loader);
		$this->config = $this->getMockBuilder('\phpbb\config\config')
			->disableOriginalConstructor()
			->getMock();
		$this->controller_helper = $this->getMockBuilder('\phpbb\controller\helper')
			->disableOriginalConstructor()
			->getMock();
		$this->group_helper = $this->getMockBuilder('\phpbb\group\helper')
			->disableOriginalConstructor()
			->getMock();
		$this->template = $this->getMockBuilder('\phpbb\template\template')
			->disableOriginalConstructor()
			->getMock();
		$this->log = $this->getMockBuilder('\phpbb\log\log')
			->disableOriginalConstructor()
			->getMock();
		$this->request = $this->getMockBuilder('\phpbb\request\request')
			->disableOriginalConstructor()
			->getMock();
		$this->user = $user = new \phpbb\user($this->language, '\phpbb\datetime');
		$user->data['user_id'] = 2;
		$user->data['user_form_salt'] = '';
		$user->data['user_timezone'] = 'UTC';
		$user->data['user_options'] = 230271;
		$user->optionset('viewcensors', true);
		$user->optionset('viewimg', true);
		$user->optionset('viewsmilies', true);

		$this->root_path = $phpbb_root_path;
		$this->php_ext = $phpEx;

		$this->u_action = $phpbb_root_path . 'adm/index.php?i=-phpbb-boardannouncements-acp-main_module&mode=settings';

		// Global variables
		$phpbb_dispatcher = new \phpbb_mock_event_dispatcher();

		$this->manager = $this->getMockBuilder('\phpbb\boardannouncements\manager\manager')
			->disableOriginalConstructor()
			->getMock();
		$this->db = $this->createMock('\phpbb\db\driver\driver_interface');
		$this->db->method('get_sql_layer')
			->willReturnCallback(function () {
				return $this->sql_layer;
			});
	}

	/**
	 * Create our controller
	 *
	 * @return \phpbb\boardannouncements\controller\acp_controller
	 */
	protected function get_controller()
	{
		$controller = new \phpbb\boardannouncements\controller\acp_controller(
			$this->manager,
			$this->db,
			$this->config,
			$this->group_helper,
			$this->controller_helper,
			$this->language,
			$this->log,
			$this->request,
			$this->template,
			$this->user,
			new \phpbb\pagination($this->template, $this->user, $this->controller_helper, $GLOBALS['phpbb_dispatcher']),
			$this->root_path,
			$this->php_ext
		);
		$controller->set_page_url($this->u_action);

		return $controller;
	}

	/**
	 * Data for test_mode_manage
	 *
	 * @return array Array of test data
	 */
	public static function data_mode_manage()
	{
		return [
			['add', 'action_add'],
			['preview', 'action_preview'],
			['delete', 'action_delete'],
			['move', 'action_move'],
			['settings', 'action_settings'],
			['archive', 'action_archive'],
			['reset', 'action_reset'],
			['duplicate', 'action_duplicate'],
			['bulk', 'action_bulk'],
			['', 'list_announcements'],
			[null, 'list_announcements'],
			['unknown', 'list_announcements'],
		];
	}

	/**
	 * Test mode_manage()
	 *
	 * @dataProvider data_mode_manage
	 */
	public function test_mode_manage($action, $expected)
	{
		$controller = $this->getMockBuilder('\phpbb\boardannouncements\controller\acp_controller')
			->onlyMethods([
				'action_add',
				'action_preview',
				'action_delete',
				'action_move',
				'action_settings',
				'action_archive',
				'action_reset',
				'action_duplicate',
				'action_bulk',
				'list_announcements',
			])
			->setConstructorArgs([
				$this->manager,
				$this->db,
				$this->config,
				$this->group_helper,
				$this->controller_helper,
				$this->language,
				$this->log,
				$this->request,
				$this->template,
				$this->user,
				new \phpbb\pagination($this->template, $this->user, $this->controller_helper, $GLOBALS['phpbb_dispatcher']),
				$this->root_path,
				$this->php_ext
			])
			->getMock();

		$this->request->expects(self::once())
			->method('variable')
			->willReturn($action);

		$controller->expects(self::once())
			->method($expected);

		$controller->mode_manage();
	}

	/**
	 * Test list_announcements()
	 *
	 * @return void
	 */
	public function test_list_announcements()
	{
		$controller = $this->get_controller();
		$this->user->data['user_timezone'] = 'Asia/Tokyo';

		$rows = [
			[
				'announcement_id'			=> 1,
				'announcement_description'	=> '',
				'announcement_enabled'		=> 1,
				'announcement_state'		=> ext::STATUS_PUBLISHED,
				'announcement_timestamp'	=> 734284394,
				'announcement_expiry'		=> 0,
				'announcement_locations'	=> '',
				'announcement_users'		=> 0,
				'announcement_tone'		=> '',
				'announcement_dismissable'	=> false,
			],
			[
				'announcement_id'			=> 2,
				'announcement_description'	=> '',
				'announcement_enabled'		=> 1,
				'announcement_state'		=> ext::STATUS_PUBLISHED,
				'announcement_timestamp'	=> 797442794,
				'announcement_expiry'		=> 0,
				'announcement_locations'	=> '[-1,1]',
				'announcement_users'		=> 0,
			],
			[
				'announcement_id'			=> 3,
				'announcement_description'	=> '',
				'announcement_enabled'		=> 1,
				'announcement_state'		=> ext::STATUS_PUBLISHED,
				'announcement_timestamp'	=> 681493994,
				'announcement_expiry'		=> 1644162794,
				'announcement_locations'	=> '[]',
				'announcement_users'		=> 0,
			],
		];

		$this->manager->expects(self::once())
			->method('get_announcements')
			->willReturn($rows);

		$assignment = 0;
		$assignment_checks = [
			function ($data) use ($rows) {
				return $data['DESCRIPTION'] === 'BOARD_ANNOUNCEMENTS_UNTITLED'
					&& $data['TONE'] === ''
					&& !$data['S_CAN_SHOW_AGAIN']
					&& $data['CREATED_DATE'] === $this->user->format_date($rows[0]['announcement_timestamp'], ext::DATE_FORMAT)
					&& $data['EXPIRY_DATE'] === ''
					&& $data['S_MOVE_UP_DISABLED']
					&& !$data['S_MOVE_DOWN_DISABLED'];
			},
			function ($data) use ($rows) {
				return $data['TONE'] === ext::TONE_INFO
					&& $data['S_CAN_SHOW_AGAIN']
					&& $data['CREATED_DATE'] === $this->user->format_date($rows[1]['announcement_timestamp'], ext::DATE_FORMAT)
					&& $data['EXPIRY_DATE'] === ''
					&& !$data['S_MOVE_UP_DISABLED']
					&& !$data['S_MOVE_DOWN_DISABLED'];
			},
			function ($data) use ($rows) {
				return $data['CREATED_DATE'] === $this->user->format_date($rows[2]['announcement_timestamp'], ext::DATE_FORMAT)
					&& $data['EXPIRY_DATE'] === $this->user->format_date($rows[2]['announcement_expiry'], ext::DATE_FORMAT)
					&& !$data['S_CAN_SHOW_AGAIN']
					&& !$data['S_MOVE_UP_DISABLED']
					&& $data['S_MOVE_DOWN_DISABLED'];
			},
		];
		$this->template->expects(self::exactly(3))
			->method('assign_block_vars')
			->with(
				'announcements',
				self::callback(function ($data) use (&$assignment, $assignment_checks) {
					return $assignment_checks[$assignment++]($data);
				})
			);

		$this->template->expects(self::once())
			->method('assign_vars')
			->with(self::callback(function ($data) {
				return $data['U_ACTION'] === $this->u_action
					&& $data['S_STATUS_FILTER'] === ext::STATUS_ALL
					&& $data['S_SEARCH_QUERY'] === ''
					&& !$data['S_FILTERS_ACTIVE'];
			}));

		$this->request->expects(self::exactly(4))
			->method('variable')
			->willReturnMap([
				['action', '', false, \phpbb\request\request_interface::REQUEST, ''],
				['status', ext::STATUS_ALL, false, \phpbb\request\request_interface::REQUEST, ext::STATUS_ALL],
				['q', '', true, \phpbb\request\request_interface::REQUEST, ''],
				['start', 0, false, \phpbb\request\request_interface::REQUEST, 0],
			]);

		$controller->mode_manage();
	}

	/**
	 * Verify filtering precedes pagination and only global endpoints prevent reordering.
	 *
	 * @dataProvider pagination_data
	 * @param string $status Display status filter
	 * @param string $query Request-escaped search text
	 * @param int $requested_start Requested page offset
	 * @param array $expected_ids Announcement IDs expected on the page
	 * @param int $total_pages Expected number of pages
	 */
	public function test_list_announcements_paginates($status, $query, $requested_start, $expected_ids, $total_pages)
	{
		$rows = [];
		for ($id = 1; $id <= 23; $id++)
		{
			$rows[] = [
				'announcement_id' => $id,
				'announcement_description' => $id % 2 ? 'Test &amp; news' : 'Update',
				'announcement_enabled' => $id !== 1,
				'announcement_state' => ext::STATUS_PUBLISHED,
			];
		}
		$this->manager->method('get_announcements')->willReturn($rows);
		$this->request->method('variable')->willReturnCallback(function ($name, $default) use ($status, $query, $requested_start) {
			return ['status' => $status, 'q' => $query, 'start' => $requested_start][$name] ?? $default;
		});

		$displayed = $links = [];
		$this->template->method('assign_block_vars')->willReturnCallback(function ($block, $data) use (&$displayed, &$links) {
			if ($block === 'announcements')
			{
				$displayed[] = $data;
			}
			if ($block === 'pagination')
			{
				$links[] = $data;
			}
		});
		$this->get_controller()->mode_manage();

		self::assertSame($expected_ids, array_column($displayed, 'ID'));
		self::assertEquals($total_pages, max(array_column($links, 'PAGE_NUMBER')));
		self::assertSame($status !== ext::STATUS_ALL, $displayed[0]['S_MOVE_UP_DISABLED']);
		self::assertTrue(end($displayed)['S_MOVE_DOWN_DISABLED']);
		if ($status === ext::STATUS_ALL)
		{
			self::assertStringContainsString('&amp;start=20&amp;action=move', $displayed[0]['U_MOVE_UP']);
		}
		else
		{
			self::assertStringContainsString('&amp;status=active&amp;q=Test%20%26%20news', $links[0]['PAGE_URL']);
		}
	}

	/**
	 * Data for test_list_announcements_paginates().
	 *
	 * @return array
	 */
	public static function pagination_data()
	{
		return [
			'last page after list shrinks' => [ext::STATUS_ALL, '', 30, [21, 22, 23], 3],
			'filtered second page' => [ext::STATUS_ACTIVE, 'Test &amp; news', 10, [23], 2],
		];
	}

	/**
	 * Search and status filters work together and lock ordering in a partial list.
	 */
	public function test_list_announcements_filters_message_text()
	{
		$controller = $this->get_controller();
		$rows = [
			['announcement_id' => 1, 'announcement_description' => 'First', 'announcement_text' => 'Nothing here', 'announcement_enabled' => true, 'announcement_state' => ext::STATUS_PUBLISHED],
			['announcement_id' => 2, 'announcement_description' => 'Second', 'announcement_text' => 'Hidden Needle in message', 'announcement_enabled' => true, 'announcement_state' => ext::STATUS_PUBLISHED],
			['announcement_id' => 3, 'announcement_description' => 'Third', 'announcement_text' => 'Needle', 'announcement_state' => ext::STATUS_DRAFT],
		];

		$this->request->method('variable')
			->willReturnCallback(static function ($name, $default = null) {
				return [
					'action' => '',
					'status' => ext::STATUS_ACTIVE,
					'q' => 'Needle',
				][$name] ?? $default;
			});
		$this->manager->expects(self::once())
			->method('get_announcements')
			->willReturn($rows);
		$this->template->expects(self::once())
			->method('assign_block_vars')
			->with('announcements', self::callback(static function ($data) {
				return $data['ID'] === 2
					&& $data['DESCRIPTION'] === 'Second'
					&& $data['S_MOVE_UP_DISABLED']
					&& $data['S_MOVE_DOWN_DISABLED'];
			}));
		$this->template->expects(self::once())
			->method('assign_vars')
			->with(self::callback(static function ($data) {
				return $data['S_STATUS_FILTER'] === ext::STATUS_ACTIVE
					&& $data['S_SEARCH_QUERY'] === 'Needle'
					&& $data['S_FILTERS_ACTIVE'];
			}));

		$controller->mode_manage();
	}

	public function test_list_announcements_does_not_search_generated_untitled_label()
	{
		$controller = $this->get_controller();
		$rows = [
			[
				'announcement_id' => 1,
				'announcement_description' => '',
				'announcement_title' => '',
				'announcement_text' => 'Migrated announcement text',
				'announcement_enabled' => true,
				'announcement_state' => ext::STATUS_PUBLISHED,
			],
			[
				'announcement_id' => 2,
				'announcement_description' => 'Named announcement',
				'announcement_title' => '',
				'announcement_text' => 'Other text',
				'announcement_enabled' => true,
				'announcement_state' => ext::STATUS_PUBLISHED,
			],
		];
		$this->request->method('variable')->willReturnCallback(static function ($name, $default = null) {
			return ['action' => '', 'status' => ext::STATUS_ALL, 'q' => 'untitled'][$name] ?? $default;
		});
		$this->manager->expects(self::once())->method('get_announcements')->willReturn($rows);
		$this->template->expects(self::never())->method('assign_block_vars');

		$controller->mode_manage();
	}

	public function test_list_announcements_decodes_ncr_before_case_insensitive_search()
	{
		$controller = $this->get_controller();
		$rows = [[
			'announcement_id' => 1,
			'announcement_description' => '&#1050;&#1048;&#1056;&#1048;&#1051;&#1051;&#1048;&#1062;&#1040;',
			'announcement_title' => '',
			'announcement_text' => '',
			'announcement_enabled' => true,
			'announcement_state' => ext::STATUS_PUBLISHED,
		]];
		$this->request->method('variable')->willReturnCallback(static function ($name, $default = null) {
			return ['action' => '', 'status' => ext::STATUS_ALL, 'q' => 'кириллица'][$name] ?? $default;
		});
		$this->manager->expects(self::once())->method('get_announcements')->willReturn($rows);
		$this->template->expects(self::once())
			->method('assign_block_vars')
			->with('announcements', self::callback(static function ($data) {
				return $data['ID'] === 1;
			}));

		$controller->mode_manage();
	}

	public function test_list_announcements_searches_decoded_entities()
	{
		$controller = $this->get_controller();
		$rows = [[
			'announcement_id' => 1,
			'announcement_description' => 'Fish &amp; Chips',
			'announcement_title' => '',
			'announcement_text' => '',
			'announcement_enabled' => true,
			'announcement_state' => ext::STATUS_PUBLISHED,
		]];
		$this->request->method('variable')->willReturnCallback(static function ($name, $default = null) {
			return ['action' => '', 'status' => ext::STATUS_ALL, 'q' => 'Fish &amp; Chips'][$name] ?? $default;
		});
		$this->manager->expects(self::once())->method('get_announcements')->willReturn($rows);
		$this->template->expects(self::once())
			->method('assign_block_vars')
			->with('announcements', self::callback(static function ($data) {
				return $data['ID'] === 1;
			}));
		$this->template->expects(self::once())
			->method('assign_vars')
			->with(self::callback(static function ($data) {
				return $data['S_SEARCH_QUERY'] === 'Fish &amp; Chips';
			}));

		$controller->mode_manage();
	}

	/**
	 * @dataProvider announcement_label_data
	 */
	public function test_announcement_label(array $row, $expected)
	{
		$controller = $this->get_controller();
		$method = new \ReflectionMethod($controller, 'get_announcement_label');
		$method->setAccessible(true);

		self::assertSame($expected, $method->invoke($controller, array_replace([
			'announcement_description' => '',
			'announcement_title' => '',
			'announcement_text' => '',
			'announcement_uid' => '',
		], $row)));
	}

	public static function announcement_label_data()
	{
		return [
			'description is preserved' => [
				['announcement_description' => 'Café &amp; Tea', 'announcement_text' => 'Ignored message'],
				'Café &amp; Tea',
			],
			'short message' => [
				['announcement_text' => 'Short message'],
				'Short message',
			],
			'formatted message is truncated' => [
				['announcement_text' => '[b:abcde]Maintenance tonight at 10 PM[/b:abcde]', 'announcement_uid' => 'abcde'],
				'Maintenance tonight …',
			],
			'html entity is not split' => [
				['announcement_text' => str_repeat('A', 19) . '&amp;B'],
				str_repeat('A', 19) . '&amp;…',
			],
			'title takes priority over message' => [
				['announcement_title' => 'Public title', 'announcement_text' => 'Ignored message'],
				'Public title',
			],
			'empty readable message uses fallback' => [
				[],
				'BOARD_ANNOUNCEMENTS_UNTITLED',
			],
		];
	}

	public function test_announcement_label_truncates_only_content()
	{
		$controller = $this->get_controller();
		$method = new \ReflectionMethod($controller, 'get_announcement_label');
		$method->setAccessible(true);
		$label = 'Café 😀 中文 Кириллица&&&&&';
		$defaults = [
			'announcement_description' => '',
			'announcement_title' => '',
			'announcement_text' => '',
			'announcement_uid' => '',
		];

		foreach ([
			'description' => [
				['announcement_description' => utf8_htmlspecialchars($label)],
				utf8_htmlspecialchars($label),
			],
			'title' => [
				['announcement_title' => utf8_htmlspecialchars($label)],
				utf8_htmlspecialchars($label),
			],
			'content' => [
				['announcement_text' => utf8_htmlspecialchars($label)],
				'Café 😀 中文 Кириллица&amp;…',
			],
		] as $source => [$row, $expected])
		{
			self::assertSame($expected, $method->invoke($controller, array_replace($defaults, $row)), $source);
		}
	}

	public function test_announcement_label_does_not_truncate_exact_limit()
	{
		$controller = $this->get_controller();
		$method = new \ReflectionMethod($controller, 'get_announcement_label');
		$method->setAccessible(true);

		self::assertSame('Café 😀 中文 Кириллица&amp;', $method->invoke($controller, [
			'announcement_description' => '',
			'announcement_title' => '',
			'announcement_text' => 'Café 😀 中文 Кириллица&amp;',
			'announcement_uid' => '',
		]));
	}

	public function test_announcement_label_preserves_trusted_language_strings()
	{
		$this->language = $this->getMockBuilder('\phpbb\language\language')
			->disableOriginalConstructor()
			->onlyMethods(['add_lang', 'lang'])
			->getMock();
		$this->language->method('lang')->willReturnCallback(static function ($key) {
			return $key === 'BOARD_ANNOUNCEMENTS_UNTITLED' ? 'Untitled & ready' : '&hellip;';
		});
		$controller = $this->get_controller();
		$method = new \ReflectionMethod($controller, 'get_announcement_label');
		$method->setAccessible(true);
		$defaults = [
			'announcement_description' => '',
			'announcement_title' => '',
			'announcement_text' => '',
			'announcement_uid' => '',
		];

		self::assertSame('Untitled & ready', $method->invoke($controller, $defaults));
		self::assertSame(str_repeat('A', 20) . '&hellip;', $method->invoke($controller, array_replace($defaults, [
			'announcement_text' => str_repeat('A', 21),
		])));
	}

	public function test_list_announcements_rejects_unknown_status_filter()
	{
		$controller = $this->get_controller();
		$this->request->method('variable')->willReturnCallback(static function ($name, $default = null) {
			return ['action' => '', 'status' => 'unknown', 'q' => ''][$name] ?? $default;
		});
		$this->manager->expects(self::once())->method('get_announcements')->willReturn([]);
		$this->template->expects(self::once())->method('assign_vars')->with(self::callback(static function ($data) {
			return $data['S_STATUS_FILTER'] === ext::STATUS_ALL && !$data['S_FILTERS_ACTIVE'];
		}));

		$controller->mode_manage();
	}

	/**
	 * Stored special-group identifiers are resolved through phpBB's group API.
	 */
	public function test_get_group_options_uses_group_helper()
	{
		$controller = $this->get_controller();
		$result = new \stdClass();
		$this->db->expects(self::once())->method('sql_query')->willReturn($result);
		$this->db->expects(self::exactly(2))->method('sql_fetchrow')->with($result)->willReturnOnConsecutiveCalls([
			'group_id' => 5,
			'group_name' => 'REGISTERED',
		], false);
		$this->db->expects(self::once())->method('sql_freeresult')->with($result);
		$this->group_helper->expects(self::once())
			->method('get_name')
			->with('REGISTERED')
			->willReturn('Registered users');

		$method = new \ReflectionMethod($controller, 'get_group_options');
		$method->setAccessible(true);
		self::assertSame([[
			'ID' => 5,
			'NAME' => 'Registered users',
			'S_SELECTED' => true,
		]], $method->invoke($controller, [5]));
	}

	public function test_new_announcement_defaults_to_draft()
	{
		$controller = $this->get_controller();
		$method = new \ReflectionMethod($controller, 'announcement_defaults');
		$method->setAccessible(true);
		$defaults = $method->invoke($controller);

		self::assertSame(ext::STATUS_DRAFT, $defaults['announcement_state']);
		self::assertFalse($defaults['announcement_enabled']);
	}

	/**
	 * @dataProvider location_mode_data
	 */
	public function test_get_location_mode($locations, $expected)
	{
		$this->manager->method('decode_json')->willReturnCallback(static function ($value) {
			return json_decode($value, true);
		});
		$controller = $this->get_controller();
		$method = new \ReflectionMethod($controller, 'get_location_mode');
		$method->setAccessible(true);

		self::assertSame($expected, $method->invoke($controller, $locations));
	}

	public function test_get_location_options_preserves_hierarchy_and_selection()
	{
		self::$forum_options = [
			1 => ['padding' => '', 'selected' => false, 'forum_id' => 1, 'forum_name' => 'Parent'],
			9 => ['padding' => '&nbsp; &nbsp;', 'selected' => true, 'forum_id' => 9, 'forum_name' => 'Child'],
			2 => ['padding' => '', 'selected' => false, 'forum_id' => 2, 'forum_name' => 'Other category'],
		];
		$this->manager->method('decode_json')->with('[-1,9]')->willReturn([ext::INDEX_ONLY, 9]);
		$controller = $this->get_controller();
		$method = new \ReflectionMethod($controller, 'get_location_options');
		$method->setAccessible(true);

		$options = $method->invoke($controller, '[-1,9]');

		self::assertSame([ext::INDEX_ONLY, 1, 9, 2], array_keys($options));
		self::assertSame([ext::INDEX_ONLY, 1, 9, 2], array_column($options, 'forum_id'));
		self::assertSame([0, 0, 1, 0], array_column($options, 'depth'));
		self::assertSame([true, false, true, false], array_column($options, 'selected'));
	}

	/**
	 * @dataProvider status_data
	 */
	public function test_status_is_derived_from_lifecycle(array $row, $expected)
	{
		$controller = $this->get_controller();
		$method = new \ReflectionMethod($controller, 'get_status');
		$method->setAccessible(true);

		self::assertSame($expected, $method->invoke($controller, $row));
	}

	public static function status_data()
	{
		return [
			'archived' => [['announcement_state' => ext::STATUS_ARCHIVED, 'announcement_enabled' => 0], ext::STATUS_ARCHIVED],
			'draft state' => [['announcement_state' => ext::STATUS_DRAFT, 'announcement_enabled' => 1], ext::STATUS_DRAFT],
			'disabled' => [['announcement_state' => ext::STATUS_PUBLISHED, 'announcement_enabled' => 0], ext::STATUS_DRAFT],
			'scheduled' => [['announcement_state' => ext::STATUS_PUBLISHED, 'announcement_enabled' => 1, 'announcement_start' => time() + 3600], ext::STATUS_SCHEDULED],
			'expired' => [['announcement_state' => ext::STATUS_PUBLISHED, 'announcement_enabled' => 1, 'announcement_expiry' => time() - 3600], ext::STATUS_EXPIRED],
			'active' => [['announcement_state' => ext::STATUS_PUBLISHED, 'announcement_enabled' => 1], ext::STATUS_ACTIVE],
		];
	}

	/**
	 * @dataProvider show_again_eligibility_data
	 */
	public function test_show_again_eligibility(array $row, $expected)
	{
		$controller = $this->get_controller();
		$method = new \ReflectionMethod($controller, 'can_show_again');
		$method->setAccessible(true);

		self::assertSame($expected, $method->invoke($controller, $row));
	}

	public static function show_again_eligibility_data()
	{
		return [
			'active and dismissable' => [['announcement_state' => ext::STATUS_PUBLISHED, 'announcement_enabled' => 1, 'announcement_dismissable' => 1], true],
			'active and not dismissable' => [['announcement_state' => ext::STATUS_PUBLISHED, 'announcement_enabled' => 1, 'announcement_dismissable' => 0], false],
			'draft' => [['announcement_state' => ext::STATUS_DRAFT, 'announcement_enabled' => 0, 'announcement_dismissable' => 1], false],
			'scheduled' => [['announcement_state' => ext::STATUS_PUBLISHED, 'announcement_enabled' => 1, 'announcement_dismissable' => 1, 'announcement_start' => time() + 3600], false],
			'expired' => [['announcement_state' => ext::STATUS_PUBLISHED, 'announcement_enabled' => 1, 'announcement_dismissable' => 1, 'announcement_expiry' => time() - 3600], false],
			'archived' => [['announcement_state' => ext::STATUS_ARCHIVED, 'announcement_enabled' => 0, 'announcement_dismissable' => 1], false],
		];
	}

	public function test_parse_date_reports_invalid_input()
	{
		$controller = $this->get_controller();
		$method = new \ReflectionMethod($controller, 'parse_date');
		$method->setAccessible(true);
		$errors = [];

		self::assertSame(0, $method->invokeArgs($controller, ['invalid', &$errors, 'BOARD_ANNOUNCEMENTS_START_INVALID']));
		self::assertSame([$this->language->lang('BOARD_ANNOUNCEMENTS_START_INVALID')], $errors);
	}

	public function test_parse_date_reports_invalid_calendar_date()
	{
		$controller = $this->get_controller();
		$method = new \ReflectionMethod($controller, 'parse_date');
		$method->setAccessible(true);
		$errors = [];

		self::assertSame(0, $method->invokeArgs($controller, ['2030-02-31 12:00', &$errors, 'BOARD_ANNOUNCEMENTS_START_INVALID']));
		self::assertSame([$this->language->lang('BOARD_ANNOUNCEMENTS_START_INVALID')], $errors);
	}

	public function test_parse_date_accepts_valid_leap_date()
	{
		$controller = $this->get_controller();
		$method = new \ReflectionMethod($controller, 'parse_date');
		$method->setAccessible(true);
		$errors = [];

		self::assertSame(1961668800, $method->invokeArgs($controller, ['2032-02-29 12:00', &$errors, 'BOARD_ANNOUNCEMENTS_START_INVALID']));
		self::assertSame([], $errors);
	}

	public function test_log_change_encodes_unicode_for_storage()
	{
		$controller = $this->get_controller();
		$method = new \ReflectionMethod($controller, 'log_change');
		$method->setAccessible(true);
		$this->log->expects(self::once())
			->method('add')
			->with(
				'admin',
				2,
				self::anything(),
				'BOARD_ANNOUNCEMENTS_CREATED_LOG',
				self::isType('int'),
				['Hello &#128075; Nurse! How A&#8230;']
			);

		$method->invoke($controller, 'BOARD_ANNOUNCEMENTS_CREATED_LOG', 'Hello 👋 Nurse! How A…');
	}

	public static function location_mode_data()
	{
		return [
			'everywhere' => ['', 'everywhere'],
			'board index' => ['[-1]', 'index'],
			'forum' => ['[2]', 'selected'],
			'board index and forum' => ['[-1,2]', 'selected'],
		];
	}

	/**
	 * Test data for test_action_add
	 *
	 * @return array
	 */
	public static function action_add_data()
	{
		return [
			[1, [
				'announcement_id'			=> 1,
				'announcement_text'			=> 'Announcement sample text 1',
				'announcement_description'	=> 'Announcement 1',
				'announcement_bgcolor'		=> '',
				'announcement_enabled'		=> true,
				'announcement_locations'	=> '',
				'announcement_dismissable'	=> true,
				'announcement_users'		=> ext::ALL,
				'announcement_timestamp'	=> '',
				'announcement_expiry'		=> '',
				'announcement_uid'			=> '',
				'announcement_bitfield'		=> '',
				'announcement_flags'			=> 7,
			]],
			[2, []],
			[0, [
				'announcement_id'			=> 2,
				'announcement_text'			=> 'Announcement sample text 2',
				'announcement_description'	=> 'Announcement 2',
				'announcement_bgcolor'		=> '',
				'announcement_enabled'		=> true,
				'announcement_locations'	=> '',
				'announcement_dismissable'	=> true,
				'announcement_users'		=> ext::ALL,
				'announcement_timestamp'	=> '',
				'announcement_expiry'		=> '',
				'announcement_uid'			=> '',
				'announcement_bitfield'		=> '',
				'announcement_flags'			=> 7,
			]],
		];
	}

	/**
	 * Test action_add()
	 * Just test that it shows the form without hitting submit yet
	 *
	 * @dataProvider action_add_data
	 * @param $id
	 * @param $data
	 * @return void
	 */
	public function test_action_add($id, $data)
	{
		$controller = $this->get_controller();
		$missing_announcement = $id && !$data;

		if ($missing_announcement)
		{
			$this->setExpectedTriggerError(E_USER_WARNING, 'BOARD_ANNOUNCEMENTS_INVALID_ITEM');
			$this->log->expects(self::never())
				->method('add');
		}

		$this->request->expects(self::exactly($id && !$missing_announcement ? 5 : 2))
			->method('variable')
			->willReturnCallback(static function ($name, $default) use ($id) {
				return ['action' => 'add', 'id' => $id][$name] ?? $default;
			});

		$post_expectations = [
			['submit', false],
			['preview', false]
		];
		$this->request
			->expects($missing_announcement ? self::never() : self::once())
			->method('is_set_post')
			->with('submit')
			->willReturn(false);

		$this->manager->expects(self::once())
			->method('announcement_columns')
			->willReturn([
				'announcement_text'			=> '',
				'announcement_description'	=> '',
				'announcement_bgcolor'		=> '',
				'announcement_enabled'		=> true,
				'announcement_locations'	=> '',
				'announcement_dismissable'	=> true,
				'announcement_users'		=> ext::ALL,
				'announcement_timestamp'	=> 0,
				'announcement_expiry'		=> 0,
				'announcement_uid'			=> '',
				'announcement_bitfield'		=> '',
				'announcement_flags'			=> 7,

			]);

		$this->manager->expects($id ? self::once() : self::never())
			->method('get_announcement')
			->willReturn($data);

		$this->template->expects($missing_announcement ? self::never() : self::once())
			->method('assign_vars');

		$controller->mode_manage();
	}

	public function test_edit_form_recognizes_legacy_custom_color_and_contrast()
	{
		$controller = $this->get_controller();
		$this->request->method('variable')->willReturnCallback(static function ($name, $default = null) {
			return ['action' => 'add', 'id' => 1][$name] ?? $default;
		});
		$this->request->method('is_set_post')->willReturn(false);
		$this->manager->method('announcement_columns')->willReturn([]);
		$this->manager->expects(self::once())->method('get_announcement')->with(1)->willReturn([
			'announcement_id' => 1,
			'announcement_bgcolor' => '767676',
		]);
		$this->manager->expects(self::once())->method('get_announcement_groups')->with(1)->willReturn([]);
		$this->template->expects(self::once())->method('assign_vars')->with(self::callback(static function ($data) {
			return $data['BOARD_ANNOUNCEMENTS_TONE'] === ext::TONE_CUSTOM
				&& $data['BOARD_ANNOUNCEMENTS_BGCOLOR'] === '767676'
				&& $data['BOARD_ANNOUNCEMENTS_COLOR_PICKER'] === '#767676'
				&& $data['BOARD_ANNOUNCEMENTS_TEXTCOLOR'] === '000000';
		}));

		$controller->mode_manage();
	}

	/**
	 * @dataProvider invalid_expiry_data
	 */
	public function test_action_add_reports_invalid_v2_fields($expiry)
	{
		self::$valid_form = true;
		$controller = $this->get_controller();
		$values = [
			'action' => 'add',
			'id' => 0,
			'board_announcements_text' => 'Message',
			'board_announcements_description' => 'Description',
			'board_announcements_title' => str_repeat('x', 256),
			'board_announcements_tone' => 'invalid',
			'board_announcements_bgcolor' => 'abcdef',
			'board_announcements_state' => 'invalid',
			'board_announcements_users' => ext::GROUPS,
			'board_announcements_groups' => [0],
			'board_announcements_location_mode' => 'everywhere',
			'board_announcements_locations' => [],
			'board_announcements_dismiss' => true,
			'board_announcements_start' => '2030-01-02 00:00',
			'board_announcements_expiry' => $expiry,
		];
		$this->request->method('variable')->willReturnCallback(static function ($name, $default = null) use ($values) {
			return array_key_exists($name, $values) ? $values[$name] : $default;
		});
		$this->request->method('is_set_post')->willReturnCallback(static function ($name) {
			return $name === 'submit';
		});
		$this->manager->method('announcement_columns')->willReturn([]);
		$this->manager->method('decode_json')->willReturn([]);
		$this->manager->expects(self::never())->method('save_announcement');
		$this->template->expects(self::once())->method('assign_vars')->with(self::callback(function ($data) {
			return strpos($data['ERRORS'], $this->language->lang('BOARD_ANNOUNCEMENTS_TITLE_TOO_LONG')) !== false
				&& strpos($data['ERRORS'], $this->language->lang('BOARD_ANNOUNCEMENTS_TONE_INVALID')) !== false
				&& strpos($data['ERRORS'], $this->language->lang('BOARD_ANNOUNCEMENTS_STATE_INVALID')) !== false
				&& strpos($data['ERRORS'], $this->language->lang('BOARD_ANNOUNCEMENTS_GROUPS_REQUIRED')) !== false
				&& strpos($data['ERRORS'], $this->language->lang('BOARD_ANNOUNCEMENTS_EXPIRY_INVALID')) !== false
				&& $data['BOARD_ANNOUNCEMENTS_BGCOLOR'] === '';
		}));

		$controller->mode_manage();
	}

	public static function invalid_expiry_data()
	{
		return [
			'expiry before start' => ['2030-01-01 00:00'],
			'invalid calendar date' => ['2030-02-31 00:00'],
		];
	}

	/**
	 * Test data for test_action_add
	 *
	 * @return array
	 */
	public static function action_add_submit_data()
	{
		return [
			[0, ['add', 0, 'Announcement Text 0', 'Announcement Description 0', 'ABCDEF', true, 0, [''], true, '', false, false, false], false, true, true, false], // submit
			[0, ['add', 0, 'Announcement Text 0', 'Parsing disabled', 'ABCDEF', true, 0, [''], true, '', true, true, true], false, true, true, false], // submit with parsing disabled
			[0, ['add', 0, 'Short message', '', 'ABCDEF', true, 0, [''], true, '', false, false, false], false, true, true, false], // submit without a description
			[0, ['add', 0, 'Announcement Text 0', 'Hash-prefixed color', '#ABCDEF', true, 0, [''], true, '', false, false, false], false, true, true, false], // submit, normalize hash-prefixed color
			[0, ['add', 0, 'Announcement Text 0', 'Selected locations', 'ffffff', true, 0, [0, -1, 2], true, '', false, false, false], false, true, true, false], // submit, discard location sentinel
			[0, ['add', 0, 'Announcement Text 0', 'Board index', 'ffffff', true, 0, [-1], true, '', false, false, false], false, true, true, false], // submit, board index mode
			[0, ['add', 0, 'Announcement Text 0', 'No selected location', 'ffffff', true, 0, [], true, '', false, false, false, 'selected'], false, true, true, true], // submit, selected mode requires a location
			[0, ['add', 0, 'Announcement Text 0', 'Invalid location mode', 'ffffff', true, 0, [], true, '', false, false, false, 'invalid'], false, true, true, true], // submit, invalid location mode
			'four-byte Unicode storage' => [0, ['add', 0, 'Announcement Text 0', 'Café 😀 中文 Кириллица', 'ffffff', true, 0, [''], true, '', false, false, false, 'everywhere', 'Heading Café 😀 中文 Кириллица'], false, true, true, false],
			'HTML-safe metadata storage' => [0, ['add', 0, 'Announcement Text 0', 'Fish &amp; &quot;Chips&quot; &lt;hot&gt;', 'ffffff', true, 0, [''], true, '', false, false, false, 'everywhere', 'Title &amp; &quot;Subtitle&quot;'], false, true, true, false],
			'MSSQL native Unicode storage' => [0, ['add', 0, 'Announcement Text 0', 'Café 😀 中文 Кириллица', 'ffffff', true, 0, [''], true, '', false, false, false, 'everywhere', 'Heading Café 😀 中文 Кириллица'], false, true, true, false, true, 'mssqlnative'],
			'MSSQL ODBC Unicode storage' => [0, ['add', 0, 'Announcement Text 0', 'Café 😀 中文 Кириллица', 'ffffff', true, 0, [''], true, '', false, false, false, 'everywhere', 'Heading Café 😀 中文 Кириллица'], false, true, true, false, true, 'mssql_odbc'],
			'four-byte Unicode at storage limit' => [0, ['add', 0, 'Announcement Text 0', str_repeat('a', 246) . '😀', 'ffffff', true, 0, [''], true, '', false, false, false], false, true, true, false],
			'four-byte Unicode over storage limit' => [0, ['add', 0, 'Announcement Text 0', str_repeat('a', 247) . '😀', 'ffffff', true, 0, [''], true, '', false, false, false], false, true, true, true],
			'four-byte Unicode title at storage limit' => [0, ['add', 0, 'Announcement Text 0', 'Description', 'ffffff', true, 0, [''], true, '', false, false, false, 'everywhere', str_repeat('a', 246) . '😀'], false, true, true, false],
			'four-byte Unicode title over storage limit' => [0, ['add', 0, 'Announcement Text 0', 'Description', 'ffffff', true, 0, [''], true, '', false, false, false, 'everywhere', str_repeat('a', 247) . '😀'], false, true, true, true],
			'MSSQL BMP Unicode at storage limit' => [0, ['add', 0, 'Announcement Text 0', str_repeat('a', 249) . 'é', 'ffffff', true, 0, [''], true, '', false, false, false], false, true, true, false, true, 'mssqlnative'],
			'MSSQL BMP Unicode over storage limit' => [0, ['add', 0, 'Announcement Text 0', str_repeat('a', 250) . 'é', 'ffffff', true, 0, [''], true, '', false, false, false], false, true, true, true, true, 'mssqlnative'],
			'MSSQL BMP Unicode title at storage limit' => [0, ['add', 0, 'Announcement Text 0', 'Description', 'ffffff', true, 0, [''], true, '', false, false, false, 'everywhere', str_repeat('a', 249) . 'é'], false, true, true, false, true, 'mssqlnative'],
			'MSSQL BMP Unicode title over storage limit' => [0, ['add', 0, 'Announcement Text 0', 'Description', 'ffffff', true, 0, [''], true, '', false, false, false, 'everywhere', str_repeat('a', 250) . 'é'], false, true, true, true, true, 'mssqlnative'],
			[1, ['add', 1, 'Announcement Text 1', 'Announcement Description 1', 'ffffff', true, 0, [''], true, '', false, false, false], false, true, true, false], // submit
			[1, ['add', 1, 'Announcement Text 1', 'Announcement Description 1', 'ffffff', true, 0, [''], true, '', false, false, false], false, true, true, false, false], // submit, announcement deleted before update
			[0, ['add', 0, 'Announcement Text 0', 'Announcement Description 0', 'ffffff', true, 0, [''], true, '', false, false, false], false, true, false, true], // submit, bad form
			[0, ['add', 0, '', 'Announcement Description 0', 'ffffff', true, 0, [''], true, '', false, false, false], false, true, true, true], // submit, bad text
			[0, ['add', 0, 'Announcement Text 0', str_repeat('a', 256), 'ffffff', true, 0, [''], true, '', false, false, false], false, true, true, true], // submit, description too long
			[0, ['add', 0, 'Announcement Text 0', str_repeat('a', 186) . str_repeat('&amp;', 14), 'ffffff', true, 0, [''], true, '', false, false, false], false, true, true, true], // submit, escaped description exceeds stored length
			[0, ['add', 0, 'Announcement Text 0', 'Announcement Description 0', 'fffff', true, 0, [''], true, '', false, false, false], false, true, true, true], // submit, background color too short
			[0, ['add', 0, 'Announcement Text 0', 'Announcement Description 0', 'gggggg', true, 0, [''], true, '', false, false, false], false, true, true, true], // submit, background color is not hexadecimal
			[0, ['add', 0, 'Announcement Text 0', 'Announcement Description 0', 'ffffff', true, 0, [''], true, 'foo', false, false, false], false, true, true, true], // submit, bad expiry
		];
	}

	/**
	 * Test action_add()
	 * Submit data test
	 *
	 * @dataProvider action_add_submit_data
	 * @param $id
	 * @param $form
	 * @param $preview
	 * @param $submit
	 * @param $valid_form
	 * @param $errors
	 * @param bool $update_success
	 * @param string $sql_layer
	 * @return void
	 */
	public function test_action_add_submit($id, $form, $preview, $submit, $valid_form, $errors, $update_success = true, $sql_layer = 'mysqli')
	{
		$this->sql_layer = $sql_layer;
		$controller = $this->get_controller();
		$failed_update = $submit && !$errors && $id && !$update_success;
		$successful_submit = $submit && !$errors && !$failed_update;
		$selected_locations = array_values(array_filter(array_map('intval', $form[7])));
		$location_mode = $form[13] ?? (!$selected_locations ? 'everywhere' : (count($selected_locations) === 1 && $selected_locations[0] === ext::INDEX_ONLY ? 'index' : 'selected'));
		$expected_locations = json_encode($location_mode === 'index' ? [ext::INDEX_ONLY] : ($location_mode === 'selected' ? $selected_locations : []));
		$encode_unicode = strpos($sql_layer, 'mssql') === 0 ? 'utf8_encode_ncr' : 'utf8_encode_ucr';
		$expected_description = $encode_unicode($form[3]);
		$expected_title = $encode_unicode($form[14] ?? '');
		if ($expected_description !== '')
		{
			$expected_log_label = utf8_encode_ncr($expected_description);
		}
		else if ($expected_title !== '')
		{
			$expected_log_label = utf8_encode_ncr($expected_title);
		}
		else
		{
			$plain_log_label = $form[2];
			if (utf8_strlen($plain_log_label) > 20)
			{
				$plain_log_label = utf8_substr($plain_log_label, 0, 20) . $this->language->lang('ELLIPSIS');
			}
			$expected_log_label = utf8_encode_ncr(utf8_htmlspecialchars($plain_log_label));
		}
		$creation_timestamp = 1234567890;
		$expected_bgcolor = ltrim($form[4], '#');
		$expected_flags = ($form[10] ? 0 : OPTION_FLAG_BBCODE)
			+ ($form[11] ? 0 : OPTION_FLAG_LINKS)
			+ ($form[12] ? 0 : OPTION_FLAG_SMILIES);
		$has_expected_data = static function ($data) use ($expected_locations, $expected_description, $expected_title, $expected_bgcolor, $expected_flags, $creation_timestamp)
		{
			return $data['announcement_locations'] === $expected_locations
				&& $data['announcement_description'] === $expected_description
				&& $data['announcement_title'] === $expected_title
				&& $data['announcement_bgcolor'] === $expected_bgcolor
				&& $data['announcement_flags'] === $expected_flags
				&& $data['announcement_timestamp'] > $creation_timestamp;
		};

		self::$valid_form = $valid_form;

		if ($failed_update)
		{
			$this->setExpectedTriggerError(E_USER_WARNING, 'BOARD_ANNOUNCEMENTS_INVALID_ITEM');
		}
		else if ($successful_submit)
		{
			$this->setExpectedTriggerError(E_USER_NOTICE, 'BOARD_ANNOUNCEMENTS_UPDATED');
		}

		$values = [
			'action' => $form[0],
			'id' => $form[1],
			'board_announcements_text' => $form[2],
			'board_announcements_description' => $form[3],
			'board_announcements_title' => $form[14] ?? '',
			'board_announcements_bgcolor' => $form[4],
			'board_announcements_state' => $form[5] ? ext::STATUS_PUBLISHED : ext::STATUS_DRAFT,
			'board_announcements_tone' => $form[4] === '' ? ext::TONE_INFO : ext::TONE_CUSTOM,
			'board_announcements_users' => $form[6],
			'board_announcements_groups' => [10],
			'board_announcements_locations' => $form[7],
			'board_announcements_location_mode' => $location_mode,
			'board_announcements_include_children' => false,
			'board_announcements_dismiss' => $form[8],
			'board_announcements_start' => '',
			'board_announcements_expiry' => $form[9],
			'disable_bbcode' => $form[10],
			'disable_magic_url' => $form[11],
			'disable_smilies' => $form[12],
		];
		$this->request->method('variable')
			->willReturnCallback(static function ($name, $default = null) use ($values) {
				return array_key_exists($name, $values) ? $values[$name] : $default;
			});

		$post_expectations = [
			['submit', $submit],
			['preview', $preview]
		];
		$this->request
			->expects(self::once())
			->method('is_set_post')
			->with('submit')
			->willReturn($submit);

		$this->manager->expects($submit && !$errors ? self::never() : self::once())
			->method('decode_json')
			->willReturn([]);

		$this->manager->expects(self::once())
			->method('announcement_columns')
			->willReturn([]);

		$this->manager->expects($id ? self::once() : self::never())
			->method('get_announcement')
			->willReturn([
				'announcement_uid'		=> '',
				'announcement_bitfield'	=> '',
				'announcement_flags'		=> 7,
				'announcement_timestamp'	=> $creation_timestamp,
			]);

		$update = $this->manager->expects($submit && $id && !$errors ? self::once() : self::never())
			->method('update_announcement')
			->willReturn($update_success);
		if ($submit && $id && !$errors)
		{
			$update->with($id, self::callback($has_expected_data), []);
		}

		$save = $this->manager->expects($submit && !$id && !$errors ? self::once() : self::never())
			->method('save_announcement');
		if ($submit && !$id && !$errors)
		{
			$save->with(self::callback($has_expected_data), []);
		}

		$this->manager->expects(self::never())->method('set_announcement_groups');

		$log = $this->log->expects($successful_submit ? self::once() : self::never())
			->method('add');
		if ($successful_submit)
		{
			$log->with(
				'admin',
				2,
				self::anything(),
				$id ? 'BOARD_ANNOUNCEMENTS_UPDATED_LOG' : 'BOARD_ANNOUNCEMENTS_CREATED_LOG',
				self::anything(),
				[$expected_log_label]
			);
		}

		$this->template->expects($submit && $errors ? self::once() : self::never())
			->method('assign_vars');

		$controller->mode_manage();
	}

	public static function action_preview_data()
	{
		return [
			[ext::TONE_CUSTOM, '#ABCDEF', true, ext::TONE_CUSTOM, 'ABCDEF'],
			[ext::TONE_CUSTOM, 'not-a-color', false, ext::TONE_CUSTOM, ''],
			[ext::TONE_THEME, '#ABCDEF', true, ext::TONE_THEME, 'ABCDEF'],
			[ext::TONE_THEME, 'not-a-color', true, ext::TONE_THEME, ''],
			[ext::TONE_INFO, '#ABCDEF', true, ext::TONE_INFO, ''],
			[null, '', true, ext::TONE_INFO, ''],
			['invalid', 'not-a-color', true, ext::TONE_INFO, ''],
		];
	}

	/**
	 * @dataProvider action_preview_data
	 */
	public function test_action_preview($tone, $bgcolor, $dismissable, $expected_tone, $expected_bgcolor)
	{
		self::$valid_form = true;
		$controller = $this->get_controller();
		$values = [
			'action' => 'preview',
			'board_announcements_text' => '[b]Preview text[/b]',
			'board_announcements_title' => 'Preview title',
			'board_announcements_dismiss' => $dismissable,
			'board_announcements_bgcolor' => $bgcolor,
			'disable_bbcode' => false,
			'disable_magic_url' => false,
			'disable_smilies' => false,
		];
		if ($tone !== null)
		{
			$values['board_announcements_tone'] = $tone;
		}
		$this->request->method('variable')->willReturnCallback(static function ($name, $default = null) use ($values) {
			return array_key_exists($name, $values) ? $values[$name] : $default;
		});
		$this->manager->expects(self::never())->method('announcement_columns');
		$this->manager->expects(self::never())->method('save_announcement');
		$this->manager->expects(self::never())->method('update_announcement');
		$this->manager->expects(self::never())->method('set_announcement_groups');
		$this->log->expects(self::never())->method('add');
		$this->template->expects(self::once())->method('assign_vars')->with(self::callback(static function ($data) use ($dismissable, $expected_tone, $expected_bgcolor) {
			return $data['BOARD_ANNOUNCEMENTS_PREVIEW'] !== ''
				&& $data['BOARD_ANNOUNCEMENTS_TITLE'] === 'Preview title'
				&& $data['BOARD_ANNOUNCEMENTS_DISMISS'] === $dismissable
				&& $data['BOARD_ANNOUNCEMENTS_TONE'] === $expected_tone
				&& $data['BOARD_ANNOUNCEMENTS_BGCOLOR'] === $expected_bgcolor;
		}));
		$this->template->expects(self::once())->method('set_filenames')->with([
			'board_announcements_preview' => '@phpbb_boardannouncements/announcement_preview.html',
		]);
		$this->template->expects(self::once())->method('assign_display')->with('board_announcements_preview')->willReturn('<section>Preview</section>');
		$this->expectOutputString('{"success":true,"preview_html":"<section>Preview<\/section>"}');
		$this->expectException(\RuntimeException::class);
		$this->expectExceptionMessage('Exit handler called');

		$controller->mode_manage();
	}

	public function test_action_preview_rejects_invalid_form()
	{
		self::$valid_form = false;
		$controller = $this->get_controller();
		$this->request->expects(self::once())->method('variable')->with('action', '')->willReturn('preview');
		$this->template->expects(self::never())->method('assign_vars');
		$this->manager->expects(self::never())->method('announcement_columns');
		$this->log->expects(self::never())->method('add');
		$this->setExpectedTriggerError(E_USER_WARNING, 'The submitted form was invalid. Try submitting again.');

		$controller->mode_manage();
	}

	/**
	 * @dataProvider archive_action_data
	 */
	public function test_archive_action($valid_hash, $updated)
	{
		$controller = $this->get_controller();
		$this->setExpectedTriggerError($valid_hash && $updated ? E_USER_NOTICE : E_USER_WARNING, $valid_hash && $updated ? 'BOARD_ANNOUNCEMENTS_ARCHIVED' : 'The submitted form was invalid. Try submitting again.');
		$this->request->method('variable')->willReturnCallback(static function ($name, $default = null) use ($valid_hash) {
			return [
				'action' => 'archive',
				'id' => 7,
				'hash' => $valid_hash ? generate_link_hash('archive7') : '',
			][$name] ?? $default;
		});
		$update = $this->manager->expects($valid_hash ? self::once() : self::never())
			->method('update_announcement')
			->willReturn($updated);
		if ($valid_hash)
		{
			$update->with(7, self::callback(static function ($data) {
				return $data['announcement_state'] === ext::STATUS_ARCHIVED
					&& $data['announcement_enabled'] === 0
					&& $data['announcement_updated_by'] === 2
					&& $data['announcement_updated_at'] > 0;
			}));
		}

		$controller->mode_manage();
	}

	public static function archive_action_data()
	{
		return [
			'success' => [true, true],
			'unknown announcement' => [true, false],
			'invalid hash' => [false, false],
		];
	}

	/**
	 * @dataProvider reset_action_data
	 */
	public function test_reset_action($valid_hash, $announcement, $reset, $should_reset)
	{
		$controller = $this->get_controller();
		$success = $should_reset && $reset;
		$this->setExpectedTriggerError($success ? E_USER_NOTICE : E_USER_WARNING, $success ? 'BOARD_ANNOUNCEMENTS_SHOWN_AGAIN' : 'The submitted form was invalid. Try submitting again.');
		$this->request->method('variable')->willReturnCallback(static function ($name, $default = null) use ($valid_hash) {
			return [
				'action' => 'reset',
				'id' => 7,
				'hash' => $valid_hash ? generate_link_hash('reset7') : '',
			][$name] ?? $default;
		});
		$this->manager->expects($valid_hash ? self::once() : self::never())
			->method('get_announcement')
			->with(7)
			->willReturn($announcement);
		$this->manager->expects($should_reset ? self::once() : self::never())
			->method('show_announcement_again')
			->with(7)
			->willReturn($reset);

		$controller->mode_manage();
	}

	public static function reset_action_data()
	{
		$active = [
			'announcement_state' => ext::STATUS_PUBLISHED,
			'announcement_enabled' => 1,
			'announcement_dismissable' => 1,
		];
		return [
			'success' => [true, $active, true, true],
			'manager failure' => [true, $active, false, true],
			'unknown announcement' => [true, false, false, false],
			'draft announcement' => [true, array_replace($active, ['announcement_state' => ext::STATUS_DRAFT]), false, false],
			'non-dismissable announcement' => [true, array_replace($active, ['announcement_dismissable' => 0]), false, false],
			'invalid hash' => [false, false, false, false],
		];
	}

	/**
	 * @dataProvider duplicate_action_data
	 */
	public function test_duplicate_action_creates_draft_with_same_groups($description, $expected_description, $sql_layer = 'mysqli')
	{
		$this->sql_layer = $sql_layer;
		$this->language = $this->getMockBuilder('\phpbb\language\language')
			->disableOriginalConstructor()
			->onlyMethods(['add_lang', 'lang'])
			->getMock();
		$this->language->method('lang')->willReturnCallback(static function ($key, ...$args) {
			if ($key === 'BOARD_ANNOUNCEMENTS_COPY_OF')
			{
				return sprintf('Copy of %s', $args[0]);
			}
			if ($key === 'BOARD_ANNOUNCEMENTS_UNTITLED')
			{
				return 'Untitled announcement';
			}
			return $key;
		});
		$controller = $this->get_controller();
		$this->setExpectedTriggerError(E_USER_NOTICE, 'BOARD_ANNOUNCEMENTS_DUPLICATED');
		$this->request->method('variable')->willReturnCallback(static function ($name, $default = null) {
			return [
				'action' => 'duplicate',
				'id' => 7,
				'hash' => generate_link_hash('duplicate7'),
			][$name] ?? $default;
		});
		$this->manager->expects(self::once())->method('get_announcement')->with(7)->willReturn([
			'announcement_id' => 7,
			'announcement_description' => $description,
			'announcement_state' => ext::STATUS_PUBLISHED,
			'announcement_enabled' => 1,
			'announcement_revision' => 9,
		]);
		$this->manager->expects(self::once())->method('get_announcement_groups')->with(7)->willReturn([4, 8]);
		$this->manager->expects(self::once())->method('save_announcement')
			->with(self::callback(static function ($data) use ($expected_description) {
				return !isset($data['announcement_id'])
					&& $data['announcement_description'] === $expected_description
					&& $data['announcement_state'] === ext::STATUS_DRAFT
					&& $data['announcement_enabled'] === 0
					&& $data['announcement_revision'] === 1
					&& $data['announcement_created_by'] === 2
					&& $data['announcement_updated_by'] === 2;
			}), [4, 8])
			->willReturn(['announcement_id' => 12]);
		$this->manager->expects(self::never())->method('set_announcement_groups');

		$controller->mode_manage();
	}

	public static function duplicate_action_data()
	{
		return [
			'described announcement' => ['Maintenance', 'Copy of Maintenance'],
			'undescribed announcement' => ['', 'Copy of Untitled announcement'],
			'long description' => [str_repeat('x', 255), 'Copy of ' . str_repeat('x', 247)],
			'Unicode' => [utf8_encode_ucr('Café 😀 中文 Кириллица'), utf8_encode_ucr('Copy of Café 😀 中文 Кириллица')],
			'encoded emoji' => ['Launch &#128512;', 'Copy of Launch &#128512;'],
			'encoded emoji truncated as one character' => [str_repeat('x', 240) . '&#128512;', 'Copy of ' . str_repeat('x', 240)],
			'HTML entities' => ['Fish &amp; &quot;Chips&quot; &lt;hot&gt;', 'Copy of Fish &amp; &quot;Chips&quot; &lt;hot&gt;'],
			'literal entity text' => ['Literal &amp;amp;', 'Copy of Literal &amp;amp;'],
			'named entity truncated as one character' => [str_repeat('x', 244) . '&amp;', 'Copy of ' . str_repeat('x', 244)],
			'MSSQL native Unicode' => [utf8_encode_ncr('Café Тест'), utf8_encode_ncr('Copy of Café Тест'), 'mssqlnative'],
			'MSSQL ODBC Unicode' => [utf8_encode_ncr('Café Тест'), utf8_encode_ncr('Copy of Café Тест'), 'mssql_odbc'],
			'MSSQL BMP character at storage limit' => [str_repeat('x', 241) . utf8_encode_ncr('é'), 'Copy of ' . str_repeat('x', 241) . utf8_encode_ncr('é'), 'mssqlnative'],
			'MSSQL BMP NCR truncated as one character' => [str_repeat('x', 242) . utf8_encode_ncr('é'), 'Copy of ' . str_repeat('x', 242), 'mssqlnative'],
		];
	}

	public function test_duplicate_action_rejects_unknown_announcement()
	{
		$controller = $this->get_controller();
		$this->setExpectedTriggerError(E_USER_WARNING, 'The submitted form was invalid. Try submitting again.');
		$this->request->method('variable')->willReturnCallback(static function ($name, $default = null) {
			return [
				'action' => 'duplicate',
				'id' => 99,
				'hash' => generate_link_hash('duplicate99'),
			][$name] ?? $default;
		});
		$this->manager->expects(self::once())->method('get_announcement')->with(99)->willReturn([]);
		$this->manager->expects(self::never())->method('save_announcement');

		$controller->mode_manage();
	}

	/**
	 * @dataProvider bulk_state_action_data
	 */
	public function test_bulk_state_action($action, $expected_state)
	{
		self::$valid_form = true;
		$controller = $this->get_controller();
		$this->language->add_lang('boardannouncements_acp', 'phpbb/boardannouncements');
		$this->request->method('variable')->willReturnCallback(static function ($name, $default = null) use ($action) {
			return [
				'action' => 'bulk',
				'announcement_ids' => [3, 3, 0, 5],
				'bulk_action' => $action,
			][$name] ?? $default;
		});
		$invocation = 0;
		$this->manager->expects(self::exactly(2))->method('update_announcement_status')
			->willReturnCallback(static function ($id, $state, $user_id) use (&$invocation, $expected_state) {
				self::assertSame([[3, 5][$invocation], $expected_state, 2], [$id, $state, $user_id]);
				return $invocation++ === 0;
			});

		$this->setExpectedTriggerError(E_USER_NOTICE, $this->language->lang('BOARD_ANNOUNCEMENTS_BULK_' . strtoupper($action), 1));
		$controller->mode_manage();
	}

	public static function bulk_state_action_data()
	{
		return [
			'publish' => ['publish', ext::STATUS_PUBLISHED],
			'draft' => ['draft', ext::STATUS_DRAFT],
			'archive' => ['archive', ext::STATUS_ARCHIVED],
		];
	}

	/**
	 * @dataProvider bulk_archive_filtered_list_data
	 */
	public function test_bulk_archive_returns_to_filtered_list($updated, $expected_url_suffix)
	{
		self::$valid_form = true;
		self::$show_back_link_url = true;
		$this->request->method('variable')->willReturnCallback(static function ($name, $default = null) {
			return [
				'action' => 'bulk',
				'announcement_ids' => [3],
				'bulk_action' => 'archive',
				'status' => ext::STATUS_DRAFT,
				'q' => 'release notes',
				'start' => 25,
			][$name] ?? $default;
		});
		$this->manager->expects(self::once())->method('update_announcement_status')
			->with(3, ext::STATUS_ARCHIVED, 2)
			->willReturn($updated);

		$this->language->add_lang('boardannouncements_acp', 'phpbb/boardannouncements');
		if ($updated)
		{
			$this->manager->expects(self::once())->method('get_announcements')->willReturn([
				['announcement_id' => 3, 'announcement_state' => ext::STATUS_ARCHIVED, 'announcement_title' => 'Release notes'],
			]);
			$message = $this->language->lang('BOARD_ANNOUNCEMENTS_BULK_ARCHIVE', 1)
				. ' ' . $this->language->lang('BOARD_ANNOUNCEMENTS_BULK_FILTER_RESET');
		}
		else
		{
			$this->manager->expects(self::never())->method('get_announcements');
			$message = $this->language->lang('BOARD_ANNOUNCEMENTS_BULK_UNCHANGED');
		}
		$this->setExpectedTriggerError(E_USER_NOTICE, $message . ' [' . $this->u_action . $expected_url_suffix . ']');

		$this->get_controller()->mode_manage();
	}

	public static function bulk_archive_filtered_list_data()
	{
		return [
			'no changes preserve filters and offset' => [false, '&amp;status=draft&amp;q=release%20notes&amp;start=25'],
			'last draft archived resets status and offset' => [true, '&amp;q=release%20notes'],
		];
	}

	public function test_bulk_delete_logs_only_successful_deletions()
	{
		self::$valid_form = true;
		self::$confirm = true;
		$controller = $this->get_controller();
		$this->setExpectedTriggerError(E_USER_NOTICE, 'BOARD_ANNOUNCEMENTS_BULK_DELETE');
		$this->request->method('variable')->willReturnCallback(static function ($name, $default = null) {
			return ['action' => 'bulk', 'announcement_ids' => [3, 5], 'bulk_action' => 'delete'][$name] ?? $default;
		});
		$get_invocation = 0;
		$announcements = [
			['announcement_description' => '', 'announcement_title' => 'First title'],
			['announcement_description' => 'Second'],
		];
		$this->manager->expects(self::exactly(2))->method('get_announcement')
			->willReturnCallback(static function ($id) use (&$get_invocation, $announcements) {
				self::assertSame([3, 5][$get_invocation], $id);
				return $announcements[$get_invocation++];
			});
		$delete_invocation = 0;
		$this->manager->expects(self::exactly(2))->method('delete_announcement')
			->willReturnCallback(static function ($id) use (&$delete_invocation) {
				self::assertSame([3, 5][$delete_invocation], $id);
				return [true, false][$delete_invocation++];
			});
		$this->log->expects(self::once())->method('add')->with(
			'admin', 2, self::anything(), 'BOARD_ANNOUNCEMENTS_DELETED_LOG', self::anything(), ['First title']
		);

		$controller->mode_manage();
	}

	public function test_bulk_delete_skips_missing_announcements()
	{
		self::$valid_form = true;
		self::$confirm = true;
		$controller = $this->get_controller();
		$this->setExpectedTriggerError(E_USER_NOTICE, 'BOARD_ANNOUNCEMENTS_BULK_DELETE');
		$this->request->method('variable')->willReturnCallback(static function ($name, $default = null) {
			return ['action' => 'bulk', 'announcement_ids' => [3, 5, 7], 'bulk_action' => 'delete'][$name] ?? $default;
		});
		$get_invocation = 0;
		$announcements = [
			['announcement_description' => '', 'announcement_title' => 'First title'],
			[],
			['announcement_description' => 'Third'],
		];
		$this->manager->expects(self::exactly(3))->method('get_announcement')
			->willReturnCallback(static function ($id) use (&$get_invocation, $announcements) {
				self::assertSame([3, 5, 7][$get_invocation], $id);
				return $announcements[$get_invocation++];
			});
		$delete_invocation = 0;
		$this->manager->expects(self::exactly(3))->method('delete_announcement')
			->willReturnCallback(static function ($id) use (&$delete_invocation) {
				self::assertSame([3, 5, 7][$delete_invocation++], $id);
				if ($id === 5)
				{
					throw new \OutOfBoundsException('BOARD_ANNOUNCEMENTS_INVALID_ITEM');
				}
				return true;
			});
		$log_invocation = 0;
		$this->log->expects(self::exactly(2))->method('add')
			->willReturnCallback(static function ($mode, $user_id, $ip, $operation, $time, $data) use (&$log_invocation) {
				self::assertSame('admin', $mode);
				self::assertSame(2, $user_id);
				self::assertSame('BOARD_ANNOUNCEMENTS_DELETED_LOG', $operation);
				self::assertSame([['First title'], ['Third']][$log_invocation++], $data);
			});

		$controller->mode_manage();
	}

	public function test_bulk_delete_restores_list_when_confirmation_returns()
	{
		self::$valid_form = true;
		self::$confirm = false;
		$this->config->method('offsetGet')->with('board_announcements_enable')->willReturn('1');
		$controller = $this->get_controller();
		$this->request->method('variable')->willReturnCallback(static function ($name, $default = null) {
			return ['action' => 'bulk', 'announcement_ids' => [3], 'bulk_action' => 'delete'][$name] ?? $default;
		});
		$this->manager->expects(self::never())->method('delete_announcement');
		$this->log->expects(self::never())->method('add');
		$this->manager->expects(self::once())->method('get_announcements')->willReturn([
			['announcement_id' => 3, 'announcement_description' => 'Retained announcement'],
		]);
		$this->template->expects(self::once())->method('assign_block_vars')
			->with('announcements', self::callback(static function ($row) {
				return $row['ID'] === 3 && $row['DESCRIPTION'] === 'Retained announcement';
			}));
		$this->template->expects(self::once())->method('assign_vars')
			->with(self::callback(function ($vars) {
				return $vars['BOARD_ANNOUNCEMENTS_ENABLED_ALL'] === '1'
					&& $vars['U_ACTION_ADD'] === $this->u_action . '&amp;action=add';
			}));

		$controller->mode_manage();
	}

	/**
	 * @dataProvider invalid_bulk_action_data
	 */
	public function test_bulk_action_rejects_invalid_request($valid_form, array $ids, $action)
	{
		self::$valid_form = $valid_form;
		$controller = $this->get_controller();
		$this->setExpectedTriggerError(E_USER_WARNING, 'The submitted form was invalid. Try submitting again.');
		$this->request->method('variable')->willReturnCallback(static function ($name, $default = null) use ($ids, $action) {
			return ['action' => 'bulk', 'announcement_ids' => $ids, 'bulk_action' => $action][$name] ?? $default;
		});
		$this->manager->expects(self::never())->method('update_announcement');
		$this->manager->expects(self::never())->method('update_announcement_status');
		$this->manager->expects(self::never())->method('delete_announcement');

		$controller->mode_manage();
	}

	public static function invalid_bulk_action_data()
	{
		return [
			'invalid form' => [false, [1], 'publish'],
			'empty selection' => [true, [0], 'publish'],
			'unknown action' => [true, [1], 'unknown'],
		];
	}

	/**
	 * Test data for the test_action_delete() function
	 *
	 * @return array Array of test data
	 */
	public static function action_delete_data()
	{
		return [
			[1, true, true, false, false], // successfully delete an announcement
			[2, true, false, false, false], // unsuccessfully delete an announcement
			[3, false, null, false, false], // do not confirm deletion
			[4, true, false, true, false], // announcement deleted before confirmation
			[5, true, true, false, true], // successfully delete via ajax
		];
	}

	/**
	 * Test action_delete() method
	 *
	 * @dataProvider action_delete_data
	 * @param int $id
	 * @param bool $confirm_action
	 * @param bool|null $success
	 * @param bool $throws
	 * @param bool $is_ajax
	 */
	public function test_action_delete($id, $confirm_action, $success, $throws, $is_ajax)
	{
		self::$confirm = $confirm_action;

		$controller = $this->get_controller();

		$this->request->method('variable')
			->willReturnCallback(static function ($name, $default = null) use ($id) {
				return ['action' => 'delete', 'id' => $id, 'status' => ext::STATUS_ALL, 'q' => ''][$name] ?? $default;
			});

		if (!$confirm_action)
		{
			$this->manager->expects(self::never())
				->method('delete_announcement');
			// called in list_announcements()
			$this->manager->expects(self::atMost(1))
				->method('get_announcements')
				->willReturn([]);
		}
		else
		{
			if ($success)
			{
				if ($is_ajax)
				{
					$this->expectOutputString('{"success":true}');
					$this->expectException(\RuntimeException::class);
					$this->expectExceptionMessage('Exit handler called');
				}
				else
				{
					$this->setExpectedTriggerError(E_USER_NOTICE, 'BOARD_ANNOUNCEMENTS_DELETE_SUCCESS');
				}
				$this->log->expects(self::once())
					->method('add')
					->with(
						'admin',
						2,
						self::anything(),
						'BOARD_ANNOUNCEMENTS_DELETED_LOG',
						self::anything(),
						[$id === 1 ? 'Announcement 1' : 'Description ' . $id]
					);
			}
			else
			{
				$this->setExpectedTriggerError(E_USER_WARNING, 'BOARD_ANNOUNCEMENTS_DELETE_ERROR');
				$this->log->expects(self::never())
					->method('add');
			}
			$this->manager->expects(self::once())
				->method('get_announcement')
				->with($id)
				->willReturn($id === 1
					? ['announcement_description' => '', 'announcement_title' => 'Announcement 1']
					: ['announcement_description' => 'Description ' . $id]);
			$delete = $this->manager->expects(self::once())
				->method('delete_announcement')
				->with($id);

			if ($throws)
			{
				$delete->willThrowException(new \OutOfBoundsException('BOARD_ANNOUNCEMENTS_INVALID_ITEM'));
			}
			else
			{
				$delete->willReturn($success);
			}
		}

		$this->request->expects($success ? self::once() : self::never())
			->method('is_ajax')
			->willReturn($is_ajax);

		$controller->mode_manage();
	}

	/**
	 * Data for test_action_move
	 *
	 * @return array
	 */
	public static function action_move_data()
	{
		return [
			[0, 'up', true, true, false], // move will error
			[1, 'up', true, false, false], // successful move up
			[2, 'down', true, false, false], // successful move down
			[3, 'down', false, false, false], // invalid hash error
			[4, 'down', true, false, true], // successful move down via ajax
		];
	}

	/**
	 * Test action_move()
	 *
	 * @dataProvider action_move_data
	 * @param $id
	 * @param $dir
	 * @param $valid
	 * @param $error
	 * @param $is_ajax
	 * @return void
	 */
	public function test_action_move($id, $dir, $valid, $error, $is_ajax)
	{
		$controller = $this->get_controller();

		if (!$valid)
		{
			$this->setExpectedTriggerError(E_USER_WARNING, 'The submitted form was invalid. Try submitting again.');
		}

		if ($error)
		{
			$this->expectException('\OutOfBoundsException');
			$this->expectExceptionMessage('EXCEPTION MESSAGE');
			$this->setExpectedTriggerError(E_USER_WARNING, 'Test exception message');
			$this->manager->expects(self::once())
				->method('move_announcement')
				->willThrowException(new \OutOfBoundsException('Test exception message'));
		}

		if ($is_ajax)
		{
			$this->expectOutputString('{"success":true}');
			$this->expectException(\RuntimeException::class);
		}

		$this->request->method('variable')
			->willReturnCallback(static function ($name, $default = null) use ($id, $dir, $valid) {
				return [
					'action' => 'move',
					'id' => $id,
					'dir' => $dir,
					'hash' => $valid ? generate_link_hash($dir . $id) : '',
					'status' => ext::STATUS_ALL,
					'q' => '',
				][$name] ?? $default;
			});

		$this->request->expects($valid && !$error ? self::once() : self::never())
			->method('is_ajax')
			->willReturn($is_ajax);

		$this->manager->expects($valid ? self::once() : self::never())
			->method('move_announcement')
			->with($id, $dir);

		$this->manager->expects($valid && !$error && !$is_ajax ? self::once() : self::never())
			->method('get_announcements')
			->willReturn(array_map(static function ($announcement_id) {
				return ['announcement_id' => $announcement_id];
			}, [1, 3, 4, 5, 6, 7, 8, 9, 10, 11, 2]));

		self::$capture_redirect = true;
		try
		{
			$controller->mode_manage();
		}
		finally
		{
			self::$capture_redirect = false;
		}
		if ($valid && !$error && !$is_ajax)
		{
			self::assertSame($this->u_action . ($dir === 'down' ? '&amp;start=10' : ''), self::$redirect_url);
		}
	}

	/**
	 * Data for test_action_settings
	 *
	 * @return array
	 */
	public static function action_settings_data()
	{
		return [
			[1, true, false],
			[0, true, false],
			[1, false, false],
			[0, false, false],
			[1, true, true],
			[0, true, true],
		];
	}

	/**
	 * test action_setting()
	 *
	 * @dataProvider action_settings_data
	 * @param $enable
	 * @param $valid_form
	 * @param $is_ajax
	 * @return void
	 */
	public function test_action_settings($enable, $valid_form, $is_ajax)
	{
		self::$valid_form = $valid_form;

		$controller = $this->get_controller();

		if (!$valid_form)
		{
			$this->setExpectedTriggerError(E_USER_WARNING, 'The submitted form was invalid. Try submitting again.');
			$this->request->expects(self::once())
				->method('variable')
				->with('action', '')
				->willReturn('settings');
		}
		else
		{
			$variable_expectations = [
				['action', '', 'settings'],
				['board_announcements_enable_all', 0, $enable],
			];
			if ($is_ajax)
			{
				$this->expectOutputString('{"success":true,"enabled":' . ($enable ? 'true' : 'false') . '}');
				$this->expectException(\RuntimeException::class);
				$this->expectExceptionMessage('Exit handler called');
			}
			else
			{
				$this->setExpectedTriggerError(E_USER_NOTICE, 'CONFIG_UPDATED');
			}
			$this->request->expects(self::exactly(2))
				->method('variable')
				->willReturnCallback(function($arg1, $arg2) use (&$variable_expectations) {
					$expectation = array_shift($variable_expectations);
					self::assertEquals($expectation[0], $arg1);
					self::assertEquals($expectation[1], $arg2);
					return $expectation[2];
				});
			$this->config->expects(self::once())
				->method('set')
				->with('board_announcements_enable', $enable);
			$this->request->expects(self::once())
				->method('is_ajax')
				->willReturn($is_ajax);
		}

		$controller->mode_manage();
	}
}

/**
 * Mock confirm_box()
 * Note: use the same namespace as the acp_controller
 *
 * @return bool
 */
function confirm_box()
{
	return \phpbb\boardannouncements\controller\acp_controller_test::$confirm;
}

/**
 * Mock adm_back_link()
 * Note: use the same namespace as the acp_controller
 */
function adm_back_link($url)
{
	if (acp_controller_test::$show_back_link_url)
	{
		return ' [' . $url . ']';
	}
}

/**
 * Capture redirect destinations in the ACP move test.
 *
 * @param string $url Redirect destination
 * @return void
 */
function redirect($url)
{
	if (acp_controller_test::$capture_redirect)
	{
		acp_controller_test::$redirect_url = $url;
		return;
	}
	\redirect($url);
}

/**
 * Mock add_form_key()
 * Note: use the same namespace as the acp_controller
 */
function add_form_key()
{
}

/**
 * Mock check_form_key()
 * Note: use the same namespace as the admin_input
 *
 * @return bool
 */
function check_form_key()
{
	return \phpbb\boardannouncements\controller\acp_controller_test::$valid_form;
}

/**
 * Mock display_custom_bbcodes()
 * Note: use the same namespace as the acp_controller
 */
function display_custom_bbcodes()
{
}

/**
 * Mock display_custom_bbcodes()
 * Note: use the same namespace as the acp_controller
 */
function build_select()
{
}

/**
 * Mock make_forum_select()
 * Note: use the same namespace as the acp_controller
 */
function make_forum_select()
{
	return \phpbb\boardannouncements\controller\acp_controller_test::$forum_options;
}
