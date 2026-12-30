<?php
/* ----------------------------------------------------------------------
 * themes/ui-redesign/views/system/preferences_mfa_html.php
 * Override of themes/default/views/system/preferences_mfa_html.php:
 * renders the "Set up two-factor authentication" control box once (at the bottom).
 * ----------------------------------------------------------------------
 */
$mode = $this->getVar('mode');
$status = $this->getVar('status');
$available = $this->getVar('available');
$mfa_required = (bool)Configuration::load('authentication.conf')->get('mfa_required');
?>
<div class="sectionBox">
<?php
	if(!$available) {
?>
		<h1><?= _t("Preferences").": "._t("Two-factor authentication"); ?></h1>
		<p class="mfaStatus"><?= _t("Two-factor authentication is not available on this system. Please contact your administrator."); ?></p>
<?php
	} elseif($this->getVar('uses_external_login') && !$status['enabled']) {
?>	
		<h1><?= _t("Preferences").": "._t("Two-factor authentication"); ?></h1>
		<p><?= _t("Your login is handled by your organization's single sign-on (SSO) system. If your organizational login does not provide two-factor authenication contact your SSO administrator."); ?></p>
<?php
	} elseif($mode === 'setup') {
		$control_box = caFormControlBox(
			caFormSubmitButton($this->request, __CA_NAV_ICON_SAVE__, _t("Turn on two-factor authentication"), 'mfaConfirmForm').' '.
			caFormNavButton($this->request, __CA_NAV_ICON_CANCEL__, _t("Cancel"), '', 'system', 'Preferences', 'EditMFAPrefs', []), 
			'', 
			''
		);
?>
		<h1><?= _t("Preferences").": "._t("Two-factor authentication"); ?></h1>
<?php
		if ($mfa_required) {
?>
		<p><?= _t("Two-factor authentication is <strong>required</strong> for all accounts."); ?></p>
<?php
		}
?>
		<p><?= _t("<strong>Step 1:</strong> Open an authenticator app on your phone (such as Google Authenticator, Duo or Microsoft Authenticator) and scan this code."); ?></p>
<?php
		if ($qr = $this->getVar('qr_code')) {
?>
		<div class="mfaQRCode"><?= $qr; ?></div>
		<p><?= _t("Can't scan it? Enter this key in the app instead"); ?><br/><span class="mfaSecret"><?= htmlspecialchars($this->getVar('secret')); ?></span></p>
<?php
		} else {
?>
		<p><?= _t("Enter this key in the app"); ?><br/><span class="mfaSecret"><?= htmlspecialchars($this->getVar('secret')); ?></span></p>
<?php
		}
?>
		<p><?= _t("<strong>Step 2:</strong> Enter the 6-digit code the app shows."); ?></p>
		<?= caFormTag($this->request, 'MFAConfirmSetup', 'mfaConfirmForm'); ?>
			<div class="mfaField"><input type="text" name="code" autocomplete="one-time-code" inputmode="numeric" autofocus /></div>
		</form>
<?php
		print $control_box;
	} elseif ($mode === 'codes') {
		$control_box = caFormControlBox(
			caFormNavButton($this->request, __CA_NAV_ICON_SAVE__, _t("Done"), '', 'system', 'Preferences', 'EditMFAPrefs', []), 
			'', 
			''
		);
?>
		<h1><?= _t("Preferences").": "._t("Two-factor authentication"); ?></h1>
		<p><?= _t("These are your recovery codes. If you lose access to your authenticator app, you can log in with a recovery code instead of an app code. Each code works once."); ?></p>
		<p class="mfaWarning"><?= _t("Save them somewhere safe now, such as in a password manager or as a printed copy. They will not be shown again."); ?></p>
		<div class="mfaRecoveryCodes">
<?php
		foreach($this->getVar('recovery_codes') ?? [] as $code) {
			print htmlspecialchars($code)."<br/>\n";
		}
?>
		</div>
		<?= $control_box; ?>
<?php
	} elseif ($status['enabled']) {
		$control_buttons = caFormSubmitButton($this->request, __CA_NAV_ICON_SAVE__, _t("Generate new recovery codes"), 'mfaManageForm');
		if (!$mfa_required) {
			$control_buttons .= ' '.caFormJSButton($this->request, __CA_NAV_ICON_DELETE__, _t("Disable two-factor authentication"), 'MFADisableButton', ['onclick' => 'caDisableMFA()']);
		}
		$control_box = caFormControlBox(
			$control_buttons,
			'', 
			''
		);
?>
		<h1><?= _t("Preferences").": "._t("Two-factor authentication"); ?></h1>
<?php
		if ($mfa_required) {
?>
		<p class="mfaStatus"><?= _t("Two-factor authentication is <strong>ON</strong> and required for all accounts (since %1). When you log in with your password, you will also be asked for a code from your authenticator app.", caGetLocalizedDate($status['enabled_on'], ['dateFormat' => 'delimited', 'timeOmit' => true])); ?></p>
<?php
		} else {
?>
		<p class="mfaStatus"><?= _t("Two-factor authentication is <strong>ON</strong> (since %1). When you log in with your password, you will also be asked for a code from your authenticator app.", caGetLocalizedDate($status['enabled_on'], ['dateFormat' => 'delimited', 'timeOmit' => true])); ?></p>
<?php
		}
		if ($status['recovery_codes'] < 3) {
?>
		<p class="mfaWarning"><?= ($status['recovery_codes'] == 0) ? _t("You have no recovery codes left. Generate new ones below.") : _t("You have only %1 recovery code(s) left. Consider generating new ones.", $status['recovery_codes']); ?></p>
<?php
		} else {
?>
		<p><?= _t("You have %1 unused recovery codes.", $status['recovery_codes']); ?></p>
<?php
		}
		if ($mfa_required) {
?>
		<p><?= _t("To generate new recovery codes, enter your password and a current code from your app (or a recovery code)."); ?></p>
<?php
		} else {
?>
		<p><?= _t("To generate new recovery codes or turn off two-factor authentication, enter your password and a current code from your app (or a recovery code)."); ?></p>
<?php
		}
?>
		<?= caFormTag($this->request, 'MFARegenerateCodes', 'mfaManageForm'); ?>
			<div class="formLabel mfaField"><?= _t("Password"); ?><br/><input type="password" name="password" autocomplete="current-password" /></div>
			<div class="formLabel mfaField"><?= _t("Code"); ?><br/><input type="text" name="code" autocomplete="one-time-code" /></div>
		</form>
<?php
		if (!$mfa_required) {
?>
		<script>
			function caDisableMFA() {
				jQuery('#mfaManageForm').attr('action', <?= json_encode(caNavUrl($this->request, 'system', 'Preferences', 'MFADisable')); ?>).submit();
			}
		</script>
<?php
		}
		print $control_box;
	} else {
		$control_box = caFormControlBox(
			caFormSubmitButton($this->request, __CA_NAV_ICON_GO__, _t("Set up two-factor authentication"), 'mfaBeginForm'),
			'', 
			''
		);
?>
		<h1><?= _t("Preferences").": "._t("Two-factor authentication"); ?></h1>
<?php
		if ($mfa_required) {
?>
		<p class="mfaStatus"><?= _t("Two-factor authentication is <strong>OFF</strong>. Two-factor authentication is <strong>required</strong> for all accounts—you must set it up before continuing."); ?></p>
<?php
		} else {
?>
		<p class="mfaStatus"><?= _t("Two-factor authentication is <strong>OFF</strong>."); ?></p>
<?php
		}
?>
		<p><?= _t("With two-factor authentication, logging in requires both your password and a code from an authenticator app on your personal device (typically a phone or tablet). Someone who learns your password still cannot log in without your device."); ?></p>
<?php
		if ($this->getVar('email_fallback')) {
?>
		<p><?= _t("If you don't have your device, you can log in with a recovery code or have a code sent to the email address in your user profile."); ?></p>
<?php
		}
?>
		<?= caFormTag($this->request, 'MFABeginSetup', 'mfaBeginForm'); ?>
		</form>
<?php
		print $control_box;
	}
?>
</div>
<div class="editorBottomPadding"><!-- empty --></div>
