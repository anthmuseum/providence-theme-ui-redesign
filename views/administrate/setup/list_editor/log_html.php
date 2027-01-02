<?php
/* UWinnipeg ui-redesign: delegates to shared diff-style change log view. */
$t_subject = $this->getVar('t_subject');
$vn_subject_id = (int)$this->getVar('subject_id');
$vs_legacy_log = (string)$this->getVar('log');
require(__CA_THEME_DIR__ . '/views/bundles/change_log_diff.php');
