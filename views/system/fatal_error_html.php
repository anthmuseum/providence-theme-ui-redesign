<?php
/* ----------------------------------------------------------------------
 * themes/ui-redesign/views/system/fatal_error_html.php :
 * Responsive, theme-styled fatal error page.
 * Preserves full debug stack trace when __CA_ENABLE_DEBUG_OUTPUT__ or
 * __CA_STACKTRACE_ON_EXCEPTION__ is enabled.
 * ----------------------------------------------------------------------
 */
$theme_url = defined('__CA_THEME_URL__') ? __CA_THEME_URL__ : caGetThemeUrlPath();
$theme_dir = defined('__CA_THEME_DIR__') ? __CA_THEME_DIR__ : '';
$tokens_ver = ($theme_dir && file_exists($theme_dir.'/css/tokens.css')) ? @filemtime($theme_dir.'/css/tokens.css') : time();
$error_ver = ($theme_dir && file_exists($theme_dir.'/css/error.css')) ? @filemtime($theme_dir.'/css/error.css') : time();
$home_url = defined('__CA_URL_ROOT__') ? (__CA_URL_ROOT__.'/index.php') : '/index.php';
$logo_path = $theme_dir ? ($theme_dir.'/graphics/logos/uw-logo-horiz-rgb-black.png') : '';
$show_debug = (defined('__CA_ENABLE_DEBUG_OUTPUT__') && __CA_ENABLE_DEBUG_OUTPUT__)
	|| (defined('__CA_STACKTRACE_ON_EXCEPTION__') && __CA_STACKTRACE_ON_EXCEPTION__);
?><!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<title><?php _p('Application Error'); ?></title>
	<link href="<?= htmlspecialchars($theme_url, ENT_QUOTES, 'UTF-8'); ?>/css/tokens.css?v=<?= $tokens_ver; ?>" rel="stylesheet" type="text/css" />
	<link href="<?= htmlspecialchars($theme_url, ENT_QUOTES, 'UTF-8'); ?>/css/error.css?v=<?= $error_ver; ?>" rel="stylesheet" type="text/css" />
</head>
<body>
	<main class="ca-error-page" role="main">
		<section class="ca-error-card" aria-labelledby="caErrorTitle">
			<div class="ca-error-logo">
<?php if ($logo_path && file_exists($logo_path)) { ?>
				<img src="<?= htmlspecialchars($theme_url, ENT_QUOTES, 'UTF-8'); ?>/graphics/logos/uw-logo-horiz-rgb-black.png" alt="<?php _p('The University of Winnipeg'); ?>" />
<?php } else { ?>
				<?= caGetDefaultLogo(); ?>
<?php } ?>
			</div>

			<h1 id="caErrorTitle" class="ca-error-title"><?= _t("Something went wrong"); ?></h1>

<?php if ($show_debug) { ?>
			<div class="ca-error-panel" role="alert">
				<span class="ca-error-panel-icon" aria-hidden="true">!</span>
				<div>
					<span class="ca-error-message"><?= htmlspecialchars((string)($errstr ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
					in <code><?= htmlspecialchars((string)($errfile ?? ''), ENT_QUOTES, 'UTF-8'); ?></code>
					line <strong><?= (int)($errline ?? 0); ?></strong>:
				</div>
			</div>

<?php if (is_array($errcontext ?? null) && count($errcontext) > 0) { ?>
			<div class="ca-error-section">
				<h2 class="ca-error-section-title"><?php _p('Stack trace'); ?></h2>
				<ol class="ca-error-stack">
<?php
		$trace_args = is_array($errcontext_args ?? null) ? $errcontext_args : (is_array($pa_errcontext_args ?? null) ? $pa_errcontext_args : []);
		foreach ($errcontext as $vn_i => $va_trace) {
			$file = (string)($va_trace['file'] ?? '');
			$short_file = $file !== '' ? pathinfo($file, PATHINFO_FILENAME) : 'unknown';
			$line = isset($va_trace['line']) ? (int)$va_trace['line'] : 0;
			$call = ($va_trace['class'] ?? '').($va_trace['type'] ?? '').($va_trace['function'] ?? '').'('.join(', ', $trace_args[$vn_i] ?? []).')';
			print "<li>".(($vn_i == 0) ? "In " : "At ").htmlspecialchars($call, ENT_QUOTES, 'UTF-8')
				." in <a class='tracelistEntry' title='".htmlspecialchars($file, ENT_QUOTES, 'UTF-8')."' ondblclick='var f=this.innerHTML;this.innerHTML=this.title;this.title=f;'>"
				.htmlspecialchars($short_file, ENT_QUOTES, 'UTF-8')."</a> line ".$line."</li>\n";
		}
?>
				</ol>
			</div>
<?php } ?>

<?php if (is_array($request_params ?? null) && sizeof($request_params) > 0) { ?>
			<div class="ca-error-section">
				<h2 class="ca-error-section-title"><?php _p('Request parameters'); ?></h2>
				<ol class="ca-error-params">
<?php
		foreach ($request_params as $k => $v) {
			print "<li>".htmlspecialchars((string)$k, ENT_QUOTES, 'UTF-8')." =&gt; ".htmlspecialchars(is_scalar($v) ? (string)$v : json_encode($v), ENT_QUOTES, 'UTF-8')."</li>\n";
		}
?>
				</ol>
			</div>
<?php } ?>
<?php } else { ?>
			<div class="ca-error-panel" role="alert">
				<span class="ca-error-panel-icon" aria-hidden="true">!</span>
				<div>
					<?= _t("There was an uncaught fatal error. Please contact your system administrator and check the CollectiveAccess log files."); ?>
				</div>
			</div>
<?php } ?>

			<div class="ca-error-actions">
				<a class="ca-error-btn ca-error-btn-primary" href="<?= htmlspecialchars($home_url, ENT_QUOTES, 'UTF-8'); ?>"><?php _p('Return to home'); ?></a>
				<button type="button" class="ca-error-btn" onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href='<?= htmlspecialchars($home_url, ENT_QUOTES, 'UTF-8'); ?>'; }"><?php _p('Go back'); ?></button>
			</div>
		</section>
	</main>
</body>
</html>
