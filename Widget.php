<?php declare(strict_types = 1);

namespace Modules\ChristmastreeMAX;

use Zabbix\Core\CWidget;

class Widget extends CWidget {

	/**
	 * Baubles in assets/img/tree.webp as [x, y, radius] in the picture's pixels (1122 x 1402).
	 *
	 * Problems light them up in this order, which is spread over the whole tree on purpose,
	 * so a handful of problems does not light up one corner only.
	 */
	public const BAUBLES = [
		[563, 364, 26], [730, 1092, 24], [228, 1070, 30], [788, 735, 27], [334, 736, 25],
		[539, 954, 25], [628, 440, 27], [499, 658, 25], [429, 951, 24], [334, 972, 26],
		[278, 880, 26], [396, 834, 24], [594, 1079, 26], [640, 943, 27], [391, 634, 24],
		[862, 1054, 30], [619, 658, 26], [680, 754, 24], [710, 503, 28], [452, 747, 24],
		[740, 638, 26], [366, 1094, 26], [657, 563, 22], [820, 902, 28], [575, 562, 23],
		[723, 850, 27], [599, 840, 28], [746, 971, 27], [556, 760, 24], [432, 502, 24],
		[496, 560, 24], [493, 421, 23], [477, 1056, 27], [486, 856, 24]
	];
}
