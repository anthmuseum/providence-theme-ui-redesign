<?php
/* ----------------------------------------------------------------------
 * themes/ui-redesign/views/system/configuration_error_html.php :
 * Responsive, theme-styled configuration error page.
 * ----------------------------------------------------------------------
 */
if (!is_array($opa_error_messages ?? null)) {
	$opa_error_messages = self::$opa_error_messages;
}
$theme_url = defined('__CA_THEME_URL__') ? __CA_THEME_URL__ : caGetThemeUrlPath();
$theme_dir = defined('__CA_THEME_DIR__') ? __CA_THEME_DIR__ : '';
$tokens_ver = ($theme_dir && file_exists($theme_dir.'/css/tokens.css')) ? @filemtime($theme_dir.'/css/tokens.css') : time();
$error_ver = ($theme_dir && file_exists($theme_dir.'/css/error.css')) ? @filemtime($theme_dir.'/css/error.css') : time();
$home_url = defined('__CA_URL_ROOT__') ? (__CA_URL_ROOT__.'/index.php') : '/index.php';
$logo_path = $theme_dir ? ($theme_dir.'/graphics/logos/uw-logo-horiz-rgb-black.png') : '';
?><!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<title><?php _p('Configuration Error'); ?></title>
	<link href="<?= htmlspecialchars($theme_url, ENT_QUOTES, 'UTF-8'); ?>/css/tokens.css?v=<?= $tokens_ver; ?>" rel="stylesheet" type="text/css" media="all" />
	<link href="<?= htmlspecialchars($theme_url, ENT_QUOTES, 'UTF-8'); ?>/css/error.css?v=<?= $error_ver; ?>" rel="stylesheet" type="text/css" media="all" />
</head>
<body>
	<main class="ca-error-page" role="main">
		<section class="ca-error-card" aria-labelledby="caConfigErrorTitle">
			<div class="ca-error-logo">
<?php if ($logo_path && file_exists($logo_path)) { ?>
				<img src="<?= htmlspecialchars($theme_url, ENT_QUOTES, 'UTF-8'); ?>/graphics/logos/uw-logo-horiz-rgb-black.png" alt="<?php _p('The University of Winnipeg'); ?>" />
<?php } else { ?>
				<?= caGetDefaultLogo(); ?>
<?php } ?>
			</div>

			<h1 id="caConfigErrorTitle" class="ca-error-title"><?php _p('There are issues with your configuration'); ?></h1>
			<p class="ca-error-description">
				General installation instructions can be found
				<a href="https://docs.collectiveaccess.org" target="_blank" rel="noopener noreferrer">here</a>.
				For more specific information on detected issues, review the messages below:
			</p>

<?php foreach ($opa_error_messages as $vs_message) { ?>
			<div class="ca-error-panel" role="alert">
				<span class="ca-error-panel-icon" aria-hidden="true">!</span>
				<div><?= $vs_message; ?></div>
			</div>
<?php } ?>

			<div class="ca-error-actions">
				<a class="ca-error-btn ca-error-btn-primary" href="<?= htmlspecialchars($home_url, ENT_QUOTES, 'UTF-8'); ?>"><?php _p('Return to home'); ?></a>
			</div>
		</section>
	</main>
</body>
</html>
