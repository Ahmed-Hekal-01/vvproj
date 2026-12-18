<?php
namespace Opencart\System\Library\Extension\Ejust;

/** Business rule BR-03: which order status may follow which. */
class OrderTransition {
	// Ids from OpenCart's order_status table. NEW is an order not yet confirmed.
	public const NEW = 0;
	public const PENDING = 1;
	public const PROCESSING = 2;
	public const SHIPPED = 3;
	public const COMPLETE = 5;
	public const CANCELED = 7;

	// Current status => statuses that may be saved next. A confirmed order lists
	// itself, because saving a note sends the current status again.
	private const NEXT = [
		self::NEW        => [self::PENDING],
		self::PENDING    => [self::PENDING, self::PROCESSING, self::CANCELED],
		self::PROCESSING => [self::PROCESSING, self::SHIPPED],
		self::SHIPPED    => [self::SHIPPED, self::COMPLETE],
		self::COMPLETE   => [self::COMPLETE],
		self::CANCELED   => [self::CANCELED]
	];

	public function isPermitted(int $from, int $to): bool {
		return in_array($to, self::NEXT[$from] ?? [], true);
	}

	/** Why the change is refused, or an empty string when it is permitted. */
	public function refusal(int $from, int $to): string {
		if ($this->isPermitted($from, $to)) {
			return '';
		}

		$names = [1 => 'Pending', 2 => 'Processing', 3 => 'Shipped', 5 => 'Complete', 7 => 'Canceled'];
		$fromName = isset($names[$from]) ? $names[$from] : 'an unknown status';
		$toName = isset($names[$to]) ? $names[$to] : 'an unknown status';

		return 'An order cannot change from ' . $fromName . ' to ' . $toName . '.';
	}
}
