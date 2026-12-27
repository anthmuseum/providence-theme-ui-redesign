<?php
/* ----------------------------------------------------------------------
 * themes/default/views/find/Results/ca_objects_results_full_html.php 
 * ----------------------------------------------------------------------
 * CollectiveAccess
 * Open-source collections management software
 * ----------------------------------------------------------------------
 *
 * Software by Whirl-i-Gig (http://www.whirl-i-gig.com)
 * Copyright 2008-2024 Whirl-i-Gig
 *
 * For more information visit http://www.CollectiveAccess.org
 *
 * This program is free software; you may redistribute it and/or modify it under
 * the terms of the provided license as published by Whirl-i-Gig
 *
 * CollectiveAccess is distributed in the hope that it will be useful, but
 * WITHOUT ANY WARRANTIES whatsoever, including any implied warranty of 
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  
 *
 * This source code is free and modifiable under the terms of 
 * GNU General Public License. (http://www.gnu.org/copyleft/gpl.html). See
 * the "license.txt" file for details, or visit the CollectiveAccess web site at
 * http://www.CollectiveAccess.org
 *
 * ----------------------------------------------------------------------
 */
$t_display      = $this->getVar( 't_display' );
$display_list   = $this->getVar( 'display_list' );
$result         = $this->getVar( 'result' );
$items_per_page = $this->getVar( 'current_items_per_page' );
$current_sort   = $this->getVar( 'current_sort' );
$ar             = $this->getVar( 'access_restrictions' );

$item_count = 0;
?>
<form id="caFindResultsForm">
	<?php
	while ( ( $item_count < $items_per_page ) && ( $result->nextHit() ) ) {
		$object_id = $result->get( 'ca_objects.object_id' );
		if ( ! $idno = $result->get( 'ca_objects.idno' ) ) {
			$idno = "???";
		}

		# --- use already-generated 'medium' (400x400) derivative for crisp HiDPI list thumbnails
		$tmp       = $result->getMediaTags( 'ca_object_representations.media', 'medium' );
		$object_id = (int) $result->get( 'ca_objects.object_id' );
		$checkbox_html
		           = "<input type='checkbox' name='add_to_set_ids' value='{$object_id}' class='addItemToSetControl addItemToSetControlInThumbnails' />";

		if ( is_array( $tmp ) && sizeof( $tmp ) ) {
			print "<div class='objectFullImageContainer'>";
			print $checkbox_html;
			?>

			<?php
			print caEditorLink( $this->request, array_shift( $tmp ), '', 'ca_objects', $object_id, array(), array(
				'onmouseover' => 'jQuery(".qlButtonContainerFull").css("display", "none"); jQuery("#ql_' . $object_id
				                 . '").css("display", "block");',
				'onmouseout'  => 'jQuery(".qlButtonContainerFull").css("display", "none");'
			) );
			print "<div class='qlButtonContainerFull' id='ql_{$object_id}' onmouseover='jQuery(\"#ql_{$object_id}\").css(\"display\", \"block\");'><a class='qlButton' onclick='caMediaPanel.showPanel(\""
			      . caNavUrl( $this->request, 'find', 'SearchObjects', 'QuickLook', array( 'object_id' => $object_id ) )
			      . "\"); return false;' >" . _t( "Quick Look" ) . "</a></div>";

			print "</div>";
		} else {

			print "<div class='objectFullImageContainer noMedia'>";
			print $checkbox_html;
			print "</div>";
		}

		print "<div class='objectFullText'>";

		$labels = $result->getDisplayLabels( $this->request );
		print "<div class='objectFullTextTitle'>" . caEditorLink( $this->request, implode( "<br/>", $labels ), '',
				'ca_objects', $object_id, array() ) . "</div>";

		// Output configured fields in display as a clean 30/70 key-value table (hiding empty values)
		$rows_html = '';
		foreach ( $display_list as $placement_id => $info ) {
			if ( in_array( $info['bundle_name'], [ 'ca_objects.preferred_labels', 'ca_object_labels.name' ] ) ) {
				continue;
			}
			$display_text = $t_display->getDisplayValue(
				$result,
				( $placement_id > 0 ) ? $placement_id : $info['bundle_name'],
				array_merge(
					array( 'request' => $this->request ),
					is_array( $info['settings'] ) ? $info['settings'] : array()
				)
			);
			if ( trim( strip_tags( (string) $display_text ) ) !== '' ) {
				$rows_html .= "<tr><th scope='row' class='objectFullMetaLabel'>"
				              . htmlspecialchars( $info['display'], ENT_QUOTES, 'UTF-8' )
				              . "</th><td class='objectFullMetaValue'>"
				              . $display_text . "</td></tr>\n";
			}
		}
		if ( $rows_html !== '' ) {
			print "<table class='objectFullMeta'><tbody>\n{$rows_html}</tbody></table>\n";
		}

		print "</div><!-- END objectFullText -->";

		$item_count ++;

		if ( $item_count < $items_per_page ) {
			print "<br/><div class='divide'><!-- empty --></div>";
		}
	}
	?>
</form>
