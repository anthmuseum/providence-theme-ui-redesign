<?php
/* ----------------------------------------------------------------------
 * themes/ui-redesign/views/manage/site_pages/log_html.php
 * ----------------------------------------------------------------------
 * Custom Site Page Log view for the UWinnipeg `ui-redesign` theme.
 * Adds Content Revision History with readable HTML/block diffs from
 * `ca_change_log_snapshots` (which records `ca_site_pages.content` even
 * though its DISPLAY_TYPE is DT_OMIT and ApplicationChangeLog hides it),
 * alongside the standard metadata change log table.
 * ----------------------------------------------------------------------
 */
require_once(__CA_MODELS_DIR__ . '/ca_users.php');

$t_page = $this->getVar('t_subject');
$vn_page_id = (int)$this->getVar('subject_id');
$vn_table_num = (int)$t_page->tableNum();

// --- Helper functions (scoped with uw_ prefix) ---
if (!function_exists('uw_site_log_normalize_lines')) {
	function uw_site_log_normalize_lines(string $vs_text): array {
		$vs_text = str_replace(["\r\n", "\r"], "\n", trim($vs_text));
		if ($vs_text === '') { return []; }
		// Split adjacent HTML tags onto separate lines for readable diffs
		$vs_text = preg_replace('/>\s*</', ">\n<", $vs_text);
		return explode("\n", $vs_text);
	}
}

if (!function_exists('uw_site_log_diff_lines')) {
	/**
	 * Compute a line-by-line unified diff using LCS with context collapsing.
	 * Returns ['ops' => [['type' => '='|'-'|'+', 'text' => string], ...], 'added' => int, 'removed' => int]
	 */
	function uw_site_log_diff_lines(array $va_old, array $va_new, int $vn_context = 2): array {
		$n = count($va_old);
		$m = count($va_new);
		$va_ops = [];
		$vn_added = 0;
		$vn_removed = 0;

		// Guard against huge tables: trim common prefix/suffix first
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

		if ($nm === 0 && $mm === 0) {
			// Nothing changed
		} elseif ($nm * $mm > 40000) {
			// Fallback for very large diffs: show removed then added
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

		for ($i = $n - $vn_suffix; $i < $n; $i++) {
			$va_ops[] = ['type' => '=', 'text' => $va_old[$i]];
		}

		// Filter to changed lines + context lines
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

if (!function_exists('uw_site_log_summarize_blocks')) {
	function uw_site_log_summarize_blocks($m_blocks_json): array {
		if (is_array($m_blocks_json)) {
			$va_doc = $m_blocks_json;
		} else {
			$va_doc = json_decode((string)$m_blocks_json, true);
		}
		if (!is_array($va_doc) || !is_array($va_doc['blocks'] ?? null)) {
			return [];
		}
		$va_lines = [];
		foreach ($va_doc['blocks'] as $vn_i => $va_b) {
			if (!is_array($va_b)) { continue; }
			$vs_type = (string)($va_b['type'] ?? 'unknown');
			$va_d = is_array($va_b['data'] ?? null) ? $va_b['data'] : [];
			$vs_num = $vn_i + 1;
			switch ($vs_type) {
				case 'header':
					$vs_lvl = (int)($va_d['level'] ?? 2);
					$vs_txt = trim(strip_tags((string)($va_d['text'] ?? '')));
					$va_lines[] = "[#{$vs_num} h{$vs_lvl}] {$vs_txt}";
					break;
				case 'paragraph':
					$vs_txt = trim(strip_tags((string)($va_d['text'] ?? '')));
					$va_lines[] = "[#{$vs_num} paragraph] {$vs_txt}";
					break;
				case 'list':
					$vs_style = (string)($va_d['style'] ?? 'unordered');
					$va_items = is_array($va_d['items'] ?? null) ? $va_d['items'] : [];
					$va_clean = [];
					foreach ($va_items as $m_it) {
						$va_clean[] = trim(strip_tags(is_array($m_it) ? (string)($m_it['content'] ?? '') : (string)$m_it));
					}
					$va_lines[] = "[#{$vs_num} list ({$vs_style})] " . implode(' | ', $va_clean);
					break;
				case 'quote':
					$vs_txt = trim(strip_tags((string)($va_d['text'] ?? '')));
					$vs_cite = trim(strip_tags((string)($va_d['caption'] ?? '')));
					$va_lines[] = "[#{$vs_num} quote] {$vs_txt}" . ($vs_cite !== '' ? " — {$vs_cite}" : '');
					break;
				case 'pageMedia':
					$vs_parts = [
						'idno=' . (string)($va_d['idno'] ?? ''),
						'size=' . (string)($va_d['version'] ?? 'large'),
						'align=' . (string)($va_d['align'] ?? 'default'),
						'captionMode=' . (string)($va_d['captionMode'] ?? 'default'),
					];
					if (!empty($va_d['caption'])) {
						$vs_parts[] = 'caption="' . trim((string)$va_d['caption']) . '"';
					}
					$va_lines[] = "[#{$vs_num} pageMedia] " . implode(', ', $vs_parts);
					break;
				case 'collectionObject':
					$vs_parts = [
						'idno=' . (string)($va_d['idno'] ?? ''),
						'size=' . (string)($va_d['version'] ?? 'medium'),
						'align=' . (string)($va_d['align'] ?? 'default'),
					];
					if (!empty($va_d['caption'])) {
						$vs_parts[] = 'note="' . trim((string)$va_d['caption']) . '"';
					}
					$va_lines[] = "[#{$vs_num} collectionObject] " . implode(', ', $vs_parts);
					break;
				case 'raw':
					$va_lines[] = "[#{$vs_num} raw] " . trim(preg_replace('/\s+/', ' ', (string)($va_d['html'] ?? '')));
					break;
				default:
					$va_lines[] = "[#{$vs_num} {$vs_type}] " . json_encode($va_d);
					break;
			}
		}
		return $va_lines;
	}
}

// --- Load content snapshots from ca_change_log_snapshots ---
$va_revisions = [];
if ($vn_page_id > 0 && $vn_table_num > 0) {
	$o_db = new Db();
	$qr = $o_db->query(
		"SELECT l.log_id, l.log_datetime, l.user_id, l.changetype, s.snapshot
		 FROM ca_change_log l
		 INNER JOIN ca_change_log_snapshots s ON s.log_id = l.log_id
		 WHERE l.logged_table_num = ? AND l.logged_row_id = ?
		 ORDER BY l.log_datetime ASC, l.log_id ASC",
		[$vn_table_num, $vn_page_id]
	);

	$va_user_cache = [];
	$va_raw_revs = [];
	while ($qr->nextRow()) {
		$va_snap = caUnserializeForDatabase($qr->get('snapshot'));
		if (!is_array($va_snap) || !array_key_exists('content', $va_snap)) { continue; }
		$m_content = $va_snap['content'];
		$va_content = is_string($m_content) ? caUnserializeForDatabase($m_content) : $m_content;
		if (!is_array($va_content)) { continue; }

		$vn_uid = (int)$qr->get('user_id');
		if (!isset($va_user_cache[$vn_uid])) {
			if ($vn_uid > 0) {
				$t_u = new ca_users($vn_uid);
				$va_user_cache[$vn_uid] = $t_u->isLoaded()
					? trim($t_u->get('fname') . ' ' . $t_u->get('lname')) ?: $t_u->get('user_name')
					: _t('User #%1', $vn_uid);
			} else {
				$va_user_cache[$vn_uid] = _t('System');
			}
		}

		$vn_ts = (int)$qr->get('log_datetime');
		$vs_burst_key = $vn_ts . ':' . $vn_uid;
		// Collapse double-writes within the same save action (keep final snapshot of that burst)
		$va_raw_revs[$vs_burst_key] = [
			'log_id' => (int)$qr->get('log_id'),
			'timestamp' => $vn_ts,
			'user' => $va_user_cache[$vn_uid],
			'changetype' => (string)$qr->get('changetype'),
			'content' => $va_content,
		];
	}

	// Build diffs chronologically against previous revision
	$va_prev_content = null;
	$va_chrono = array_values($va_raw_revs);
	foreach ($va_chrono as $va_rev) {
		$va_curr = $va_rev['content'];
		$va_field_diffs = [];
		$vn_total_added = 0;
		$vn_total_removed = 0;

		$va_all_keys = array_values(array_unique(array_merge(
			is_array($va_prev_content) ? array_keys($va_prev_content) : [],
			array_keys($va_curr)
		)));
		// Preferred order: title, subtitle, other fields, bodytext, bodytext_blocks
		usort($va_all_keys, function ($a, $b) {
			$va_order = ['title' => 1, 'subtitle' => 2, 'bodytext' => 8, 'bodytext_blocks' => 9];
			$oa = $va_order[$a] ?? 5;
			$ob = $va_order[$b] ?? 5;
			return ($oa === $ob) ? strcmp($a, $b) : ($oa <=> $ob);
		});

		foreach ($va_all_keys as $vs_key) {
			$m_old = is_array($va_prev_content) ? ($va_prev_content[$vs_key] ?? '') : '';
			$m_new = $va_curr[$vs_key] ?? '';

			if ($vs_key === 'bodytext_blocks') {
				$va_old_lines = uw_site_log_summarize_blocks($m_old);
				$va_new_lines = uw_site_log_summarize_blocks($m_new);
				if ($va_old_lines === $va_new_lines) { continue; }
				$va_diff = uw_site_log_diff_lines($va_old_lines, $va_new_lines, 1);
				if ($va_diff['added'] === 0 && $va_diff['removed'] === 0) { continue; }
				$va_field_diffs[] = [
					'label' => _t('Blocks'),
					'diff' => $va_diff,
				];
				$vn_total_added += $va_diff['added'];
				$vn_total_removed += $va_diff['removed'];
			} else {
				$vs_old_str = is_scalar($m_old) ? (string)$m_old : json_encode($m_old);
				$vs_new_str = is_scalar($m_new) ? (string)$m_new : json_encode($m_new);
				if ($vs_old_str === $vs_new_str) { continue; }
				$va_old_lines = uw_site_log_normalize_lines($vs_old_str);
				$va_new_lines = uw_site_log_normalize_lines($vs_new_str);
				$va_diff = uw_site_log_diff_lines($va_old_lines, $va_new_lines, 2);
				if ($va_diff['added'] === 0 && $va_diff['removed'] === 0) { continue; }
				$vs_label = ($vs_key === 'bodytext') ? _t('Body HTML') : ucfirst(str_replace('_', ' ', $vs_key));
				$va_field_diffs[] = [
					'label' => $vs_label,
					'diff' => $va_diff,
				];
				$vn_total_added += $va_diff['added'];
				$vn_total_removed += $va_diff['removed'];
			}
		}

		if (count($va_field_diffs) > 0) {
			$va_revisions[] = [
				'log_id' => $va_rev['log_id'],
				'date' => date('Y-m-d H:i:s', $va_rev['timestamp']),
				'user' => $va_rev['user'],
				'is_initial' => ($va_prev_content === null),
				'added' => $vn_total_added,
				'removed' => $vn_total_removed,
				'fields' => $va_field_diffs,
			];
		}

		$va_prev_content = $va_curr;
	}

	// Show newest first
	$va_revisions = array_reverse($va_revisions);
}
?>
<div class="sectionBox uw-site-log">
	<section class="uw-log-section" aria-labelledby="uw-content-log-heading">
		<h2 id="uw-content-log-heading" class="uw-log-heading"><?= _t('Content changes'); ?></h2>
		<?php if (count($va_revisions) === 0) { ?>
			<p class="uw-log-empty"><?= _t('No content changes have been recorded yet.'); ?></p>
		<?php } else { ?>
			<div class="uw-log-revisions">
				<?php foreach ($va_revisions as $vn_idx => $va_rev) { ?>
					<details class="uw-log-rev"<?= ($vn_idx === 0) ? ' open' : ''; ?>>
						<summary class="uw-log-rev-summary">
							<span class="uw-log-rev-meta">
								<strong class="uw-log-rev-date"><?= htmlspecialchars($va_rev['date'], ENT_QUOTES, 'UTF-8'); ?></strong>
								<span class="uw-log-rev-user"><?= htmlspecialchars($va_rev['user'], ENT_QUOTES, 'UTF-8'); ?></span>
								<?php if ($va_rev['is_initial']) { ?>
									<span class="uw-log-badge uw-log-badge--init"><?= _t('Initial'); ?></span>
								<?php } ?>
							</span>
							<span class="uw-log-rev-stats">
								<?php if ($va_rev['added'] > 0) { ?>
									<span class="uw-log-stat uw-log-stat--add">+<?= (int)$va_rev['added']; ?></span>
								<?php } ?>
								<?php if ($va_rev['removed'] > 0) { ?>
									<span class="uw-log-stat uw-log-stat--del">−<?= (int)$va_rev['removed']; ?></span>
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
		<?php } ?>
	</section>

	<section class="uw-log-section" aria-labelledby="uw-meta-log-heading">
		<h2 id="uw-meta-log-heading" class="uw-log-heading"><?= _t('Metadata change log'); ?></h2>
		<?php
			print caFormControlBox(
				'<div class="list-filter">' . _t('Filter') . ': <input type="text" name="filter" value="" onkeyup="jQuery(\'#caLog\').caFilterTable(this.value); return false;" size="20"/></div>',
				'',
				''
			);
			print $this->getVar('log');
		?>
	</section>
	<div class="editorBottomPadding"><!-- empty --></div>
</div>
