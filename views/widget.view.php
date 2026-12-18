<?php declare(strict_types = 1);

/**
 * Christmas tree widget view.
 *
 * The tree is a picture with every bauble switched off (assets/img/tree.webp, the CSS background of the <svg>).
 * This view only draws what is lit on top of it, in the picture's pixel coordinates.
 *
 * @var CView $this
 * @var array $data
 */

// Gradient ids have to be unique in the whole document: several of these widgets can share one dashboard.
$id = 'christmastreemax-'.bin2hex(random_bytes(4));

$tag = static function (string $name, array $attributes = [], ?string $text = null): CTag {
	$tag = new CTag($name, true, $text);

	foreach ($attributes as $attribute => $value) {
		$tag->setAttribute($attribute, (string) $value);
	}

	return $tag;
};

$gradient = static function (string $type, string $gradient_id, array $attributes, array $stops) use ($tag): CTag {
	$gradient = $tag($type, ['id' => $gradient_id] + $attributes);

	foreach ($stops as [$offset, $color, $opacity]) {
		$gradient->addItem(
			$tag('stop', ['offset' => $offset, 'stop-color' => $color, 'stop-opacity' => $opacity])
		);
	}

	return $gradient;
};

$defs = $tag('defs')
	// Light inside a bauble, strongest slightly below its centre.
	->addItem($gradient('radialGradient', $id.'-core', ['cx' => '0.5', 'cy' => '0.6', 'r' => '0.62'], [
		['0', '#ffffff', '0.4'], ['0.55', '#ffffff', '0.08'], ['1', '#ffffff', '0']
	]))
	// Darker edge that makes the disc read as a sphere.
	->addItem($gradient('radialGradient', $id.'-rim', ['cx' => '0.5', 'cy' => '0.5', 'r' => '0.5'], [
		['0.55', '#000000', '0'], ['1', '#000000', '0.5']
	]))
	->addItem($gradient('radialGradient', $id.'-shine', ['cx' => '0.5', 'cy' => '0.5', 'r' => '0.5'], [
		['0', '#ffffff', '0.85'], ['1', '#ffffff', '0']
	]))
	// In the coordinates of the logo path, see includes/initmax_mark.php.
	->addItem($gradient('linearGradient', $id.'-logo',
		['gradientUnits' => 'userSpaceOnUse', 'x1' => '89.01', 'y1' => '467.01', 'x2' => '378.85', 'y2' => '-35.01'],
		[
			['0', '#1f65f4', '1'], ['0.09', '#2863f4', '1'], ['0.49', '#5059f6', '1'], ['0.8', '#6852f7', '1'],
			['1', '#7150f7', '1']
		]
	))
	->addItem($gradient('linearGradient', $id.'-gift', ['x1' => '0', 'y1' => '0', 'x2' => '1', 'y2' => '1'], [
		['0', '#b3262f', '1'], ['1', '#5d0f18', '1']
	]))
	->addItem($gradient('linearGradient', $id.'-ribbon', ['x1' => '0', 'y1' => '0', 'x2' => '1', 'y2' => '1'], [
		['0', '#f2d98c', '1'], ['1', '#a9802f', '1']
	]));

// The glow around a bauble and its reflection on the floor share one gradient per severity colour.
$halo_ids = [];

foreach ($data['ornaments'] as $ornament) {
	if (!array_key_exists($ornament['color'], $halo_ids)) {
		$halo_ids[$ornament['color']] = $id.'-halo-'.count($halo_ids);

		$defs->addItem($gradient('radialGradient', $halo_ids[$ornament['color']],
			['cx' => '0.5', 'cy' => '0.5', 'r' => '0.5'],
			[['0', $ornament['color'], '0.5'], ['0.45', $ornament['color'], '0.26'], ['1', $ornament['color'], '0']]
		));
	}
}

// Everything that is only light: hidden from assistive technology, the same facts are in the label of the <svg>.
$lights = $tag('g', ['class' => 'lights', 'aria-hidden' => 'true']);

foreach ($data['ornaments'] as $i => $ornament) {
	// Inline style: url(#…) in an external stylesheet resolves against the stylesheet URL in some browsers.
	$fill = 'fill: url(#'.$halo_ids[$ornament['color']].');';

	$lights
		->addItem($tag('ellipse', [
			'class' => 'reflection',
			'cx' => $ornament['x'],
			'cy' => 1326,
			'rx' => round($ornament['radius'] * 1.3),
			'ry' => 56,
			// Baubles lower on the tree are closer to the floor and reflect more.
			'style' => $fill.' opacity: '.round(0.08 + 0.22 * ($ornament['y'] - 364) / 730, 2).';'
		]))
		->addItem($tag('circle', [
			'class' => 'halo',
			'cx' => $ornament['x'],
			'cy' => $ornament['y'],
			'r' => round($ornament['radius'] * 2.1),
			// The delay staggers the twinkling.
			'style' => $fill.' animation-delay: -'.(($i * 7 % 10) * 0.37).'s;'
		]));
}

// initMAX logo on top as a neon sign; lit while a Disaster problem is active.
$logo_path = static function (string $class, string $style = '') use ($tag): CTag {
	return $tag('path', [
		'class' => $class,
		'd' => require __DIR__.'/../includes/initmax_mark.php',
		'transform' => 'translate(462 35) scale(0.427)'
	] + ($style !== '' ? ['style' => $style] : []));
};

if ($data['has_disaster']) {
	$stroke = 'stroke: url(#'.$id.'-logo);';

	$lights
		->addItem($tag('ellipse', ['class' => 'logo-spill', 'cx' => 562, 'cy' => 262, 'rx' => 150, 'ry' => 74]))
		// The blur sits on a wrapping <g>: on the scaled-down <path> its radius would scale down too.
		->addItem($tag('g', ['class' => 'logo-glow'])->addItem($logo_path('logo-tube', $stroke)))
		->addItem($logo_path('logo-tube', $stroke))
		->addItem($logo_path('logo-core'));
}
else {
	$lights->addItem($logo_path('logo-tube logo-off'));
}

// One link per lit bauble: the picture already shows the unlit ones.
$ornaments = $tag('g', ['class' => 'ornaments']);

foreach ($data['ornaments'] as $ornament) {
	[$x, $y, $radius] = [$ornament['x'], $ornament['y'], $ornament['radius']];

	$caption = mb_strlen($ornament['name']) > 58 ? mb_substr($ornament['name'], 0, 57).'…' : $ornament['name'];
	$position = ['cx' => $x, 'cy' => $y];

	$ornaments->addItem(
		$tag('a', [
			'class' => 'ornament',
			'href' => $ornament['url'],
			'aria-label' => $ornament['name'].' ('.$ornament['severity'].')'
		])
			->addItem($tag('title', [], $ornament['name']))
			->addItem(
				// The fill follows "color" through currentColor.
				$tag('g', ['class' => 'ornament-ball', 'style' => 'color: '.$ornament['color'].';'])
					->addItem($tag('circle', ['class' => 'ornament-body', 'r' => $radius + 2] + $position))
					->addItem($tag('circle', [
						'r' => $radius + 2,
						'style' => 'fill: url(#'.$id.'-core);'
					] + $position))
					->addItem($tag('circle', [
						'r' => $radius + 2,
						'style' => 'fill: url(#'.$id.'-rim);'
					] + $position))
					->addItem($tag('ellipse', [
						'cx' => round($x - $radius * 0.36, 1),
						'cy' => round($y - $radius * 0.42, 1),
						'rx' => round($radius * 0.34, 1),
						'ry' => round($radius * 0.22, 1),
						'transform' => 'rotate(-35 '.round($x - $radius * 0.36, 1).' '.round($y - $radius * 0.42, 1).')',
						'style' => 'fill: url(#'.$id.'-shine);'
					]))
			)
			->addItem($tag('circle', ['class' => 'ornament-ring', 'r' => $radius + 10] + $position))
			// Shown on hover and on keyboard focus, see widget.css.
			->addItem(
				$tag('g', ['class' => 'ornament-caption', 'aria-hidden' => 'true'])
					->addItem($tag('rect', ['x' => 36, 'y' => 1304, 'width' => 1050, 'height' => 70, 'rx' => 16]))
					->addItem($tag('circle', [
						'cx' => 74,
						'cy' => 1339,
						'r' => 12,
						'style' => 'fill: '.$ornament['color'].';'
					]))
					->addItem($tag('text', ['x' => 100, 'y' => 1351], $caption))
			)
	);
}

$label = $data['name'].' – '._('Problems').': '.$data['total'];

if ($data['has_disaster']) {
	$label .= ' – '.CSeverityHelper::getName(TRIGGER_SEVERITY_DISASTER);
}

$svg = $tag('svg', [
	'xmlns' => 'http://www.w3.org/2000/svg',
	'viewBox' => '0 0 1122 1402',
	'preserveAspectRatio' => 'xMidYMid meet',
	'role' => 'group',
	'aria-label' => $label
])
	->addItem($defs)
	->addItem($lights)
	->addItem($ornaments);

// Problems that did not fit on the tree end up as a present under it.
if ($data['overflow'] > 0) {
	$svg
		->addItem(
			$tag('g', ['class' => 'gift', 'transform' => 'translate(684 1176)', 'aria-hidden' => 'true'])
				->addItem($tag('ellipse', ['class' => 'gift-shadow', 'cx' => 52, 'cy' => 100, 'rx' => 70, 'ry' => 9]))
				->addItem($tag('rect', [
					'x' => 4, 'y' => 30, 'width' => 96, 'height' => 70, 'rx' => 4,
					'style' => 'fill: url(#'.$id.'-gift);'
				]))
				->addItem($tag('rect', [
					'x' => -3, 'y' => 12, 'width' => 110, 'height' => 24, 'rx' => 4,
					'style' => 'fill: url(#'.$id.'-gift);'
				]))
				->addItem($tag('rect', [
					'x' => 43, 'y' => 12, 'width' => 18, 'height' => 88,
					'style' => 'fill: url(#'.$id.'-ribbon);'
				]))
				->addItem($tag('path', [
					'd' => 'M52,12 C34,-14 6,-8 16,8 C22,16 40,14 52,12 C64,14 82,16 88,8 C98,-8 70,-14 52,12 Z',
					'style' => 'fill: url(#'.$id.'-ribbon);'
				]))
		)
		->addItem($tag('text', ['class' => 'overflow', 'x' => 806, 'y' => 1258], '+'.$data['overflow']));
}

$svg->addItem($tag('text', ['class' => 'counter', 'x' => 44, 'y' => 80], _('Problems').': '.$data['total']));

(new CWidgetView($data))
	->addItem(
		(new CDiv($svg))->addClass('christmastreemax-widget'.($data['animation'] ? '' : ' christmastreemax-static'))
	)
	->show();
