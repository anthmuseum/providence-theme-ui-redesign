<?php
/* ----------------------------------------------------------------------
 * themes/ui-redesign/views/system/error_html.php :
 * Inline error notification fragment rendered inside the main layout.
 * ----------------------------------------------------------------------
 */
?>
<div class="notification-error-box" role="alert">
	<ul class="notification-error-box">
		<li class="notification-error-box">
			<strong><?= _t("Errors occurred when trying to access"); ?></strong>
			<code><?= htmlspecialchars((string)$this->getVar('referrer'), ENT_QUOTES, 'UTF-8'); ?></code>:
		</li>
<?php foreach ((array)$this->getVar("error_messages") as $vs_message) { ?>
		<li><?= $vs_message; ?></li>
<?php } ?>
	</ul>
</div>
