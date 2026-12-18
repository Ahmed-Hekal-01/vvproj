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

	private const NEXT = [
		self::NEW        => [self::PENDING],
		self::PENDING    => [self::PROCESSING, self::CANCELED],
		self::PROCESSING => [self::SHIPPED],
		self::SHIPPED    => [self::COMPLETE],
		self::COMPLETE   => [],
		self::CANCELED   => []
	];

	public function isPermitted(int $from, int $to): bool {
		if ($from === $to && $from !== self::NEW && isset(self::NEXT[$from])) {
			return true;
		}

		return in_array($to, self::NEXT[$from] ?? [], true);
	}
}
