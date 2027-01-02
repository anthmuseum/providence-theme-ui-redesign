<?php
/* ----------------------------------------------------------------------
 * themes/ui-redesign/views/manage/site_pages/summary_html.php
 * ----------------------------------------------------------------------
 * Custom Site Page Preview view for the UWinnipeg `ui-redesign` theme.
 * Renders structured `exhibits` blocks (`content['bodytext_blocks']`)
 * with real Page Media images and Collection Object cards, falling back
 * to `content['bodytext']` for legacy pages.
 * ----------------------------------------------------------------------
 */
require_once(__CA_MODELS_DIR__ . '/ca_objects.php');
require_once(__CA_MODELS_DIR__ . '/ca_site_templates.php');

$t_item = $this->getVar('t_subject');
$vn_page_id = (int)$this->getVar('subject_id');
$o_request = $this->request;

$vs_title = trim((string)$t_item->get('title'));
$vs_path = trim((string)$t_item->get('path'));
$vn_access = (int)$t_item->get('access');
$vs_desc = trim((string)$t_item->get('description'));
$t_tpl = new ca_site_templates($t_item->get('template_id'));
$vs_tpl_name = $t_tpl->isLoaded() ? (string)($t_tpl->get('title') ?: $t_tpl->get('template_code')) : '';

$va_content = $t_item->get('content');
if (!is_array($va_content)) {
	$va_content = caUnserializeForDatabase($va_content);
}
if (!is_array($va_content)) {
	$va_content = [];
}

$va_blocks_doc = null;
if (!empty($va_content['bodytext_blocks'])) {
	$m_decoded = is_array($va_content['bodytext_blocks'])
		? $va_content['bodytext_blocks']
		: json_decode((string)$va_content['bodytext_blocks'], true);
	if (is_array($m_decoded) && isset($m_decoded['blocks']) && is_array($m_decoded['blocks'])) {
		$va_blocks_doc = $m_decoded;
	}
}

// Index Page Media by idno for preview rendering
$va_media_by_idno = [];
$va_raw_media = $t_item->getPageMedia(['large', 'medium', 'small', 'thumbnail']);
if (is_array($va_raw_media)) {
	foreach ($va_raw_media as $va_m) {
		$vs_midno = (string)($va_m['idno'] ?? '');
		if ($vs_midno !== '') {
			$va_media_by_idno[$vs_midno] = $va_m;
		}
	}
}

$vs_edit_url = caNavUrl($o_request, 'manage/site_pages', 'SitePageEditor', 'Edit', ['page_id' => $vn_page_id]);
$vs_obj_caption_tpl = '';
$vs_exhibits_conf = __CA_BASE_DIR__ . '/app/plugins/exhibits/conf/exhibits.conf';
if (is_file($vs_exhibits_conf)) {
	$o_exhibits_conf = Configuration::load($vs_exhibits_conf);
	$vs_obj_caption_tpl = trim((string)$o_exhibits_conf->get('object_caption_template'));
}
$vs_align_map = [
	'default' => '',
	'wide'    => 'uw-preview-align--wide',
	'left'    => 'uw-preview-align--left',
	'right'   => 'uw-preview-align--right',
];
?>
<div id="summary" class="uw-site-preview">
	<div class="uw-site-preview-bar">
		<div class="uw-site-preview-meta">
			<span class="uw-preview-badge <?= ($vn_access === 1) ? 'uw-preview-badge--public' : 'uw-preview-badge--private'; ?>">
				<?= ($vn_access === 1) ? _t('Public') : _t('Private'); ?>
			</span>
			<?php if ($vs_path !== '') { ?>
				<code class="uw-preview-path"><?= htmlspecialchars($vs_path, ENT_QUOTES, 'UTF-8'); ?></code>
			<?php } ?>
			<?php if ($vs_tpl_name !== '') { ?>
				<span class="uw-preview-tpl"><?= _t('Template'); ?>: <?= htmlspecialchars($vs_tpl_name, ENT_QUOTES, 'UTF-8'); ?></span>
			<?php } ?>
		</div>
		<div class="uw-site-preview-actions">
			<a href="<?= htmlspecialchars($vs_edit_url, ENT_QUOTES, 'UTF-8'); ?>" class="uw-preview-btn">
				<?= _t('Edit page'); ?>
			</a>
		</div>
	</div>

	<article class="uw-site-preview-card">
		<h1 class="uw-site-preview-title">
			<?= ($vs_title !== '') ? htmlspecialchars($vs_title, ENT_QUOTES, 'UTF-8') : _t('(Untitled page)'); ?>
		</h1>
		<?php if ($vs_desc !== '') { ?>
			<p class="uw-site-preview-desc"><?= htmlspecialchars($vs_desc, ENT_QUOTES, 'UTF-8'); ?></p>
		<?php } ?>

		<div class="uw-site-preview-body">
		<?php
		if ($va_blocks_doc && sizeof($va_blocks_doc['blocks']) > 0) {
			foreach ($va_blocks_doc['blocks'] as $va_block) {
				if (!is_array($va_block)) { continue; }
				$vs_type = (string)($va_block['type'] ?? '');
				$va_data = is_array($va_block['data'] ?? null) ? $va_block['data'] : [];

				switch ($vs_type) {
					case 'paragraph':
						$vs_text = (string)($va_data['text'] ?? '');
						if (trim(strip_tags($vs_text)) !== '') {
							print "<p>{$vs_text}</p>\n";
						}
						break;

					case 'header':
						$vn_lvl = max(2, min(4, (int)($va_data['level'] ?? 2)));
						$vs_text = (string)($va_data['text'] ?? '');
						if (trim(strip_tags($vs_text)) !== '') {
							print "<h{$vn_lvl}>{$vs_text}</h{$vn_lvl}>\n";
						}
						break;

					case 'list':
						$vs_tag = (strtolower((string)($va_data['style'] ?? 'unordered')) === 'ordered') ? 'ol' : 'ul';
						$va_items = is_array($va_data['items'] ?? null) ? $va_data['items'] : [];
						if (sizeof($va_items)) {
							print "<{$vs_tag}>\n";
							foreach ($va_items as $m_item) {
								$vs_li = is_array($m_item) ? (string)($m_item['content'] ?? '') : (string)$m_item;
								if (trim(strip_tags($vs_li)) !== '') {
									print "<li>{$vs_li}</li>\n";
								}
							}
							print "</{$vs_tag}>\n";
						}
						break;

					case 'quote':
						$vs_text = (string)($va_data['text'] ?? '');
						$vs_cite = (string)($va_data['caption'] ?? '');
						if (trim(strip_tags($vs_text)) !== '') {
							print '<blockquote class="uw-preview-quote"><p>' . $vs_text . '</p>';
							if (trim(strip_tags($vs_cite)) !== '') {
								print '<cite>' . $vs_cite . '</cite>';
							}
							print "</blockquote>\n";
						}
						break;

					case 'pageMedia':
						$vs_idno = trim((string)($va_data['idno'] ?? ''));
						$va_m = $va_media_by_idno[$vs_idno] ?? null;
						$vs_align_cls = $vs_align_map[(string)($va_data['align'] ?? 'default')] ?? '';
						$vs_ver = (string)($va_data['version'] ?? 'large');
						$vs_url = $va_m ? (string)($va_m['urls'][$vs_ver] ?? $va_m['urls']['large'] ?? $va_m['urls']['small'] ?? '') : '';
						$vs_cap_mode = (string)($va_data['captionMode'] ?? 'default');
						$vs_caption = '';
						if ($vs_cap_mode === 'custom') {
							$vs_caption = (string)($va_data['caption'] ?? '');
						} elseif ($vs_cap_mode === 'default' && $va_m) {
							$vs_caption = (string)($va_m['caption'] ?? '');
						}
						$vb_is_private = $va_m && ((int)($va_m['access'] ?? 0) !== 1);
						print "<figure class=\"uw-preview-figure {$vs_align_cls}\">";
						if ($vs_url !== '') {
							print '<img src="' . htmlspecialchars($vs_url, ENT_QUOTES, 'UTF-8') . '" alt="' . htmlspecialchars((string)($va_m['title'] ?? $vs_idno), ENT_QUOTES, 'UTF-8') . '" />';
						} else {
							print '<div class="uw-preview-missing">' . _t('Page Media not found') . ': ' . htmlspecialchars($vs_idno, ENT_QUOTES, 'UTF-8') . '</div>';
						}
						if ($vs_caption !== '' || $vb_is_private) {
							print '<figcaption>';
							if ($vs_caption !== '') { print htmlspecialchars($vs_caption, ENT_QUOTES, 'UTF-8'); }
							if ($vb_is_private) {
								print ' <span class="uw-preview-badge uw-preview-badge--private">' . _t('Private — hidden on Pawtucket') . '</span>';
							}
							print '</figcaption>';
						}
						print "</figure>\n";
						break;

					case 'collectionObject':
						$vs_idno = trim((string)($va_data['idno'] ?? ''));
						$t_obj = new ca_objects();
						$vb_loaded = ($vs_idno !== '') && $t_obj->load(['idno' => $vs_idno]);
						$vs_align_cls = $vs_align_map[(string)($va_data['align'] ?? 'default')] ?? '';
						$vs_ver = (string)($va_data['version'] ?? 'medium');
						print "<figure class=\"uw-preview-object {$vs_align_cls}\">";
						if ($vb_loaded) {
							$vs_obj_url = caNavUrl($o_request, 'editor/objects', 'ObjectEditor', 'Edit', ['object_id' => $t_obj->getPrimaryKey()]);
							$va_rep = $t_obj->getPrimaryRepresentation([$vs_ver, 'medium', 'small']);
							$vs_img_url = (string)($va_rep['urls'][$vs_ver] ?? $va_rep['urls']['medium'] ?? $va_rep['urls']['small'] ?? '');
							$vs_obj_label = (string)($t_obj->get('ca_objects.preferred_labels.name') ?: $vs_idno);
							$vb_is_private = ((int)$t_obj->get('access') !== 1);
							print '<a href="' . htmlspecialchars($vs_obj_url, ENT_QUOTES, 'UTF-8') . '" class="uw-preview-object-link">';
							if ($vs_img_url !== '') {
								print '<img src="' . htmlspecialchars($vs_img_url, ENT_QUOTES, 'UTF-8') . '" alt="' . htmlspecialchars($vs_obj_label, ENT_QUOTES, 'UTF-8') . '" />';
							}
							$vs_meta_html = ($vs_obj_caption_tpl !== '')
								? trim((string)$t_obj->getWithTemplate($vs_obj_caption_tpl))
								: ('<strong>' . htmlspecialchars($vs_obj_label, ENT_QUOTES, 'UTF-8') . '</strong> <code>' . htmlspecialchars($vs_idno, ENT_QUOTES, 'UTF-8') . '</code>');
							print '<figcaption class="uw-preview-object-caption">' . $vs_meta_html;
							if ($vb_is_private) {
								print ' <span class="uw-preview-badge uw-preview-badge--private">' . _t('Private — hidden on Pawtucket') . '</span>';
							}
							if (!empty($va_data['caption'])) {
								print '<p class="uw-preview-object-note">' . htmlspecialchars((string)$va_data['caption'], ENT_QUOTES, 'UTF-8') . '</p>';
							}
							print '</figcaption></a>';
						} else {
							print '<div class="uw-preview-missing">' . _t('Object not found') . ': ' . htmlspecialchars($vs_idno, ENT_QUOTES, 'UTF-8') . '</div>';
						}
						print "</figure>\n";
						break;

					case 'raw':
						$vs_html = (string)($va_data['html'] ?? '');
						if (trim($vs_html) !== '') {
							print '<div class="uw-preview-raw">' . $vs_html . "</div>\n";
						}
						break;
				}
			}
		} elseif (!empty($va_content['bodytext'])) {
			print (string)$va_content['bodytext'];
		} else {
			print '<p class="uw-preview-empty">' . _t('No content added yet.') . '</p>';
		}
		?>
		</div>
	</article>
</div>
