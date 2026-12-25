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
 
if (!defined('GLPI_ROOT')) {
	http_response_code(403);
	exit("Sorry. You can't access this file directly");
}

// GLPI 12 types CommonGLPI::$rightname, GLPI 10 and 11 do not, and PHP refuses a
// child property whose type differs from its parent's.
if (PLUGIN_GENIAL_IS_GLPI12) {
	abstract class PluginGenialConfigItem extends CommonDBTM {
		public static string $rightname = 'config';
	}
} else {
	abstract class PluginGenialConfigItem extends CommonDBTM {
		public static $rightname = 'config';
	}
}

class PluginGenialAddon extends PluginGenialConfigItem {
	public static function getTypeName($nb = 0) {
		return __('Genial Addons');
	}

	static function getMenuContent() {

		$menu = [];
		if (Config::canUpdate()) {
			$menu['title'] = self::getMenuName();
			// GLPI 10 serves a marketplace install under /marketplace/, GLPI 11+ serves both under /plugins/.
			$inMarketplace = basename(dirname(__DIR__, 2)) === 'marketplace';
			$dir = version_compare(GLPI_VERSION, '11.0', '<') && $inMarketplace ? 'marketplace' : 'plugins';
			$menu['page']  = "/$dir/genial/front/addon.php";
			$menu['icon']  = self::getIcon();
		}
		if (count($menu)) {
			return $menu;
		}

		return false;
	}
    
	/**
	 * CSRF token allowing the widget to be dragged to a new place.
	 */
	public static function getRepositionToken(): string {
		// Any logged-in user can drag their own bubble, from any page, at any
		// time. The position is stored per user (getPositionsTable()).
		if (PLUGIN_GENIAL_IS_GLPI12) {
			// GLPI 12 has no CSRF token, but genial.js only allows dragging when it gets one.
			// It comes back in X-Glpi-Csrf-Token and is ignored.
			return Session::getLoginUserID() ? 'unused' : '';
		}
		return Session::getLoginUserID() ? Session::getNewCSRFToken() : '';
	}

	public static function getGenialConfig() {
		global $DB;
		$table = self::getTable();
		$defaults = [
			'context_enabled'              => 1,
			'context_user_id'              => 1,
			'context_firstname'            => 1,
			'context_lastname'             => 1,
			'context_email'                => 1,
			'context_phone'                => 1,
			'context_mobile'               => 1,
			'context_profile'              => 1,
			'context_entity'               => 1,
			'context_location'             => 1,
			'context_business_unit'        => 1,
			'assets_enabled'               => 1,
			'assets_limit'                 => 3,
			'assets_field_id'              => 1,
			'assets_field_name'            => 1,
			'assets_field_serial'          => 1,
			'assets_field_entity'          => 1,
			'assets_field_location'        => 1,
			'assets_field_type'            => 1,
			'tickets_enabled'              => 1,
			'tickets_limit'                => 3,
			'tickets_requester'            => 1,
			'tickets_assigned'             => 1,
			'tickets_observer'             => 0,
			'tickets_status_new'           => 1,
			'tickets_status_assigned'      => 1,
			'tickets_status_planned'       => 1,
			'tickets_status_pending'       => 1,
			'tickets_status_solved'        => 0,
			'tickets_status_closed'        => 0,
			'tickets_field_id'             => 1,
			'tickets_field_title'          => 1,
			'tickets_field_status'         => 1,
			'tickets_field_priority'       => 1,
			'tickets_field_category'       => 1,
			'tickets_field_urgency'        => 1,
			'tickets_field_impact'         => 1,
			'tickets_field_date'           => 1,
			'tickets_field_closedate'      => 1,
			'tickets_field_solvedate'      => 1,
			'tickets_field_description'    => 1,
			'tickets_field_entity'         => 1,
			'tickets_field_requester'      => 1,
			'tickets_field_assigned'       => 1,
			'tickets_field_location'       => 1,
			'tickets_profile_filter'       => 0,
		];
		$query = [
			'SELECT' => array_keys($defaults),
			'FROM'   => $table,
			'WHERE'  => [
				'is_active' => 1,
				'filename'  => 'genial.js'
			],
			'LIMIT'  => 1
		];
		foreach ($DB->request($query) as $row) {
			return array_merge($defaults, $row);
		}
		return $defaults;
	}

	function rawSearchOptions(){
		$tab=parent::rawSearchOptions();

		$tab[]=[
			'id'=>10,
			'table'=>$this->getTable(),
			'field'=>'is_active',
			'name'=>__('Active'),
			'datatype'=>'bool'
		];

		return $tab;
	}

	public static function getIcon() {
		return 'fas fa-file-code';
	}

	public function showForm($ID,$options=[]){
		global $CFG_GLPI,$DB;

		$this->initForm($ID,$options);
		$this->showFormHeader($options);
		$rand=mt_rand();

		$canedit=$this->canUpdate();

		echo "<tr class='tab_bg_1'>";
		echo "<td>".__('Active')."</td>";
		echo "<td>";
		Dropdown::showYesNo('is_active',$this->fields['is_active'],-1, [
			'use_checkbox' => true,
		]);
		echo "</td>";
		echo "</tr>";

		echo "<tr class='tab_bg_1'>";
		echo "<td>".__("Key")."</td>";
		echo "<td>";
		echo Html::input(
			'key',
			[
				'value'=> $this->fields["key"]
			]
		);
		echo "</td>";
		echo "</tr>";

		// Additional options for Genial Agent only.
		if (isset($this->fields['filename']) && $this->fields['filename'] === 'genial.js') {

			// JavaScript for Select All / Deselect All functionality
			echo "<script>
			function toggleAllCheckboxes(sectionClass, checked) {
				var checkboxes = document.querySelectorAll('.' + sectionClass + ' input[type=\"checkbox\"]');
				checkboxes.forEach(function(cb) {
					cb.checked = checked ? 1 : 0;
					// Trigger change event for GLPI's handling
					var event = new Event('change', { bubbles: true });
					cb.dispatchEvent(event);
				});
			}
			</script>";

			// ===== SECTION: COMPORTEMENT DU WIDGET =====
			echo "<tr class='tab_bg_2'><th colspan='2'>";
			echo "<h3 style='margin: 10px 0;'>".__('Widget Behavior')."</h3>";
			echo "</th></tr>";

			echo "<tr class='tab_bg_1'>";
			echo "<td>".__('Auto-open Genial bubble');
			$tooltip = __('Automatically open the Genial chat widget when the page loads');
			echo " " . Html::showToolTip($tooltip, ['display' => false]);
			echo "</td>";
			echo "<td>";
			Dropdown::showYesNo('auto_open_enabled', $this->fields['auto_open_enabled'] ?? 0, -1, [
				'use_checkbox' => true,
			]);
			echo "</td>";
			echo "</tr>";

			echo "<tr class='tab_bg_1'>";
			echo "<td>".__('Auto-open delay (ms)')."</td>";
			echo "<td>";
			echo Html::input(
				'auto_open_delay_ms',
				[
					'value' => $this->fields['auto_open_delay_ms'] ?? 3000,
					'type'  => 'number',
					'min'   => 0,
				]
			);
			echo "</td>";
			echo "</tr>";

			echo "<tr class='tab_bg_1'>";
			echo "<td>".__('Widget bottom offset (px)');
			$tooltip = __('Move the widget higher on the page by the specified number of pixels (default 0)');
			echo " " . Html::showToolTip($tooltip, ['display' => false]);
			echo "</td>";
			echo "<td>";
			echo Html::input(
				'widget_bottom_offset',
				[
					'value' => $this->fields['widget_bottom_offset'] ?? 0,
					'type'  => 'number',
					'min'   => 0,
				]
			);
			echo "</td>";
			echo "</tr>";

			echo "<tr class='tab_bg_1'>";
			echo "<td>".__('Widget position');
			$tooltip = __('Choose which side of the screen the widget appears on (default: right)');
			echo " " . Html::showToolTip($tooltip, ['display' => false]);
			echo "</td>";
			echo "<td>";
			Dropdown::showFromArray(
				'widget_side',
				['right' => __('Right'), 'left' => __('Left')],
				['value' => $this->fields['widget_side'] ?? 'right']
			);
			echo "</td>";
			echo "</tr>";

			echo "<tr class='tab_bg_1'>";
			echo "<td>".__('Widget side offset (px)');
			$tooltip = __('Move the widget further from its side of the screen (default 0). Set by dragging in reposition mode.');
			echo " " . Html::showToolTip($tooltip, ['display' => false]);
			echo "</td>";
			echo "<td>";
			echo Html::input(
				'widget_side_offset',
				[
					'value' => $this->fields['widget_side_offset'] ?? 0,
					'type'  => 'number',
					'min'   => 0,
				]
			);
			echo "</td>";
			echo "</tr>";


			// ===== SECTION: CONTEXTE UTILISATEUR =====
			echo "<tr class='tab_bg_2'><th colspan='2'>";
			echo "<h3 style='margin: 10px 0;'>".__('User Context')."</h3>";
			echo "</th></tr>";

			echo "<tr class='tab_bg_1'>";
			echo "<td>".__('Send GLPI context to widget');
			$tooltip = __('Send user information (name, email, phone, etc.) to the Genial agent for personalized support');
			echo " " . Html::showToolTip($tooltip, ['display' => false]);
			echo "</td>";
			echo "<td>";
			Dropdown::showYesNo('context_enabled', $this->fields['context_enabled'] ?? 1, -1, [
				'use_checkbox' => true,
			]);
			echo "</td>";
			echo "</tr>";

			// Select All / Deselect All for User Context
			echo "<tr class='tab_bg_1'>";
			echo "<td colspan='2' style='padding-left: 30px;'>";
			echo "<a href='#' onclick='toggleAllCheckboxes(\"context-fields\", true); return false;' style='margin-right: 15px;'>".__('Select All')."</a>";
			echo " | ";
			echo "<a href='#' onclick='toggleAllCheckboxes(\"context-fields\", false); return false;'>".__('Deselect All')."</a>";
			echo "</td>";
			echo "</tr>";

			$ctxFields = [
				'context_user_id'        => __('Send user id'),
				'context_firstname'       => __('Send first name'),
				'context_lastname'        => __('Send last name'),
				'context_email'           => __('Send email'),
				'context_phone'           => __('Send phone'),
				'context_mobile'          => __('Send mobile'),
				'context_profile'         => __('Send profile'),
				'context_entity'          => __('Send entity'),
				'context_location'        => __('Send location'),
				'context_business_unit'   => __('Send business unit (comment)'),
			];
			foreach ($ctxFields as $field => $label) {
				echo "<tr class='tab_bg_1 context-fields'>";
				echo "<td style='padding-left: 30px;'>".$label."</td>";
				echo "<td>";
				Dropdown::showYesNo($field, $this->fields[$field] ?? 1, -1, [
					'use_checkbox' => true,
				]);
				echo "</td>";
				echo "</tr>";
			}

			// ===== SECTION: ASSETS / HARDWARE =====
			echo "<tr class='tab_bg_2'><th colspan='2'>";
			echo "<h3 style='margin: 10px 0;'>".__('Assets / Hardware')."</h3>";
			echo "</th></tr>";

			echo "<tr class='tab_bg_1'>";
			echo "<td>".__('Send assigned assets');
			$tooltip = __('Send the user\'s assigned hardware (computers) to the Genial agent');
			echo " " . Html::showToolTip($tooltip, ['display' => false]);
			echo "</td>";
			echo "<td>";
			Dropdown::showYesNo('assets_enabled', $this->fields['assets_enabled'] ?? 1, -1, [
				'use_checkbox' => true,
			]);
			echo "</td>";
			echo "</tr>";

			echo "<tr class='tab_bg_1'>";
			echo "<td>".__('Assets limit')."</td>";
			echo "<td>";
			echo Html::input(
				'assets_limit',
				[
					'value' => $this->fields['assets_limit'] ?? 3,
					'type'  => 'number',
					'min'   => 1,
					'max'   => 50,
				]
			);
			echo " <small>".__('Maximum number of assets to send (1-50)')."</small>";
			echo "</td>";
			echo "</tr>";

			// Select All / Deselect All for Assets fields
			echo "<tr class='tab_bg_1'>";
			echo "<td colspan='2' style='padding-left: 30px;'>";
			echo "<a href='#' onclick='toggleAllCheckboxes(\"asset-fields\", true); return false;' style='margin-right: 15px;'>".__('Select All')."</a>";
			echo " | ";
			echo "<a href='#' onclick='toggleAllCheckboxes(\"asset-fields\", false); return false;'>".__('Deselect All')."</a>";
			echo "</td>";
			echo "</tr>";

			$assetFields = [
				'assets_field_id'        => __('Include ID'),
				'assets_field_name'      => __('Include Name'),
				'assets_field_serial'    => __('Include Serial number'),
				'assets_field_entity'    => __('Include Entity'),
				'assets_field_location'  => __('Include Location'),
				'assets_field_type'      => __('Include Type'),
			];
			foreach ($assetFields as $field => $label) {
				echo "<tr class='tab_bg_1 asset-fields'>";
				echo "<td style='padding-left: 30px;'>".$label."</td>";
				echo "<td>";
				Dropdown::showYesNo($field, $this->fields[$field] ?? 1, -1, [
					'use_checkbox' => true,
				]);
				echo "</td>";
				echo "</tr>";
			}

			// ===== SECTION: TICKETS =====
			echo "<tr class='tab_bg_2'><th colspan='2'>";
			echo "<h3 style='margin: 10px 0;'>".__('Tickets Configuration')."</h3>";
			echo "</th></tr>";

			echo "<tr class='tab_bg_1'>";
			echo "<td>".__('Send user tickets');
			$tooltip = __('Send the user\'s tickets to the Genial agent so it can provide support based on their ticket history');
			echo " " . Html::showToolTip($tooltip, ['display' => false]);
			echo "</td>";
			echo "<td>";
			Dropdown::showYesNo('tickets_enabled', $this->fields['tickets_enabled'] ?? 1, -1, [
				'use_checkbox' => true,
			]);
			echo "</td>";
			echo "</tr>";

			echo "<tr class='tab_bg_1'>";
			echo "<td>".__('Tickets limit')."</td>";
			echo "<td>";
			echo Html::input(
				'tickets_limit',
				[
					'value' => $this->fields['tickets_limit'] ?? 3,
					'type'  => 'number',
					'min'   => 1,
					'max'   => 100,
				]
			);
			echo " <small>".__('Maximum number of tickets to send (1-100)')."</small>";
			echo "</td>";
			echo "</tr>";

			// SUB-SECTION: Ticket Types
			echo "<tr class='tab_bg_2'><td colspan='2' style='padding: 8px 15px;'>";
			echo "<strong>".__('Ticket Types')."</strong>";
			$tooltip = __('Choose which types of tickets to send based on the user\'s role in the ticket (requester, assigned technician, or observer)');
			echo " " . Html::showToolTip($tooltip, ['display' => false]);
			echo "</td></tr>";

			// Select All / Deselect All for Ticket Types
			echo "<tr class='tab_bg_1'>";
			echo "<td colspan='2' style='padding-left: 30px;'>";
			echo "<a href='#' onclick='toggleAllCheckboxes(\"ticket-types\", true); return false;' style='margin-right: 15px;'>".__('Select All')."</a>";
			echo " | ";
			echo "<a href='#' onclick='toggleAllCheckboxes(\"ticket-types\", false); return false;'>".__('Deselect All')."</a>";
			echo "</td>";
			echo "</tr>";

			echo "<tr class='tab_bg_1 ticket-types'>";
			echo "<td style='padding-left: 30px;'>".__('Include requester tickets')."</td>";
			echo "<td>";
			Dropdown::showYesNo('tickets_requester', $this->fields['tickets_requester'] ?? 1, -1, [
				'use_checkbox' => true,
			]);
			echo "</td>";
			echo "</tr>";

			echo "<tr class='tab_bg_1 ticket-types'>";
			echo "<td style='padding-left: 30px;'>".__('Include assigned tickets')."</td>";
			echo "<td>";
			Dropdown::showYesNo('tickets_assigned', $this->fields['tickets_assigned'] ?? 1, -1, [
				'use_checkbox' => true,
			]);
			echo "</td>";
			echo "</tr>";

			echo "<tr class='tab_bg_1 ticket-types'>";
			echo "<td style='padding-left: 30px;'>".__('Include observer tickets')."</td>";
			echo "<td>";
			Dropdown::showYesNo('tickets_observer', $this->fields['tickets_observer'] ?? 0, -1, [
				'use_checkbox' => true,
			]);
			echo "</td>";
			echo "</tr>";

			// SUB-SECTION: Ticket Status
			echo "<tr class='tab_bg_2'><td colspan='2' style='padding: 8px 15px;'>";
			echo "<strong>".__('Ticket Status Filters')."</strong>";
			$tooltip = __('Filter which tickets to send based on their current status (new, assigned, solved, closed, etc.)');
			echo " " . Html::showToolTip($tooltip, ['display' => false]);
			echo "</td></tr>";

			// Select All / Deselect All for Ticket Status
			echo "<tr class='tab_bg_1'>";
			echo "<td colspan='2' style='padding-left: 30px;'>";
			echo "<a href='#' onclick='toggleAllCheckboxes(\"ticket-status\", true); return false;' style='margin-right: 15px;'>".__('Select All')."</a>";
			echo " | ";
			echo "<a href='#' onclick='toggleAllCheckboxes(\"ticket-status\", false); return false;'>".__('Deselect All')."</a>";
			echo "</td>";
			echo "</tr>";

			$ticketStatuses = [
				'tickets_status_new'      => __('Include New tickets'),
				'tickets_status_assigned' => __('Include Assigned tickets'),
				'tickets_status_planned'  => __('Include Planned tickets'),
				'tickets_status_pending'  => __('Include Pending tickets'),
				'tickets_status_solved'   => __('Include Solved tickets'),
				'tickets_status_closed'   => __('Include Closed tickets'),
			];
			foreach ($ticketStatuses as $field => $label) {
				$defaultValue = in_array($field, ['tickets_status_solved', 'tickets_status_closed']) ? 0 : 1;
				echo "<tr class='tab_bg_1 ticket-status'>";
				echo "<td style='padding-left: 30px;'>".$label."</td>";
				echo "<td>";
				Dropdown::showYesNo($field, $this->fields[$field] ?? $defaultValue, -1, [
					'use_checkbox' => true,
				]);
				echo "</td>";
				echo "</tr>";
			}

			// SUB-SECTION: Ticket Fields
			echo "<tr class='tab_bg_2'><td colspan='2' style='padding: 8px 15px;'>";
			echo "<strong>".__('Ticket Fields to Include')."</strong>";
			$tooltip = __('Select which ticket information to send to the agent (ID, title, status, priority, description, etc.)');
			echo " " . Html::showToolTip($tooltip, ['display' => false]);
			echo "</td></tr>";

			// Select All / Deselect All for Ticket Fields
			echo "<tr class='tab_bg_1'>";
			echo "<td colspan='2' style='padding-left: 30px;'>";
			echo "<a href='#' onclick='toggleAllCheckboxes(\"ticket-fields\", true); return false;' style='margin-right: 15px;'>".__('Select All')."</a>";
			echo " | ";
			echo "<a href='#' onclick='toggleAllCheckboxes(\"ticket-fields\", false); return false;'>".__('Deselect All')."</a>";
			echo "</td>";
			echo "</tr>";

			$ticketFields = [
				'tickets_field_id'          => __('Include ID'),
				'tickets_field_title'       => __('Include Title'),
				'tickets_field_status'      => __('Include Status'),
				'tickets_field_priority'    => __('Include Priority'),
				'tickets_field_category'    => __('Include Category'),
				'tickets_field_urgency'     => __('Include Urgency'),
				'tickets_field_impact'      => __('Include Impact'),
				'tickets_field_date'        => __('Include Opening date'),
				'tickets_field_closedate'   => __('Include Close date'),
				'tickets_field_solvedate'   => __('Include Resolution date'),
				'tickets_field_description' => __('Include Description'),
				'tickets_field_entity'      => __('Include Entity'),
				'tickets_field_requester'   => __('Include Requester'),
				'tickets_field_assigned'    => __('Include Assigned to'),
				'tickets_field_location'    => __('Include Location'),
			];
			foreach ($ticketFields as $field => $label) {
				echo "<tr class='tab_bg_1 ticket-fields'>";
				echo "<td style='padding-left: 30px;'>".$label."</td>";
				echo "<td>";
				Dropdown::showYesNo($field, $this->fields[$field] ?? 1, -1, [
					'use_checkbox' => true,
				]);
				echo "</td>";
				echo "</tr>";
			}

			// SUB-SECTION: Profile-based filtering
			echo "<tr class='tab_bg_2'><td colspan='2' style='padding: 8px 15px;'>";
			echo "<strong>".__('Profile-based Configuration')."</strong>";
			echo "</td></tr>";

			echo "<tr class='tab_bg_1'>";
			echo "<td style='padding-left: 30px;'>".__('Enable profile-based filtering');
			$tooltip = __('When enabled, ticket visibility is automatically adjusted based on user profile:') . "\n\n" .
			           __('• Normal users: Only see their own requester tickets (open statuses only)') . "\n" .
			           __('• Technicians: See requester + assigned tickets (with configured status filters)') . "\n" .
			           __('• Super-admins: See all configured tickets without restrictions') . "\n\n" .
			           __('When disabled, all users see tickets according to the manual configuration above.');
			echo " " . Html::showToolTip($tooltip, ['display' => false]);
			echo "</td>";
			echo "<td>";
			Dropdown::showYesNo('tickets_profile_filter', $this->fields['tickets_profile_filter'] ?? 0, -1, [
				'use_checkbox' => true,
			]);
			echo "</td>";
			echo "</tr>";
		}

		if ($canedit) {
			$this->showFormButtons($options);
		}else{
			echo "</table></div>";
			Html::closeForm();
		}

	}

	static function getScript(){
		global $DB;

		$query=[
			'SELECT'=>[
				'filename',
				'key',
				'auto_open_enabled',
				'auto_open_delay_ms',
				'context_enabled',
				'context_user_id',
				'context_firstname',
				'context_lastname',
				'context_email',
				'context_phone',
				'context_mobile',
				'context_profile',
				'context_entity',
				'context_location',
				'context_business_unit',
				'assets_enabled',
				'assets_limit',
				'assets_field_id',
				'assets_field_name',
				'assets_field_serial',
				'assets_field_entity',
				'assets_field_location',
				'assets_field_type',
				'widget_bottom_offset',
				'widget_side',
				'widget_side_offset',
			],
			'FROM'=>self::getTable(),
			'WHERE'=>[
				'is_active'=>1,
			]
		];
		// Per-user position (set by dragging the bubble) overrides the global default
		$userPos = [];
		if (!empty($_SESSION['glpiID'])) {
			foreach ($DB->request([
				'FROM'  => self::getPositionsTable(),
				'WHERE' => ['users_id' => (int)$_SESSION['glpiID']],
				'LIMIT' => 1,
			]) as $p) {
				$userPos = $p;
			}
		}
		$script=[];
		$iterator=$DB->request($query);
		foreach($iterator as $row) {
			$file=dirname(__DIR__)."/public/js/".$row['filename'];
			if (!file_exists($file)) {
				$file=dirname(__DIR__)."/js/".$row['filename'];
			}
			if (file_exists($file)) {
				$content=file_get_contents($file);
				$script[]=str_replace(
					[
						'##KEY##',
						'##AUTO_OPEN_ENABLED##',
						'##AUTO_OPEN_DELAY_MS##',
						'##CONTEXT_ENABLED##',
						'##CTX_USER_ID##',
						'##CTX_FIRSTNAME##',
						'##CTX_LASTNAME##',
						'##CTX_EMAIL##',
						'##CTX_PHONE##',
						'##CTX_MOBILE##',
						'##CTX_PROFILE##',
						'##CTX_ENTITY##',
						'##CTX_LOCATION##',
						'##CTX_BU##',
						'##CTX_ASSETS##',
						'##WIDGET_BOTTOM_OFFSET##',
						'##WIDGET_SIDE##',
						'##WIDGET_SIDE_OFFSET##',
						'##REPOSITION_TOKEN##'
					],
					[
						preg_replace('/[^a-zA-Z0-9_\-]/', '', $row['key'] ?? ''),
						(int)($row['auto_open_enabled'] ?? 0),
						(int)($row['auto_open_delay_ms'] ?? 3000),
						(int)($row['context_enabled'] ?? 1),
						(int)($row['context_user_id'] ?? 1),
						(int)($row['context_firstname'] ?? 1),
						(int)($row['context_lastname'] ?? 1),
						(int)($row['context_email'] ?? 1),
						(int)($row['context_phone'] ?? 1),
						(int)($row['context_mobile'] ?? 1),
						(int)($row['context_profile'] ?? 1),
						(int)($row['context_entity'] ?? 1),
						(int)($row['context_location'] ?? 1),
						(int)($row['context_business_unit'] ?? 1),
						(int)($row['assets_enabled'] ?? 1),
						(int)($userPos['widget_bottom_offset'] ?? $row['widget_bottom_offset'] ?? 0),
						json_encode($userPos['widget_side'] ?? $row['widget_side'] ?? 'right'),
						(int)($userPos['widget_side_offset'] ?? $row['widget_side_offset'] ?? 0),
						json_encode(self::getRepositionToken())
					],
					$content
				);
			}
		}
		return $script;
	}

	// Per-user widget position chosen by drag & drop; overrides the global default.
	public static function getPositionsTable(): string {
		return 'glpi_plugin_genial_user_positions';
	}

	public static function install(Migration $migration){
		global $DB;

		$table = self::getTable();

		if (!$DB->tableExists($table)) {
			$migration->displayMessage("Installing $table");

			$query = "CREATE TABLE IF NOT EXISTS `$table` (
				`id` int(11) NOT NULL AUTO_INCREMENT,
				`name` varchar(255) COLLATE utf8_unicode_ci DEFAULT NULL,
				`filename` varchar(255) COLLATE utf8_unicode_ci DEFAULT NULL,
				`is_active` tinyint(1) NOT NULL DEFAULT '0',
				`date_creation` timestamp NULL DEFAULT NULL,
				`date_mod` timestamp NULL DEFAULT NULL,
				`key` varchar(255) COLLATE utf8_unicode_ci NULL,
				PRIMARY KEY (`id`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;";
			if (method_exists($DB, 'doQuery')) {
				$DB->doQuery($query);
			} else {
				$DB->query($query);
			}

			$addon=new self();
			$list=[
				[
					'name'=>'Genial Agent',
					'filename'=>'genial.js',
				]
			];
			foreach ($list as $key => $value) {
				$addon->add([
					'name'=>$value['name'],
					'filename'=>$value['filename']
				]);
			}
		} else {
			// Clean up removed addon templates on upgrade (existing installs only)
			$removedAddons = ['metricool.js', 'tawkto.js', 'gtag.js'];
			$DB->delete($table, ['filename' => $removedAddons]);
		}

		// Per-user widget positions (drag & drop)
		$positionsTable = self::getPositionsTable();
		if (!$DB->tableExists($positionsTable)) {
			$migration->displayMessage("Installing $positionsTable");
			$query = "CREATE TABLE IF NOT EXISTS `$positionsTable` (
				`id` int(11) NOT NULL AUTO_INCREMENT,
				`users_id` int(11) NOT NULL,
				`widget_side` varchar(10) COLLATE utf8_unicode_ci NOT NULL DEFAULT 'right',
				`widget_side_offset` int(11) NOT NULL DEFAULT 0,
				`widget_bottom_offset` int(11) NOT NULL DEFAULT 0,
				PRIMARY KEY (`id`),
				UNIQUE KEY `users_id` (`users_id`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;";
			if (method_exists($DB, 'doQuery')) {
				$DB->doQuery($query);
			} else {
				$DB->query($query);
			}
		}

		// Schema updates for auto-open options
		if (!$DB->fieldExists($table, 'auto_open_enabled')) {
			$migration->addField(
				$table,
				'auto_open_enabled',
				'bool',
				['value' => 0]
			);
		}
		if (!$DB->fieldExists($table, 'auto_open_delay_ms')) {
			$migration->addField(
				$table,
				'auto_open_delay_ms',
				'integer',
				['value' => 3000]
			);
		}
		if (!$DB->fieldExists($table, 'context_enabled')) {
			$migration->addField(
				$table,
				'context_enabled',
				'bool',
				['value' => 1]
			);
		}
		// Granular context controls
		$granular = [
			'context_user_id',
			'context_firstname',
			'context_lastname',
			'context_email',
			'context_phone',
			'context_mobile',
			'context_profile',
			'context_entity',
			'context_location',
			'context_business_unit'
		];
		foreach ($granular as $field) {
			if (!$DB->fieldExists($table, $field)) {
				$migration->addField($table, $field, 'bool', ['value' => 1]);
			}
		}

		// Assets / hardware configuration
		if (!$DB->fieldExists($table, 'assets_enabled')) {
			$migration->addField($table, 'assets_enabled', 'bool', ['value' => 1]);
		}
		if (!$DB->fieldExists($table, 'assets_limit')) {
			$migration->addField($table, 'assets_limit', 'integer', ['value' => 3]);
		}
		$assetFields = [
			'assets_field_id',
			'assets_field_name',
			'assets_field_serial',
			'assets_field_entity',
			'assets_field_location',
			'assets_field_type'
		];
		foreach ($assetFields as $field) {
			if (!$DB->fieldExists($table, $field)) {
				$migration->addField($table, $field, 'bool', ['value' => 1]);
			}
		}

		// Widget position offset
		if (!$DB->fieldExists($table, 'widget_bottom_offset')) {
			$migration->addField($table, 'widget_bottom_offset', 'integer', ['value' => 0]);
		}

		// Widget side (left/right)
		if (!$DB->fieldExists($table, 'widget_side')) {
			$migration->addField($table, 'widget_side', 'string', ['value' => 'right']);
		}

		// Widget horizontal offset, set by dragging in reposition mode
		if (!$DB->fieldExists($table, 'widget_side_offset')) {
			$migration->addField($table, 'widget_side_offset', 'integer', ['value' => 0]);
		}

		// Tickets configuration fields
		if (!$DB->fieldExists($table, 'tickets_enabled')) {
			$migration->addField($table, 'tickets_enabled', 'bool', ['value' => 1]);
		}
		if (!$DB->fieldExists($table, 'tickets_limit')) {
			$migration->addField($table, 'tickets_limit', 'integer', ['value' => 3]);
		}

		// Tickets type filters
		$ticketTypes = ['tickets_requester', 'tickets_assigned', 'tickets_observer'];
		foreach ($ticketTypes as $field) {
			if (!$DB->fieldExists($table, $field)) {
				$defaultValue = ($field === 'tickets_observer') ? 0 : 1;
				$migration->addField($table, $field, 'bool', ['value' => $defaultValue]);
			}
		}

		// Tickets status filters
		$ticketStatuses = [
			'tickets_status_new',
			'tickets_status_assigned',
			'tickets_status_planned',
			'tickets_status_pending',
			'tickets_status_solved',
			'tickets_status_closed'
		];
		foreach ($ticketStatuses as $field) {
			if (!$DB->fieldExists($table, $field)) {
				// By default, show open tickets (new, assigned, planned, pending)
				$defaultValue = in_array($field, ['tickets_status_solved', 'tickets_status_closed']) ? 0 : 1;
				$migration->addField($table, $field, 'bool', ['value' => $defaultValue]);
			}
		}

		// Tickets field inclusions
		$ticketFields = [
			'tickets_field_id',
			'tickets_field_title',
			'tickets_field_status',
			'tickets_field_priority',
			'tickets_field_category',
			'tickets_field_urgency',
			'tickets_field_impact',
			'tickets_field_date',
			'tickets_field_closedate',
			'tickets_field_solvedate',
			'tickets_field_description',
			'tickets_field_entity',
			'tickets_field_requester',
			'tickets_field_assigned',
			'tickets_field_location'
		];
		foreach ($ticketFields as $field) {
			if (!$DB->fieldExists($table, $field)) {
				$migration->addField($table, $field, 'bool', ['value' => 1]);
			}
		}

		// Profile-based filtering
		if (!$DB->fieldExists($table, 'tickets_profile_filter')) {
			$migration->addField($table, 'tickets_profile_filter', 'bool', ['value' => 0]);
		}
	}
}