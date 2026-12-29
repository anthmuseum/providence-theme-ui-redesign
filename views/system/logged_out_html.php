<?php
/* ----------------------------------------------------------------------
 * themes/ui-redesign/views/system/logged_out_html.php :
 * Accessible, responsive HTML5 logged-out page matching login_html.php
 * (UWinnipeg branding, viewport meta, lang="en").
 * ----------------------------------------------------------------------
 */
  AppController::getInstance()->removeAllPlugins();
?>
<!DOCTYPE html>
<html lang="en">
	<head>
		<meta charset="utf-8" />
		<meta name="viewport" content="width=device-width, initial-scale=1.0" />
		<title><?= $this->request->config->get("app_display_name"); ?></title>

		<?= AssetLoadManager::getLoadHTML($this->request); ?>
		<?php
			$login_css_url = $this->request->getUrlPathForThemeFile("css/login.css");
			$login_css_path = $this->request->getDirectoryPathForThemeFile("css/login.css");
			$login_css_ver = $login_css_path ? @filemtime($login_css_path) : time();
		?>
		<link href="<?= $login_css_url; ?>?v=<?= $login_css_ver; ?>" rel="stylesheet" type="text/css" />

		<script type="text/javascript">
			// initialize CA Utils
			jQuery(document).ready(function() { caUI.utils.disableUnsavedChangesWarning(true); });
		</script>
	</head>
	<body>
		<main class="ca-login-page">
			<div id="loginBox">
				<div class="ca-login-logo">
					<img src="<?= $this->request->getUrlPathForThemeFile('graphics/logos/uw-logo-centre-stack-rgb-black.png'); ?>" alt="<?php _p('The University of Winnipeg'); ?>" />
				</div>
				<h1 id="systemTitle">
					<?= $this->request->config->get("app_display_name"); ?>
				</h1>
<?php
			if ($va_notifications = $this->getVar('notifications')) {
?>
				<p class="notificationContent" role="status"><?php foreach($va_notifications as $va_notification) { print $va_notification['message']."<br/>\n"; }; ?></p>
<?php
			}
?>
				<div id="loginForm">
					<div class="loginSubmitButton">
						<?= caNavLink($this->request, _t("Login again"), 'ca-login-submit-btn loginAgainLink', 'system/auth', 'login', ''); ?>
					</div>
				</div><!-- end loginForm -->
			</div><!-- end loginBox -->
		</main><!-- end ca-login-page -->
	</body>
</html>
