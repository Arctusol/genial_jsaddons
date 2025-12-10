<?php
/*
 -------------------------------------------------------------------------
 JS Addons plugin for GLPI
 Copyright (C) 2018 by the TICgal Team.

 https://github.com/ticgal/jsaddons
 -------------------------------------------------------------------------

 LICENSE

 This file is part of the JS Addons plugin.

 JS Addons plugin is free software; you can redistribute it and/or modify
 it under the terms of the GNU General Public License as published by
 the Free Software Foundation; either version 3 of the License, or
 (at your option) any later version.

 JS Addons plugin is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 GNU General Public License for more details.

 You should have received a copy of the GNU General Public License
 along with JS Addons. If not, see <http://www.gnu.org/licenses/>.
 --------------------------------------------------------------------------
 @package   JS Addons
 @author    the TICgal team
 @copyright Copyright (c) 2018 TICgal team
 @license   AGPL License 3.0 or (at your option) any later version
            http://www.gnu.org/licenses/agpl-3.0-standalone.html
 @link      https://tic.gal
 @since     2020-2022
 ---------------------------------------------------------------------- */

include ("../../../inc/includes.php");
header("Content-Type: application/json; charset=UTF-8");
Html::header_nocache();

Session::checkLoginUser();

$context = [];

if (isset($_SESSION['glpiID']) && $_SESSION['glpiID']) {
	$user = new User();
	if ($user->getFromDB($_SESSION['glpiID'])) {
		$context['user_id'] = $user->fields['id'];
		$context['firstname'] = $user->fields['firstname'] ?? '';
		$context['lastname'] = $user->fields['realname'] ?? '';
		$context['email'] = UserEmail::getDefaultForUser($user->fields['id']);
		$context['phone'] = $user->fields['phone'] ?? '';
		$context['mobile'] = $user->fields['mobile'] ?? '';

		// Get current profile name
		if (isset($_SESSION['glpiactiveprofile']['name'])) {
			$context['profile_name'] = $_SESSION['glpiactiveprofile']['name'];
		}

		// Get current entity name
		if (isset($_SESSION['glpiactive_entity'])) {
			$entity = new Entity();
			if ($entity->getFromDB($_SESSION['glpiactive_entity'])) {
				$context['entity_id'] = $_SESSION['glpiactive_entity'];
				$context['entity_name'] = $entity->fields['name'] ?? '';
			}
		}

		// Get location if available
		if (!empty($user->fields['locations_id'])) {
			$location = new Location();
			if ($location->getFromDB($user->fields['locations_id'])) {
				$context['location_id'] = $user->fields['locations_id'];
				$context['location_name'] = $location->fields['name'] ?? '';
			}
		}

		// Get user title/business unit if available (using comment field as business unit)
		$context['business_unit'] = $user->fields['comment'] ?? '';
	}
}

// Also include last tickets (requester/assigned/observer or group-assigned)
global $DB;
$uid    = Session::getLoginUserID();
$limit  = min(10, max(1, (int)($_GET['limit'] ?? 5)));
$offset = max(0, (int)($_GET['offset'] ?? 0));

$groupIds = [];
$gq = "SELECT groups_id FROM glpi_groups_users WHERE users_id = $uid";
foreach ($DB->request($gq) as $g) {
	$groupIds[] = (int)$g['groups_id'];
}

$groupClause = '';
$groupJoin   = '';
if (!empty($groupIds)) {
	$groupList   = implode(',', $groupIds);
	$groupJoin   = " LEFT JOIN glpi_groups_tickets ggt ON ggt.tickets_id = t.id AND ggt.groups_id IN ($groupList)";
	$groupClause = " OR ggt.groups_id IS NOT NULL";
}

$sql = "
SELECT DISTINCT t.id,
	   t.name,
	   t.content,
	   t.status,
	   t.date_creation,
	   t.date_mod,
	   t.solvedate,
	   t.closedate,
	   t.entities_id
FROM glpi_tickets t
JOIN glpi_tickets_users tu ON tu.tickets_id = t.id
" . $groupJoin . "
WHERE tu.users_id = $uid
  AND tu.type IN (" . Ticket_User::REQUESTER . ", " . Ticket_User::ASSIGN . ", " . Ticket_User::OBSERVER . ")
  " . $groupClause . "
ORDER BY t.date_mod DESC
LIMIT $limit OFFSET $offset
";

$tickets = [];
$ticketIds = [];
foreach ($DB->request($sql) as $row) {
	$ticketIds[] = (int)$row['id'];
	$row['status_label'] = Ticket::getStatus($row['status']);
	$tickets[$row['id']] = $row;
}

if (!empty($ticketIds)) {
	$idList = implode(',', $ticketIds);

	$followups = [];
	$fq = "SELECT ticket_id, date, users_id, content FROM glpi_ticketfollowups WHERE ticket_id IN ($idList) ORDER BY date DESC";
	foreach ($DB->request($fq) as $row) {
		$followups[$row['ticket_id']][] = [
			'date'    => $row['date'],
			'user_id' => $row['users_id'],
			'content' => $row['content'],
			'kind'    => 'followup',
		];
	}

	$tasks = [];
	$tq = "SELECT tickets_id AS ticket_id, date, users_id, content, actiontime FROM glpi_tickettasks WHERE tickets_id IN ($idList) ORDER BY date DESC";
	foreach ($DB->request($tq) as $row) {
		$tasks[$row['ticket_id']][] = [
			'date'       => $row['date'],
			'user_id'    => $row['users_id'],
			'content'    => $row['content'],
			'actiontime' => $row['actiontime'],
			'kind'       => 'task',
		];
	}

	foreach ($tickets as $id => &$ticket) {
		$timeline = [];
		if (!empty($followups[$id])) {
			$timeline = array_merge($timeline, $followups[$id]);
		}
		if (!empty($tasks[$id])) {
			$timeline = array_merge($timeline, $tasks[$id]);
		}
		usort($timeline, function ($a, $b) {
			return strcmp($b['date'], $a['date']);
		});
		$ticket['timeline'] = $timeline;
	}
	unset($ticket);
}

$context['tickets'] = array_values($tickets);
$context['tickets_limit'] = $limit;
$context['tickets_offset'] = $offset;

echo json_encode($context);
