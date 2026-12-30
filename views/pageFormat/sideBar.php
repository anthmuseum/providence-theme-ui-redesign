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
	$module_path = (string) $this->request->getModulePath();
	$controller = (string) $this->request->getController();
	$action = (string) $this->request->getAction();
	$is_auth_workflow = (
		in_array($controller, array("Dashboard", "Auth", "Verify"), true)
		|| ($module_path === 'system' && $controller === 'Preferences' && in_array($action, array('EditMFAPrefs', 'MFABeginSetup', 'MFAConfirmSetup', 'MFARegenerateCodes'), true))
	);
	$is_full_width_controller = $is_auth_workflow;
	$is_editor = (bool) preg_match('!^editor/!', $module_path);
	$is_find = ($module_path === 'find' || (bool) preg_match('!^find/!', $module_path));
	$is_admin_system_config = (
		($module_path === 'administrate/setup' && in_array($controller, array('Interfaces', 'Elements', 'RelationshipTypes', 'Locales', 'ConfigurationCheck', 'DataDictionary'), true))
		|| $module_path === 'administrate/maintenance'
	);

	$vs_sidebar_nav = '';
	$vs_widgets = '';
	if ($this->request->isLoggedIn()) {
		$vs_sidebar_nav = (string) $this->getVar('nav')->getHTMLSideNav('sidebar', ['hideDisabled' => !$is_editor]);
		if (!$is_full_width_controller) {
			$vs_widgets = (string) $this->getVar('nav')->getHTMLWidgets();
		}
	}

	// Move sidebar navigation into top tabs on every module that emits sidebar links
	$has_top_tabs = ($this->request->isLoggedIn() && !$is_full_width_controller && trim($vs_sidebar_nav) !== '');
	$show_left_nav = (!$is_full_width_controller && trim($vs_widgets) !== '');

	if ($show_left_nav) {
?>
<div>
<aside id="leftNav" aria-label="<?php _p('Section overview and tools'); ?>">
<?php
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
?>
</aside><!-- end leftNav -->
</div>
<?php
	}
?>
<main id="mainContent<?= (!$show_left_nav) ? "Full" : ""; ?>">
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
	if ($has_top_tabs) {
		$add_tab_anchor = function(string $html): string {
			return preg_replace_callback(
				'/(href\s*=\s*["\'])([^"\'#]+)(["\'])/i',
				function($m) {
					return $m[1].$m[2].'#caEditorScreenTabs'.$m[3];
				},
				$html
			);
		};

		if ($is_editor) {
			// Editor 3-tab menu: Edit (dropdown of editable screens), Summary, Log
			$edit_items = [];
			$summary_link = '';
			$log_link = '';
			$edit_is_active = false;
			$summary_is_active = false;
			$log_is_active = false;

			if (preg_match_all('/<h2[^>]*>(.*?)<\/h2>/si', $vs_sidebar_nav, $tab_matches)) {
				foreach ($tab_matches[1] as $inner_html) {
					$inner_html = trim($inner_html);
					if (!$inner_html) { continue; }
					$inner_html = $add_tab_anchor($inner_html);
					$is_selected = (bool) preg_match('/class\s*=\s*["\'][^"\']*\bsf-menu-selected\b[^"\']*["\']/i', $inner_html);
					$is_disabled_selected = (bool) preg_match('/class\s*=\s*["\'][^"\']*\bsf-menu-disabled-selected\b[^"\']*["\']/i', $inner_html);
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
						if ($is_selected || $is_disabled_selected) {
							$edit_is_active = true;
						}
					}
				}
			}

			if (!$edit_is_active && !$summary_is_active && !$log_is_active && count($edit_items)) {
				$edit_is_active = true;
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
<?php
			}
		} elseif ($is_find) {
			// Find views: "Search" dropdown (Basic, Advanced, Build) + top-level "Browse" tab
			$search_items = [];
			$extra_tabs = [];
			$browse_link = '';
			$search_is_active = false;
			$browse_is_active = false;

			if (preg_match_all('/<h2[^>]*>(.*?)<\/h2>/si', $vs_sidebar_nav, $tab_matches)) {
				foreach ($tab_matches[1] as $inner_html) {
					$inner_html = trim($inner_html);
					if (!$inner_html) { continue; }
					$inner_html = $add_tab_anchor($inner_html);
					$is_selected = (bool) preg_match('/class\s*=\s*["\'][^"\']*\bsf-menu-selected\b[^"\']*["\']/i', $inner_html);
					$plain_label = trim(html_entity_decode(strip_tags($inner_html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

					$is_basic = (bool) preg_match('/id\s*=\s*["\']nav_basic_search["\']/i', $inner_html)
						|| stripos($plain_label, 'Basic search') !== false;
					$is_adv = (bool) preg_match('/id\s*=\s*["\']nav_adv_search["\']/i', $inner_html)
						|| stripos($plain_label, 'Advanced search') !== false;
					$is_builder = (bool) preg_match('/id\s*=\s*["\']nav_search_builder["\']/i', $inner_html)
						|| stripos($plain_label, 'Search builder') !== false;
					$is_browse = (bool) preg_match('/id\s*=\s*["\']nav_browse["\']/i', $inner_html)
						|| (bool) preg_match('/href\s*=\s*["\'][^"\']*\/Browse/i', $inner_html)
						|| strcasecmp($plain_label, 'Browse') === 0;

					if ($is_basic) {
						$search_items[] = preg_replace('/>([^<]+)</', '>'._t('Basic').'<', $inner_html, 1);
						if ($is_selected) { $search_is_active = true; }
					} elseif ($is_adv) {
						$search_items[] = preg_replace('/>([^<]+)</', '>'._t('Advanced').'<', $inner_html, 1);
						if ($is_selected) { $search_is_active = true; }
					} elseif ($is_builder) {
						$search_items[] = preg_replace('/>([^<]+)</', '>'._t('Build').'<', $inner_html, 1);
						if ($is_selected) { $search_is_active = true; }
					} elseif ($is_browse) {
						$browse_link = $inner_html;
						$browse_is_active = $is_selected;
					} else {
						$extra_tabs[] = ['html' => $inner_html, 'active' => $is_selected];
					}
				}
			}

			if (count($search_items) || $browse_link || count($extra_tabs)) {
?>
<nav id="caEditorScreenTabs" class="ca-editor-screen-tabs" aria-label="<?php _p('Find navigation'); ?>">
	<div class="ca-editor-tabs-bar">
<?php if (count($search_items)) { ?>
		<button type="button" class="ca-editor-tab-btn ca-editor-edit-toggle<?= $search_is_active ? ' is-active' : ''; ?>" aria-expanded="false" aria-controls="caEditorEditMenu">
			<?php _p('Search'); ?> <span class="ca-editor-tab-caret" aria-hidden="true">&#9662;</span>
		</button>
<?php } ?>
<?php if ($browse_link) { ?>
		<div class="ca-editor-tab-item<?= $browse_is_active ? ' is-active' : ''; ?>"><?= $browse_link; ?></div>
<?php } ?>
<?php foreach ($extra_tabs as $tab) { ?>
		<div class="ca-editor-tab-item<?= $tab['active'] ? ' is-active' : ''; ?>"><?= $tab['html']; ?></div>
<?php } ?>
	</div>
<?php if (count($search_items)) { ?>
	<ul id="caEditorEditMenu" class="ca-editor-edit-menu" hidden>
<?php foreach ($search_items as $item_html) { ?>
		<li><?= $item_html; ?></li>
<?php } ?>
	</ul>
<?php } ?>
</nav>
<?php
			}
		} elseif ($is_admin_system_config) {
			// Administration (Setup) tabs:
			// Catalogue settings (User interfaces, Metadata elements, Relationship types, Data dictionary)
			// | Localization | System Configuration | Maintenance (dropdown) | any others
			$catalogue_items = [];
			$catalogue_is_active = false;
			$localization_tab = null;
			$system_config_tab = null;
			$maintenance_tab = null;
			$other_tabs = [];

			if (preg_match_all('/<h2[^>]*>(.*?)<\/h2>(?:\s*<ul[^>]*>(.*?)<\/ul>)?/si', $vs_sidebar_nav, $tab_matches, PREG_SET_ORDER)) {
				foreach ($tab_matches as $idx => $match) {
					$inner_html = trim($match[1]);
					if (!$inner_html) { continue; }
					$inner_html = $add_tab_anchor($inner_html);
					$sub_html = isset($match[2]) ? trim($match[2]) : '';
					$has_sub = ($sub_html !== '');
					$sub_selected = $has_sub && (bool) preg_match('/class\s*=\s*["\'][^"\']*\bsf-menu-selected\b[^"\']*["\']/i', $sub_html);
					$is_selected = (bool) preg_match('/class\s*=\s*["\'][^"\']*\bsf-menu-selected\b[^"\']*["\']/i', $inner_html) || $sub_selected;

					$label = trim(html_entity_decode(strip_tags($inner_html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
					$label = preg_replace('/\s*[›»]\s*$/u', '', $label);

					$is_uis = (bool) preg_match('/id\s*=\s*["\']nav_editor_uis["\']/i', $inner_html)
						|| (bool) preg_match('/href\s*=\s*["\'][^"\']*\/Interfaces(?:\/|["\']|#)/i', $inner_html);
					$is_elements = (bool) preg_match('/id\s*=\s*["\']nav_metadata_elements["\']/i', $inner_html)
						|| (bool) preg_match('/href\s*=\s*["\'][^"\']*\/Elements(?:\/|["\']|#)/i', $inner_html);
					$is_rel_types = (bool) preg_match('/id\s*=\s*["\']nav_relationship_types["\']/i', $inner_html)
						|| (bool) preg_match('/href\s*=\s*["\'][^"\']*\/RelationshipTypes(?:\/|["\']|#)/i', $inner_html);
					$is_data_dict = (bool) preg_match('/id\s*=\s*["\']nav_data_dictionary["\']/i', $inner_html)
						|| (bool) preg_match('/href\s*=\s*["\'][^"\']*\/DataDictionary(?:\/|["\']|#)/i', $inner_html);
					$is_locales = (bool) preg_match('/id\s*=\s*["\']nav_locales["\']/i', $inner_html)
						|| (bool) preg_match('/href\s*=\s*["\'][^"\']*\/Locales(?:\/|["\']|#)/i', $inner_html);
					$is_config_check = (bool) preg_match('/id\s*=\s*["\']nav_configCheck["\']/i', $inner_html)
						|| (bool) preg_match('/href\s*=\s*["\'][^"\']*\/ConfigurationCheck(?:\/|["\']|#)/i', $inner_html);
					$is_maintenance = (bool) preg_match('/id\s*=\s*["\']nav_maintenance["\']/i', $inner_html)
						|| (bool) preg_match('/href\s*=\s*["\'][^"\']*\/administrate\/maintenance(?:\/|["\']|#)/i', $inner_html)
						|| strcasecmp($label, 'Maintenance') === 0;

					if ($is_uis || $is_elements || $is_rel_types || $is_data_dict) {
						$catalogue_items[] = $inner_html;
						if ($is_selected) { $catalogue_is_active = true; }
					} elseif ($is_locales) {
						$localization_tab = [
							'html' => preg_replace('/>([^<]+)</', '>'._t('Localization').'<', $inner_html, 1),
							'active' => $is_selected,
						];
					} elseif ($is_config_check) {
						$system_config_tab = [
							'html' => preg_replace('/>([^<]+)</', '>'._t('System Configuration').'<', $inner_html, 1),
							'active' => $is_selected,
						];
					} elseif ($is_maintenance) {
						$maintenance_tab = [
							'id' => 'caAdminMaintenanceMenu',
							'label' => $label ?: _t('Maintenance'),
							'html' => $inner_html,
							'sub' => $has_sub ? $add_tab_anchor($sub_html) : '',
							'active' => $is_selected,
						];
					} else {
						$other_tabs[] = [
							'id' => 'caModuleTabMenu_'.$idx,
							'label' => $label,
							'html' => $inner_html,
							'sub' => $has_sub ? $add_tab_anchor($sub_html) : '',
							'active' => $is_selected,
						];
					}
				}
			}

			if (count($catalogue_items) || $localization_tab || $system_config_tab || $maintenance_tab || count($other_tabs)) {
?>
<nav id="caEditorScreenTabs" class="ca-editor-screen-tabs ca-module-tabs" aria-label="<?php _p('Administration navigation'); ?>">
	<div class="ca-editor-tabs-bar ca-module-tabs-bar">
<?php if (count($catalogue_items)) { ?>
		<div class="ca-editor-tab-dropdown">
			<button type="button" class="ca-editor-tab-btn ca-editor-edit-toggle<?= $catalogue_is_active ? ' is-active' : ''; ?>" aria-expanded="false" aria-controls="caAdminCatalogueMenu">
				<?php _p('Catalogue settings'); ?> <span class="ca-editor-tab-caret" aria-hidden="true">&#9662;</span>
			</button>
			<ul id="caAdminCatalogueMenu" class="ca-editor-edit-menu" hidden>
<?php foreach ($catalogue_items as $item_html) { ?>
				<li><?= $item_html; ?></li>
<?php } ?>
			</ul>
		</div>
<?php } ?>
<?php if ($localization_tab) { ?>
		<div class="ca-editor-tab-item<?= $localization_tab['active'] ? ' is-active' : ''; ?>"><?= $localization_tab['html']; ?></div>
<?php } ?>
<?php if ($system_config_tab) { ?>
		<div class="ca-editor-tab-item<?= $system_config_tab['active'] ? ' is-active' : ''; ?>"><?= $system_config_tab['html']; ?></div>
<?php } ?>
<?php if ($maintenance_tab) { ?>
<?php if ($maintenance_tab['sub']) { ?>
		<div class="ca-editor-tab-dropdown">
			<button type="button" class="ca-editor-tab-btn ca-editor-edit-toggle<?= $maintenance_tab['active'] ? ' is-active' : ''; ?>" aria-expanded="false" aria-controls="<?= $maintenance_tab['id']; ?>">
				<?= htmlspecialchars($maintenance_tab['label'], ENT_QUOTES, 'UTF-8'); ?> <span class="ca-editor-tab-caret" aria-hidden="true">&#9662;</span>
			</button>
			<ul id="<?= $maintenance_tab['id']; ?>" class="ca-editor-edit-menu" hidden>
				<?= $maintenance_tab['sub']; ?>
			</ul>
		</div>
<?php } else { ?>
		<div class="ca-editor-tab-item<?= $maintenance_tab['active'] ? ' is-active' : ''; ?>"><?= $maintenance_tab['html']; ?></div>
<?php } ?>
<?php } ?>
<?php foreach ($other_tabs as $tab) { ?>
<?php if ($tab['sub']) { ?>
		<div class="ca-editor-tab-dropdown">
			<button type="button" class="ca-editor-tab-btn ca-editor-edit-toggle<?= $tab['active'] ? ' is-active' : ''; ?>" aria-expanded="false" aria-controls="<?= $tab['id']; ?>">
				<?= htmlspecialchars($tab['label'], ENT_QUOTES, 'UTF-8'); ?> <span class="ca-editor-tab-caret" aria-hidden="true">&#9662;</span>
			</button>
			<ul id="<?= $tab['id']; ?>" class="ca-editor-edit-menu" hidden>
				<?= $tab['sub']; ?>
			</ul>
		</div>
<?php } else { ?>
		<div class="ca-editor-tab-item<?= $tab['active'] ? ' is-active' : ''; ?>"><?= $tab['html']; ?></div>
<?php } ?>
<?php } ?>
	</div>
</nav>
<?php
			}
		} else {
			// All other modules (manage, batch, Tours, library, Import, etc.):
			// convert sidebar <h2> links (and optional nested <ul> submenus) to horizontal top tabs.
			$module_tabs = [];
			if (preg_match_all('/<h2[^>]*>(.*?)<\/h2>(?:\s*<ul[^>]*>(.*?)<\/ul>)?/si', $vs_sidebar_nav, $tab_matches, PREG_SET_ORDER)) {
				foreach ($tab_matches as $idx => $match) {
					$inner_html = trim($match[1]);
					if (!$inner_html) { continue; }
					$inner_html = $add_tab_anchor($inner_html);
					$sub_html = isset($match[2]) ? trim($match[2]) : '';
					$has_sub = ($sub_html !== '');
					$sub_selected = $has_sub && (bool) preg_match('/class\s*=\s*["\'][^"\']*\bsf-menu-selected\b[^"\']*["\']/i', $sub_html);
					$is_selected = (bool) preg_match('/class\s*=\s*["\'][^"\']*\bsf-menu-selected\b[^"\']*["\']/i', $inner_html) || $sub_selected;

					$label = trim(html_entity_decode(strip_tags($inner_html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
					$label = preg_replace('/\s*[›»]\s*$/u', '', $label);
					$module_tabs[] = [
						'id' => 'caModuleTabMenu_'.$idx,
						'label' => $label,
						'html' => $inner_html,
						'sub' => $has_sub ? $add_tab_anchor($sub_html) : '',
						'active' => $is_selected,
					];
				}
			}

			if (count($module_tabs)) {
?>
<nav id="caEditorScreenTabs" class="ca-editor-screen-tabs ca-module-tabs" aria-label="<?php _p('Section navigation'); ?>">
	<div class="ca-editor-tabs-bar ca-module-tabs-bar">
<?php foreach ($module_tabs as $tab) { ?>
<?php if ($tab['sub']) { ?>
		<div class="ca-editor-tab-dropdown">
			<button type="button" class="ca-editor-tab-btn ca-editor-edit-toggle<?= $tab['active'] ? ' is-active' : ''; ?>" aria-expanded="false" aria-controls="<?= $tab['id']; ?>">
				<?= htmlspecialchars($tab['label'], ENT_QUOTES, 'UTF-8'); ?> <span class="ca-editor-tab-caret" aria-hidden="true">&#9662;</span>
			</button>
			<ul id="<?= $tab['id']; ?>" class="ca-editor-edit-menu" hidden>
				<?= $tab['sub']; ?>
			</ul>
		</div>
<?php } else { ?>
		<div class="ca-editor-tab-item<?= $tab['active'] ? ' is-active' : ''; ?>"><?= $tab['html']; ?></div>
<?php } ?>
<?php } ?>
	</div>
</nav>
<?php
			}
		}
?>
<script type="text/javascript">
	jQuery(document).ready(function() {
		var $nav = jQuery('#caEditorScreenTabs');
		if (!$nav.length) { return; }

		var closeAllTabMenus = function() {
			$nav.find('.ca-editor-edit-menu').prop('hidden', true);
			$nav.find('.ca-editor-edit-toggle').attr('aria-expanded', 'false');
		};

		$nav.on('click', '.ca-editor-edit-toggle', function(e) {
			e.stopPropagation();
			var $btn = jQuery(this);
			var menuId = $btn.attr('aria-controls');
			var $menu = menuId ? jQuery('#' + menuId) : $btn.siblings('.ca-editor-edit-menu');
			if (!$menu.length) { return; }
			var willOpen = $menu.prop('hidden');
			closeAllTabMenus();
			if (willOpen) {
				$menu.prop('hidden', false);
				$btn.attr('aria-expanded', 'true');
			}
		});

		jQuery(document).on('click', function(e) {
			if (!jQuery(e.target).closest('#caEditorScreenTabs').length) {
				closeAllTabMenus();
			}
		});

		jQuery(document).on('keydown', function(e) {
			if (e.key === 'Escape') {
				var $openBtn = $nav.find('.ca-editor-edit-toggle[aria-expanded="true"]');
				if ($openBtn.length) {
					closeAllTabMenus();
					$openBtn.first().focus();
				}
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
