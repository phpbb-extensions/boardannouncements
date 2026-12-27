<?php
/**
*
* Board Announcements extension for the phpBB Forum Software package.
*
* @copyright (c) 2014 phpBB Limited <https://www.phpbb.com>
* @license GNU General Public License, version 2 (GPL-2.0)
*
*/

/**
* DO NOT CHANGE
*/
if (!defined('IN_PHPBB'))
{
	exit;
}

if (empty($lang) || !is_array($lang))
{
	$lang = array();
}

// DEVELOPERS PLEASE NOTE
//
// All language files should use UTF-8 as their encoding and the files must not contain a BOM.
//
// Placeholders can now contain order information, e.g. instead of
// 'Page %s of %s' you can (and should) write 'Page %1$s of %2$s', this allows
// translators to re-order the output of data while ensuring it remains correct
//
// You do not need this where single placeholders are used, e.g. 'Message %d' is fine
// equally where a string contains only two placeholders which are used to wrap text
// in a url you again do not need to specify an order e.g., 'Click %sHERE%s' is fine
//
// Some characters you may want to copy&paste:
// ’ » “ ” …
//

$lang = array_merge($lang, array(
	'BOARD_ANNOUNCEMENTS_SETTINGS'			=> 'Board announcements settings',
	'BOARD_ANNOUNCEMENTS_SETTINGS_EXPLAIN'	=> 'Here you can create and manage your board’s announcements.',

	'BOARD_ANNOUNCEMENTS_DESC'				=> 'Description',
	'BOARD_ANNOUNCEMENTS_DESC_EXPLAIN'		=> 'A short description for this announcement. This will only be visible here in the ACP to help identify this announcement.',
	'BOARD_ANNOUNCEMENTS_DESC_TOO_LONG'		=> 'Description is too long. Some special characters require additional storage.',

	'BOARD_ANNOUNCEMENTS_USERS'				=> 'Who can view this announcement',
	'BOARD_ANNOUNCEMENTS_DISMISS'			=> 'Allow users to dismiss this announcement',
	'BOARD_ANNOUNCEMENTS_LOCATIONS'			=> 'Where this announcement should be displayed',

	'BOARD_ANNOUNCEMENTS_EVERYONE'			=> 'Everyone',

	'BOARD_ANNOUNCEMENTS_BGCOLOR'			=> 'Background colour',
	'BOARD_ANNOUNCEMENTS_BGCOLOR_EXPLAIN'	=> 'Choose a colour or enter a six-digit hex code. With Use board style, clear the code to use the board’s background colour.',
	'BOARD_ANNOUNCEMENTS_BGCOLOR_PICKER'	=> 'Background colour picker',
	'BOARD_ANNOUNCEMENTS_BGCOLOR_HEX'		=> 'Background colour hexadecimal code',
	'BOARD_ANNOUNCEMENTS_BGCOLOR_INVALID'	=> 'Background colour must be a six-character hexadecimal colour code.',

	'BOARD_ANNOUNCEMENTS_EXPIRY'			=> 'Expiry date',
	'BOARD_ANNOUNCEMENTS_EXPIRY_EXPLAIN'	=> 'Leave blank to prevent the announcement from expiring.',
	'BOARD_ANNOUNCEMENTS_EXPIRY_INVALID'	=> 'The expiry date was invalid or has already expired.',

	'BOARD_ANNOUNCEMENTS_TEXT_INVALID'		=> 'Board announcement contains no message',
	'BOARD_ANNOUNCEMENTS_TEXT'				=> 'Board announcement message',
	'BOARD_ANNOUNCEMENTS_PREVIEW'			=> 'Board announcement - Preview',

	'BOARD_ANNOUNCEMENTS_UPDATED'			=> 'Board announcement has been updated.',

	'BOARD_ANNOUNCEMENTS_TH_DESCRIPTION'	=> 'Announcement',
	'BOARD_ANNOUNCEMENTS_TH_SHOW_TO'		=> 'Visible To',

	'BOARD_ANNOUNCEMENTS_EVERYWHERE'		=> 'All pages',
	'BOARD_ANNOUNCEMENTS_INDEX_PAGE'		=> 'Board index',

	'BOARD_ANNOUNCEMENTS_EMPTY'				=> 'There are no board announcements to display',
	'BOARD_ANNOUNCEMENTS_ADD'				=> 'Create announcement',
	'BOARD_ANNOUNCEMENTS_EDIT'				=> 'Edit announcement',
	'BOARD_ANNOUNCEMENTS_EDITOR_EXPLAIN'	=> 'Compose the message, choose its audience, and control when it appears.',
	'BOARD_ANNOUNCEMENTS_CONTENT'			=> 'Content',
	'BOARD_ANNOUNCEMENTS_TITLE'				=> 'Announcement heading',
	'BOARD_ANNOUNCEMENTS_TITLE_EXPLAIN'		=> 'Optional heading displayed above the announcement message.',
	'BOARD_ANNOUNCEMENTS_TITLE_TOO_LONG'	=> 'Announcement heading must be 255 characters or fewer.',
	'BOARD_ANNOUNCEMENTS_APPEARANCE'		=> 'Appearance',
	'BOARD_ANNOUNCEMENTS_TONE'				=> 'Tone',
	'BOARD_ANNOUNCEMENTS_TONE_EXPLAIN'		=> 'Follow each user’s board style, pick a preset colour scheme, or choose a custom colour.',
	'BOARD_ANNOUNCEMENTS_TONE_THEME'		=> 'Use board style',
	'BOARD_ANNOUNCEMENTS_PREVIEW_THEME'		=> 'This preview uses the administration style. The public announcement follows each reader’s board style.',
	'BOARD_ANNOUNCEMENTS_TONE_NEUTRAL'		=> 'Neutral',
	'BOARD_ANNOUNCEMENTS_TONE_INFO'			=> 'Information',
	'BOARD_ANNOUNCEMENTS_TONE_SUCCESS'		=> 'Success',
	'BOARD_ANNOUNCEMENTS_TONE_WARNING'		=> 'Warning',
	'BOARD_ANNOUNCEMENTS_TONE_CRITICAL'		=> 'Critical',
	'BOARD_ANNOUNCEMENTS_TONE_CUSTOM'		=> 'Custom colour',
	'BOARD_ANNOUNCEMENTS_TONE_INVALID'		=> 'Select a valid tone.',
	'BOARD_ANNOUNCEMENTS_AUDIENCE_LOCATION'	=> 'Audience and location',
	'BOARD_ANNOUNCEMENTS_SELECTED_GROUPS'	=> 'Selected groups',
	'BOARD_ANNOUNCEMENTS_GROUPS_REQUIRED'	=> 'Select at least one group when Selected groups is chosen.',
	'BOARD_ANNOUNCEMENTS_SELECTED_LOCATIONS' => 'Selected locations',
	'BOARD_ANNOUNCEMENTS_LOCATIONS_REQUIRED' => 'Select at least one location when Selected locations is chosen.',
	'BOARD_ANNOUNCEMENTS_LOCATION_MODE_INVALID' => 'Select a valid display location.',
	'BOARD_ANNOUNCEMENTS_INCLUDE_CHILDREN'	=> 'Also display in subforums',
	'BOARD_ANNOUNCEMENTS_LOCATION_EMPTY'	=> 'No locations match your search.',
	'BOARD_ANNOUNCEMENTS_SCHEDULE_BEHAVIOR'	=> 'Schedule and behaviour',
	'BOARD_ANNOUNCEMENTS_SCHEDULE'			=> 'Schedule',
	'BOARD_ANNOUNCEMENTS_START'				=> 'Start date',
	'BOARD_ANNOUNCEMENTS_START_EXPLAIN'		=> 'Leave blank to show a published announcement immediately.',
	'BOARD_ANNOUNCEMENTS_START_INVALID'		=> 'Start date is invalid.',
	'BOARD_ANNOUNCEMENTS_FILTER'			=> 'Filter',
	'BOARD_ANNOUNCEMENTS_STATUS'			=> 'Status',
	'BOARD_ANNOUNCEMENTS_STATUS_ALL'		=> 'All',
	'BOARD_ANNOUNCEMENTS_STATUS_ACTIVE'		=> 'Active',
	'BOARD_ANNOUNCEMENTS_STATUS_SCHEDULED'	=> 'Scheduled',
	'BOARD_ANNOUNCEMENTS_STATUS_DRAFT'		=> 'Draft',
	'BOARD_ANNOUNCEMENTS_STATUS_EXPIRED'	=> 'Expired',
	'BOARD_ANNOUNCEMENTS_STATUS_ARCHIVED'	=> 'Archived',
	'BOARD_ANNOUNCEMENTS_STATE_INVALID'		=> 'Select a valid status.',
	'BOARD_ANNOUNCEMENTS_PUBLISH'			=> 'Publish',
	'BOARD_ANNOUNCEMENTS_PUBLISHED'			=> 'Published',
	'BOARD_ANNOUNCEMENTS_SHOW_AGAIN'		=> 'Show again to everyone',
	'BOARD_ANNOUNCEMENTS_SHOWN_AGAIN'		=> 'Announcement will be shown again to everyone.',
	'BOARD_ANNOUNCEMENTS_ARCHIVE'			=> 'Archive',
	'BOARD_ANNOUNCEMENTS_ARCHIVED'			=> 'Announcement archived.',
	'BOARD_ANNOUNCEMENTS_DUPLICATE'			=> 'Duplicate',
	'BOARD_ANNOUNCEMENTS_DUPLICATED'		=> 'Announcement duplicated as a draft.',
	'BOARD_ANNOUNCEMENTS_COPY_OF'			=> 'Copy of %s',
	'BOARD_ANNOUNCEMENTS_NOW'				=> 'Immediately',
	'BOARD_ANNOUNCEMENTS_NO_END'			=> 'No end date',
	'BOARD_ANNOUNCEMENTS_UNTITLED'			=> 'Untitled announcement',
	'BOARD_ANNOUNCEMENTS_EMERGENCY_SWITCH'	=> 'Board announcements visibility',
	'BOARD_ANNOUNCEMENTS_GLOBAL_DISABLED'	=> 'All announcements are currently hidden.',
	'BOARD_ANNOUNCEMENTS_EMERGENCY_SWITCH_EXPLAIN' => 'Hide or show all announcements without changing their individual statuses.',
	'BOARD_ANNOUNCEMENTS_DISMISS_EXPLAIN'	=> 'Visitors may hide this announcement after reading it.',
	'BOARD_ANNOUNCEMENTS_REORDER_FILTERED'	=> 'Clear filters to change announcement order.',
	'BOARD_ANNOUNCEMENTS_FILTER_EMPTY'		=> 'No announcements match these filters.',
	'BOARD_ANNOUNCEMENTS_BULK_ACTION'		=> 'Bulk action',
	'BOARD_ANNOUNCEMENTS_BULK_UPDATED'		=> 'Selected announcements were updated.',
	'BOARD_ANNOUNCEMENTS_BULK_ARCHIVE'		=> [
		1 => 'Archived %d announcement.',
		2 => 'Archived %d announcements.',
	],
	'BOARD_ANNOUNCEMENTS_BULK_DELETE'		=> [
		1 => 'Deleted %d announcement.',
		2 => 'Deleted %d announcements.',
	],
	'BOARD_ANNOUNCEMENTS_BULK_DRAFT'		=> [
		1 => 'Moved %d announcement to drafts.',
		2 => 'Moved %d announcements to drafts.',
	],
	'BOARD_ANNOUNCEMENTS_BULK_PUBLISH'		=> [
		1 => 'Published %d announcement.',
		2 => 'Published %d announcements.',
	],
	'BOARD_ANNOUNCEMENTS_BULK_UNCHANGED'		=> 'No announcements were changed.',
	'BOARD_ANNOUNCEMENTS_BULK_FILTER_RESET'		=> 'No announcements match the previous filters. The list now shows all statuses.',
	'BOARD_ANNOUNCEMENTS_DELETE_PERMANENTLY'	=> 'Delete permanently',
	'BOARD_ANNOUNCEMENTS_PREVIEW_MOBILE'		=> 'Mobile width',
	'BOARD_ANNOUNCEMENTS_JAVASCRIPT_REQUIRED'	=> 'JavaScript must be enabled for preview and full editor functionality.',

	'BOARD_ANNOUNCEMENTS_DELETE_SUCCESS'	=> 'The board announcement was deleted',
	'BOARD_ANNOUNCEMENTS_DELETE_ERROR'		=> 'The board announcement could not be deleted',

	// Nested set exception messages (only appears in PHP error logging)
	// Translating these strings is optional.
	'BOARD_ANNOUNCEMENTS_LOCK_FAILED_ACQUIRE'	=> 'Board announcements failed to acquire the table lock. Another process may be holding the lock. Locks are forcibly released after a timeout of 1 hour.',
	'BOARD_ANNOUNCEMENTS_INVALID_ITEM'			=> 'The requested announcement does not exist.',
	'BOARD_ANNOUNCEMENTS_INVALID_PARENT'		=> 'The requested announcement has no parent.',
));
