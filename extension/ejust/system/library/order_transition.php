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

	private const NAMES = [
		self::NEW        => 'New',
		self::PENDING    => 'Pending',
		self::PROCESSING => 'Processing',
		self::SHIPPED    => 'Shipped',
		self::COMPLETE   => 'Complete',
		self::CANCELED   => 'Canceled'
	];

	// Current status => statuses that may be saved next. A confirmed order lists
	// itself, because saving a note sends the current status again.
	private const NEXT = [
		self::NEW        => [self::PENDING],
		self::PENDING    => [self::PENDING, self::PROCESSING, self::CANCELED, self::COMPLETE],
		self::PROCESSING => [self::PROCESSING, self::SHIPPED],
		self::SHIPPED    => [self::SHIPPED, self::COMPLETE],
		self::COMPLETE   => [self::COMPLETE],
		self::CANCELED   => [self::CANCELED]
	];

	public function isPermitted(int $from, int $to): bool {
		return $this->refusal($from, $to) === '';
	}

	/** Why the change is refused, or an empty string when it is permitted. */
	public function refusal(int $from, int $to): string {
		if (in_array($to, self::NEXT[$from] ?? [], true)) {
			return '';
		}

		return sprintf('An order cannot change from %s to %s.', $this->name($from), $this->name($to));
	}

	private function name(int $status): string {
		return self::NAMES[$status] ?? 'an unknown status';
	}
}
