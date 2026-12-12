<?php

use WebberZone\Contextual_Related_Posts\Admin\Tools_Page;

class ToolsStatusReportTest extends WP_UnitTestCase {

	public function test_status_rows_are_formatted_as_plain_text() {
		$report = Tools_Page::get_status_report_text(
			array(
				array(
					'label' => 'FULLTEXT indexes',
					'value' => '<code>wz_title</code>: <span>Installed via legacy alias</span><br /><span>Legacy index aliases still present: <code>crp_related_title</code></span>',
				),
				array(
					'label' => 'Persistent object cache',
					'value' => '<span>Not active</span>',
				),
				array(
					'label' => '',
					'value' => 'Invalid row',
				),
			)
		);

		$this->assertSame(
			"FULLTEXT indexes: wz_title: Installed via legacy alias\nLegacy index aliases still present: crp_related_title\nPersistent object cache: Not active",
			$report
		);
	}
}
