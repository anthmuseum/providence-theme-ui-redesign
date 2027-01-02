<?php
/* ----------------------------------------------------------------------
 * themes/ui-redesign/views/bundles/change_log_diff.php
 * ----------------------------------------------------------------------
 * Shared diff-style Change Log helper + renderer for the UWinnipeg
 * `ui-redesign` theme. Used by editor/manage/administrate `log_html.php`
 * overrides AND by `logs/global_change_log_html.php`.
 *
 * When included with $uw_log_helpers_only = true, defines helper functions
 * without outputting HTML.
 * ----------------------------------------------------------------------
 */
require_once(__CA_MODELS_DIR__ . '/ca_users.php');
require_once(__CA_MODELS_DIR__ . '/ca_metadata_elements.php');
require_once(__CA_MODELS_DIR__ . '/ca_list_items.php');

if (!function_exists('uw_log_normalize_lines')) {
	function uw_log_normalize_lines(string $vs_text): array {
		$vs_text = str_replace(["\r\n", "\r"], "\n", trim($vs_text));
		if ($vs_text === '') { return []; }
		if (strpos($vs_text, '><') !== false || strpos($vs_text, '> <') !== false) {
			$vs_text = preg_replace('/>\s*</', ">\n<", $vs_text);
		}
		return explode("\n", $vs_text);
	}
}

if (!function_exists('uw_log_diff_lines')) {
	function uw_log_diff_lines(array $va_old, array $va_new, int $vn_context = 2): array {
		$n = count($va_old);
		$m = count($va_new);
		$va_ops = [];
		$vn_added = 0;
		$vn_removed = 0;

		$vn_prefix = 0;
		while ($vn_prefix < $n && $vn_prefix < $m && $va_old[$vn_prefix] === $va_new[$vn_prefix]) {
			$vn_prefix++;
		}
		$vn_suffix = 0;
		while ($vn_suffix < ($n - $vn_prefix) && $vn_suffix < ($m - $vn_prefix)
			&& $va_old[$n - 1 - $vn_suffix] === $va_new[$m - 1 - $vn_suffix]) {
			$vn_suffix++;
		}

		for ($i = 0; $i < $vn_prefix; $i++) {
			$va_ops[] = ['type' => '=', 'text' => $va_old[$i]];
		}

		$va_old_mid = array_slice($va_old, $vn_prefix, $n - $vn_prefix - $vn_suffix);
		$va_new_mid = array_slice($va_new, $vn_prefix, $m - $vn_prefix - $vn_suffix);
		$nm = count($va_old_mid);
		$mm = count($va_new_mid);

		if ($nm > 0 || $mm > 0) {
			if ($nm * $mm > 40000) {
				foreach ($va_old_mid as $l) { $va_ops[] = ['type' => '-', 'text' => $l]; $vn_removed++; }
				foreach ($va_new_mid as $l) { $va_ops[] = ['type' => '+', 'text' => $l]; $vn_added++; }
			} else {
				$dp = array_fill(0, $nm + 1, array_fill(0, $mm + 1, 0));
				for ($i = $nm - 1; $i >= 0; $i--) {
					for ($j = $mm - 1; $j >= 0; $j--) {
						if ($va_old_mid[$i] === $va_new_mid[$j]) {
							$dp[$i][$j] = $dp[$i + 1][$j + 1] + 1;
						} else {
							$dp[$i][$j] = ($dp[$i + 1][$j] >= $dp[$i][$j + 1]) ? $dp[$i + 1][$j] : $dp[$i][$j + 1];
						}
					}
				}
				$i = 0; $j = 0;
				while ($i < $nm && $j < $mm) {
					if ($va_old_mid[$i] === $va_new_mid[$j]) {
						$va_ops[] = ['type' => '=', 'text' => $va_old_mid[$i]];
						$i++; $j++;
					} elseif ($dp[$i + 1][$j] >= $dp[$i][$j + 1]) {
						$va_ops[] = ['type' => '-', 'text' => $va_old_mid[$i]];
						$vn_removed++; $i++;
					} else {
						$va_ops[] = ['type' => '+', 'text' => $va_new_mid[$j]];
						$vn_added++; $j++;
					}
				}
				while ($i < $nm) { $va_ops[] = ['type' => '-', 'text' => $va_old_mid[$i++]]; $vn_removed++; }
				while ($j < $mm) { $va_ops[] = ['type' => '+', 'text' => $va_new_mid[$j++]]; $vn_added++; }
			}
		}

		for ($i = $n - $vn_suffix; $i < $n; $i++) {
			$va_ops[] = ['type' => '=', 'text' => $va_old[$i]];
		}

		$vn_total = count($va_ops);
		$va_keep = array_fill(0, $vn_total, false);
		for ($idx = 0; $idx < $vn_total; $idx++) {
			if ($va_ops[$idx]['type'] !== '=') {
				$vn_start = max(0, $idx - $vn_context);
				$vn_end = min($vn_total - 1, $idx + $vn_context);
				for ($k = $vn_start; $k <= $vn_end; $k++) {
					$va_keep[$k] = true;
				}
			}
		}

		$va_hunks = [];
		$vb_skipped = false;
		for ($idx = 0; $idx < $vn_total; $idx++) {
			if ($va_keep[$idx]) {
				$va_hunks[] = $va_ops[$idx];
				$vb_skipped = false;
			} elseif (!$vb_skipped && count($va_hunks) > 0) {
				$va_hunks[] = ['type' => 'gap', 'text' => '…'];
				$vb_skipped = true;
			}
		}
		if (count($va_hunks) > 0 && $va_hunks[count($va_hunks) - 1]['type'] === 'gap') {
			array_pop($va_hunks);
		}

		return ['ops' => $va_hunks, 'added' => $vn_added, 'removed' => $vn_removed];
	}
}

if (!function_exists('uw_log_clean_label')) {
	function uw_log_clean_label(string $vs_raw): string {
		return trim(strip_tags(str_replace('_', ' ', $vs_raw)));
	}
}

if (!function_exists('uw_log_can_undo')) {
	function uw_log_can_undo($po_request = null): bool {
		if (!is_object($po_request) || !method_exists($po_request, 'getUser')) { return false; }
		if (!file_exists(__CA_APP_DIR__ . '/plugins/changeLogUndo/changeLogUndoPlugin.php')) { return false; }
		require_once(__CA_APP_DIR__ . '/plugins/changeLogUndo/changeLogUndoPlugin.php');
		return class_exists('changeLogUndoPlugin') && changeLogUndoPlugin::isAvailableForRequest($po_request);
	}
}

if (!function_exists('uw_log_compute_subject_diffs')) {
	/**
	 * Reconstruct chronological save-batch diffs from ca_change_log_snapshots
	 * for a given subject record. Returns revisions newest-first, each with:
	 *   timestamp, user_id, user, date, created, deleted, added, removed, fields, log_ids
	 */
	function uw_log_compute_subject_diffs($t_subject, int $vn_subject_id, ?Db $o_db = null): array {
		if (!is_object($t_subject) || $vn_subject_id <= 0) { return []; }
		$vs_table_name = $t_subject->tableName();
		$vn_table_num = (int)$t_subject->tableNum();
		if ($vn_table_num <= 0) { return []; }

		if (!$o_db) { $o_db = new Db(); }
		// Two-step index-backed UNION avoids a full scan of ca_change_log_snapshots
		// caused by OR across ca_change_log and ca_change_log_subjects.
		$qr_ids = $o_db->query(
			"SELECT log_id FROM ca_change_log WHERE logged_table_num = ? AND logged_row_id = ?
			 UNION
			 SELECT log_id FROM ca_change_log_subjects WHERE subject_table_num = ? AND subject_row_id = ?",
			[$vn_table_num, $vn_subject_id, $vn_table_num, $vn_subject_id]
		);
		$va_log_ids = [];
		if ($qr_ids) {
			while ($qr_ids->nextRow()) {
				$vn_lid = (int)$qr_ids->get('log_id');
				if ($vn_lid > 0) { $va_log_ids[] = $vn_lid; }
			}
		}
		if (!count($va_log_ids)) { return []; }

		$qr = $o_db->query(
			"SELECT l.log_id, l.log_datetime, l.user_id, l.changetype, l.logged_table_num, l.logged_row_id, s.snapshot
			 FROM ca_change_log l
			 INNER JOIN ca_change_log_snapshots s ON s.log_id = l.log_id
			 WHERE l.log_id IN (?)
			 ORDER BY l.log_datetime ASC, l.log_id ASC",
			[$va_log_ids]
		);

		static $va_user_cache = [];
		static $va_el_cache = [];
		static $va_item_cache = [];
		static $va_tbl_name_cache = [];

		$va_skip_intrinsics = [
			'view_count', 'hier_left', 'hier_right', 'idno_sort', 'idno_sort_num',
			'rank', 'acl_inherit_from_ca_collections', 'acl_inherit_from_parent',
			'access_inherit_from_parent', 'source_info', 'submission_user_id',
			'submission_group_id', 'submission_status_id', 'submission_via_form',
			'submission_session_id', 'hier_object_id', 'hier_entity_id', 'hier_place_id',
			'hier_collection_id', 'hier_location_id', 'hier_occurrence_id', 'hier_item_id',
			'name_sort', 'surname_sort', 'forename_sort',
		];
		$va_skip_intrinsics[] = $t_subject->primaryKey();

		$fn_user = function (int $vn_uid) use (&$va_user_cache): string {
			if (!isset($va_user_cache[$vn_uid])) {
				if ($vn_uid > 0) {
					$t_u = new ca_users($vn_uid);
					$va_user_cache[$vn_uid] = $t_u->isLoaded()
						? (trim($t_u->get('fname') . ' ' . $t_u->get('lname')) ?: (string)$t_u->get('user_name'))
						: _t('User #%1', $vn_uid);
				} else {
					$va_user_cache[$vn_uid] = _t('System');
				}
			}
			return $va_user_cache[$vn_uid];
		};

		$fn_el_label = function (int $vn_el_id) use (&$va_el_cache): string {
			if (!isset($va_el_cache[$vn_el_id])) {
				$t_el = new ca_metadata_elements($vn_el_id);
				$va_el_cache[$vn_el_id] = $t_el->isLoaded()
					? ((string)$t_el->getLabelForDisplay(false) ?: (string)$t_el->get('element_code'))
					: _t('Element #%1', $vn_el_id);
			}
			return $va_el_cache[$vn_el_id];
		};

		$fn_item_label = function (int $vn_item_id) use (&$va_item_cache): string {
			if ($vn_item_id <= 0) { return ''; }
			if (!isset($va_item_cache[$vn_item_id])) {
				$t_it = new ca_list_items($vn_item_id);
				$va_item_cache[$vn_item_id] = $t_it->isLoaded()
					? ((string)$t_it->getLabelForDisplay(false) ?: (string)$t_it->get('idno'))
					: "#{$vn_item_id}";
			}
			return $va_item_cache[$vn_item_id];
		};

		$fn_tbl_name = function (int $vn_tnum) use (&$va_tbl_name_cache): string {
			if (!isset($va_tbl_name_cache[$vn_tnum])) {
				$va_tbl_name_cache[$vn_tnum] = (string)Datamodel::getTableName($vn_tnum);
			}
			return $va_tbl_name_cache[$vn_tnum];
		};

		$fn_format_attr = function (array $va_snap) use ($fn_item_label): string {
			$vn_item_id = (int)($va_snap['item_id'] ?? 0);
			if ($vn_item_id > 0) { return $fn_item_label($vn_item_id); }
			$vs_t1 = trim((string)($va_snap['value_longtext1'] ?? ''));
			if ($vs_t1 !== '') { return $vs_t1; }
			$vs_t2 = trim((string)($va_snap['value_longtext2'] ?? ''));
			if ($vs_t2 !== '') { return $vs_t2; }
			if (isset($va_snap['value_decimal1']) && $va_snap['value_decimal1'] !== null && $va_snap['value_decimal1'] !== '') {
				return (string)$va_snap['value_decimal1'];
			}
			if (isset($va_snap['value_integer1']) && $va_snap['value_integer1'] !== null && $va_snap['value_integer1'] !== '') {
				return (string)$va_snap['value_integer1'];
			}
			return '';
		};

		$fn_format_intrinsic = function (string $vs_field, $m_val) use ($t_subject, $fn_item_label): string {
			if ($m_val === null) { return ''; }
			if (is_array($m_val)) { return json_encode($m_val); }
			$vs_val = trim((string)$m_val);
			if ($vs_val === '') { return ''; }
			$va_info = $t_subject->getFieldInfo($vs_field);
			if (is_array($va_info)) {
				if (!empty($va_info['BOUNDS_CHOICE_LIST']) && is_array($va_info['BOUNDS_CHOICE_LIST'])) {
					foreach ($va_info['BOUNDS_CHOICE_LIST'] as $vs_lbl => $m_code) {
						if ((string)$m_code === $vs_val) { return (string)$vs_lbl; }
					}
				}
				if (!empty($va_info['LIST']) && ctype_digit($vs_val) && (int)$vs_val > 0) {
					$vs_lbl = $fn_item_label((int)$vs_val);
					if ($vs_lbl !== '') { return $vs_lbl; }
				}
			}
			return $vs_val;
		};

		$va_batches = [];
		while ($qr->nextRow()) {
			$va_snap = caUnserializeForDatabase($qr->get('snapshot'));
			if (!is_array($va_snap)) { continue; }
			$vn_ts = (int)$qr->get('log_datetime');
			$vn_uid = (int)$qr->get('user_id');
			$vs_key = $vn_ts . ':' . $vn_uid;
			if (!isset($va_batches[$vs_key])) {
				$va_batches[$vs_key] = [
					'timestamp' => $vn_ts,
					'user_id' => $vn_uid,
					'user' => $fn_user($vn_uid),
					'rows' => [],
				];
			}
			$va_batches[$vs_key]['rows'][] = [
				'log_id' => (int)$qr->get('log_id'),
				'changetype' => (string)$qr->get('changetype'),
				'table_num' => (int)$qr->get('logged_table_num'),
				'table_name' => $fn_tbl_name((int)$qr->get('logged_table_num')),
				'row_id' => (int)$qr->get('logged_row_id'),
				'snapshot' => $va_snap,
			];
		}

		$va_revisions = [];
		$va_state_intrinsics = [];
		$va_state_attrs = [];
		$va_state_labels = [];
		$va_state_rels = [];

		foreach ($va_batches as $va_batch) {
			$va_field_diffs = [];
			$vn_added = 0;
			$vn_removed = 0;
			$vb_created = false;
			$vb_deleted = false;

			$va_batch_intrinsics = null;
			$va_batch_attrs = [];
			$va_batch_labels = [];
			$va_batch_rels = [];

			foreach ($va_batch['rows'] as $va_r) {
				$vs_tbl = $va_r['table_name'];
				$vs_ct = $va_r['changetype'];
				$va_snap = $va_r['snapshot'];
				$vn_rid = $va_r['row_id'];

				if ($va_r['table_num'] === $vn_table_num && $vn_rid === $vn_subject_id) {
					if ($vs_ct === 'I') { $vb_created = true; }
					if ($vs_ct === 'D') { $vb_deleted = true; }
					if ($va_batch_intrinsics === null) { $va_batch_intrinsics = []; }
					foreach ($va_snap as $vs_k => $m_v) {
						if (in_array($vs_k, $va_skip_intrinsics, true)) { continue; }
						$va_info = $t_subject->getFieldInfo($vs_k);
						if (is_array($va_info) && isset($va_info['DISPLAY_TYPE']) && $va_info['DISPLAY_TYPE'] == DT_OMIT && $vs_k !== 'content') {
							continue;
						}
						$va_batch_intrinsics[$vs_k] = $fn_format_intrinsic($vs_k, $m_v);
					}
				} elseif ($vs_tbl === 'ca_attribute_values') {
					$vn_el_id = (int)($va_snap['element_id'] ?? 0);
					if ($vn_el_id <= 0) { continue; }
					$va_batch_attrs[$vn_rid] = [
						'label' => $fn_el_label($vn_el_id),
						'ct' => $vs_ct,
						'val' => ($vs_ct === 'D') ? '' : $fn_format_attr($va_snap),
					];
				} elseif ($vs_tbl === 'ca_attributes') {
					continue;
				} elseif (substr($vs_tbl, -7) === '_labels') {
					$vs_lbl_val = trim((string)($va_snap['name'] ?? $va_snap['displayname'] ?? trim((string)($va_snap['forename'] ?? '') . ' ' . (string)($va_snap['surname'] ?? ''))));
					$va_batch_labels[$vn_rid] = [
						'label' => ($vs_tbl === $vs_table_name . '_labels' || !empty($va_snap['is_preferred'])) ? _t('Preferred label') : _t('Label'),
						'ct' => $vs_ct,
						'val' => ($vs_ct === 'D') ? '' : $vs_lbl_val,
					];
				} elseif (strpos($vs_tbl, '_x_') !== false) {
					$vs_rel_key = $vs_tbl . ':' . $vn_rid;
					$vs_rel_label = uw_log_clean_label(str_replace([$vs_table_name . '_x_', '_x_' . $vs_table_name], '', $vs_tbl));
					$va_batch_rels[$vs_rel_key] = [
						'label' => _t('Relationship (%1)', $vs_rel_label),
						'ct' => $vs_ct,
						'val' => ($vs_ct === 'D') ? '' : ('#' . $vn_rid),
					];
				}
			}

			if (is_array($va_batch_intrinsics)) {
				foreach ($va_batch_intrinsics as $vs_k => $vs_new) {
					$vs_old = array_key_exists($vs_k, $va_state_intrinsics) ? $va_state_intrinsics[$vs_k] : '';
					if ($vs_old === $vs_new) { continue; }
					$va_info = $t_subject->getFieldInfo($vs_k);
					$vs_label = (is_array($va_info) && !empty($va_info['LABEL']))
						? uw_log_clean_label((string)$va_info['LABEL'])
						: uw_log_clean_label($vs_k);
					$va_diff = uw_log_diff_lines(uw_log_normalize_lines($vs_old), uw_log_normalize_lines($vs_new), 2);
					if ($va_diff['added'] === 0 && $va_diff['removed'] === 0) { continue; }
					$va_field_diffs[] = ['label' => $vs_label, 'diff' => $va_diff];
					$vn_added += $va_diff['added'];
					$vn_removed += $va_diff['removed'];
					$va_state_intrinsics[$vs_k] = $vs_new;
				}
			}

			foreach ($va_batch_labels as $vn_rid => $va_l) {
				$vs_old = array_key_exists($vn_rid, $va_state_labels) ? $va_state_labels[$vn_rid] : '';
				$vs_new = $va_l['val'];
				if ($vs_old === $vs_new) { continue; }
				$va_diff = uw_log_diff_lines(uw_log_normalize_lines($vs_old), uw_log_normalize_lines($vs_new), 1);
				if ($va_diff['added'] === 0 && $va_diff['removed'] === 0) { continue; }
				$va_field_diffs[] = ['label' => $va_l['label'], 'diff' => $va_diff];
				$vn_added += $va_diff['added'];
				$vn_removed += $va_diff['removed'];
				$va_state_labels[$vn_rid] = $vs_new;
			}

			foreach ($va_batch_attrs as $vn_rid => $va_a) {
				$vs_old = array_key_exists($vn_rid, $va_state_attrs) ? $va_state_attrs[$vn_rid] : '';
				$vs_new = $va_a['val'];
				if ($vs_old === $vs_new) { continue; }
				$va_diff = uw_log_diff_lines(uw_log_normalize_lines($vs_old), uw_log_normalize_lines($vs_new), 2);
				if ($va_diff['added'] === 0 && $va_diff['removed'] === 0) { continue; }
				$va_field_diffs[] = ['label' => $va_a['label'], 'diff' => $va_diff];
				$vn_added += $va_diff['added'];
				$vn_removed += $va_diff['removed'];
				$va_state_attrs[$vn_rid] = $vs_new;
			}

			foreach ($va_batch_rels as $vs_rel_key => $va_rel) {
				$vs_old = array_key_exists($vs_rel_key, $va_state_rels) ? $va_state_rels[$vs_rel_key] : '';
				$vs_new = $va_rel['val'];
				if ($vs_old === $vs_new) { continue; }
				$vs_desc_old = $vs_old !== '' ? _t('Linked %1', $vs_old) : '';
				$vs_desc_new = $vs_new !== '' ? _t('Linked %1', $vs_new) : '';
				$va_diff = uw_log_diff_lines(uw_log_normalize_lines($vs_desc_old), uw_log_normalize_lines($vs_desc_new), 0);
				if ($va_diff['added'] === 0 && $va_diff['removed'] === 0) { continue; }
				$va_field_diffs[] = ['label' => $va_rel['label'], 'diff' => $va_diff];
				$vn_added += $va_diff['added'];
				$vn_removed += $va_diff['removed'];
				$va_state_rels[$vs_rel_key] = $vs_new;
			}

			if (count($va_field_diffs) > 0) {
				$va_batch_log_ids = array_values(array_unique(array_column($va_batch['rows'], 'log_id')));
				$va_revisions[] = [
					'timestamp' => $va_batch['timestamp'],
					'user_id' => $va_batch['user_id'],
					'date' => date('Y-m-d H:i:s', $va_batch['timestamp']),
					'user' => $va_batch['user'],
					'created' => $vb_created,
					'deleted' => $vb_deleted,
					'added' => $vn_added,
					'removed' => $vn_removed,
					'fields' => $va_field_diffs,
					'log_ids' => $va_batch_log_ids,
				];
			}
		}

		return array_reverse($va_revisions);
	}
}

if (!empty($uw_log_helpers_only)) { return; }
if (!isset($t_subject) || !is_object($t_subject)) { return; }
$vn_subject_id = (int)($vn_subject_id ?? $t_subject->getPrimaryKey());
$va_revisions = uw_log_compute_subject_diffs($t_subject, $vn_subject_id);
$vb_can_undo = (isset($this) && isset($this->request)) ? uw_log_can_undo($this->request) : false;
$vs_undo_preview_url = $vb_can_undo ? caNavUrl($this->request, 'changeLogUndo', 'Undo', 'Preview') : '';
$vs_return_url = $vb_can_undo ? $this->request->getFullUrlPath() : '';
?>
<div class="sectionBox uw-site-log">
	<section class="uw-log-section" aria-labelledby="uw-history-log-heading">
		<h2 id="uw-history-log-heading" class="uw-log-heading"><?= _t('Edit history (diffs)'); ?></h2>
		<?php if (count($va_revisions) === 0) { ?>
			<p class="uw-log-empty"><?= _t('No field changes have been recorded yet.'); ?></p>
		<?php } else { ?>
			<?php if ($vb_can_undo) { ?>
				<form method="post" action="<?= htmlspecialchars($vs_undo_preview_url, ENT_QUOTES, 'UTF-8'); ?>" class="uw-log-undo-batch-form" id="uwRecordUndoForm">
					<input type="hidden" name="return_url" value="<?= htmlspecialchars($vs_return_url, ENT_QUOTES, 'UTF-8'); ?>" />
					<div class="uw-log-undo-bar" id="uwRecordUndoBar" style="display:none; margin-bottom: 10px; padding: 8px 12px; background: #fef3c7; border: 1px solid #f59e0b; border-radius: 6px; align-items: center; gap: 10px;">
						<span id="uwRecordUndoCount" style="font-weight: 600;"></span>
						<button type="submit" class="uw-log-page-btn"><?= _t('Review & Undo Selected'); ?></button>
					</div>
			<?php } ?>
			<div class="uw-log-revisions">
				<?php foreach ($va_revisions as $vn_idx => $va_rev) {
					$vs_rev_ids = !empty($va_rev['log_ids']) ? implode(',', $va_rev['log_ids']) : '';
				?>
					<details class="uw-log-rev"<?= ($vn_idx === 0) ? ' open' : ''; ?>>
						<summary class="uw-log-rev-summary">
							<span class="uw-log-rev-meta">
								<?php if ($vb_can_undo && $vs_rev_ids !== '') { ?>
									<input type="checkbox" class="uw-undo-check" name="log_ids[]" value="<?= htmlspecialchars($vs_rev_ids, ENT_QUOTES, 'UTF-8'); ?>" onclick="event.stopPropagation();" aria-label="<?= htmlspecialchars(_t('Select revision %1 for undo', $va_rev['date']), ENT_QUOTES, 'UTF-8'); ?>" />
								<?php } ?>
								<strong class="uw-log-rev-date"><?= htmlspecialchars($va_rev['date'], ENT_QUOTES, 'UTF-8'); ?></strong>
								<span class="uw-log-rev-user"><?= htmlspecialchars($va_rev['user'], ENT_QUOTES, 'UTF-8'); ?></span>
								<?php if ($va_rev['created']) { ?>
									<span class="uw-log-badge uw-log-badge--add"><?= _t('Created'); ?></span>
								<?php } elseif ($va_rev['deleted']) { ?>
									<span class="uw-log-badge uw-log-badge--del"><?= _t('Deleted'); ?></span>
								<?php } else { ?>
									<span class="uw-log-badge uw-log-badge--edit"><?= _t('Edited'); ?></span>
								<?php } ?>
							</span>
							<span class="uw-log-rev-stats">
								<?php if ($va_rev['added'] > 0) { ?>
									<span class="uw-log-stat uw-log-stat--add">+<?= (int)$va_rev['added']; ?></span>
								<?php } ?>
								<?php if ($va_rev['removed'] > 0) { ?>
									<span class="uw-log-stat uw-log-stat--del">−<?= (int)$va_rev['removed']; ?></span>
								<?php } ?>
								<?php if ($vb_can_undo && $vs_rev_ids !== '') { ?>
									<a href="<?= htmlspecialchars($vs_undo_preview_url . '?log_ids=' . urlencode($vs_rev_ids) . '&return_url=' . urlencode($vs_return_url), ENT_QUOTES, 'UTF-8'); ?>" class="uw-log-undo-link" onclick="event.stopPropagation();" style="margin-left: 8px; font-size: 0.85em;"><?= _t('Review & Undo'); ?></a>
								<?php } ?>
							</span>
						</summary>
						<div class="uw-log-rev-body">
							<?php foreach ($va_rev['fields'] as $va_f) { ?>
								<div class="uw-log-field-diff">
									<div class="uw-log-field-label"><?= htmlspecialchars($va_f['label'], ENT_QUOTES, 'UTF-8'); ?></div>
									<div class="uw-log-diff" role="region" aria-label="<?= htmlspecialchars($va_f['label'] . ' diff', ENT_QUOTES, 'UTF-8'); ?>">
										<?php foreach ($va_f['diff']['ops'] as $va_op) {
											$vs_type = $va_op['type'];
											if ($vs_type === 'gap') {
												print '<div class="uw-log-diff-line uw-log-diff-line--gap">…</div>';
											} elseif ($vs_type === '+') {
												print '<div class="uw-log-diff-line uw-log-diff-line--add"><span class="uw-log-diff-sig">+</span><span class="uw-log-diff-text">' . htmlspecialchars($va_op['text'], ENT_QUOTES, 'UTF-8') . '</span></div>';
											} elseif ($vs_type === '-') {
												print '<div class="uw-log-diff-line uw-log-diff-line--del"><span class="uw-log-diff-sig">−</span><span class="uw-log-diff-text">' . htmlspecialchars($va_op['text'], ENT_QUOTES, 'UTF-8') . '</span></div>';
											} else {
												print '<div class="uw-log-diff-line uw-log-diff-line--ctx"><span class="uw-log-diff-sig"> </span><span class="uw-log-diff-text">' . htmlspecialchars($va_op['text'], ENT_QUOTES, 'UTF-8') . '</span></div>';
											}
										} ?>
									</div>
								</div>
							<?php } ?>
						</div>
					</details>
				<?php } ?>
			</div>
			<?php if ($vb_can_undo) { ?>
				</form>
				<script type="text/javascript">
				(function () {
					var form = document.getElementById('uwRecordUndoForm');
					var bar = document.getElementById('uwRecordUndoBar');
					var countEl = document.getElementById('uwRecordUndoCount');
					if (!form || !bar || !countEl) { return; }
					form.addEventListener('change', function () {
						var n = form.querySelectorAll('.uw-undo-check:checked').length;
						bar.style.display = n > 0 ? 'flex' : 'none';
						countEl.textContent = n + ' revision' + (n === 1 ? '' : 's') + ' selected';
					});
				})();
				</script>
			<?php } ?>
		<?php } ?>
	</section>
	<div class="editorBottomPadding"><!-- empty --></div>
</div>
