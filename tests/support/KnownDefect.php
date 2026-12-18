<?php
namespace Tests\Support;

use PHPUnit\Framework\ExpectationFailedException;

/**
 * Runs a check that states the REQUIREMENT, although a reported defect makes it fail today.
 *
 * - The check fails: the test is marked incomplete and names the defect.
 * - The check passes: the test fails, because the defect is gone and the marker must be removed.
 */
trait KnownDefect {
	protected function knownDefect(string $id, callable $check): void {
		try {
			$check();
		} catch (ExpectationFailedException $e) {
			$this->markTestIncomplete("$id is open: " . strtok($e->getMessage(), "\n"));
		}

		$this->fail("$id no longer fails. Confirm the fix, then remove the marker.");
	}
}
