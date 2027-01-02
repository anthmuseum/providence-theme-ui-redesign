<?php
/* ----------------------------------------------------------------------
 * themes/ui-redesign/views/pageFormat/pageFooter.php :
 * Clean semantic footer without inline colour overrides.
 * ----------------------------------------------------------------------
 */
?>
					<div style="clear:both;"><!-- EMPTY --></div>
				</main><!-- end mainContent -->
				<div style="clear:both;"><!-- EMPTY --></div>
			</div><!-- end main -->
		<footer id="footerContainer">
			<div id="footer"><div style="position: relative;">
<?php
				if ($this->request->isLoggedIn()) {
					print _p("User").': '.$this->request->user->getName();
					if($this->request->user->canDoAction('can_set_preferences')) {
						print ' &gt; '.caNavLink($this->request, _t('Preferences'), '', 'system', 'Preferences', 'EditUIPrefs');
					}
					print ' &gt; '.caNavLink($this->request, _t('Logout'), '', 'system', 'auth', 'logout');
				} else {
					print caNavLink($this->request, _t('Login'), '', 'system', 'auth', 'login');
				}
?>
				&nbsp;&nbsp;|&nbsp;&nbsp; &copy; 2026 Whirl-i-Gig, <a href="http://www.collectiveaccess.org" target="_blank" rel="noopener noreferrer">CollectiveAccess</a> <?php _p("is a trademark of"); ?> <a href="http://www.whirl-i-gig.com" target="_blank" rel="noopener noreferrer">Whirl-i-Gig</a>
				[<?= Session::elapsedTime(4).'s'; ?>/<?= caGetMemoryUsage(); ?>]
			</div></div><!-- end footer -->
		</footer><!-- end footerContainer -->
		</div><!-- end ca-page-shell -->

		<script type="text/javascript">
			jQuery(document).ready(function() {
				if (window.matchMedia && !window.matchMedia("(max-width: 768px)").matches) {
					jQuery('#mainContent').css('min-height', Math.max(480, window.innerHeight - 160) + 'px');
				}
			});
		</script>
<?php
	print TooltipManager::getLoadHTML();
	print FooterManager::getLoadHTML();
?>

	<!-- Overlay for media display triggered from left sidenav widget or quicklook -->
	<div id="caMediaPanel" class="caMediaPanel">
		<div id="caMediaPanelContentArea"></div>
	</div>

	<!-- Overlay for search/browse results-based editing -->
	<div id="caResultsEditorPanel" class="caResultsEditorPanel">
		<div id="caResultsEditorPanelContentArea"></div>
	</div>

	<div id="editorFieldList">
		<div id="editorFieldListHeader"><?= _t('Form table of contents'); ?></div>
		<div id="editorFieldListContentArea"></div>
	</div>

	<div id="caHierarchyOverviewPanel">
		<div id="caHierarchyOverviewClose" class="close"> </div>
		<div id="caHierarchyOverviewHeader"><?= _t('Browse hierarchy'); ?></div>
		<div id="caHierarchyOverviewContentArea"></div>
	</div>
	<div id='caTempExportForm' style='display:none;'></div>

	<script type="text/javascript">
	var caMediaPanel, caResultsEditorPanel, caEditorFieldList, caHierarchyOverviewPanel;
	jQuery(document).ready(function() {
		if (caUI.initPanel) {
			caMediaPanel = caUI.initPanel({
				panelID: 'caMediaPanel',
				panelContentID: 'caMediaPanelContentArea',
				exposeBackgroundColor: '#000000',
				exposeBackgroundOpacity: 0.7,
				panelTransitionSpeed: 400,
				closeButtonSelector: '#caMediaPanelContentArea .close',
				onOpenCallback: function() {
					jQuery('#topNavContainer').hide(250);
				},
				onCloseCallback: function() {
					jQuery('#topNavContainer').show(250);
				}
			});

			caResultsEditorPanel = caUI.initPanel({
				panelID: 'caResultsEditorPanel',
				panelContentID: 'caResultsEditorPanelContentArea',
				exposeBackgroundColor: '#000000',
				exposeBackgroundOpacity: 0.7,
				panelTransitionSpeed: 100,
				closeButtonSelector: '#caResultsEditorPanelContentArea .close',
				onOpenCallback: function() {
					jQuery('#topNavContainer').hide(250);
				},
				onCloseCallback: function() {
					jQuery('#topNavContainer').show(250);
				},
				closeOnEsc: false
			});

			caEditorFieldList = caUI.initPanel({
				panelID: 'editorFieldList',
				panelContentID: 'editorFieldListContentArea',
				exposeBackgroundColor: '#000000',
				exposeBackgroundOpacity: 0.7,
				panelTransitionSpeed: 200,
				closeButtonSelector: '#editorFieldListContentArea .close',
				center: true
			});

			caHierarchyOverviewPanel = caUI.initPanel({
				panelID: 'caHierarchyOverviewPanel',
				panelContentID: 'caHierarchyOverviewContentArea',
				exposeBackgroundColor: '#000000',
				exposeBackgroundOpacity: 0.7,
				panelTransitionSpeed: 200,
				closeButtonSelector: '#caHierarchyOverviewContentArea .close',
				center: true
			});
		}

		// Show "more" navigation button?
		if ((jQuery('#leftNav').height() > 0) && (jQuery('#leftNav').height() - jQuery('#widgets').height()) < (jQuery('#leftNav #leftNavSidebar').height() + 50)) {
			jQuery('#caSideNavMoreToggle').show();
		} else {
			jQuery('#caSideNavMoreToggle').hide();
		}

		jQuery('.caEditorFormNotifications').on('click', function(e) {
			introJs().start();
			e.stopPropagation();
			return false;
		});

		jQuery('a.developerBundleCode').on('click', function(e) {
			let code = jQuery(this).data('code');
			if(!code) { code = jQuery(this).text(); }
			caUI.utils.copyToClipboard(code, <?= json_encode(_t('Copied code to clipboard')); ?>, { header: <?= json_encode(_t('Developer tools')); ?>, life: 1000, openDuration: 'fast', closeDuration: 'fast' });
			e.preventDefault();
		});

		// Render editor field tooltips as inline Bootstrap-style help text below each field
		// instead of hover popups (runs after TooltipManager initializes).
		setTimeout(function() {
			jQuery('#mainContent form[id$="EditorForm"] div.bundleLabel span.formLabelText[title]').each(function() {
				var $label = jQuery(this);
				var raw = $label.attr('title') || '';
				if (!raw) { return; }
				var $tmp = jQuery('<div>').html(raw);
				$tmp.find('.tooltipHead').remove();
				var helpHtml = jQuery.trim($tmp.html());
				if (helpHtml) {
					var $bundle = $label.closest('div.bundleLabel');
					if (!$bundle.find('.ca-field-help').length) {
						var $help = jQuery('<div class="ca-field-help"></div>').html(helpHtml);
						var $addBtn = $bundle.find('div.bundleContainer > .caAddItemButton, div.bundleContainer > .caAddLabelButton').first();
						if ($addBtn.length) {
							$help.insertBefore($addBtn);
						} else {
							$help.appendTo($bundle);
						}
					}
				}
				if ($label.data('ui-tooltip')) {
					$label.tooltip('destroy');
				}
				$label.removeAttr('title');
			});
		}, 0);

		// Disable bundle collapsing across all editors in this theme (toggle buttons
		// and previews are hidden in local.css, so every bundle must stay open).
		if (window.caBundleVisibilityManager) {
			if (typeof window.caBundleVisibilityManager.open === 'function') {
				window.caBundleVisibilityManager.open();
			}
			window.caBundleVisibilityManager.close = function() { return false; };
			window.caBundleVisibilityManager.setAll = function() {
				if (typeof this.open === 'function') {
					this.open();
				}
			};
			if (typeof window.caBundleVisibilityManager.registerBundle === 'function') {
				var origRegisterBundle = window.caBundleVisibilityManager.registerBundle;
				window.caBundleVisibilityManager.registerBundle = function(id) {
					return origRegisterBundle.call(this, id, 'open');
				};
			}
		}

		// Auto-expand and shrink textareas to fit their content without scrollbars.
		// Uses native CSS `field-sizing: content` where supported, with a JS fallback
		// for browsers without support (e.g. Firefox).
		if (!(window.CSS && CSS.supports && CSS.supports('field-sizing', 'content'))) {
			var caAutoResizeTextarea = function(el) {
				if (!el || el.tagName !== 'TEXTAREA' || el.offsetParent === null) { return; }
				var prevScrollTop = window.pageYOffset || document.documentElement.scrollTop;
				el.style.setProperty('height', 'auto', 'important');
				var borderOffset = (el.offsetHeight - el.clientHeight) || 0;
				if (el.scrollHeight > 0) {
					el.style.setProperty('height', (el.scrollHeight + borderOffset) + 'px', 'important');
				}
				window.scrollTo(window.pageXOffset || document.documentElement.scrollLeft, prevScrollTop);
			};

			var caResizeAllTextareas = function() {
				jQuery('#mainContent textarea').each(function() {
					caAutoResizeTextarea(this);
				});
			};

			caResizeAllTextareas();
			setTimeout(caResizeAllTextareas, 100);

			jQuery(document).on('input change focus', '#mainContent textarea', function() {
				caAutoResizeTextarea(this);
			});

			var caResizeTimer;
			jQuery(window).on('resize', function() {
				clearTimeout(caResizeTimer);
				caResizeTimer = setTimeout(caResizeAllTextareas, 100);
			});
		}

		// Hide "Add ..." buttons in editor bundles until at least one value is entered
		// (or already present in saved data).
		var caEditorFormSelector = '#mainContent form[id$="EditorForm"]';
		if (jQuery(caEditorFormSelector).length) {
			var caBundleHasValue = function($container) {
				var hasValue = false;

				// Existing saved relationships / items
				if ($container.find('.roundedRel, .caRelatedItem').length > 0) {
					return true;
				}

				// Visible text-like inputs and textareas
				var $textFields = $container.find('input[type="text"], input[type="number"], input[type="email"], input[type="url"], input[type="search"], input[type="password"], input:not([type]), textarea')
					.not('.caAddItemButton *, .caAddLabelButton *');
				$textFields.each(function() {
					var val = jQuery(this).val();
					if (typeof val === 'string' && jQuery.trim(val).length > 0) {
						hasValue = true;
						return false;
					}
				});
				if (hasValue) { return true; }

				// Rich-text editors (Quill.js & CKEditor 5)
				var $richEditors = $container.find('.ql-editor, .ck-editor__editable');
				$richEditors.each(function() {
					if (jQuery.trim(jQuery(this).text()).length > 0) {
						hasValue = true;
						return false;
					}
				});
				if (hasValue) { return true; }

				// Checkboxes and radio buttons
				if ($container.find('input[type="checkbox"]:checked, input[type="radio"]:checked').length > 0) {
					return true;
				}

				// File inputs
				$container.find('input[type="file"]').each(function() {
					if (this.files && this.files.length > 0) {
						hasValue = true;
						return false;
					}
				});
				if (hasValue) { return true; }

				// Only check <select> values when the bundle has no text/rich-text inputs
				// (avoids default sub-element dropdowns like Units/Type/Locale triggering Add)
				if ($textFields.length === 0 && $richEditors.length === 0) {
					$container.find('select').not('.editorBundleSortControl select, .editorBundlePrintControl select').each(function() {
						var val = jQuery(this).val();
						if (val !== null && val !== undefined && jQuery.trim(String(val)).length > 0) {
							hasValue = true;
							return false;
						}
					});
				}

				return hasValue;
			};

			var caUpdateAddButton = function($container) {
				var $addBtn = $container.children('.caAddItemButton, .caAddLabelButton');
				if (!$addBtn.length) { return; }
				// Never hide the Add button when no form rows are currently rendered
				// (e.g. bundles with showEmptyFormsOnLoad: 0 such as User/Group access).
				var $list = $container.find('.caItemList, .caLabelList');
				var hasVisibleRows = $list.length > 0 && $list.children(':visible').length > 0;
				if (!hasVisibleRows) {
					$addBtn.removeClass('ca-add-hidden');
					return;
				}
				$addBtn.toggleClass('ca-add-hidden', !caBundleHasValue($container));
			};

			var caUpdateAllAddButtons = function() {
				jQuery(caEditorFormSelector + ' div.bundleContainer').each(function() {
					caUpdateAddButton(jQuery(this));
				});
			};

			caUpdateAllAddButtons();
			setTimeout(caUpdateAllAddButtons, 150);

			jQuery(document).on('input change keyup', caEditorFormSelector + ' div.bundleContainer', function() {
				caUpdateAddButton(jQuery(this));
			});

			jQuery(document).on('click', caEditorFormSelector + ' .caAddItemButton, ' + caEditorFormSelector + ' .caAddLabelButton, ' + caEditorFormSelector + ' .caDeleteItemButton, ' + caEditorFormSelector + ' .caDeleteLabelButton', function() {
				var $container = jQuery(this).closest('div.bundleContainer');
				setTimeout(function() {
					caUpdateAddButton($container);
				}, 50);
			});
		}
	});
	</script>
	<?= AssetLoadManager::getLoadHTML($this->request, ['outputTarget' => 'footer']); ?>
	</body>
</html>
