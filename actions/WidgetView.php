<?php declare(strict_types = 1);

namespace Modules\ChristmastreeMAX\Actions;

use API,
	CControllerDashboardWidgetView,
	CControllerResponseData,
	CSettingsHelper,
	CSeverityHelper;

use Modules\ChristmastreeMAX\Widget;

class WidgetView extends CControllerDashboardWidgetView {

	protected function doAction(): void {
		$fields = $this->fields_values;

		// problem.get also returns problems of disabled hosts and triggers, so the query
		// is limited to triggers that are monitored and in problem state.
		$trigger_options = [
			'output' => [],
			'monitored' => true,
			'filter' => ['value' => TRIGGER_VALUE_TRUE],
			'preservekeys' => true
		];

		if ($fields['groupids']) {
			$trigger_options['groupids'] = $fields['groupids'];
		}

		$triggerids = array_keys(API::Trigger()->get($trigger_options));

		$problems = [];

		// problem.get would treat an empty objectids list as "no filter".
		if ($triggerids) {
			$options = [
				'output' => ['eventid', 'objectid', 'name', 'severity'],
				'source' => EVENT_SOURCE_TRIGGERS,
				'object' => EVENT_OBJECT_TRIGGER,
				'objectids' => $triggerids,
				'symptom' => false,
				'sortfield' => ['eventid'],
				'sortorder' => ZBX_SORT_UP,
				'limit' => CSettingsHelper::get(CSettingsHelper::SEARCH_LIMIT)
			];

			if ($fields['severities']) {
				$options['severities'] = $fields['severities'];
			}

			if (!$fields['show_suppressed']) {
				$options['suppressed'] = false;
			}

			$problems = API::Problem()->get($options);
		}

		$has_disaster = in_array(TRIGGER_SEVERITY_DISASTER, array_column($problems, 'severity'));

		// One bauble per problem, oldest problem first, in the order Widget::BAUBLES lists them.
		$ornaments = [];

		foreach (array_slice($problems, 0, count(Widget::BAUBLES)) as $i => $problem) {
			[$x, $y, $radius] = Widget::BAUBLES[$i];

			$ornaments[] = [
				'x' => $x,
				'y' => $y,
				'radius' => $radius,
				'color' => '#'.CSeverityHelper::getColor((int) $problem['severity']),
				'name' => $problem['name'],
				'severity' => CSeverityHelper::getName((int) $problem['severity']),
				'url' => 'tr_events.php?triggerid='.$problem['objectid'].'&eventid='.$problem['eventid']
			];
		}

		$this->setResponse(new CControllerResponseData([
			'name' => $this->getInput('name', $this->widget->getDefaultName()),
			'ornaments' => $ornaments,
			'total' => count($problems),
			'overflow' => max(0, count($problems) - count(Widget::BAUBLES)),
			'has_disaster' => $has_disaster,
			'animation' => (bool) $fields['animation'],
			'user' => [
				'debug_mode' => $this->getDebugMode()
			]
		]));
	}
}
