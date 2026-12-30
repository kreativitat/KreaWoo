<?php
// Copyright (C) 2026 Kreativität Works <mail@kreativitat.com>
// SPDX-License-Identifier: GPL-3.0-or-later

if (PHP_SAPI !== 'cli') {
	http_response_code(403);
	exit;
}
require_once __DIR__.'/../lib/kreawoo_extrafields.lib.php';

define('MAIN_DB_PREFIX', 'test_');
function isModEnabled($module)
{
	throw new LogicException('Activation must be evaluated at display time');
}

function checkVisibility($ok, $message)
{
	if (!$ok) {
		throw new RuntimeException($message);
	}
}

// Exercise the migration SQL and transaction against a disposable database.
$db = new class extends SQLite3 {
	public function __construct() { parent::__construct(':memory:'); }
	public function begin() { return $this->exec('BEGIN'); }
	public function commit() { return $this->exec('COMMIT'); }
	public function rollback() { return $this->exec('ROLLBACK'); }
	public function escape($value) { return self::escapeString($value); }
	public function affected_rows($result) { return $this->changes(); }
	public function fetch_object($result) { return (object) $result->fetchArray(SQLITE3_ASSOC); }
};
$db->enableExceptions(true);
$db->exec("CREATE TABLE test_extrafields (entity INTEGER, name TEXT, langs TEXT, enabled TEXT)");
$db->exec("INSERT INTO test_extrafields VALUES
 (2,'kreawoo_wc_link_4_2','kreawoo@kreawoo','1'),
 (0,'kreawoo_stockable_product','kreawoo@kreawoo',NULL),
 (5,'ecommerceng_wc_role_7_5','ecommerceng@ecommerceng',''),
 (2,'kreawoo_custom','other@other','1'),
 (5,'other_note','kreawoo@kreawoo','1'),
 (2,'kreawoo_online_payment_2','kreawoo@kreawoo','0'),
 (5,'kreawoo_wc_status_7_5','kreawoo@kreawoo','customCondition')");
$expected = array('kreawoo' => 2, 'ecommerceng' => 1);
checkVisibility(kreawooMigrateExtraFieldVisibility($db, false) === $expected, 'Wrong preview');
$db->exec("CREATE TRIGGER fail_legacy BEFORE UPDATE ON test_extrafields WHEN OLD.entity = 5
 BEGIN SELECT RAISE(ABORT, 'fixture failure'); END");
$failed = false;
try {
	kreawooMigrateExtraFieldVisibility($db, true);
} catch (Exception $e) {
	$failed = strpos($e->getMessage(), 'fixture failure') !== false;
}
checkVisibility($failed && kreawooMigrateExtraFieldVisibility($db, false) === $expected, 'Partial migration');
$db->exec('DROP TRIGGER fail_legacy');
checkVisibility(kreawooMigrateExtraFieldVisibility($db, true) === $expected, 'Wrong change count');
checkVisibility(kreawooMigrateExtraFieldVisibility($db, true) === array('kreawoo' => 0, 'ecommerceng' => 0), 'Repeat changed fields');
$result = $db->query('SELECT enabled FROM test_extrafields ORDER BY rowid');
$fields = array();
while ($row = $result->fetchArray(SQLITE3_NUM)) {
	$fields[] = $row[0];
}
checkVisibility($fields === array(
	'isModEnabled("kreawoo")', 'isModEnabled("kreawoo")', 'isModEnabled("ecommerceng")',
	'1', '1', '0', 'customCondition'
), 'Unexpected ownership or visibility change');
echo "Extra field visibility tests passed\n";
