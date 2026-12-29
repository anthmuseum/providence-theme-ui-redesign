<?php
/* ----------------------------------------------------------------------
 * themes/ui-redesign/views/system/login_html.php :
 * Accessible, responsive HTML5 login page (viewport meta, lang="en",
 * associated <label for>, native submit button, aria-labels).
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
			jQuery(document).ready(function() { caUI.initUtils({disableUnsavedChangesWarning: true}); });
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
				<p class="notificationContent" role="alert"><?php foreach($va_notifications as $va_notification) { print $va_notification['message']."<br/>\n"; }; ?></p>
<?php
			}
?>
				<div id="loginForm">
					<?= caFormTag($this->request, 'DoLogin', 'login'); ?>
						<div class="loginFormElement">
							<label for="caLoginUsername"><?= _t("User Name"); ?></label>
							<input id="caLoginUsername" type="text" name="username" size="25" autocomplete="username" required="required" />
						</div>
						<div class="loginFormElement">
							<label for="password"><?= _t("Password"); ?></label>
							<div class="ca-password-field">
								<input id="password" type="password" name="password" size="25" autocomplete="current-password" required="required" />
								<button type="button" id="passwordView" class="passwordView" aria-label="<?= _t('Show password'); ?>" aria-pressed="false"><?= caNavIcon(__CA_NAV_ICON_WATCH__, '20px', []); ?></button>
							</div>
						</div>
						<input name="redirect" type="hidden" value="<?php echo htmlspecialchars($this->getVar('redirect'), ENT_QUOTES); ?>" />
						<input name="local" type="hidden" value="<?php echo (bool)($_REQUEST['local'] ?? null) ? 1 : 0; ?>" />
						<div class="loginSubmitButton">
							<button type="submit" class="ca-login-submit-btn"><?= _t("Login"); ?></button>
						</div>
					</form>
<?php if(AuthenticationManager::supports(__CA_AUTH_ADAPTER_FEATURE_RESET_PASSWORDS__)) { ?>
					<div id="forgotLink"><?= caNavLink($this->request, _t("Forgot your password?"), 'forgotLink', 'system/auth', 'forgot', ''); ?></div>
<?php } else if($vs_adapter_account_link = AuthenticationManager::getAccountManagementLink()) { ?>
					<div id="forgotLink"><a href="<?= $vs_adapter_account_link; ?>" target="_blank" rel="noopener noreferrer"><?= _t("Manage your account"); ?></a></div>
<?php } ?>
				</div><!-- end loginForm -->
			</div><!-- end loginBox -->
		</main><!-- end ca-login-page -->

		<script type="text/javascript">
			jQuery(document).ready(function() {
				jQuery('#passwordView').on('click', function(e) {
					e.preventDefault();
					const $input = jQuery('#password');
					const isHidden = $input.attr('type') === 'password';
					$input.attr('type', isHidden ? 'text' : 'password');
					jQuery(this)
						.attr('aria-pressed', isHidden ? 'true' : 'false')
						.attr('aria-label', isHidden ? '<?= _t("Hide password"); ?>' : '<?= _t("Show password"); ?>');
					return false;
				});
			});
		</script>
	</body>
</html>
