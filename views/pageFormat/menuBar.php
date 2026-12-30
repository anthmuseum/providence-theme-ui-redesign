<?php
/* ----------------------------------------------------------------------
 * themes/ui-redesign/views/pageFormat/menuBar.php :
 * Responsive top navigation bar without inline colour overrides.
 * ----------------------------------------------------------------------
 */
?>
<header id="topNavContainer">
	<nav id="topNav" aria-label="<?php _p('Primary navigation'); ?>">
		<div class="roundedNav">
			<div id="logo" onclick="document.location='<?= $this->request->getBaseUrlPath().'/'; ?>';"><img src="<?= $this->request->getUrlPathForThemeFile('graphics/logos/uw-logo-horiz-rgb-black.png'); ?>" alt="<?php _p('The University of Winnipeg'); ?>" /></div>
<?php
		if ($this->request->isLoggedIn()) {
?>
			<button type="button" class="ca-mobile-nav-toggle" id="caMobileNavToggle" aria-expanded="false" aria-controls="navWrapper" aria-label="<?php _p('Toggle navigation menu'); ?>">
				<span aria-hidden="true">&#9776;</span> <?php _p('Menu'); ?>
			</button>
<?php
		}
?>
			<div id="navWrapper">
<?php
		if ($this->request->isLoggedIn()) {
			if ($this->request->user->canDoAction('can_quicksearch')) {
?>
				<div class="sf-menu sf-menu-search" role="search">
					<!-- Quick search -->
<?php
						if ($target_table = $this->request->config->get('one_table_search')) {
							print caFormTag($this->request, 'Index', 'caQuickSearchForm', 'find/'.$target_table, 'post', 'multipart/form-data', '_top', array('noCSRFToken' => true, 'disableUnsavedChangesWarning' => true));
						} else {
							print caFormTag($this->request, 'Index', 'caQuickSearchForm', 'find/QuickSearch', 'post', 'multipart/form-data', '_top', array('noCSRFToken' => true, 'disableUnsavedChangesWarning' => true));
						}

						if ($this->request->isLoggedIn() && ($this->request->user->getPreference('clear_quicksearch') == 'auto_clear')) {
?>
						<input type="text" name="search" length="15" id="caQuickSearchFormText" placeholder="<?php _p('Search...'); ?>" aria-label="<?php _p('Quick search'); ?>" value="<?= htmlspecialchars(Session::getVar('quick_search_last_search'), ENT_QUOTES | ENT_HTML5, 'UTF-8'); ?>" onfocus="this.value='';"/>
<?php
						} else {
?>
						<input type="text" name="search" length="15" id="caQuickSearchFormText" placeholder="<?php _p('Search...'); ?>" aria-label="<?php _p('Quick search'); ?>" value="<?= htmlspecialchars(Session::getVar('quick_search_last_search'), ENT_QUOTES | ENT_HTML5, 'UTF-8'); ?>"/>
<?php
						}
						print caFormSubmitLink($this->request, caNavIcon(__CA_NAV_ICON_SEARCH__, 1, array('style' => 'color: inherit;')), 'caQuickSearchFormSubmit', 'caQuickSearchForm', null, ['aria-label' => _t('Perform a quick search')]);
?>
					</form>
				</div>
<?php
			}
?>
				<ul class="sf-menu">
					<?= $this->getVar('nav')->getHTMLMenuBar('menuBar', $this->request); ?>
				</ul>
<?php
		}
?>
			</div><!-- END navWrapper -->
		</div><!-- END roundedNav -->
	</nav><!-- END topNav -->
</header><!-- END topNavContainer -->
<script type="text/javascript">
	jQuery(document).ready(function() {
		jQuery('#caMobileNavToggle').on('click', function() {
			var $wrapper = jQuery('#navWrapper');
			var isOpen = $wrapper.toggleClass('is-open').hasClass('is-open');
			jQuery(this).attr('aria-expanded', isOpen ? 'true' : 'false');
			if (!isOpen) {
				$wrapper.find('li.is-submenu-open').removeClass('is-submenu-open sfHover');
			}
		});

		// Toggle submenus on tap (mobile) and when clicking "#" parent items (desktop).
		// Scoped to #navWrapper > ul.sf-menu because AppNavigation::_genSubMenu() reuses class="sf-menu" on nested <ul>s.
		var $topMenu = jQuery('#navWrapper > ul.sf-menu');
		$topMenu.on('click', 'li > a', function(e) {
			var $link = jQuery(this);
			var $li = $link.parent('li');
			var $submenu = $li.children('ul');
			var hasSubmenu = $submenu.length && $submenu.children('li').length > 0;
			var isMobile = window.matchMedia && window.matchMedia('(max-width: 768px)').matches;
			var isHashLink = ($link.attr('href') || '').trim() === '#';

			if (hasSubmenu && (isMobile || isHashLink)) {
				e.preventDefault();
				e.stopPropagation();
				var willOpen = !$li.hasClass('is-submenu-open');
				$li.siblings('li.is-submenu-open').removeClass('is-submenu-open sfHover').find('li.is-submenu-open').removeClass('is-submenu-open sfHover');
				$li.toggleClass('is-submenu-open', willOpen);
				$li.toggleClass('sfHover', willOpen);
				if (isMobile) {
					$submenu.stop(true, true).removeAttr('style');
				}
			}
		});

		jQuery(document).on('click', function(e) {
			if (!jQuery(e.target).closest('#navWrapper > ul.sf-menu').length) {
				$topMenu.find('li.is-submenu-open').removeClass('is-submenu-open sfHover');
			}
		});

		jQuery(document).on('keydown', function(e) {
			if (e.key === 'Escape') {
				$topMenu.find('li.is-submenu-open').removeClass('is-submenu-open sfHover');
			}
		});
	});
</script>
<div id="main" class="width">
