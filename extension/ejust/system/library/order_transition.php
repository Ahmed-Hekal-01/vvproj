<?php
namespace Opencart\System\Library\Extension\Ejust;

class OrderTransition {
	public function isPermitted(int $from, int $to): bool {
		return ($from == 0 && $to == 1)
			|| ($from == 1 && $to == 2)
			|| ($from == 1 && $to == 7)
			|| ($from == 2 && $to == 3)
			|| ($from == 3 && $to == 5);
	}
}
