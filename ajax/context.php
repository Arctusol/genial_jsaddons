<?php
/*
 -------------------------------------------------------------------------
 Genial Addons plugin for GLPI
 Copyright (C) 2018 by the TICgal Team.
 Fork: https://github.com/arctusol/genial
 Original: https://github.com/ticgal/jsaddons
 -------------------------------------------------------------------------

 LICENSE

 This file is part of the Genial Addons plugin.

 Genial Addons plugin is free software; you can redistribute it and/or modify
 it under the terms of the GNU General Public License as published by
 the Free Software Foundation; either version 3 of the License, or
 (at your option) any later version.

 Genial Addons plugin is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 GNU General Public License for more details.

 You should have received a copy of the GNU General Public License
 along with Genial Addons. If not, see <http://www.gnu.org/licenses/>.
 --------------------------------------------------------------------------
 @package   Genial Addons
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

$cfg = PluginGenialAddon::getGenialConfig();

$context = [];

if (isset($_SESSION['glpiID']) && $_SESSION['glpiID']) {
	$user = new User();
	if ($user->getFromDB($_SESSION['glpiID'])) {
		if (!empty($cfg['context_user_id'])) {
			$context['user_id'] = $user->fields['id'];
		}
		if (!empty($cfg['context_firstname'])) {
			$context['firstname'] = $user->fields['firstname'] ?? '';
		}
		if (!empty($cfg['context_lastname'])) {
			$context['lastname'] = $user->fields['realname'] ?? '';
		}
		if (!empty($cfg['context_email'])) {
			$context['email'] = UserEmail::getDefaultForUser($user->fields['id']);
		}

		if (!empty($cfg['context_phone'])) {
			$context['phone'] = $user->fields['phone'] ?? '';
		}
		if (!empty($cfg['context_mobile'])) {
			$context['mobile'] = $user->fields['mobile'] ?? '';
		}

		// Get current profile name
		if (!empty($cfg['context_profile']) && isset($_SESSION['glpiactiveprofile']['name'])) {
			$context['profile_name'] = $_SESSION['glpiactiveprofile']['name'];
		}

		// Get current entity name
		if (!empty($cfg['context_entity']) && isset($_SESSION['glpiactive_entity'])) {
			$entity = new Entity();
			if ($entity->getFromDB($_SESSION['glpiactive_entity'])) {
				$context['entity_id'] = $_SESSION['glpiactive_entity'];
				$context['entity_name'] = $entity->fields['name'] ?? '';
			}
		}

		// Get location if available
		if (!empty($cfg['context_location']) && !empty($user->fields['locations_id'])) {
			$location = new Location();
			if ($location->getFromDB($user->fields['locations_id'])) {
				$context['location_id'] = $user->fields['locations_id'];
				$context['location_name'] = $location->fields['name'] ?? '';
			}
		}

		// Get user title/business unit if available (using comment field as business unit)
		if (!empty($cfg['context_business_unit'])) {
			$context['business_unit'] = $user->fields['comment'] ?? '';
		}
	}

	// Get user assets if enabled
	if (!empty($cfg['assets_enabled']) && isset($_SESSION['glpiID'])) {
		$context['assets'] = getAssetsForUser($_SESSION['glpiID'], $cfg);
	}

	// Get user tickets if enabled
	if (!empty($cfg['tickets_enabled']) && isset($_SESSION['glpiID'])) {
		$context['tickets'] = getTicketsForUser($_SESSION['glpiID'], $cfg);
	}
}

echo json_encode($context);

/**
 * Retrieve assets assigned to a user (computers) with selectable fields
 */
function getAssetsForUser($userId, $cfg) {
	global $DB;

	$assets = [];
	$limit = (int)($cfg['assets_limit'] ?? 3);
	$limit = max(1, min(50, $limit));

	$query = [
		'SELECT' => [
			'glpi_computers.id',
			'glpi_computers.name',
			'glpi_computers.serial',
			'glpi_computers.entities_id',
			'glpi_computers.locations_id',
			'glpi_computers.date_mod',
			'glpi_entities.name AS entity_name',
			'glpi_locations.name AS location_name'
		],
		'FROM' => 'glpi_computers',
		'LEFT JOIN' => [
			'glpi_entities' => [
				'ON' => [
					'glpi_entities' => 'id',
					'glpi_computers' => 'entities_id'
				]
			],
			'glpi_locations' => [
				'ON' => [
					'glpi_locations' => 'id',
					'glpi_computers' => 'locations_id'
				]
			]
		],
		'WHERE' => [
			'glpi_computers.users_id' => $userId
		],
		'ORDER' => ['glpi_computers.date_mod DESC'],
		'LIMIT' => $limit
	];

	foreach ($DB->request($query) as $row) {
		$asset = [];

		if (!empty($cfg['assets_field_id'])) {
			$asset['id'] = $row['id'];
		}
		if (!empty($cfg['assets_field_name'])) {
			$asset['name'] = $row['name'];
		}
		if (!empty($cfg['assets_field_serial']) && $row['serial']) {
			$asset['serial'] = $row['serial'];
		}
		if (!empty($cfg['assets_field_entity'])) {
			$asset['entity_id'] = $row['entities_id'];
			$asset['entity_name'] = $row['entity_name'];
		}
		if (!empty($cfg['assets_field_location']) && $row['locations_id']) {
			$asset['location_id'] = $row['locations_id'];
			$asset['location_name'] = $row['location_name'];
		}
		if (!empty($cfg['assets_field_type'])) {
			$asset['type'] = 'computer';
		}

		if (!empty($asset)) {
			$assets[] = $asset;
		}
	}

	return $assets;
}

/**
 * Retrieve tickets for a user based on configuration
 */
function getTicketsForUser($userId, $cfg) {
	global $DB;

	$tickets = [];
	$limit = (int)($cfg['tickets_limit'] ?? 3);
	$limit = max(1, min(100, $limit)); // Ensure between 1-100

	// Apply profile-based filtering if enabled
	if (!empty($cfg['tickets_profile_filter'])) {
		// Determine user profile level
		$isSuperAdmin = Config::canUpdate(); // Super-admin with config rights
		$isTechnician = Session::haveRight('ticket', UPDATE); // Technician with ticket update rights

		if (!$isSuperAdmin) {
			if (!$isTechnician) {
				// Normal user: Override to show only requester tickets with open statuses
				$cfg['tickets_requester'] = 1;
				$cfg['tickets_assigned'] = 0;
				$cfg['tickets_observer'] = 0;
				$cfg['tickets_status_new'] = 1;
				$cfg['tickets_status_assigned'] = 1;
				$cfg['tickets_status_planned'] = 1;
				$cfg['tickets_status_pending'] = 1;
				$cfg['tickets_status_solved'] = 0;
				$cfg['tickets_status_closed'] = 0;
			} else {
				// Technician/Admin: Show requester + assigned tickets, all configured statuses
				$cfg['tickets_requester'] = 1;
				$cfg['tickets_assigned'] = 1;
				$cfg['tickets_observer'] = 0;
				// Keep configured status filters
			}
		}
		// Super-admin: No restrictions, use configured settings as-is
	}

	// Build status filter
	$statusFilter = [];
	if (!empty($cfg['tickets_status_new'])) $statusFilter[] = Ticket::INCOMING;
	if (!empty($cfg['tickets_status_assigned'])) $statusFilter[] = Ticket::ASSIGNED;
	if (!empty($cfg['tickets_status_planned'])) $statusFilter[] = Ticket::PLANNED;
	if (!empty($cfg['tickets_status_pending'])) $statusFilter[] = Ticket::WAITING;
	if (!empty($cfg['tickets_status_solved'])) $statusFilter[] = Ticket::SOLVED;
	if (!empty($cfg['tickets_status_closed'])) $statusFilter[] = Ticket::CLOSED;

	if (empty($statusFilter)) {
		// If no status selected, default to open tickets
		$statusFilter = [Ticket::INCOMING, Ticket::ASSIGNED, Ticket::PLANNED, Ticket::WAITING];
	}

	// Build type filter (requester, assigned, observer)
	$typeConditions = [];
	if (!empty($cfg['tickets_requester'])) {
		$typeConditions[] = [
			'glpi_tickets_users.users_id' => $userId,
			'glpi_tickets_users.type' => CommonITILActor::REQUESTER
		];
	}
	if (!empty($cfg['tickets_assigned'])) {
		$typeConditions[] = [
			'glpi_tickets_users.users_id' => $userId,
			'glpi_tickets_users.type' => CommonITILActor::ASSIGN
		];
	}
	if (!empty($cfg['tickets_observer'])) {
		$typeConditions[] = [
			'glpi_tickets_users.users_id' => $userId,
			'glpi_tickets_users.type' => CommonITILActor::OBSERVER
		];
	}

	if (empty($typeConditions)) {
		// If no type selected, default to requester and assigned
		$typeConditions[] = [
			'glpi_tickets_users.users_id' => $userId,
			'glpi_tickets_users.type' => CommonITILActor::REQUESTER
		];
		$typeConditions[] = [
			'glpi_tickets_users.users_id' => $userId,
			'glpi_tickets_users.type' => CommonITILActor::ASSIGN
		];
	}

	// Build optimized query with LEFT JOINs to avoid N+1 problem
	$query = [
		'SELECT' => [
			'glpi_tickets.*',
			'glpi_itilcategories.name AS category_name',
			'glpi_entities.name AS entity_name',
			'glpi_locations.name AS location_name'
		],
		'DISTINCT' => true,
		'FROM' => 'glpi_tickets',
		'LEFT JOIN' => [
			'glpi_tickets_users' => [
				'ON' => [
					'glpi_tickets_users' => 'tickets_id',
					'glpi_tickets' => 'id'
				]
			],
			'glpi_itilcategories' => [
				'ON' => [
					'glpi_itilcategories' => 'id',
					'glpi_tickets' => 'itilcategories_id'
				]
			],
			'glpi_entities' => [
				'ON' => [
					'glpi_entities' => 'id',
					'glpi_tickets' => 'entities_id'
				]
			],
			'glpi_locations' => [
				'ON' => [
					'glpi_locations' => 'id',
					'glpi_tickets' => 'locations_id'
				]
			]
		],
		'WHERE' => [
			'OR' => $typeConditions,
			'glpi_tickets.status' => $statusFilter
		],
		'ORDER' => ['glpi_tickets.date_mod DESC'],
		'LIMIT' => $limit
	];

	foreach ($DB->request($query) as $row) {
		$ticket = [];

		// Add fields based on configuration
		if (!empty($cfg['tickets_field_id'])) {
			$ticket['id'] = $row['id'];
		}
		if (!empty($cfg['tickets_field_title'])) {
			$ticket['name'] = $row['name'];
		}
		if (!empty($cfg['tickets_field_status'])) {
			$ticket['status'] = $row['status'];
			$ticket['status_name'] = Ticket::getStatus($row['status']);
		}
		if (!empty($cfg['tickets_field_priority'])) {
			$ticket['priority'] = $row['priority'];
			$ticket['priority_name'] = Ticket::getPriorityName($row['priority']);
		}
		if (!empty($cfg['tickets_field_urgency'])) {
			$ticket['urgency'] = $row['urgency'];
			$ticket['urgency_name'] = Ticket::getUrgencyName($row['urgency']);
		}
		if (!empty($cfg['tickets_field_impact'])) {
			$ticket['impact'] = $row['impact'];
			$ticket['impact_name'] = Ticket::getImpactName($row['impact']);
		}
		if (!empty($cfg['tickets_field_date'])) {
			$ticket['date'] = $row['date'];
		}
		if (!empty($cfg['tickets_field_closedate']) && $row['closedate']) {
			$ticket['closedate'] = $row['closedate'];
		}
		if (!empty($cfg['tickets_field_solvedate']) && $row['solvedate']) {
			$ticket['solvedate'] = $row['solvedate'];
		}
		if (!empty($cfg['tickets_field_description'])) {
			// Clean HTML content: decode entities, strip tags, clean whitespace
			$content = $row['content'];
			// Decode HTML entities (&#60; -> <, etc.)
			$content = html_entity_decode($content, ENT_QUOTES | ENT_HTML5, 'UTF-8');
			// Remove base64 images (data:image/...)
			$content = preg_replace('/<img[^>]+src="data:image\/[^"]+"/i', '[Image removed]', $content);
			// Remove HTML tags
			$content = strip_tags($content);
			// Remove extra whitespace and newlines
			$content = preg_replace('/\s+/', ' ', $content);
			// Trim and limit length
			$content = trim($content);
			$ticket['content'] = mb_substr($content, 0, 500);
		}

		// Get category if needed (already joined, no extra query)
		if (!empty($cfg['tickets_field_category']) && $row['itilcategories_id']) {
			$ticket['category_id'] = $row['itilcategories_id'];
			$ticket['category_name'] = $row['category_name'];
		}

		// Get entity if needed (already joined, no extra query)
		if (!empty($cfg['tickets_field_entity'])) {
			$ticket['entity_id'] = $row['entities_id'];
			$ticket['entity_name'] = $row['entity_name'];
		}

		// Get requester if needed
		// NOTE: This creates 1 query per ticket. For further optimization, consider fetching
		// all requesters/assigned users in bulk after the main ticket query and mapping them back.
		if (!empty($cfg['tickets_field_requester'])) {
			$requesterQuery = [
				'SELECT' => ['users_id'],
				'FROM' => 'glpi_tickets_users',
				'WHERE' => [
					'tickets_id' => $row['id'],
					'type' => CommonITILActor::REQUESTER
				],
				'LIMIT' => 1
			];
			foreach ($DB->request($requesterQuery) as $reqRow) {
				$reqUser = new User();
				if ($reqUser->getFromDB($reqRow['users_id'])) {
					$ticket['requester_id'] = $reqRow['users_id'];
					$ticket['requester_name'] = $reqUser->getFriendlyName();
				}
			}
		}

		// Get assigned technician if needed
		// NOTE: This creates 1 query per ticket. See comment above for optimization suggestion.
		if (!empty($cfg['tickets_field_assigned'])) {
			$assignedQuery = [
				'SELECT' => ['users_id'],
				'FROM' => 'glpi_tickets_users',
				'WHERE' => [
					'tickets_id' => $row['id'],
					'type' => CommonITILActor::ASSIGN
				],
				'LIMIT' => 1
			];
			foreach ($DB->request($assignedQuery) as $assignRow) {
				$assignUser = new User();
				if ($assignUser->getFromDB($assignRow['users_id'])) {
					$ticket['assigned_id'] = $assignRow['users_id'];
					$ticket['assigned_name'] = $assignUser->getFriendlyName();
				}
			}
		}

		// Get location if needed (already joined, no extra query)
		if (!empty($cfg['tickets_field_location']) && $row['locations_id']) {
			$ticket['location_id'] = $row['locations_id'];
			$ticket['location_name'] = $row['location_name'];
		}

		$tickets[] = $ticket;
	}

	return $tickets;
}
