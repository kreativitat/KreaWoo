<?php
// Copyright (C) 2026 Kreativität Works <mail@kreativitat.com>
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Dolibarr evaluates this expression in the viewing company, even when
 * the module is disabled and its hooks are not loaded.
 */
function kreawooExtraFieldCondition($module = 'kreawoo')
{
	if (!in_array($module, array('kreawoo', 'ecommerceng'), true)) {
		throw new InvalidArgumentException('Unknown field owner');
	}
	return function_exists('isModEnabled') ? 'isModEnabled("'.$module.'")' : '$conf->'.$module.'->enabled';
}

/**
 * Upgrade default definitions across companies, including disabled ones.
 * Match both the namespace and translation domain. Never rewrite custom
 * conditions, alter columns or touch the object values in *_extrafields.
 *
 * @return array Number of matching definitions per module
 */
function kreawooMigrateExtraFieldVisibility($db, $apply)
{
	$table = MAIN_DB_PREFIX.'extrafields';
	$counts = array();
	if ($apply && !$db->begin()) {
		throw new RuntimeException('Could not start field migration');
	}
	try {
		foreach (array('kreawoo', 'ecommerceng') as $module) {
			$prefix = $module.'_';
			$where = " WHERE SUBSTR(name, 1, ".strlen($prefix).") = '".$prefix."'";
			$where .= " AND langs = '".$module."@".$module."'";
			$where .= " AND (enabled IS NULL OR enabled IN ('', '1'))";
			$sql = "SELECT COUNT(*) AS total FROM ".$table.$where;
			if ($apply) {
				$sql = "UPDATE ".$table." SET enabled = '".$db->escape(kreawooExtraFieldCondition($module))."'".$where;
			}
			$result = $db->query($sql);
			if (!$result) {
				throw new RuntimeException('Could not process '.$module.' field definitions');
			}
			$counts[$module] = $apply ? $db->affected_rows($result) : (int) $db->fetch_object($result)->total;
		}
		if ($apply && !$db->commit()) {
			throw new RuntimeException('Could not commit field migration');
		}
	} catch (Throwable $e) {
		if ($apply) {
			$db->rollback();
		}
		throw $e;
	}
	return $counts;
}
