<?php
/**
 *
 * Board Announcements extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2023 phpBB Limited <https://www.phpbb.com>
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace phpbb\boardannouncements\tests\manager;

use phpbb\boardannouncements\ext;

class manager_update_announcement_test extends manager_base
{
	/**
	 * Data for test_update_announcement
	 *
	 * @return array
	 */
	public static function data_update_announcement()
	{
		return [
			[1, [
				'announcement_text'			=> 'Updated Sample Announcement Test Text 1',
				'announcement_description'	=> 'ANNOUNCEMENT 1 Updated',
				'announcement_bgcolor'		=> 'cccccc',
				'announcement_enabled'		=> 0,
				'announcement_locations'	=> json_encode(''),
				'announcement_dismissable'	=> 0,
				'announcement_users'		=> 1,
				'announcement_timestamp'	=> time(),
				'announcement_expiry'		=> 1,
				'announcement_uid'			=> '',
				'announcement_bitfield'		=> '',
				'announcement_flags'			=> 7,
			]],
			[9, []],
		];
	}

	/**
	 * Test the update_announcement() method
	 *
	 * @dataProvider data_update_announcement
	 * @param int $id
	 * @param array $data
	 */
	public function test_update_announcement($id, $data)
	{
		if (empty($data))
		{
			$data['announcement_text'] = '';
			self::assertFalse($this->manager->update_announcement($id, $data));
		}
		else
		{
			self::assertTrue($this->manager->update_announcement($id, $data));
			foreach ($data as $key => $expected)
			{
				self::assertEquals($expected, $this->manager->get_announcement_data($id, $key));
			}
		}
	}

	/**
	 * Test the update_announcement() method
	 */
	public function test_update_announcement_fails()
	{
		$this->expectException(\OutOfBoundsException::class);
		$this->expectExceptionMessage('BOARD_ANNOUNCEMENTS_INVALID_ITEM');
		$this->manager->update_announcement(0, []);
	}

	/**
	 * Verify status updates skip no-ops and preserve their audit metadata.
	 */
	public function test_update_announcement_status()
	{
		self::assertTrue($this->manager->update_announcement_status(1, ext::STATUS_ARCHIVED, 2));
		self::assertTrue($this->manager->update_announcement_status(1, ext::STATUS_DRAFT, 2));
		$draft = $this->manager->get_announcement(1);
		self::assertSame(ext::STATUS_DRAFT, $draft['announcement_state']);
		self::assertSame(0, (int) $draft['announcement_enabled']);
		self::assertSame(2, (int) $draft['announcement_updated_by']);
		self::assertGreaterThan(0, (int) $draft['announcement_updated_at']);

		self::assertFalse($this->manager->update_announcement_status(1, ext::STATUS_DRAFT, 3));
		self::assertSame($draft, $this->manager->get_announcement(1));
		self::assertFalse($this->manager->update_announcement_status(99, ext::STATUS_DRAFT, 3));

		$this->manager->update_announcement(1, ['announcement_state' => ext::STATUS_PUBLISHED]);
		self::assertTrue($this->manager->update_announcement_status(1, ext::STATUS_PUBLISHED, 3));
		$published = $this->manager->get_announcement(1);
		self::assertSame(ext::STATUS_PUBLISHED, $published['announcement_state']);
		self::assertSame(1, (int) $published['announcement_enabled']);
		self::assertSame(3, (int) $published['announcement_updated_by']);
	}
}
