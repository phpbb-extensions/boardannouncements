<?php
/**
 *
 * Board Announcements extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2014 phpBB Limited <https://www.phpbb.com>
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace phpbb\boardannouncements\tests\functional;

use phpbb\boardannouncements\ext;

/**
 * @group functional
 */
class announcement_test extends \phpbb_functional_test_case
{
	private const SHARED_ANNOUNCEMENT_DESCRIPTION = 'Test announcement';

	/**
	 * Define the extensions to be tested
	 *
	 * @return array vendor/name of extension(s) to test
	 */
	protected static function setup_extensions()
	{
		return ['phpbb/boardannouncements'];
	}

	protected function bootstrap()
	{
		parent::bootstrap();

		// Installing the extension logs into the ACP, whose dashboard divides statistics by the board's age.
		$db = $this->get_db();
		$result = $db->sql_query('SELECT config_value
			FROM ' . CONFIG_TABLE . "
			WHERE config_name = 'board_startdate'");
		$board_startdate = (int) $db->sql_fetchfield('config_value');
		$db->sql_freeresult($result);

		$start_date = time() - 86400;
		if ($board_startdate > $start_date)
		{
			$this->set_config_value('board_startdate', $start_date);
		}
	}

	protected function setUp(): void
	{
		parent::setUp();
		$this->add_lang_ext('phpbb/boardannouncements', ['boardannouncements_acp', 'info_acp_board_announcements']);
	}

	/**
	 * Test board announcement ACP page and save settings
	 */
	public function test_set_acp_settings()
	{
		$this->login();
		$this->admin_login();

		$crawler = self::request('GET', $this->get_acp_page());
		$this->assertContainsLang('BOARD_ANNOUNCEMENTS_EMERGENCY_SWITCH', $crawler->text());
		self::assertSame('board_announcements_toggle', $crawler->filter('#board_announcement_settings')->attr('data-ajax'));

		// Enable announcements
		$form = $crawler->filter('#board_announcement_settings')->form();
		$values = ['board_announcements_enable_all' => true];
		$form->setValues($values);
		$crawler = self::submit($form);
		$this->assertContainsLang('CONFIG_UPDATED', $crawler->text());

		$crawler = self::request('GET', $this->get_acp_page());
		self::assertCount(1, $crawler->filter('[data-ba-global-disabled][hidden]'));
		self::assertCount(1, $crawler->filter('input[name="board_announcements_enable_all"][value="1"]:checked'));

		// Load Add page
		$crawler = self::request('GET', $this->get_acp_page('add'));

		// Test that our settings fields are found
		$this->assertContainsLang('BOARD_ANNOUNCEMENTS_STATUS', $crawler->text());
		$this->assertContainsLang('BOARD_ANNOUNCEMENTS_DISMISS', $crawler->text());
		$this->assertContainsLang('BOARD_ANNOUNCEMENTS_USERS', $crawler->text());
		$this->assertContainsLang('BOARD_ANNOUNCEMENTS_LOCATIONS', $crawler->text());
		$this->assertContainsLang('BOARD_ANNOUNCEMENTS_DESC', $crawler->text());
		$this->assertContainsLang('BOARD_ANNOUNCEMENTS_EXPIRY', $crawler->text());
		$this->assertContainsLang('BOARD_ANNOUNCEMENTS_BGCOLOR', $crawler->text());
		$this->assertContainsLang('BOARD_ANNOUNCEMENTS_TEXT', $crawler->text());
		self::assertStringContainsString($this->lang('G_REGISTERED'), $crawler->filter('[data-ba-groups]')->text());
		self::assertCount(1, $crawler->filter('[data-ba-groups][hidden]'));
		self::assertSame('false', $crawler->filter('#board_announcements_users')->attr('aria-expanded'));
		self::assertGreaterThan(0, $crawler->filter('#board_announcements_locations input[type="checkbox"][name="board_announcements_locations[]"]')->count());
		self::assertCount(0, $crawler->filter('select[name="board_announcements_locations[]"]'));
		self::assertCount(1, $crawler->filter('#board_announcements_location_mode option[value="everywhere"]:selected'));
		self::assertSame('false', $crawler->filter('#board_announcements_location_mode')->attr('aria-expanded'));
		self::assertCount(1, $crawler->filter('[data-ba-locations][hidden]'));
		self::assertGreaterThan(0, $crawler->filter('[data-ba-locations] input[name="board_announcements_locations[]"][disabled]')->count());
		self::assertCount(0, $crawler->filter('[data-ba-select-visible], [data-ba-clear-locations], [data-ba-location-count]'));
		self::assertCount(0, $crawler->filter('[name="board_announcements_placement"], [name="board_announcements_cta_label"], [name="board_announcements_cta_url"]'));
		self::assertCount(1, $crawler->filter('#board_announcements_state option[value="draft"]:selected'));
		self::assertCount(1, $crawler->filter('#board_announcements_tone option[value="info"]:selected'));
		self::assertCount(1, $crawler->filter('#board_announcements_tone option[value="theme"]:last-child'));
		self::assertNotSame('', $crawler->filter('#board_announcements_start')->attr('placeholder'));
		self::assertNotSame('', $crawler->filter('#board_announcements_expiry')->attr('placeholder'));
		self::assertNotSame($crawler->filter('#board_announcements_start')->attr('placeholder'), $crawler->filter('#board_announcements_expiry')->attr('placeholder'));
		self::assertCount(1, $crawler->filter('[data-ba-custom-color]:not([hidden])'));
		self::assertSame('color', $crawler->filter('#board_announcements_bgcolor_picker')->attr('type'));
		self::assertSame('#e8f1fa', $crawler->filter('#board_announcements_bgcolor_picker')->attr('value'));
		self::assertNull($crawler->filter('#board_announcements_bgcolor')->attr('pattern'));
		self::assertNull($crawler->filter('#board_announcements_bgcolor')->attr('maxlength'));
		self::assertCount(1, $crawler->filter('[data-ba-custom-color].is-disabled[aria-disabled="true"]'));
		self::assertCount(2, $crawler->filter('#board_announcements_bgcolor_picker[disabled], #board_announcements_bgcolor[disabled]'));
		self::assertSame('', $crawler->filter('#board_announcements_bgcolor')->attr('value'));
		self::assertCount(1, $crawler->filter('input[name="disable_bbcode"]'));
		self::assertCount(1, $crawler->filter('input[name="disable_smilies"]'));
		self::assertCount(1, $crawler->filter('input[name="disable_magic_url"]'));
		self::assertCount(0, $crawler->filter('.ba-message-options input:checked'));
		self::assertCount(1, $crawler->filter('noscript .ba-notice-warning'));
		self::assertCount(1, $crawler->filter('[data-ba-preview-slot]'));
		self::assertSame('button', $crawler->filter('[data-ba-preview-request]')->attr('type'));

		$form = $crawler->filter('#add_board_announcements')->form();
		$preview_values = $form->getPhpValues();
		$preview_values['action'] = 'preview';
		$preview_values['board_announcements_title'] = 'AJAX preview title';
		$preview_values['board_announcements_text'] = '[b]AJAX preview text[/b]';
		$preview_values['board_announcements_dismiss'] = 0;
		$preview_values['board_announcements_tone'] = ext::TONE_THEME;
		$preview_values['board_announcements_bgcolor'] = '142337';
		self::$client->setServerParameter('HTTP_X_REQUESTED_WITH', 'XMLHttpRequest');
		self::$client->request('POST', $form->getUri(), $preview_values);
		$preview_response = json_decode(self::get_content(), true);
		self::$client->setServerParameter('HTTP_X_REQUESTED_WITH', '');
		self::assertArrayHasKey('success', $preview_response, self::get_content());
		self::assertTrue($preview_response['success']);
		self::assertStringContainsString('AJAX preview title', $preview_response['preview_html']);
		self::assertStringContainsString('AJAX preview text', $preview_response['preview_html']);
		self::assertStringContainsString('phpbb-announcement--theme panel phpbb-announcement--theme-color', $preview_response['preview_html']);
		self::assertStringContainsString('style="background:#142337;color:#ffffff"', $preview_response['preview_html']);
		$this->assertContainsLang('BOARD_ANNOUNCEMENTS_PREVIEW_THEME', $preview_response['preview_html']);
		self::assertStringContainsString('data-ba-preview-dismiss hidden', $preview_response['preview_html']);
		self::assertStringContainsString('type="button"', $preview_response['preview_html']);

		$values = [
			'board_announcements_state'			=> ext::STATUS_PUBLISHED,
			'board_announcements_tone'			=> ext::TONE_CUSTOM,
			'board_announcements_users'			=> 0,
			'board_announcements_dismiss'		=> true,
			'board_announcements_locations'		=> [ext::INDEX_ONLY],
			'board_announcements_bgcolor'		=> 'ff0000',
			'board_announcements_description'	=> self::SHARED_ANNOUNCEMENT_DESCRIPTION,
			'board_announcements_text'			=> 'This is a board announcement test.',
		];

		$this->create_announcement($values);

		// Confirm the log entry has been added correctly
		$crawler = self::request('GET', 'adm/index.php?i=acp_logs&mode=admin&sid=' . $this->sid);
		self::assertStringContainsString(strip_tags($this->lang('BOARD_ANNOUNCEMENTS_CREATED_LOG', $values['board_announcements_description'])), $crawler->text());

		// Confirm ACP page shows added announcement
		$crawler = self::request('GET', $this->get_acp_page());
		$this->assertContainsLang('BOARD_ANNOUNCEMENTS_EMERGENCY_SWITCH', $crawler->text());
		$this->assertStringContainsString($values['board_announcements_description'], $crawler->filter('table > tbody')->text());
	}

	/**
	 * Test ACP search and status filters preserve module routing.
	 */
	public function test_acp_filters()
	{
		$this->login();
		$this->admin_login();

		$crawler = self::request('GET', $this->get_acp_page());
		$form = $crawler->filter('#board_announcement_filters')->form();
		$form->setValues(['q' => 'board announcement test', 'status' => ext::STATUS_ACTIVE]);
		$crawler = self::submit($form);
		self::assertStringContainsString('Test announcement', $crawler->filter('.board-announcements-list > tbody')->text());
		self::assertCount(2, $crawler->filter('.ba-action-group .is-disabled'));

		$form = $crawler->filter('#board_announcement_filters')->form();
		$form->setValues(['q' => 'does not exist', 'status' => ext::STATUS_ACTIVE]);
		$crawler = self::submit($form);
		$this->assertContainsLang('BOARD_ANNOUNCEMENTS_FILTER_EMPTY', $crawler->filter('.ba-empty')->text());

		$crawler = self::request('GET', $this->get_acp_page());
		self::assertStringContainsString('Test announcement', $crawler->filter('.board-announcements-list > tbody')->text());
	}

	/**
	 * Re-show controls keep a fixed action slot and are disabled when unavailable.
	 */
	public function test_acp_reshow_action_alignment()
	{
		$id = $this->get_shared_announcement_id();
		$this->login();
		$this->admin_login();

		$crawler = self::request('GET', $this->get_acp_page());
		self::assertSame(
			$crawler->filter('input[name="announcement_ids[]"]')->count(),
			$crawler->filter('.ba-show-again-action')->count()
		);
		$row_xpath = '//input[@name="announcement_ids[]" and @value="' . $id . '"]/ancestor::tr';
		$row = $crawler->filterXPath($row_xpath);
		self::assertCount(1, $row->filter('a.ba-show-again-action'));

		$this->db->sql_query('UPDATE phpbb_board_announcements SET announcement_dismissable = 0 WHERE announcement_id = ' . $id);
		try
		{
			$crawler = self::request('GET', $this->get_acp_page());
			$row = $crawler->filterXPath($row_xpath);
			self::assertCount(1, $row->filter('span.ba-show-again-action.is-disabled[aria-disabled="true"]'));
			self::assertCount(0, $row->filter('a.ba-show-again-action'));

			$this->db->sql_query("UPDATE phpbb_board_announcements
				SET announcement_dismissable = 1, announcement_enabled = 0, announcement_state = 'draft'
				WHERE announcement_id = " . $id);
			$crawler = self::request('GET', $this->get_acp_page());
			$row = $crawler->filterXPath($row_xpath);
			self::assertCount(1, $row->filter('span.ba-show-again-action.is-disabled[aria-disabled="true"]'));
			self::assertCount(0, $row->filter('a.ba-show-again-action'));
		}
		finally
		{
			$this->db->sql_query("UPDATE phpbb_board_announcements
				SET announcement_dismissable = 1, announcement_enabled = 1, announcement_state = 'published'
				WHERE announcement_id = " . $id);
		}
	}

	/**
	 * Test loading the board announcement as a user
	 */
	public function test_view_as_user()
	{
		$id = $this->get_shared_announcement_id();
		$this->login();
		$crawler = self::request('GET', 'index.php?sid=' . $this->sid);
		self::assertStringContainsString('This is a board announcement test.', $crawler->filter('#phpbb_announcement_' . $id)->text());
	}

	/**
	 * Test board announcement displays on index only (as configured in test_set_acp_settings)
	 */
	public function test_view_off_index()
	{
		$id = $this->get_shared_announcement_id();
		$this->login();
		$crawler = self::request('GET', 'memberlist.php?sid=' . $this->sid);
		self::assertCount(0, $crawler->filter('#phpbb_announcement_' . $id));
	}

	/**
	 * Test loading the board announcement as a guest
	 */
	public function test_view_as_guest()
	{
		$id = $this->get_shared_announcement_id();
		$crawler = self::request('GET', 'index.php?sid=' . $this->sid);
		self::assertStringContainsString($this->lang('LOGIN'), $crawler->filter('.navbar')->text());
		self::assertStringContainsString('This is a board announcement test.', $crawler->filter('#phpbb_announcement_' . $id)->text());
	}

	/**
	 * Test closing the board announcement failure
	 */
	public function test_close_announcement_fail()
	{
		$id = $this->get_shared_announcement_id();
		$this->login();
		$hash = $this->mock_link_hash('close_boardannouncement' . $id);
		$close_url = 'index.php/boardannouncements/close/' . $id;

		// Wrong ID
		$crawler = self::request('POST', 'index.php/boardannouncements/close/0?hash=' . $hash . '&sid=' . $this->sid, [], false);
		self::assert_response_status_code(403);
		$this->assertContainsLang('NO_AUTH_OPERATION', $crawler->text());

		// Wrong link hash
		$crawler = self::request('POST', $close_url . '?hash=wrong&sid=' . $this->sid, [], false);
		self::assert_response_status_code(403);
		$this->assertContainsLang('NO_AUTH_OPERATION', $crawler->text());

		// Missing link hash
		$crawler = self::request('POST', $close_url . '?sid=' . $this->sid, [], false);
		self::assert_response_status_code(403);
		$this->assertContainsLang('NO_AUTH_OPERATION', $crawler->text());

		// Hash bound to a different announcement
		$crawler = self::request('POST', $close_url . '?hash=' . $this->mock_link_hash('close_boardannouncement0') . '&sid=' . $this->sid, [], false);
		self::assert_response_status_code(403);
		$this->assertContainsLang('NO_AUTH_OPERATION', $crawler->text());

		// GET requests cannot mutate dismissal state
		self::request('GET', $close_url . '?hash=' . $hash . '&sid=' . $this->sid, [], false);
		self::assert_response_status_code(405);
	}

	/**
	 * Test closing the board announcement
	 */
	public function test_close_announcement()
	{
		$id = $this->get_shared_announcement_id();
		$this->login();

		$crawler = self::request('GET', 'index.php?sid=' . $this->sid);
		$form = $crawler->filter('#phpbb_announcement_' . $id . ' .phpbb-announcement__dismiss-form')->form();
		self::assertSame('POST', $form->getMethod());

		self::$client->followRedirects(false);
		self::submit($form, [], false);
		self::assert_response_status_code(302);
		self::assertSame(
			parse_url(self::$root_url . 'index.php', PHP_URL_PATH),
			parse_url(self::$client->getResponse()->getHeader('Location'), PHP_URL_PATH)
		);
		self::$client->followRedirects(true);

		$cookie_suffix = '_ba_' . $id;
		$dismissal_cookie = null;
		foreach (self::$cookieJar->all() as $cookie)
		{
			if (substr($cookie->getName(), -strlen($cookie_suffix)) === $cookie_suffix)
			{
				$dismissal_cookie = $cookie;
				break;
			}
		}
		self::assertNotNull($dismissal_cookie);

		$this->get_db();
		$result = $this->db->sql_query('SELECT COUNT(*) AS total
			FROM phpbb_board_announcements_track
			WHERE announcement_id = ' . $id . '
				AND user_id = 2');
		self::assertSame(1, (int) $this->db->sql_fetchfield('total'));
		$this->db->sql_freeresult($result);

		try
		{
			$crawler = self::request('GET', 'index.php?sid=' . $this->sid);
			self::assertCount(0, $crawler->filter('#phpbb_announcement_' . $id));

			$this->logout_via_http();
			$crawler = self::request('GET', 'index.php');
			self::assertCount(0, $crawler->filter('#phpbb_announcement_' . $id));

			$this->create_user('dismissal_member');
			$this->login('dismissal_member');
			self::assertEquals($dismissal_cookie, self::$cookieJar->get(
				$dismissal_cookie->getName(), $dismissal_cookie->getPath(), $dismissal_cookie->getDomain()
			));
			$crawler = self::request('GET', 'index.php?sid=' . $this->sid);
			self::assertCount(1, $crawler->filter('#phpbb_announcement_' . $id));
		}
		finally
		{
			$this->db->sql_query('DELETE FROM phpbb_board_announcements_track WHERE announcement_id = ' . $id . ' AND user_id = 2');
		}

		$this->db->sql_query('UPDATE phpbb_board_announcements SET announcement_dismissable = 0 WHERE announcement_id = ' . $id);
		try
		{
			$crawler = self::request('GET', 'index.php?sid=' . $this->sid);
			self::assertCount(1, $crawler->filter('#phpbb_announcement_' . $id));
			self::assertCount(0, $crawler->filter('#phpbb_announcement_' . $id . ' .phpbb-announcement__dismiss-form'));
		}
		finally
		{
			$this->db->sql_query('UPDATE phpbb_board_announcements SET announcement_dismissable = 1 WHERE announcement_id = ' . $id);
		}
	}

	public function test_close_announcement_with_empty_redirect_as_guest()
	{
		$id = $this->get_shared_announcement_id();
		$crawler = self::request('GET', 'index.php?ba_redirect_test=1');
		$form = $crawler->filter('#phpbb_announcement_' . $id . ' .phpbb-announcement__dismiss-form')->form();

		self::$client->followRedirects(false);
		self::$client->request('POST', $form->getUri(), ['redirect' => '']);
		self::assert_response_status_code(302);
		$location = self::$client->getResponse()->getHeader('Location');
		self::assertSame(parse_url(self::$root_url . 'index.php', PHP_URL_PATH), parse_url($location, PHP_URL_PATH));
		parse_str(parse_url($location, PHP_URL_QUERY) ?? '', $query);
		self::assertSame('1', $query['ba_redirect_test'] ?? null);

		$crawler = self::$client->followRedirect();
		self::assert_response_html();
		self::assertCount(0, $crawler->filter('#phpbb_announcement_' . $id));
	}

	/**
	 * Test announcement edit, preview and delete
	 */
	public function test_acp_editing()
	{
		$id = $this->get_shared_announcement_id();
		$this->login();
		$this->admin_login();
		$this->get_db();
		$this->db->sql_query('UPDATE phpbb_board_announcements SET announcement_flags = 0 WHERE announcement_id = ' . $id);

		// Test editing announcement and preview works
		$crawler = self::request('GET', $this->get_acp_page('add', $id));
		$this->assertContainsLang('BOARD_ANNOUNCEMENTS_PREVIEW', $crawler->text());
		$this->assertStringContainsString('This is a board announcement test.', $crawler->text());
		self::assertCount(1, $crawler->filter('#board_announcements_tone option[value="custom"]:selected'));
		self::assertCount(1, $crawler->filter('.ba-editor-main > [data-ba-preview-slot] > .ba-preview-card'));
		self::assertCount(1, $crawler->filter('#ba-preview'));
		self::assertCount(0, $crawler->filter('#ba-preview[data-theme], [data-ba-preview-theme]'));
		self::assertCount(1, $crawler->filter('[data-ba-preview-mobile]'));
		self::assertCount(1, $crawler->filter('[data-ba-preview-dismiss]:not([hidden]) .phpbb-announcement__dismiss[type="button"]'));
		self::assertCount(1, $crawler->filter('#board_announcements_locations input[value="-1"]:checked'));
		self::assertCount(1, $crawler->filter('#board_announcements_location_mode option[value="index"]:selected'));
		self::assertCount(1, $crawler->filter('[data-ba-locations][hidden]'));
		self::assertSame('#ff0000', $crawler->filter('#board_announcements_bgcolor_picker')->attr('value'));
		self::assertCount(1, $crawler->filter('[data-ba-custom-color]:not(.is-disabled)[aria-disabled="false"]'));
		self::assertCount(0, $crawler->filter('#board_announcements_bgcolor_picker[disabled], #board_announcements_bgcolor[disabled]'));
		self::assertCount(3, $crawler->filter('.ba-message-options input:checked'));

		// Save preserves disabled parser options.
		$form = $crawler->selectButton($this->lang('SUBMIT'))->form();
		self::submit($form);
		$result = $this->db->sql_query('SELECT announcement_flags FROM phpbb_board_announcements WHERE announcement_id = ' . $id);
		self::assertSame(0, (int) $this->db->sql_fetchfield('announcement_flags'));
		$this->db->sql_freeresult($result);

		// Test deleting the announcement works
		$crawler = self::request('GET', $this->get_acp_page('delete', $id));
		$this->assertContainsLang('CONFIRM_OPERATION', $crawler->text());
		$form_data = ['confirm' => $this->lang('YES')];
		$form = $crawler->selectButton($this->lang('YES'))->form();
		$crawler = self::submit($form, $form_data);
		$this->assertContainsLang('BOARD_ANNOUNCEMENTS_DELETE_SUCCESS', $crawler->filter('.successbox')->text());

		// Confirm the log entry has been added correctly
		$crawler = self::request('GET', 'adm/index.php?i=acp_logs&mode=admin&sid=' . $this->sid);
		self::assertStringContainsString(strip_tags($this->lang('BOARD_ANNOUNCEMENTS_DELETED_LOG', self::SHARED_ANNOUNCEMENT_DESCRIPTION)), $crawler->text());

		// Confirm ACP page shows no more announcements
		$crawler = self::request('GET', $this->get_acp_page());
		$this->assertContainsLang('BOARD_ANNOUNCEMENTS_EMPTY', $crawler->text());
	}

	/**
	 * Test announcements only show at locations where they are assigned
	 */
	public function test_locations()
	{
		$this->login();
		$this->admin_login();

		// show everywhere
		$everywhere_id = $this->create_announcement([
			'board_announcements_locations'		=> [],
			'board_announcements_description'	=> 'Everywhere announcement',
			'board_announcements_text'			=> 'Everywhere announcement',
		]);

		// show index only
		$index_id = $this->create_announcement([
			'board_announcements_locations'		=> [ext::INDEX_ONLY],
			'board_announcements_description'	=> 'Board index announcement',
			'board_announcements_text'			=> 'Board index announcement',
		]);

		// show in forum 2 only
		$forum_id = $this->create_announcement([
			'board_announcements_locations'		=> [2],
			'board_announcements_description'	=> 'Forum announcement',
			'board_announcements_text'			=> 'Forum announcement',
		]);

		// show in forum 2 and index
		$index_forum_id = $this->create_announcement([
			'board_announcements_locations'		=> [ext::INDEX_ONLY, 2],
			'board_announcements_description'	=> 'Forum and Index announcement',
			'board_announcements_text'			=> 'Forum and Index announcement',
		]);

		// Selected locations exposes the filterable checkbox panel and preserves mixed targeting.
		$crawler = self::request('GET', $this->get_acp_page('add', $index_forum_id));
		self::assertCount(1, $crawler->filter('#board_announcements_location_mode option[value="selected"]:selected'));
		self::assertSame('true', $crawler->filter('#board_announcements_location_mode')->attr('aria-expanded'));
		self::assertCount(1, $crawler->filter('[data-ba-locations]:not([hidden])'));
		self::assertCount(1, $crawler->filter('#board_announcements_location_search:not([disabled])'));
		self::assertCount(1, $crawler->filter('#board_announcements_locations input[value="-1"]:checked:not([disabled])'));
		self::assertCount(1, $crawler->filter('#board_announcements_locations input[value="2"]:checked:not([disabled])'));

		// Test board index - see everywhere, index and index+forum
		$crawler = self::request('GET', 'index.php?sid=' . $this->sid);
		self::assertCount(1, $crawler->filter('#phpbb_announcement_' . $everywhere_id));
		self::assertCount(1, $crawler->filter('#phpbb_announcement_' . $index_id));
		self::assertCount(0, $crawler->filter('#phpbb_announcement_' . $forum_id));
		self::assertCount(1, $crawler->filter('#phpbb_announcement_' . $index_forum_id));
		self::assertStringContainsString('Everywhere announcement', $crawler->filter('#phpbb_announcement_' . $everywhere_id)->text());
		self::assertStringContainsString('Board index announcement', $crawler->filter('#phpbb_announcement_' . $index_id)->text());
		self::assertStringContainsString('Forum and Index announcement', $crawler->filter('#phpbb_announcement_' . $index_forum_id)->text());

		// Test forum 2 page - see everywhere, forum and index+forum
		$crawler = self::request('GET', 'viewforum.php?f=2&amp;sid=' . $this->sid);
		self::assertCount(1, $crawler->filter('#phpbb_announcement_' . $everywhere_id));
		self::assertCount(0, $crawler->filter('#phpbb_announcement_' . $index_id));
		self::assertCount(1, $crawler->filter('#phpbb_announcement_' . $forum_id));
		self::assertCount(1, $crawler->filter('#phpbb_announcement_' . $index_forum_id));
		self::assertStringContainsString('Everywhere announcement', $crawler->filter('#phpbb_announcement_' . $everywhere_id)->text());
		self::assertStringContainsString('Forum announcement', $crawler->filter('#phpbb_announcement_' . $forum_id)->text());
		self::assertStringContainsString('Forum and Index announcement', $crawler->filter('#phpbb_announcement_' . $index_forum_id)->text());

		// Test new-topic page in forum 2
		$crawler = self::request('GET', 'posting.php?mode=post&f=2&sid=' . $this->sid);
		self::assertCount(1, $crawler->filter('#phpbb_announcement_' . $everywhere_id));
		self::assertCount(0, $crawler->filter('#phpbb_announcement_' . $index_id));
		self::assertCount(1, $crawler->filter('#phpbb_announcement_' . $forum_id));
		self::assertCount(1, $crawler->filter('#phpbb_announcement_' . $index_forum_id));

		// Test reply page, where forum ID is not present in query string
		$crawler = self::request('GET', 'posting.php?mode=reply&t=1&sid=' . $this->sid);
		self::assertCount(1, $crawler->filter('#phpbb_announcement_' . $everywhere_id));
		self::assertCount(0, $crawler->filter('#phpbb_announcement_' . $index_id));
		self::assertCount(1, $crawler->filter('#phpbb_announcement_' . $forum_id));
		self::assertCount(1, $crawler->filter('#phpbb_announcement_' . $index_forum_id));

		// Test forum 1 page - see everywhere
		$crawler = self::request('GET', 'viewforum.php?f=1&amp;sid=' . $this->sid);
		self::assertCount(1, $crawler->filter('#phpbb_announcement_' . $everywhere_id));
		self::assertCount(0, $crawler->filter('#phpbb_announcement_' . $index_id));
		self::assertCount(0, $crawler->filter('#phpbb_announcement_' . $forum_id));
		self::assertCount(0, $crawler->filter('#phpbb_announcement_' . $index_forum_id));
		self::assertStringContainsString('Everywhere announcement', $crawler->filter('#phpbb_announcement_' . $everywhere_id)->text());

		// Test FAQ page - see everywhere
		$crawler = self::request('GET', 'viewonline.php?sid=' . $this->sid);
		self::assertCount(1, $crawler->filter('#phpbb_announcement_' . $everywhere_id));
		self::assertCount(0, $crawler->filter('#phpbb_announcement_' . $index_id));
		self::assertCount(0, $crawler->filter('#phpbb_announcement_' . $forum_id));
		self::assertCount(0, $crawler->filter('#phpbb_announcement_' . $index_forum_id));
		self::assertStringContainsString('Everywhere announcement', $crawler->filter('#phpbb_announcement_' . $everywhere_id)->text());

		// Test forum ID query fallback
		$crawler = self::request('GET', 'memberlist.php?f=2&amp;sid=' . $this->sid);
		self::assertCount(1, $crawler->filter('#phpbb_announcement_' . $everywhere_id));
		self::assertCount(0, $crawler->filter('#phpbb_announcement_' . $index_id));
		self::assertCount(1, $crawler->filter('#phpbb_announcement_' . $forum_id));
		self::assertCount(1, $crawler->filter('#phpbb_announcement_' . $index_forum_id));
	}

	/**
	 * Test bots receive announcements for everyone or selected bot groups only
	 */
	public function test_bot_audience()
	{
		$this->login();
		$this->admin_login();

		$everyone_id = $this->create_announcement([
			'board_announcements_users' => ext::ALL,
			'board_announcements_description' => 'Everyone announcement',
			'board_announcements_dismiss' => true,
		]);
		$members_id = $this->create_announcement([
			'board_announcements_users' => ext::MEMBERS,
			'board_announcements_description' => 'Members announcement',
		]);
		$guests_id = $this->create_announcement([
			'board_announcements_users' => ext::GUESTS,
			'board_announcements_description' => 'Guests announcement',
		]);
		$this->get_db();
		$sql = "SELECT group_id
			FROM phpbb_groups
			WHERE group_name = 'BOTS'";
		$result = $this->db->sql_query($sql);
		$bots_group_id = (int) $this->db->sql_fetchfield('group_id');
		$this->db->sql_freeresult($result);
		$bots_id = $this->create_announcement([
			'board_announcements_users' => ext::GROUPS,
			'board_announcements_groups' => [$bots_group_id],
			'board_announcements_description' => 'Bots announcement',
		]);

		self::$client->restart();
		self::$client->setServerParameter('HTTP_USER_AGENT', 'Googlebot/2.1 (+http://www.google.com/bot.html)');
		try
		{
			$crawler = self::request('GET', 'index.php');

			$everyone_announcement = $crawler->filter('#phpbb_announcement_' . $everyone_id);
			self::assertCount(1, $everyone_announcement);
			self::assertCount(0, $everyone_announcement->filter('.phpbb-announcement__dismiss-form'));
			self::assertCount(0, $crawler->filter('#phpbb_announcement_' . $members_id));
			self::assertCount(0, $crawler->filter('#phpbb_announcement_' . $guests_id));
			self::assertCount(1, $crawler->filter('#phpbb_announcement_' . $bots_id));

			$hash = $this->mock_link_hash('close_boardannouncement' . $everyone_id, 'Google [Bot]');
			$crawler = self::request('POST', 'index.php/boardannouncements/close/' . $everyone_id . '?hash=' . $hash, [], false);
			self::assert_response_status_code(403);
			$this->assertContainsLang('NO_AUTH_OPERATION', $crawler->text());
			$dismissal_cookie_suffix = '_ba_' . $everyone_id;
			foreach (self::$cookieJar->all() as $cookie)
			{
				self::assertNotSame($dismissal_cookie_suffix, substr($cookie->getName(), -strlen($dismissal_cookie_suffix)));
			}
		}
		finally
		{
			self::$client->setServerParameters([]);
			self::$client->restart();
		}
	}

	/**
	 * Test encoded Unicode metadata is decoded when rendered in the ACP
	 */
	public function test_unicode_metadata_rendering()
	{
		$this->login();
		$this->admin_login();

		$description = 'Unicode Café & "quoted" 😀 中文 Кириллица announcement';
		$title = 'Heading Café & "quoted" 😀 中文 Кириллица';
		$id = $this->create_announcement([
			'board_announcements_description' => $description,
			'board_announcements_title' => $title,
		]);

		$this->get_db();
		$sql = 'SELECT announcement_description, announcement_title
			FROM phpbb_board_announcements
			WHERE announcement_id = ' . (int) $id;
		$result = $this->db->sql_query($sql);
		$stored = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		$encode_unicode = strpos($this->db->get_sql_layer(), 'mssql') === 0 ? 'utf8_encode_ncr' : 'utf8_encode_ucr';
		$expected_description = $encode_unicode(utf8_htmlspecialchars($description));
		$expected_title = $encode_unicode(utf8_htmlspecialchars($title));
		self::assertSame($expected_description, $stored['announcement_description']);
		self::assertSame($expected_title, $stored['announcement_title']);

		$crawler = self::request('GET', $this->get_acp_page());
		self::assertStringContainsString($description, $crawler->filter('table > tbody')->text());

		$crawler = self::request('GET', $this->get_acp_page('add', $id));
		self::assertSame($description, $crawler->filter('#board_announcements_description')->attr('value'));
		self::assertSame($title, $crawler->filter('#board_announcements_title')->attr('value'));
		self::assertSame($title, $crawler->filter('.ba-preview .phpbb-announcement__title')->text());

		$crawler = self::request('GET', 'adm/index.php?i=acp_logs&mode=admin&sid=' . $this->sid);
		self::assertStringContainsString(strip_tags($this->lang('BOARD_ANNOUNCEMENTS_CREATED_LOG', $description)), $crawler->text());
	}

	/**
	 * Test Unicode from a generated message label can be stored in the admin log.
	 */
	public function test_unicode_message_label_is_logged()
	{
		$this->login();
		$this->admin_login();

		$this->create_announcement([
			'board_announcements_description' => '',
			'board_announcements_text' => 'Hello 👋 Nurse! How Are You?',
		]);

		$crawler = self::request('GET', 'adm/index.php?i=acp_logs&mode=admin&sid=' . $this->sid);
		self::assertStringContainsString(
			strip_tags($this->lang('BOARD_ANNOUNCEMENTS_CREATED_LOG', 'Hello 👋 Nurse! How A…')),
			$crawler->text()
		);
	}

	public function test_board_style_background_override()
	{
		$this->login();
		$this->admin_login();
		$crawler = self::request('GET', $this->get_acp_page());
		$form = $crawler->filter('#board_announcement_settings')->form();
		self::submit($form, ['board_announcements_enable_all' => true]);

		$id = $this->create_announcement([
			'board_announcements_tone' => ext::TONE_CUSTOM,
			'board_announcements_bgcolor' => '329a62',
			'board_announcements_dismiss' => true,
		]);
		$info_id = $this->create_announcement([]);

		$crawler = self::request('GET', $this->get_acp_page('add', $id));
		self::assertCount(1, $crawler->filter('#board_announcements_tone option[value="custom"]:selected'));
		$form = $crawler->selectButton($this->lang('SUBMIT'))->form();
		$form->setValues(['board_announcements_tone' => ext::TONE_THEME]);
		$crawler = self::submit($form, ['board_announcements_bgcolor' => '#329a62']);
		$this->assertContainsLang('BOARD_ANNOUNCEMENTS_UPDATED', $crawler->text());

		$crawler = self::request('GET', $this->get_acp_page('add', $id));
		self::assertCount(1, $crawler->filter('#board_announcements_tone option[value="theme"]:selected'));
		self::assertSame('329a62', $crawler->filter('#board_announcements_bgcolor')->attr('value'));
		self::assertSame('background:#329a62;color:#000000', $crawler->filter('#ba-preview .phpbb-announcement--theme-color.panel')->attr('style'));

		$form = $crawler->selectButton($this->lang('SUBMIT'))->form();
		$crawler = self::submit($form, ['board_announcements_bgcolor' => 'xyzxyz']);
		$this->assertContainsLang('BOARD_ANNOUNCEMENTS_BGCOLOR_INVALID', $crawler->text());

		$form = $crawler->selectButton($this->lang('SUBMIT'))->form();
		$crawler = self::submit($form, ['board_announcements_bgcolor' => '#11223344']);
		$this->assertContainsLang('BOARD_ANNOUNCEMENTS_BGCOLOR_INVALID', $crawler->text());
		self::assertSame('11223344', $crawler->filter('#board_announcements_bgcolor')->attr('value'));

		$crawler = self::request('GET', 'index.php');
		$announcement = $crawler->filter('#phpbb_announcement_' . $id . '.phpbb-announcement--theme.panel');
		self::assertCount(1, $announcement);
		self::assertSame('background:#329a62;color:#000000', $announcement->attr('style'));
		self::assertCount(1, $announcement->filter('button.phpbb-announcement__dismiss[type="submit"]'));
		self::assertCount(1, $crawler->filter('#phpbb_announcement_' . $info_id . '.phpbb-announcement--info.phpbb-announcement--fixed:not(.panel)'));

		$crawler = self::request('GET', $this->get_acp_page('add', $id));
		$form = $crawler->selectButton($this->lang('SUBMIT'))->form();
		$crawler = self::submit($form, ['board_announcements_bgcolor' => '']);
		$this->assertContainsLang('BOARD_ANNOUNCEMENTS_UPDATED', $crawler->text());

		$crawler = self::request('GET', $this->get_acp_page('add', $id));
		self::assertCount(1, $crawler->filter('#board_announcements_tone option[value="theme"]:selected'));
		self::assertSame('', $crawler->filter('#board_announcements_bgcolor')->attr('value'));
		$crawler = self::request('GET', 'index.php');
		self::assertNull($crawler->filter('#phpbb_announcement_' . $id . '.phpbb-announcement--theme.panel')->attr('style'));
	}

	/**
	 * Verify move redirects and bulk action return links across paginated results.
	 */
	public function test_acp_pagination_preserves_action_context()
	{
		$this->login();
		$this->admin_login();

		$query = 'Pagination & "bulk" fixture';
		for ($index = 1; $index <= 11; $index++)
		{
			$this->create_announcement([
				'board_announcements_description' => $query . ' ' . $index,
				'board_announcements_state' => ext::STATUS_DRAFT,
			]);
		}

		$crawler = self::request('GET', $this->get_acp_page() . '&start=10');
		$row = $crawler->filter('.ba-table tbody tr')->first();
		$id = $row->filter('input[name="announcement_ids[]"]')->attr('value');
		$crawler = self::$client->click($row->filter('a[href*="dir=up"]')->link());
		self::assertSame('1', $crawler->filter('[aria-current="page"]')->text());
		$row = $crawler->filter('.ba-table tbody tr')->last();
		self::assertSame($id, $row->filter('input[name="announcement_ids[]"]')->attr('value'));
		$crawler = self::$client->click($row->filter('a[href*="dir=down"]')->link());
		parse_str(parse_url(self::$client->getRequest()->getUri(), PHP_URL_QUERY), $move_params);
		self::assertArrayNotHasKey('action', $move_params);
		self::assertSame('10', $move_params['start']);
		$crawler = self::$client->reload();
		self::assertSame('2', $crawler->filter('[aria-current="page"]')->text());
		self::assertSame($id, $crawler->filter('.ba-table tbody tr')->first()->filter('input[name="announcement_ids[]"]')->attr('value'));

		$crawler = self::request('GET', $this->get_acp_page() . '&status=draft&start=10&q=' . rawurlencode($query));
		self::assertSame($this->lang('MARK_ALL'), $crawler->filter('[data-ba-select-all]')->attr('title'));
		self::assertCount(1, $crawler->filter('.ba-announcement-name'));

		$crawler = self::$client->click($crawler->filter('.ba-announcement-name')->link());
		$crawler = self::$client->click($crawler->selectLink($this->lang('CANCEL'))->link());
		self::assertSame($query, $crawler->filter('#board_announcement_filters input[name="q"]')->attr('value'));
		self::assertSame(ext::STATUS_DRAFT, $crawler->filter('#board_announcement_filters option[selected]')->attr('value'));
		self::assertSame('2', $crawler->filter('[aria-current="page"]')->text());

		$crawler = self::$client->click($crawler->filter('.ba-announcement-name')->link());
		$form = $crawler->selectButton($this->lang('SUBMIT'))->form();
		$description = $query . ' edited';
		$crawler = self::submit($form, ['board_announcements_description' => $description]);
		$crawler = self::$client->click($crawler->filter('.successbox a')->link());
		self::assertSame($query, $crawler->filter('#board_announcement_filters input[name="q"]')->attr('value'));
		self::assertSame(ext::STATUS_DRAFT, $crawler->filter('#board_announcement_filters option[selected]')->attr('value'));
		self::assertSame('2', $crawler->filter('[aria-current="page"]')->text());
		self::assertSame($description, $crawler->filter('.ba-announcement-name')->text());

		$form = $crawler->filter('form.ba-list-card')->form();
		$values = $form->getPhpValues();
		$values['announcement_ids'] = [$crawler->filter('input[name="announcement_ids[]"]')->attr('value')];
		$values['bulk_action'] = 'delete';
		$crawler = self::$client->request('POST', $form->getUri(), $values);
		$crawler = self::submit($crawler->selectButton($this->lang('YES'))->form());
		self::assertStringContainsString('Deleted 1 announcement.', $crawler->filter('.successbox')->text());
		$back = $crawler->filter('.successbox a')->link();
		parse_str(parse_url($back->getUri(), PHP_URL_QUERY), $return_params);
		self::assertSame($query, $return_params['q']);
		self::assertSame(ext::STATUS_DRAFT, $return_params['status']);
		self::assertSame('10', $return_params['start']);
		$crawler = self::$client->click($back);
		self::assertSame($query, $crawler->filter('#board_announcement_filters input[name="q"]')->attr('value'));
		self::assertSame(ext::STATUS_DRAFT, $crawler->filter('#board_announcement_filters option[selected]')->attr('value'));
		self::assertCount(10, $crawler->filter('.ba-announcement-name'));

		$form = $crawler->filter('form.ba-list-card')->form();
		$values = $form->getPhpValues();
		$values['announcement_ids'] = $crawler->filter('input[name="announcement_ids[]"]')->extract(['value']);
		$values['bulk_action'] = 'archive';
		$crawler = self::$client->request('POST', $form->getUri(), $values);
		$success = $crawler->filter('.successbox');
		self::assertStringContainsString('Archived 10 announcements.', $success->text());
		$this->assertContainsLang('BOARD_ANNOUNCEMENTS_BULK_FILTER_RESET', $success->text());
		$back = $success->filter('a')->link();
		parse_str(parse_url($back->getUri(), PHP_URL_QUERY), $return_params);
		self::assertSame($query, $return_params['q']);
		self::assertArrayNotHasKey('status', $return_params);
		self::assertArrayNotHasKey('start', $return_params);
		$crawler = self::$client->click($back);
		self::assertSame(ext::STATUS_ALL, $crawler->filter('#board_announcement_filters option[selected]')->attr('value'));
		self::assertSame($query, $crawler->filter('#board_announcement_filters input[name="q"]')->attr('value'));
		self::assertCount(10, $crawler->filter('.ba-status--archived'));

		$form = $crawler->filter('form.ba-list-card')->form();
		$values = $form->getPhpValues();
		$values['announcement_ids'] = $crawler->filter('input[name="announcement_ids[]"]')->extract(['value']);
		$values['bulk_action'] = 'archive';
		$crawler = self::$client->request('POST', $form->getUri(), $values);
		$this->assertContainsLang('BOARD_ANNOUNCEMENTS_BULK_UNCHANGED', $crawler->filter('.successbox')->text());
	}

	/**
	 * Get the board announcements ACP page link to crawl
	 *
	 * @param string $action
	 * @param int $id
	 * @return string
	 */
	protected function get_acp_page($action = '', $id = 0)
	{
		return 'adm/index.php?i=-phpbb-boardannouncements-acp-board_announcements_module&mode=settings' . ($action ? "&action=$action"  : '') . ($id ? "&id=$id" : '') . "&sid=$this->sid";
	}

	/**
	 * Create an announcement
	 *
	 * @param array $data
	 * @return int Saved announcement ID
	 */
	protected function create_announcement($data): int
	{
		// Load Add page
		$crawler = self::request('GET', $this->get_acp_page('add'));

		// Set some form values
		$form = $crawler->selectButton($this->lang('SUBMIT'))->form();
		$values = array_merge([
			'board_announcements_state'			=> ext::STATUS_PUBLISHED,
			'board_announcements_tone'			=> ext::TONE_INFO,
			'board_announcements_start'			=> '',
			'board_announcements_dismiss'		=> 0,
			'board_announcements_users'			=> 0,
			'board_announcements_groups'		=> [],
			'board_announcements_locations'		=> [],
			'board_announcements_bgcolor'		=> '',
			'board_announcements_expiry'		=> '',
			'board_announcements_description'	=> 'Test announcement',
			'board_announcements_text'			=> 'This is a board announcement test.',
		], $data);
		$groups = $values['board_announcements_groups'];
		$locations = $values['board_announcements_locations'];
		$selected_locations = array_values(array_filter(array_map('intval', $locations)));
		$values['board_announcements_location_mode'] = !$selected_locations
			? 'everywhere'
			: (count($selected_locations) === 1 && $selected_locations[0] === ext::INDEX_ONLY ? 'index' : 'selected');
		$bgcolor = $values['board_announcements_bgcolor'];
		unset($values['board_announcements_groups'], $values['board_announcements_locations'], $values['board_announcements_bgcolor']);
		$form->setValues($values);

		// DomCrawler does not combine checkbox fields sharing an array name.
		$post = $form->getPhpValues();
		$post['board_announcements_groups'] = $groups;
		$post['board_announcements_locations'] = $locations;
		if ($values['board_announcements_tone'] === ext::TONE_CUSTOM)
		{
			$post['board_announcements_bgcolor'] = $bgcolor;
		}
		$post['submit'] = $this->lang('SUBMIT');
		$existing_ids = $this->get_announcement_ids();
		$crawler = self::request('POST', $this->get_acp_page('add'), $post);
		$this->assertContainsLang('BOARD_ANNOUNCEMENTS_UPDATED', $crawler->text());

		$new_ids = array_diff($this->get_announcement_ids(), $existing_ids);
		self::assertCount(1, $new_ids, 'Saving through the ACP should create one announcement.');

		return reset($new_ids);
	}

	private function get_shared_announcement_id(): int
	{
		$ids = $this->get_announcement_ids(self::SHARED_ANNOUNCEMENT_DESCRIPTION);
		self::assertCount(1, $ids, 'Expected the announcement created by test_set_acp_settings.');

		return $ids[0];
	}

	private function get_announcement_ids(?string $description = null): array
	{
		$db = $this->get_db();
		$sql = 'SELECT announcement_id FROM phpbb_board_announcements';
		if ($description !== null)
		{
			$sql .= " WHERE announcement_description = '" . $db->sql_escape($description) . "'";
		}

		$result = $db->sql_query($sql);
		$rows = $db->sql_fetchrowset($result);
		$db->sql_freeresult($result);

		return array_map('intval', array_column($rows, 'announcement_id'));
	}

	/**
	 * Create a link hash for a test account.
	 *
	 * @param string $link_name The name of the link
	 * @param string $username Account name
	 * @return string the hash
	 */
	protected function mock_link_hash($link_name, $username = 'admin')
	{
		global $user;

		$this->get_db();

		$sql = "SELECT user_form_salt
			FROM phpbb_users
			WHERE username = '" . $this->db->sql_escape($username) . "'";
		$result = $this->db->sql_query($sql);
		$user_form_salt = $this->db->sql_fetchfield('user_form_salt');
		$this->db->sql_freeresult($result);

		$original_user = $user;
		$user = new \stdClass();
		$user->data = ['user_form_salt' => $user_form_salt];
		try
		{
			return generate_link_hash($link_name);
		}
		finally
		{
			$user = $original_user;
		}
	}
}
