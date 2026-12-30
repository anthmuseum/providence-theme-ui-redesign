<?php
/* ----------------------------------------------------------------------
 * themes/ui-redesign/views/system/login_verify_html.php :
 * Accessible, responsive HTML5 second-factor (MFA) verification screen
 * matching login_html.php and logged_out_html.php.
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
			jQuery(document).ready(function() { caUI.initUtils({disableUnsavedChangesWarning: true}); jQuery('#mfaCode').focus(); });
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
			if ($notifications = $this->getVar('notifications')) {
?>
				<p class="notificationContent" role="alert"><?php foreach($notifications as $notification) { print $notification['message']."<br/>\n"; }; ?></p>
<?php
			}
?>
				<div id="loginForm">
					<?= caFormTag($this->request, 'DoVerify', 'verify'); ?>
						<div class="loginFormElement">
							<label for="mfaCode"><?= _t("Enter the code from your authenticator app"); ?></label>
							<input id="mfaCode" type="text" name="code" autocomplete="one-time-code" inputmode="numeric" placeholder="<?= htmlspecialchars(_t('Authenticator code'), ENT_QUOTES); ?>" required="required" />
							<div class="loginFormElementNote"><?= $this->getVar('can_email_code') ? _t("No access to your app? Enter one of your recovery codes or have a code sent to your email.") : _t("No access to your app? Enter one of your recovery codes instead."); ?></div>
						</div>
						<input name="local" type="hidden" value="<?= (bool)($_REQUEST['local'] ?? null) ? 1 : 0; ?>" />
						<div class="loginSubmitButton">
							<button type="submit" class="ca-login-submit-btn"><?= _t("Verify"); ?></button>
						</div>
					</form>

<?php if($this->getVar('can_email_code')) { ?>
					<?= caFormTag($this->request, 'SendCode', 'sendCode'); ?>
						<input name="local" type="hidden" value="<?= (bool)($_REQUEST['local'] ?? null) ? 1 : 0; ?>" />
					</form>
<?php } ?>
					<div id="forgotLink" class="ca-verify-links">
<?php if($this->getVar('can_email_code')) { ?>
						<?= caFormSubmitLink($this->request, _t("Send code"), 'sendCodeButton', 'sendCode'); ?>
<?php } ?>
						<?= caNavLink($this->request, _t("Cancel"), '', 'system/auth', 'login', ''); ?>
					</div>
				</div><!-- end loginForm -->
			</div><!-- end loginBox -->
		</main><!-- end ca-login-page -->
	</body>
</html>
