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

	});
	</script>
	<?= AssetLoadManager::getLoadHTML($this->request, ['outputTarget' => 'footer']); ?>
	</body>
</html>
