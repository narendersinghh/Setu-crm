<?php
return [
// Look of each report (see ReportData::designs()); empty = the default from Settings
"ALTER TABLE reports ADD design VARCHAR(20) NOT NULL DEFAULT ''",
"ALTER TABLE leads ADD report_design VARCHAR(20) NOT NULL DEFAULT ''",
fn()=>method_exists('Seed','upgradeReports')?Seed::upgradeReports():null,
];
