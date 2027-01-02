<?php
/* ----------------------------------------------------------------------
 * themes/ui-redesign/views/logs/global_change_log_html.php
 * ----------------------------------------------------------------------
 * Revamped Global Change Log view for the UWinnipeg `ui-redesign` theme.
 * Uses the shared snapshot diff engine (`uw_log_compute_subject_diffs`)
 * so every card shows real `− old` / `+ new` field-level diffs with
 * Added / Edited / Deleted badges and `+N / −M` counts.
 * ----------------------------------------------------------------------
 */
$uw_log_helpers_only = true;
require(__CA_THEME_DIR__ . '/views/bundles/change_log_diff.php');
unset($uw_log_helpers_only);

$change_log_list = $this->getVar('change_log_list');
$filter_table = $this->getVar('filter_table');
$filter_change_type = $this->getVar('filter_change_type');
$filter_user_id = $this->getVar('filter_user_id');
$filter_daterange = $this->getVar('filter_daterange');

$can_filter_by_user = $this->getVar('can_filter_by_user');
$table_list = $this->getVar('table_list');
$user_list = $this->getVar('user_list');

$params_set = $this->getVar('params_set');
$page = (int)$this->getVar('page');
if (!is_array($change_log_list)) { $change_log_list = []; }

$vb_can_undo = uw_log_can_undo($this->request);
$vs_undo_preview_url = $vb_can_undo ? caNavUrl($this->request, 'changeLogUndo', 'Undo', 'Preview') : '';
$vs_return_url = $vb_can_undo ? $this->request->getFullUrlPath() : '';

$o_db = new Db();
$va_subject_diffs_cache = [];
$va_seen_cards = [];
$va_cards = [];

foreach ($change_log_list as $vs_log_key => $va_log_entries_by_subject) {
	if (!is_array($va_log_entries_by_subject)) { continue; }
	foreach ($va_log_entries_by_subject as $subject_key => $va_log_entry_list) {
		if (!is_array($va_log_entry_list) || !isset($va_log_entry_list[0])) { continue; }
		$va_first = $va_log_entry_list[0];
		$vn_ts = (int)($va_first['timestamp'] ?? 0);
		$vn_tnum = (int)($va_first['subject_table_num'] ?? 0);
		$vn_sid = (int)($va_first['subject_id'] ?? 0);
		$vs_dedup = $vn_ts . ':' . $vn_tnum . ':' . $vn_sid;
		if (isset($va_seen_cards[$vs_dedup])) { continue; }
		$va_seen_cards[$vs_dedup] = true;

		// Load snapshot-based diffs for this subject (cached per subject)
		$vs_cache_key = $vn_tnum . ':' . $vn_sid;
		if (!array_key_exists($vs_cache_key, $va_subject_diffs_cache)) {
			$va_subject_diffs_cache[$vs_cache_key] = [];
			if ($vn_tnum > 0 && $vn_sid > 0) {
				$t_sub = Datamodel::getInstanceByTableNum($vn_tnum, true);
				if (is_object($t_sub)) {
					$va_subject_diffs_cache[$vs_cache_key] = uw_log_compute_subject_diffs($t_sub, $vn_sid, $o_db);
				}
			}
		}

		// Find the diff revision matching this timestamp
		$va_matched_rev = null;
		foreach ($va_subject_diffs_cache[$vs_cache_key] as $va_rev) {
			if ((int)$va_rev['timestamp'] === $vn_ts) {
				$va_matched_rev = $va_rev;
				break;
			}
		}

		$va_messages = [];
		if (!$va_matched_rev) {
			foreach ($va_log_entry_list as $va_log_entry) {
				if (!is_array($va_log_entry['changes'] ?? null)) { continue; }
				foreach ($va_log_entry['changes'] as $va_change) {
					$vs_msg = trim((string)($va_change['message'] ?? ''));
					if ($vs_msg !== '') { $va_messages[] = $vs_msg; }
				}
			}
		}

		$vs_subject = (string)($va_first['subject'] ?? '');
		$vs_ct = (string)($va_first['changetype'] ?? '');
		if ($va_matched_rev) {
			$vs_ct = $va_matched_rev['created'] ? 'I' : ($va_matched_rev['deleted'] ? 'D' : 'U');
		}
		$vs_ct_label = ($vs_ct === 'I') ? _t('Added') : (($vs_ct === 'D') ? _t('Deleted') : _t('Edited'));

		$va_cards[] = [
			'timestamp' => $vn_ts,
			'date' => $va_matched_rev ? $va_matched_rev['date'] : caGetLocalizedDate($vn_ts),
			'user' => $va_matched_rev ? $va_matched_rev['user'] : strip_tags((string)($va_first['user'] ?? '')),
			'changetype' => $vs_ct,
			'changetype_display' => $vs_ct_label,
			'table_label' => (string)Datamodel::getTableProperty($vn_tnum, 'NAME_SINGULAR'),
			'subject' => $vs_subject,
			'editor_url' => ($vs_subject !== _t('&lt;MISSING&gt;') && $vn_tnum > 0 && $vn_sid > 0)
				? caEditorUrl($this->request, $vn_tnum, $vn_sid)
				: '',
			'rev' => $va_matched_rev,
			'log_ids' => ($va_matched_rev && !empty($va_matched_rev['log_ids']))
				? $va_matched_rev['log_ids']
				: array_values(array_filter(array_map(function($e) { return (int)($e['log_id'] ?? 0); }, $va_log_entry_list))),
			'messages' => $va_messages,
		];
	}
}
?>
<div class="sectionBox uw-site-log uw-global-log">
	<h2 class="uw-log-heading"><?= _t('Global change log'); ?></h2>

	<?php
		print caFormTag($this->request, 'Index', 'changeLogSearch', null, 'post', 'multipart/form-data', '_top', ['noCSRFToken' => true, 'disableUnsavedChangesWarning' => true]);
	?>
	<div class="uw-log-filter-bar">
		<div class="uw-log-filter-field">
			<label for="uw-filter-change-type"><?= _t('Change'); ?></label>
			<?= caHTMLSelect('filter_change_type', [_t('All changes') => '', _t('Adds') => 'I', _t('Edits') => 'U', _t('Deletes') => 'D'], ['id' => 'uw-filter-change-type'], ['value' => $filter_change_type]); ?>
		</div>
		<div class="uw-log-filter-field">
			<label for="uw-filter-table"><?= _t('Record type'); ?></label>
			<?= caHTMLSelect('filter_table', array_merge([_t('Anything') => ''], $table_list), ['id' => 'uw-filter-table'], ['value' => $filter_table]); ?>
		</div>
		<div class="uw-log-filter-field">
			<label for="uw-filter-daterange"><?= _t('Date range'); ?></label>
			<?= caHTMLTextInput('filter_daterange', ['id' => 'uw-filter-daterange', 'value' => $filter_daterange ? $filter_daterange : _t('any time'), 'class' => 'dateBg']); ?>
		</div>
		<?php if ($can_filter_by_user) { ?>
			<div class="uw-log-filter-field">
				<label for="uw-filter-user"><?= _t('User'); ?></label>
				<?= caHTMLSelect('filter_user', array_merge([_t('Any user') => ''], $user_list), ['id' => 'uw-filter-user'], ['value' => $filter_user_id]); ?>
			</div>
		<?php } ?>
		<div class="uw-log-filter-field uw-log-filter-actions">
			<?= caFormSubmitButton($this->request, __CA_NAV_ICON_SEARCH__, _t('Apply'), 'changeLogSearch'); ?>
		</div>
	</div>
	</form>

	<div class="uw-log-toolbar">
		<div class="uw-log-quick-filter">
			<label for="uw-global-log-text-filter"><?= _t('Filter results'); ?>:</label>
			<input type="text" id="uw-global-log-text-filter" placeholder="<?= htmlspecialchars(_t('Search displayed changes…'), ENT_QUOTES, 'UTF-8'); ?>" />
		</div>
		<div class="uw-log-pagination">
			<?php if ($page > 0) { ?>
				<?= caNavLink($this->request, '&lsaquo; ' . _t('Previous'), 'uw-log-page-btn', '*', '*', '*', ['page' => $page - 1]); ?>
			<?php } ?>
			<?php if (count($va_cards) > 0) { ?>
				<?= caNavLink($this->request, _t('Next') . ' &rsaquo;', 'uw-log-page-btn', '*', '*', '*', ['page' => $page + 1]); ?>
			<?php } ?>
		</div>
	</div>

	<?php if (count($va_cards) === 0) { ?>
		<p class="uw-log-empty">
			<?= $params_set ? _t('No log entries found.') : _t('Choose filter criteria above and click Apply to display matching log entries.'); ?>
		</p>
	<?php } else { ?>
		<?php if ($vb_can_undo) { ?>
			<form method="post" action="<?= htmlspecialchars($vs_undo_preview_url, ENT_QUOTES, 'UTF-8'); ?>" id="uwGlobalUndoForm">
				<input type="hidden" name="return_url" value="<?= htmlspecialchars($vs_return_url, ENT_QUOTES, 'UTF-8'); ?>" />
				<div id="uwGlobalUndoBar" style="display:none; margin-bottom: 10px; padding: 8px 12px; background: #fef3c7; border: 1px solid #f59e0b; border-radius: 6px; align-items: center; gap: 10px;">
					<span id="uwGlobalUndoCount" style="font-weight: 600;"></span>
					<button type="submit" class="uw-log-page-btn"><?= _t('Review & Undo Selected'); ?></button>
				</div>
		<?php } ?>
		<div class="uw-log-revisions" id="uwGlobalLogList">
			<?php foreach ($va_cards as $vn_idx => $va_card) {
				$vs_badge_mod = ($va_card['changetype'] === 'I')
					? 'uw-log-badge--add'
					: (($va_card['changetype'] === 'D') ? 'uw-log-badge--del' : 'uw-log-badge--edit');
				$va_rev = $va_card['rev'];
				$vs_card_ids = !empty($va_card['log_ids']) ? implode(',', $va_card['log_ids']) : '';
			?>
				<details class="uw-log-rev uw-global-log-card"<?= ($vn_idx < 3) ? ' open' : ''; ?>>
					<summary class="uw-log-rev-summary">
						<span class="uw-log-rev-meta">
							<?php if ($vb_can_undo && $vs_card_ids !== '') { ?>
								<input type="checkbox" class="uw-undo-check" name="log_ids[]" value="<?= htmlspecialchars($vs_card_ids, ENT_QUOTES, 'UTF-8'); ?>" onclick="event.stopPropagation();" aria-label="<?= htmlspecialchars(_t('Select revision %1 for undo', $va_card['date']), ENT_QUOTES, 'UTF-8'); ?>" />
							<?php } ?>
							<strong class="uw-log-rev-date"><?= htmlspecialchars($va_card['date'], ENT_QUOTES, 'UTF-8'); ?></strong>
							<span class="uw-log-rev-user"><?= htmlspecialchars($va_card['user'], ENT_QUOTES, 'UTF-8'); ?></span>
							<span class="uw-log-badge <?= $vs_badge_mod; ?>"><?= htmlspecialchars($va_card['changetype_display'], ENT_QUOTES, 'UTF-8'); ?></span>
							<?php if ($va_card['table_label'] !== '') { ?>
								<span class="uw-log-badge uw-log-badge--type"><?= htmlspecialchars(ucfirst($va_card['table_label']), ENT_QUOTES, 'UTF-8'); ?></span>
							<?php } ?>
							<span class="uw-global-log-subject">
								<?php if ($va_card['editor_url'] !== '') { ?>
									<a href="<?= htmlspecialchars($va_card['editor_url'], ENT_QUOTES, 'UTF-8'); ?>" onclick="event.stopPropagation();"><?= $va_card['subject']; ?></a>
								<?php } else { ?>
									<?= $va_card['subject']; ?>
								<?php } ?>
							</span>
						</span>
						<span class="uw-log-rev-stats">
							<?php if ($va_rev) { ?>
								<?php if ($va_rev['added'] > 0) { ?>
									<span class="uw-log-stat uw-log-stat--add">+<?= (int)$va_rev['added']; ?></span>
								<?php } ?>
								<?php if ($va_rev['removed'] > 0) { ?>
									<span class="uw-log-stat uw-log-stat--del">−<?= (int)$va_rev['removed']; ?></span>
								<?php } ?>
							<?php } else { ?>
								<span class="uw-log-stat"><?= count($va_card['messages']); ?> <?= (count($va_card['messages']) === 1) ? _t('change') : _t('changes'); ?></span>
							<?php } ?>
							<?php if ($vb_can_undo && $vs_card_ids !== '') { ?>
								<a href="<?= htmlspecialchars($vs_undo_preview_url . '?log_ids=' . urlencode($vs_card_ids) . '&return_url=' . urlencode($vs_return_url), ENT_QUOTES, 'UTF-8'); ?>" class="uw-log-undo-link" onclick="event.stopPropagation();" style="margin-left: 8px; font-size: 0.85em;"><?= _t('Review & Undo'); ?></a>
							<?php } ?>
						</span>
					</summary>
					<div class="uw-log-rev-body">
						<?php if ($va_rev && count($va_rev['fields']) > 0) { ?>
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
						<?php } elseif (count($va_card['messages']) > 0) { ?>
							<div class="uw-log-diff">
								<?php foreach ($va_card['messages'] as $vs_msg) {
									$vs_cls = ($va_card['changetype'] === 'I')
										? 'uw-log-diff-line--add'
										: (($va_card['changetype'] === 'D') ? 'uw-log-diff-line--del' : 'uw-log-diff-line--ctx');
									$vs_sig = ($va_card['changetype'] === 'I') ? '+' : (($va_card['changetype'] === 'D') ? '−' : '•');
								?>
									<div class="uw-log-diff-line <?= $vs_cls; ?>">
										<span class="uw-log-diff-sig"><?= $vs_sig; ?></span>
										<span class="uw-log-diff-text"><?= $vs_msg; ?></span>
									</div>
								<?php } ?>
							</div>
						<?php } else { ?>
							<div class="uw-log-empty"><?= _t('No field details recorded.'); ?></div>
						<?php } ?>
					</div>
				</details>
			<?php } ?>
		</div>
		<?php if ($vb_can_undo) { ?>
			</form>
			<script type="text/javascript">
			(function () {
				var form = document.getElementById('uwGlobalUndoForm');
				var bar = document.getElementById('uwGlobalUndoBar');
				var countEl = document.getElementById('uwGlobalUndoCount');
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
</div>

<script type="text/javascript">
(function () {
	var input = document.getElementById('uw-global-log-text-filter');
	var list = document.getElementById('uwGlobalLogList');
	if (!input || !list) { return; }
	input.addEventListener('input', function () {
		var q = (input.value || '').trim().toLowerCase();
		var cards = list.querySelectorAll('.uw-global-log-card');
		for (var i = 0; i < cards.length; i++) {
			var txt = (cards[i].textContent || '').toLowerCase();
			cards[i].style.display = (!q || txt.indexOf(q) !== -1) ? '' : 'none';
		}
	});
})();
</script>

<div class="editorBottomPadding"><!-- empty --></div>
