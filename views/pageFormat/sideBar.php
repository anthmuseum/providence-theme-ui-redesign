<script type="text/javascript">
	jQuery(document).ready(function() {
		caResizeSideNav();
		jQuery("#leftNav").on("click", caResizeSideNav);
		jQuery(window).on("resize", caResizeSideNav);
	});
	function caResizeSideNav() {
		jQuery("#leftNavSidebar").css("height", "auto");
	}
</script>
<?php
	# --- when viewing dashboard have content area of page extend full width - do not show left nav column
	$is_editor = (bool) preg_match('!^editor/!', $this->request->getModulePath());
	$vs_sidebar_nav = '';
	if ($this->request->isLoggedIn()) {
		$vs_sidebar_nav = $this->getVar('nav')->getHTMLSideNav('sidebar', ['hideDisabled' => !$is_editor]);
	}
	if(!in_array($this->request->getController(), array("Dashboard", "Auth"))){
?>
<div>
<aside id="leftNav" aria-label="<?php _p('Section navigation and inspector'); ?>">
<?php
	if ($this->request->isLoggedIn()) {
		if ($vs_widgets = $this->getVar('nav')->getHTMLWidgets()) {
			if ($is_editor && strpos($vs_widgets, 'inspectorInfoRepScroller') !== false) {
				// Upgrade inspector preview170 thumbnails to `medium` (400px bounding box)
				// so the full-width sidebar image stays sharp without touching core files.
				$vs_widgets = preg_replace_callback(
					"/(\{url:'[^']*_preview170\.[^']*',\s*width:\s*\d+,\s*height:\s*\d+)(.*?representation_id\/(\d+))/s",
					function($m) {
						$rep_id = (int)$m[3];
						if ($rep_id > 0) {
							$t_rep = new ca_object_representations($rep_id);
							if ($t_rep->getPrimaryKey()) {
								$medium_url = $t_rep->getMediaUrl('media', 'medium');
								$medium_info = $t_rep->getMediaInfo('media', 'medium');
								$mw = (int)($medium_info['WIDTH'] ?? 0);
								$mh = (int)($medium_info['HEIGHT'] ?? 0);
								if ($medium_url && $mw > 0 && $mh > 0) {
									return "{url:'{$medium_url}', width: {$mw}, height: {$mh}".$m[2];
								}
							}
						}
						return $m[0];
					},
					$vs_widgets
				);
				$vs_widgets = str_replace(
					'containerWidth: 170, containerHeight: 170,',
					'containerWidth: Math.max(170, Math.floor(jQuery("#inspectorMedia").width() || 374)), containerHeight: Math.max(170, Math.floor(jQuery("#inspectorMedia").width() || 374)), noHorizCentering: true, noVertCentering: true,',
					$vs_widgets
				);
			}
			print "<div id='widgets'>{$vs_widgets}</div><!-- end widgets -->";
		}
		if (!$is_editor) {
			print "<div id='leftNavSidebar'>{$vs_sidebar_nav}<div class='editorBottomPadding'><!-- empty --></div></div>";
		}
	}
?>
</aside><!-- end leftNav -->
</div>
<?php
	}
?>
<main id="mainContent<?= (in_array($this->request->getController(), array("Dashboard", "Auth"))) ? "Full" : ""; ?>">
<?php
	if ($this->request->isLoggedIn() && ($this->request->user->getPreference('ui_show_breadcrumbs') == 1)) {
		if (trim($vs_trail = join('<img src="'.$this->request->getUrlPathForThemeFile('graphics/arrows/breadcrumb.png') .'" alt="">', $va_breadcrumb = $this->getVar('nav')->getDestinationAsBreadCrumbTrail()))) {
?>
<nav class='navBreadCrumbContainer' aria-label="<?php _p('Breadcrumb'); ?>">
	<div class='navBreadCrumbs'>
<?php
	$count = count($va_breadcrumb);
	$i=1;
	print '<div class="crumb"><div class="crumbtext navBreadCrumbLabel">'._t('Current location').'</div><img src="'.$this->request->getUrlPathForThemeFile('graphics/arrows/breadcrumbloc.png') .'" width="16" height="19" border="0" alt=""></div>';
	foreach ($va_breadcrumb as $crumb) {
		if ($i == $count) {
			print '<div class="lastcrumb"><div class="crumbtext" aria-current="page">'.caUcFirstUTF8Safe($crumb).'</div><img src="'.$this->request->getUrlPathForThemeFile('graphics/arrows/breadcrumb.png') .'" width="16" height="19" border="0" alt=""></div>';
		} else {
			print '<div class="crumb"><div class="crumbtext">'.caUcFirstUTF8Safe($crumb).'</div><img src="'.$this->request->getUrlPathForThemeFile('graphics/arrows/breadcrumb.png') .'" width="16" height="19" border="0" alt=""></div>';
			$i++;
		}
	}
	if (substr($this->request->getModulePath(), 0, 7) == 'editor/') {
		print "<div class='expandCollapse'>";
		print "<div style='padding: 5px; text-align: center;'><a href='#' id='expandAll' aria-label='"._t('Expand all metadata elements')."' onclick='caBundleVisibilityManager.open(); return false;' style='margin-right: 5px;'>".caNavIcon(__CA_NAV_ICON_DOWN__, '12px')."</a> ";
		print "<a href='#' id='collapseAll' aria-label='"._t('Collapse all metadata elements')."' onclick='caBundleVisibilityManager.close(); return false;'>".caNavIcon(__CA_NAV_ICON_UP__, '12px')."</a></div>";
		print "</div><!-- end expandCollapse-->";

			TooltipManager::add('#expandAll', _t("Expand all metadata elements"));
			TooltipManager::add('#collapseAll', _t("Collapse all metadata elements"));
	}
?>
	</div><!-- end navBreadCrumbContainer -->
</nav><!-- end navBreadCrumbContainer -->
<?php
		}
	}
	if ($is_editor && $this->request->isLoggedIn() && trim($vs_sidebar_nav)) {
		// Unified 3-tab editor menu across all breakpoints: Edit (dropdown of form screens), Summary, Log
		$edit_items = [];
		$summary_link = '';
		$log_link = '';
		$edit_is_active = false;
		$summary_is_active = false;
		$log_is_active = false;

		$add_tab_anchor = function(string $html): string {
			return preg_replace_callback(
				'/(href\s*=\s*["\'])([^"\'#]+)(["\'])/i',
				function($m) {
					return $m[1].$m[2].'#caEditorScreenTabs'.$m[3];
				},
				$html
			);
		};

		if (preg_match_all('/<h2[^>]*>(.*?)<\/h2>/si', $vs_sidebar_nav, $tab_matches)) {
			foreach ($tab_matches[1] as $inner_html) {
				$inner_html = trim($inner_html);
				if (!$inner_html) { continue; }
				$inner_html = $add_tab_anchor($inner_html);
				$is_selected = (bool) preg_match('/class\s*=\s*["\'][^"\']*\bsf-menu-selected\b[^"\']*["\']/i', $inner_html);
				$is_summary = (bool) preg_match('/id\s*=\s*["\']nav_summary["\']/i', $inner_html)
					|| (bool) preg_match('/href\s*=\s*["\'][^"\']*\/Summary(?:\/|["\'])/i', $inner_html);
				$is_log = (bool) preg_match('/id\s*=\s*["\']nav_log["\']/i', $inner_html)
					|| (bool) preg_match('/href\s*=\s*["\'][^"\']*\/Log(?:\/|["\'])/i', $inner_html);

				if ($is_summary) {
					$summary_link = $inner_html;
					$summary_is_active = $is_selected;
				} elseif ($is_log) {
					$log_link = $inner_html;
					$log_is_active = $is_selected;
				} else {
					$edit_items[] = $inner_html;
					if ($is_selected) {
						$edit_is_active = true;
					}
				}
			}
		}

		if (count($edit_items) || $summary_link || $log_link) {
?>
<nav id="caEditorScreenTabs" class="ca-editor-screen-tabs" aria-label="<?php _p('Editor navigation'); ?>">
	<div class="ca-editor-tabs-bar">
		<button type="button" class="ca-editor-tab-btn ca-editor-edit-toggle<?= $edit_is_active ? ' is-active' : ''; ?>" aria-expanded="false" aria-controls="caEditorEditMenu">
			<?php _p('Edit'); ?> <span class="ca-editor-tab-caret" aria-hidden="true">&#9662;</span>
		</button>
<?php if ($summary_link) { ?>
		<div class="ca-editor-tab-item<?= $summary_is_active ? ' is-active' : ''; ?>"><?= $summary_link; ?></div>
<?php } ?>
<?php if ($log_link) { ?>
		<div class="ca-editor-tab-item<?= $log_is_active ? ' is-active' : ''; ?>"><?= $log_link; ?></div>
<?php } ?>
	</div>
	<ul id="caEditorEditMenu" class="ca-editor-edit-menu" hidden>
<?php foreach ($edit_items as $item_html) { ?>
		<li><?= $item_html; ?></li>
<?php } ?>
	</ul>
</nav>
<script type="text/javascript">
	jQuery(document).ready(function() {
		var $btn = jQuery('#caEditorScreenTabs .ca-editor-edit-toggle');
		var $menu = jQuery('#caEditorEditMenu');
		if (!$btn.length || !$menu.length) { return; }

		$btn.on('click', function(e) {
			e.stopPropagation();
			var willOpen = $menu.prop('hidden');
			$menu.prop('hidden', !willOpen);
			$btn.attr('aria-expanded', willOpen ? 'true' : 'false');
		});

		jQuery(document).on('click', function(e) {
			if (!jQuery(e.target).closest('#caEditorScreenTabs').length && !$menu.prop('hidden')) {
				$menu.prop('hidden', true);
				$btn.attr('aria-expanded', 'false');
			}
		});

		jQuery(document).on('keydown', function(e) {
			if (e.key === 'Escape' && !$menu.prop('hidden')) {
				$menu.prop('hidden', true);
				$btn.attr('aria-expanded', 'false').focus();
			}
		});

		// Keep inspector slideshow offset synced to the exact container width so no sliver of adjacent images peeks in
		var caSyncInspectorScroller = function() {
			var viewer = document.getElementById('inspectorInfoRepScrollingViewerContainer');
			if (!viewer || typeof inspectorInfoRepScroller === 'undefined' || !inspectorInfoRepScroller) { return; }
			var w = viewer.getBoundingClientRect().width;
			if (w > 0) {
				inspectorInfoRepScroller.containerWidth = w;
				var idx = (typeof inspectorInfoRepScroller.getCurrentIndex === 'function') ? inspectorInfoRepScroller.getCurrentIndex() : 0;
				jQuery('#inspectorInfoRepScrollingViewerImageContainer').stop(true, true).css('left', (-idx * w) + 'px');
			}
		};
		caSyncInspectorScroller();
		setTimeout(caSyncInspectorScroller, 50);
		jQuery(window).on('resize', caSyncInspectorScroller);
	});
</script>
<?php
		}
	}
