<?php
/* ----------------------------------------------------------------------
 * themes/ui-redesign/views/pageFormat/pageHeader.php :
 * Modernized HTML5 header with skip link and theme CSS tokens.
 * ----------------------------------------------------------------------
 */
if(!($window_title = trim(MetaTagManager::getWindowTitle()))) {
	$breadcrumb = $this->getVar('nav')->getDestinationAsBreadCrumbTrail();
	if (is_array($breadcrumb) && sizeof($breadcrumb)) {
		$window_title = array_pop($breadcrumb);
	}
}
$window_title = strip_tags($window_title);
?>
<!DOCTYPE html>
<html lang="en">
	<head>
		<meta http-equiv="X-UA-Compatible" content="IE=edge" />
		<meta charset="utf-8" />
		<meta name="viewport" content="width=device-width, initial-scale=1.0" />

		<title><?= $this->appconfig->get("window_title").($window_title ? " : {$window_title}" : ''); ?></title>

		<script type="text/javascript">window.caBasePath = '<?= $this->request->getBaseUrlPath(); ?>';</script>
<?php
	print AssetLoadManager::getLoadHTML($this->request, ['outputTarget' => 'header']);
	print MetaTagManager::getHTML();

	print "<link rel='preconnect' href='https://fonts.googleapis.com' />\n";
	print "<link rel='preconnect' href='https://fonts.gstatic.com' crossorigin />\n";
	print "<link rel='stylesheet' href='https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400..700;1,400..700&family=Jost:ital,wght@0,300..700;1,300..700&display=swap' />\n";

	if ($tokens_css_url_path = $this->request->getUrlPathForThemeFile("css/tokens.css")) {
		$tokens_ver = ($p = $this->request->getDirectoryPathForThemeFile("css/tokens.css")) ? @filemtime($p) : time();
		print "<link rel='stylesheet' href='{$tokens_css_url_path}?v={$tokens_ver}' type='text/css' media='screen' />\n";
	}
	if ($local_css_url_path = $this->request->getUrlPathForThemeFile("css/local.css")) {
		$local_ver = ($p = $this->request->getDirectoryPathForThemeFile("css/local.css")) ? @filemtime($p) : time();
		print "<link rel='stylesheet' href='{$local_css_url_path}?v={$local_ver}' type='text/css' media='screen' />\n";
	}
?>
		<script type="text/javascript">
			// initialise plugins
			jQuery(document).ready(function() {
				jQuery('#navWrapper > ul.sf-menu').superfish(
					{
						delay: 350,
						speed: 150,
						disableHI: true,
						animation: { opacity: 'show' }
					}
				);
			});

			// initialize CA Utils
			caUI.initUtils({unsavedChangesWarningMessage: '<?php _p('You have made changes in this form that you have not yet saved. If you navigate away from this form you will lose your unsaved changes.'); ?>'});

			var caPromptManager = caUI.initPromptManager();
			let providenceUIApps = {};
		</script>
	</head>
	<body id="providenceApp">
		<a class="ca-skip-link" href="#mainContent<?php print (in_array($this->request->getController(), array("Dashboard", "Auth"))) ? "Full" : ""; ?>"><?php _p('Skip to main content'); ?></a>
		<div class="ca-page-shell">
