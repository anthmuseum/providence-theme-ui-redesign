<script type="text/javascript">
	jQuery(document).ready(function() {
		caResizeSideNav();
		jQuery("#leftNav").on("click", caResizeSideNav);
		jQuery(window).on("resize", caResizeSideNav);

		jQuery("#caMobileSidebarToggle").on("click", function() {
			var $nav = jQuery("#leftNav");
			var isOpen = $nav.toggleClass("is-open").hasClass("is-open");
			jQuery("#caSidebarBackdrop").toggleClass("is-open", isOpen);
			jQuery(this).attr("aria-expanded", isOpen ? "true" : "false");
		});
		jQuery("#caSidebarBackdrop").on("click", function() {
			jQuery("#leftNav").removeClass("is-open");
			jQuery(this).removeClass("is-open");
			jQuery("#caMobileSidebarToggle").attr("aria-expanded", "false");
		});
		jQuery(document).on("keydown", function(e) {
			if (e.key === "Escape" && jQuery("#leftNav").hasClass("is-open")) {
				jQuery("#leftNav").removeClass("is-open");
				jQuery("#caSidebarBackdrop").removeClass("is-open");
				jQuery("#caMobileSidebarToggle").attr("aria-expanded", "false").focus();
			}
		});
	});
	function caResizeSideNav() {
		// Let CSS handle fluid height on tablet/mobile breakpoints
		if (window.matchMedia && window.matchMedia("(max-width: 768px)").matches) {
			jQuery("#leftNavSidebar").css("height", "auto");
			return;
		}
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
<div id="caSidebarBackdrop" class="ca-sidebar-backdrop" aria-hidden="true"></div>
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
	if(!in_array($this->request->getController(), array("Dashboard", "Auth"))){
?>
<button type="button" id="caMobileSidebarToggle" class="ca-mobile-sidebar-toggle" aria-expanded="false" aria-controls="leftNav">
	<span aria-hidden="true">&#9776;</span> <?php _p('Sidebar / Tools'); ?>
</button>
<?php
	}
?>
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
?>
<nav id="caEditorScreenTabs" class="ca-editor-screen-tabs" aria-label="<?php _p('Editor screens'); ?>">
	<?= $vs_sidebar_nav; ?>
</nav>
<?php
	}
