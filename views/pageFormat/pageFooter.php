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
	});
	</script>
	<?= AssetLoadManager::getLoadHTML($this->request, ['outputTarget' => 'footer']); ?>
	</body>
</html>
