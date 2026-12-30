<?php
// Copyright (C) 2026 Kreativität Works <mail@kreativitat.com>
// SPDX-License-Identifier: GPL-3.0-or-later

if (PHP_SAPI !== 'cli') {
	http_response_code(403);
	exit;
}
if ($argc > 2 || ($argc === 2 && $argv[1] !== '--apply')) {
	fwrite(STDERR, "Usage: php migrate_extrafield_visibility.php [--apply]\n");
	exit(2);
}
$apply = $argc === 2;
define('NOSESSION', 1);
define('NOREQUIREMENU', 1);
require dirname(__DIR__, 3).'/master.inc.php';
require_once dirname(__DIR__).'/lib/kreawoo_extrafields.lib.php';

try {
	$counts = kreawooMigrateExtraFieldVisibility($db, $apply);
	foreach ($counts as $owner => $count) {
		printf("%s %s field definitions: %d\n", $apply ? 'Updated' : 'Would update', $owner, $count);
	}
} catch (RuntimeException $e) {
	fwrite(STDERR, $e->getMessage()."\n");
	exit(1);
}
