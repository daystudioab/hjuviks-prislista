<?php
/**
 * Plugin Name: Hjuviks Marina – Prislista
 * Description: Enkel prislista för båtplatser, sjöbodar, parkering och avgifter. Redigera under menyn "Prislista" och visa listan med kortkoden [hjuviks_prislista] (eller [hjuviks_prislista stil="flikar"]). [hjuviks_aktuellt] visar vad som gäller i hamnen just nu.
 * Version: 1.9.0
 * Update URI: https://github.com/daystudioab/hjuviks-prislista
 * Author: Studio Day
 * Text Domain: hjuviks-prislista
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Uppdateringar från GitHub (daystudioab/hjuviks-prislista).
 * Nya versioner publiceras som GitHub-releaser och visas under Tillägg som vanliga uppdateringar.
 * Privat repo: lägg in en läsnyckel i wp-config.php:
 *   define( 'STUDIODAY_GITHUB_TOKEN', 'github_pat_…' );
 */
require_once __DIR__ . '/lib/plugin-update-checker/plugin-update-checker.php';

$hjp_uppdaterare = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
	'https://github.com/daystudioab/hjuviks-prislista/',
	__FILE__,
	'hjuviks-prislista'
);
$hjp_uppdaterare->getVcsApi()->enableReleaseAssets( '/hjuviks-prislista\\.zip$/' );
if ( defined( 'STUDIODAY_GITHUB_TOKEN' ) && STUDIODAY_GITHUB_TOKEN ) {
	$hjp_uppdaterare->setAuthentication( STUDIODAY_GITHUB_TOKEN );
}

define( 'HJP_VERSION', '1.9.0' );
define( 'HJP_OPTION', 'hjuviks_prislista' );
define( 'HJP_URL', plugin_dir_url( __FILE__ ) );

/**
 * Startvärden – prislistan från gamla hjuviksmarina.se.
 */
function hjp_default_data() {
	$season = '1 april – 31 oktober';
	return array(
		'rubrik'      => 'Prislista',
		'sasong'      => '',
		'moms'        => 25,
		'visa_exmoms' => 1,
		'uppdaterad'  => '',
		'grupper'     => array(
			array(
				'titel' => 'Båtplatser',
				'rader' => array(
					array( 'namn' => 'Y-bom 2,0 m', 'period' => $season, 'pris' => 3546 ),
					array( 'namn' => 'Y-bom 2,5 m', 'period' => $season, 'pris' => 5239 ),
					array( 'namn' => 'Y-bom 3,0 m', 'period' => $season, 'pris' => 6151 ),
					array( 'namn' => 'Y-bom 3,5 m', 'period' => $season, 'pris' => 7246 ),
					array( 'namn' => 'M-bom 4,0 m', 'period' => $season, 'pris' => 10895 ),
					array( 'namn' => 'Längs kaj 31 fot', 'period' => $season, 'pris' => 11759 ),
					array( 'namn' => 'Längs kaj 34 fot', 'period' => $season, 'pris' => 13070 ),
					array( 'namn' => 'Längs kaj 37 fot', 'period' => $season, 'pris' => 14383 ),
					array( 'namn' => 'Längs kaj 40 fot', 'period' => $season, 'pris' => 15696 ),
					array( 'namn' => 'Längs kaj 44 fot', 'period' => $season, 'pris' => 17300 ),
					array( 'namn' => 'Längs ponton 50 fot', 'period' => $season, 'pris' => 18101 ),
				),
			),
			array(
				'titel' => 'Sjöbod och parkering',
				'rader' => array(
					array( 'namn' => 'Sjöbod', 'period' => '1 april – 31 mars', 'pris' => 5892 ),
					array( 'namn' => 'Parkeringsplats', 'period' => $season, 'pris' => 2734 ),
				),
			),
			array(
				'titel' => 'Administrationsavgifter',
				'rader' => array(
					array( 'namn' => 'Andrahandsuthyrning', 'period' => 'Per kontrakt och säsong', 'pris' => 240 ),
					array( 'namn' => 'Överlåtelse', 'period' => 'Per kontrakt', 'pris' => 400 ),
				),
			),
		),
		'noter'       => "Årliga säsongsavgifter är knutna till nyttjanderättsavtal med insatslån.\nFör vinterbåtplats och/eller vinterparkering 1 november – 31 mars tillkommer 50 % av ovanstående priser.",
	);
}

function hjp_get_data() {
	$data = get_option( HJP_OPTION );
	if ( ! is_array( $data ) || empty( $data['grupper'] ) ) {
		$data = hjp_default_data();
	}
	return wp_parse_args( $data, hjp_default_data() );
}

register_activation_hook( __FILE__, function () {
	if ( false === get_option( HJP_OPTION ) ) {
		add_option( HJP_OPTION, hjp_default_data(), '', false );
	}
} );

/**
 * Behörighet: hjp_hantera (administratörer, redaktörer och rollen Prislista och dokument, se includes/roll.php).
 */
function hjp_capability() {
	return apply_filters( 'hjp_capability', 'hjp_hantera' );
}

/* -------------------------------------------------------------------------
 * Admin
 * ---------------------------------------------------------------------- */

add_action( 'admin_menu', function () {
	add_menu_page(
		'Prislista',
		'Prislista',
		hjp_capability(),
		'hjuviks-prislista',
		'hjp_render_admin',
		'dashicons-tag',
		21
	);
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'toplevel_page_hjuviks-prislista' !== $hook ) {
		return;
	}
	wp_enqueue_style( 'hjp-admin', HJP_URL . 'assets/admin.css', array(), HJP_VERSION );
	wp_enqueue_script( 'hjp-admin', HJP_URL . 'assets/admin.js', array( 'jquery', 'jquery-ui-sortable' ), HJP_VERSION, true );
} );

function hjp_format_kr( $value ) {
	return number_format( (float) $value, 0, ',', "\xC2\xA0" ) . "\xC2\xA0kr";
}

/** Priset inklusive moms. Rader märkta momsfria får inget pålägg. */
function hjp_pris_inkl( $row, $moms ) {
	return round( (float) $row['pris'] * ( empty( $row['momsfri'] ) ? 1 + $moms / 100 : 1 ) );
}

function hjp_render_row( $g, $r, $row, $moms ) {
	$pris = isset( $row['pris'] ) ? $row['pris'] : '';
	$inkl = ( '' === $pris ) ? '' : hjp_format_kr( hjp_pris_inkl( $row, $moms ) );
	?>
	<tr class="hjp-row">
		<td class="hjp-handle" title="Dra för att flytta"><span class="dashicons dashicons-menu"></span></td>
		<td><input type="text" class="hjp-namn" name="grupper[<?php echo esc_attr( $g ); ?>][rader][<?php echo esc_attr( $r ); ?>][namn]" value="<?php echo esc_attr( isset( $row['namn'] ) ? $row['namn'] : '' ); ?>" placeholder="T.ex. Y-bom 2,0 m"></td>
		<td><input type="text" class="hjp-period" name="grupper[<?php echo esc_attr( $g ); ?>][rader][<?php echo esc_attr( $r ); ?>][period]" value="<?php echo esc_attr( isset( $row['period'] ) ? $row['period'] : '' ); ?>" placeholder="T.ex. 1 april – 31 oktober"></td>
		<td class="hjp-pris-cell"><input type="number" min="0" step="1" class="hjp-pris" name="grupper[<?php echo esc_attr( $g ); ?>][rader][<?php echo esc_attr( $r ); ?>][pris]" value="<?php echo esc_attr( $pris ); ?>"><span class="hjp-suffix">kr</span></td>
		<td class="hjp-momsfri-cell"><label><input type="checkbox" class="hjp-momsfri" name="grupper[<?php echo esc_attr( $g ); ?>][rader][<?php echo esc_attr( $r ); ?>][momsfri]" value="1" <?php checked( ! empty( $row['momsfri'] ) ); ?>><span class="hjp-momsfri-text">Momsfri</span></label></td>
		<td class="hjp-inkl"><?php echo esc_html( $inkl ); ?></td>
		<td class="hjp-actions"><button type="button" class="button-link hjp-remove-row" aria-label="Ta bort raden"><span class="dashicons dashicons-trash"></span></button></td>
	</tr>
	<?php
}

function hjp_render_group( $g, $grupp, $moms ) {
	?>
	<div class="hjp-group" data-g="<?php echo esc_attr( $g ); ?>">
		<div class="hjp-group-head">
			<span class="hjp-group-handle dashicons dashicons-move" title="Dra för att flytta gruppen"></span>
			<input type="text" class="hjp-group-title" name="grupper[<?php echo esc_attr( $g ); ?>][titel]" value="<?php echo esc_attr( isset( $grupp['titel'] ) ? $grupp['titel'] : '' ); ?>" placeholder="Gruppens rubrik">
			<button type="button" class="button-link hjp-remove-group">Ta bort grupp</button>
		</div>
		<table class="hjp-table">
			<thead>
				<tr>
					<th class="hjp-handle"></th>
					<th>Benämning</th>
					<th>Period</th>
					<th>Pris exkl. moms</th>
					<th>Momsfri</th>
					<th>Inkl. moms</th>
					<th></th>
				</tr>
			</thead>
			<tbody class="hjp-rows">
				<?php
				$rader = isset( $grupp['rader'] ) ? $grupp['rader'] : array();
				foreach ( array_values( $rader ) as $r => $row ) {
					hjp_render_row( $g, $r, $row, $moms );
				}
				?>
			</tbody>
		</table>
		<button type="button" class="button hjp-add-row"><span class="dashicons dashicons-plus-alt2"></span> Lägg till rad</button>
	</div>
	<?php
}

function hjp_render_admin() {
	if ( ! current_user_can( hjp_capability() ) ) {
		return;
	}
	$data = hjp_get_data();
	$moms = (float) $data['moms'];
	?>
	<div class="wrap hjp-wrap">
		<h1 class="hjp-title">Prislista</h1>
		<p class="hjp-intro">Ändra priserna nedan och klicka på <strong>Spara prislistan</strong>. Ange priser exklusive moms – priset inklusive moms räknas ut automatiskt. Kryssa i <strong>Momsfri</strong> för priser utan moms. Listan visas på webbplatsen där kortkoden <code>[hjuviks_prislista]</code> är placerad.</p>

		<?php if ( isset( $_GET['hjp_saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success is-dismissible"><p>Prislistan är sparad och syns nu på webbplatsen.</p></div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="hjp-form" data-moms="<?php echo esc_attr( $moms ); ?>">
			<input type="hidden" name="action" value="hjp_save">
			<?php wp_nonce_field( 'hjp_save', 'hjp_nonce' ); ?>

			<div class="hjp-card hjp-settings">
				<div class="hjp-field">
					<label for="hjp-sasong">Gäller för säsong</label>
					<input type="text" id="hjp-sasong" name="sasong" value="<?php echo esc_attr( $data['sasong'] ); ?>" placeholder="T.ex. 2027">
				</div>
				<div class="hjp-field hjp-field-small">
					<label for="hjp-moms">Moms</label>
					<span class="hjp-inline"><input type="number" id="hjp-moms" name="moms" min="0" max="100" step="1" value="<?php echo esc_attr( $moms ); ?>"> %</span>
				</div>
				<div class="hjp-field hjp-field-check">
					<label><input type="checkbox" name="visa_exmoms" value="1" <?php checked( ! empty( $data['visa_exmoms'] ) ); ?>> Visa även pris exkl. moms på webbplatsen</label>
				</div>
			</div>

			<div id="hjp-groups">
				<?php
				foreach ( array_values( $data['grupper'] ) as $g => $grupp ) {
					hjp_render_group( $g, $grupp, $moms );
				}
				?>
			</div>
			<button type="button" class="button hjp-add-group"><span class="dashicons dashicons-plus-alt2"></span> Lägg till grupp</button>

			<div class="hjp-card">
				<div class="hjp-field">
					<label for="hjp-noter">Villkor och noter</label>
					<textarea id="hjp-noter" name="noter" rows="4"><?php echo esc_textarea( $data['noter'] ); ?></textarea>
					<p class="description">En not per rad. Visas under prislistan.</p>
				</div>
			</div>

			<div class="hjp-savebar">
				<?php submit_button( 'Spara prislistan', 'primary large', 'submit', false ); ?>
				<?php if ( ! empty( $data['uppdaterad'] ) ) : ?>
					<span class="hjp-updated">Senast sparad <?php echo esc_html( date_i18n( 'j F Y \k\l. H:i', (int) $data['uppdaterad'] ) ); ?></span>
				<?php endif; ?>
			</div>
		</form>

		<script type="text/template" id="hjp-row-template"><?php hjp_render_row( '__G__', '__R__', array( 'namn' => '', 'period' => '', 'pris' => '' ), $moms ); ?></script>
		<script type="text/template" id="hjp-group-template"><?php hjp_render_group( '__G__', array( 'titel' => '', 'rader' => array( array( 'namn' => '', 'period' => '', 'pris' => '' ) ) ), $moms ); ?></script>
	</div>
	<?php
}

add_action( 'admin_post_hjp_save', function () {
	if ( ! current_user_can( hjp_capability() ) ) {
		wp_die( 'Du har inte behörighet att ändra prislistan.' );
	}
	check_admin_referer( 'hjp_save', 'hjp_nonce' );

	$in      = wp_unslash( $_POST );
	$grupper = array();

	if ( ! empty( $in['grupper'] ) && is_array( $in['grupper'] ) ) {
		foreach ( $in['grupper'] as $grupp ) {
			$titel = isset( $grupp['titel'] ) ? sanitize_text_field( $grupp['titel'] ) : '';
			$rader = array();
			if ( ! empty( $grupp['rader'] ) && is_array( $grupp['rader'] ) ) {
				foreach ( $grupp['rader'] as $row ) {
					$namn = isset( $row['namn'] ) ? sanitize_text_field( $row['namn'] ) : '';
					if ( '' === $namn ) {
						continue;
					}
					$pris    = isset( $row['pris'] ) && '' !== $row['pris'] ? max( 0, round( (float) str_replace( array( ' ', ',' ), array( '', '.' ), $row['pris'] ) ) ) : '';
					$rader[] = array(
						'namn'    => $namn,
						'period'  => isset( $row['period'] ) ? sanitize_text_field( $row['period'] ) : '',
						'pris'    => $pris,
						'momsfri' => empty( $row['momsfri'] ) ? 0 : 1,
					);
				}
			}
			if ( '' === $titel && empty( $rader ) ) {
				continue;
			}
			$grupper[] = array(
				'titel' => $titel,
				'rader' => $rader,
			);
		}
	}

	$data = array(
		// Rubriken skrivs i Elementor (fältet är borttaget ur admin). [hjuviks_sasong] ger året där.
		'rubrik'      => '',
		'sasong'      => isset( $in['sasong'] ) ? sanitize_text_field( $in['sasong'] ) : '',
		'moms'        => isset( $in['moms'] ) ? min( 100, max( 0, (float) $in['moms'] ) ) : 25,
		'visa_exmoms' => empty( $in['visa_exmoms'] ) ? 0 : 1,
		'uppdaterad'  => current_time( 'timestamp' ),
		'grupper'     => $grupper,
		'noter'       => isset( $in['noter'] ) ? sanitize_textarea_field( $in['noter'] ) : '',
	);

	update_option( HJP_OPTION, $data, false );

	wp_safe_redirect( add_query_arg( 'hjp_saved', '1', admin_url( 'admin.php?page=hjuviks-prislista' ) ) );
	exit;
} );

require_once __DIR__ . '/includes/roll.php';
require_once __DIR__ . '/includes/dokument.php';

/* -------------------------------------------------------------------------
 * Elementor – widgeten "Hjuviks prislista" med utseendet i Stil-fliken
 * ---------------------------------------------------------------------- */

add_action( 'elementor/widgets/register', function ( $widgets_manager ) {
	require_once __DIR__ . '/includes/elementor-widget.php';
	$widgets_manager->register( new HJP_Elementor_Prislista() );
} );

/* -------------------------------------------------------------------------
 * Webbplats – kortkod
 * ---------------------------------------------------------------------- */

add_action( 'wp_enqueue_scripts', function () {
	wp_register_style( 'hjp-front', HJP_URL . 'assets/front.css', array(), HJP_VERSION );
	wp_register_script( 'hjp-flikar', HJP_URL . 'assets/flikar.js', array(), HJP_VERSION, true );
} );

/** Bara gruppen med namnet $grupp, eller alla grupper om $grupp är tomt. */
function hjp_filtrera_grupper( $grupper, $grupp ) {
	if ( '' === trim( (string) $grupp ) ) {
		return $grupper;
	}
	return array_filter( $grupper, function ( $g ) use ( $grupp ) {
		return 0 === strcasecmp( trim( $g['titel'] ), trim( $grupp ) );
	} );
}

/**
 * [hjuviks_prislista] – hela listan.
 * [hjuviks_prislista grupp="Båtplatser"] – bara en grupp.
 * [hjuviks_prislista rubrik="nej"] – utan rubrik.
 */
add_shortcode( 'hjuviks_prislista', function ( $atts ) {
	$atts = shortcode_atts(
		array(
			'grupp'  => '',
			'rubrik' => 'ja',
			'noter'  => 'ja',
			'stil'   => '',
			'tema'   => '',
			'moms'   => '',
		),
		$atts,
		'hjuviks_prislista'
	);

	wp_enqueue_style( 'hjp-front' );

	$data    = hjp_get_data();
	$moms    = (float) $data['moms'];
	$exmoms  = ! empty( $data['visa_exmoms'] );
	$grupper = $data['grupper'];

	$grupper = hjp_filtrera_grupper( $grupper, $atts['grupp'] );

	$har_momsfri = false;
	foreach ( $grupper as $grupp ) {
		foreach ( $grupp['rader'] as $row ) {
			$har_momsfri = $har_momsfri || ! empty( $row['momsfri'] );
		}
	}

	if ( 'flikar' === $atts['stil'] ) {
		return hjp_render_flikar( $data, $grupper, $atts );
	}

	ob_start();
	?>
	<div class="hjp-prislista">
		<?php if ( 'nej' !== $atts['rubrik'] && ( $data['rubrik'] || $data['sasong'] ) ) : ?>
			<div class="hjp-head">
				<?php if ( $data['rubrik'] ) : ?>
					<span class="hjp-head-title"><?php echo esc_html( $data['rubrik'] ); ?></span>
				<?php endif; ?>
				<?php if ( $data['sasong'] ) : ?>
					<span class="hjp-head-season">Säsong <?php echo esc_html( $data['sasong'] ); ?></span>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php foreach ( $grupper as $grupp ) : ?>
			<section class="hjp-grupp">
				<?php if ( ! empty( $grupp['titel'] ) ) : ?>
					<span class="hjp-grupp-titel"><?php echo esc_html( $grupp['titel'] ); ?></span>
				<?php endif; ?>
				<table class="hjp-tabell">
					<thead class="hjp-sr">
						<tr><th scope="col">Benämning</th><th scope="col">Period</th><th scope="col">Pris</th></tr>
					</thead>
					<tbody>
						<?php foreach ( $grupp['rader'] as $row ) : ?>
							<tr>
								<th scope="row" class="hjp-namn"><?php echo esc_html( $row['namn'] ); ?></th>
								<td class="hjp-period"><?php echo esc_html( $row['period'] ); ?></td>
								<td class="hjp-pris">
									<?php if ( '' !== $row['pris'] ) : ?>
										<span class="hjp-inkl"><?php echo esc_html( hjp_format_kr( hjp_pris_inkl( $row, $moms ) ) ); ?></span>
										<?php if ( $exmoms ) : ?>
											<span class="hjp-ex"><?php echo empty( $row['momsfri'] ) ? esc_html( hjp_format_kr( $row['pris'] ) ) . ' exkl. moms' : 'Momsfri'; ?></span>
										<?php endif; ?>
									<?php else : ?>
										<span class="hjp-inkl">Pris på förfrågan</span>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</section>
		<?php endforeach; ?>

		<?php
		$noter = array_filter( array_map( 'trim', explode( "\n", (string) $data['noter'] ) ) );
		if ( 'nej' !== $atts['noter'] && $noter ) :
			?>
			<ul class="hjp-noter">
				<li>Alla priser anges inklusive <?php echo esc_html( rtrim( rtrim( number_format( $moms, 2, ',', '' ), '0' ), ',' ) ); ?>&nbsp;% moms<?php echo $har_momsfri ? ', utom de som är märkta momsfria' : ''; ?>.</li>
				<?php foreach ( $noter as $not ) : ?>
					<li><?php echo esc_html( $not ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
	<?php
	return trim( ob_get_clean() );
} );

/**
 * [hjuviks_prislista stil="flikar"] – en flik per grupp och ett reglage för pris med eller utan moms.
 * Utan JavaScript visas alla grupper efter varandra med båda priserna.
 */
function hjp_render_flikar( $data, $grupper, $atts ) {
	static $nummer = 0;
	$nummer++;
	$bas     = empty( $atts['id'] ) ? 'hjp-f' . $nummer : 'hjp-f-' . sanitize_html_class( $atts['id'] );
	$moms    = (float) $data['moms'];
	$exmoms  = ! empty( $data['visa_exmoms'] );
	$grupper = array_values( $grupper );
	$procent = rtrim( rtrim( number_format( $moms, 2, ',', '' ), '0' ), ',' );
	// moms="bada": båda priserna i varsin kolumn i stället för ett reglage.
	$bada    = ( 'bada' === $atts['moms'] || 'båda' === $atts['moms'] );
	$klasser = 'hjp-prislista hjp-flikar';
	if ( $atts['tema'] ) {
		$klasser .= ' hjp-f-tema-' . sanitize_html_class( $atts['tema'] );
	}
	if ( $bada ) {
		$klasser .= ' hjp-f-moms-bada' . ( $exmoms ? '' : ' hjp-f-ett-pris' );
	}

	wp_enqueue_style( 'hjp-front' );
	wp_enqueue_script( 'hjp-flikar' );

	ob_start();
	?>
	<div class="<?php echo esc_attr( $klasser ); ?>" data-moms="inkl">
		<div class="hjp-f-topp">
			<div class="hjp-f-flikar" role="tablist" aria-label="Prisgrupper">
				<?php foreach ( $grupper as $i => $grupp ) : ?>
					<button type="button" class="hjp-f-flik" role="tab" id="<?php echo esc_attr( $bas . '-flik-' . $i ); ?>" aria-controls="<?php echo esc_attr( $bas . '-panel-' . $i ); ?>" aria-selected="<?php echo 0 === $i ? 'true' : 'false'; ?>"<?php echo 0 === $i ? '' : ' tabindex="-1"'; ?>><?php echo esc_html( $grupp['titel'] ); ?></button>
				<?php endforeach; ?>
			</div>
			<?php if ( $exmoms && ! $bada ) : ?>
				<div class="hjp-f-moms" role="group" aria-label="Visa priser">
					<button type="button" data-hjp-moms="inkl" aria-pressed="true">Inklusive moms</button>
					<button type="button" data-hjp-moms="exkl" aria-pressed="false">Exklusive moms</button>
				</div>
			<?php endif; ?>
		</div>
		<?php foreach ( $grupper as $i => $grupp ) : ?>
			<section class="hjp-f-panel" role="tabpanel" id="<?php echo esc_attr( $bas . '-panel-' . $i ); ?>" aria-labelledby="<?php echo esc_attr( $bas . '-flik-' . $i ); ?>">
				<div class="hjp-f-panelhuvud">
					<h3 class="hjp-f-grupp"><?php echo esc_html( $grupp['titel'] ); ?><?php echo $data['sasong'] ? ' ' . esc_html( $data['sasong'] ) : ''; ?></h3>
					<span class="hjp-f-momstext" data-inkl="<?php echo esc_attr( 'Inklusive ' . $procent . ' % moms' ); ?>" data-exkl="Exklusive moms">Inklusive <?php echo esc_html( $procent ); ?>&nbsp;% moms</span>
				</div>
				<?php if ( $bada ) : ?>
					<div class="hjp-f-kolumner" aria-hidden="true">
						<span class="hjp-f-k-namn"></span>
						<span class="hjp-f-k-period">Period</span>
						<span class="hjp-f-k-pris">Inkl. moms</span>
						<?php if ( $exmoms ) : ?>
							<span class="hjp-f-k-pris">Exkl. moms</span>
						<?php endif; ?>
					</div>
					<ul class="hjp-f-rader">
						<?php foreach ( $grupp['rader'] as $row ) : ?>
							<?php $har_pris = '' !== $row['pris']; ?>
							<?php $momsfri = $har_pris && ! empty( $row['momsfri'] ); ?>
							<li class="hjp-f-rad">
								<span class="hjp-f-namn"><?php echo esc_html( $row['namn'] ); ?></span>
								<span class="hjp-f-period"><?php echo esc_html( isset( $row['period'] ) ? $row['period'] : '' ); ?></span>
								<span class="hjp-f-pris-inkl"><?php echo $har_pris ? esc_html( hjp_format_kr( hjp_pris_inkl( $row, $moms ) ) ) : 'Pris på förfrågan'; ?><?php if ( ! $momsfri ) : ?><span class="hjp-f-sr"> inklusive moms</span><?php elseif ( ! $exmoms ) : ?><span class="hjp-f-sr"> momsfri</span><?php endif; ?></span>
								<?php if ( $exmoms && $momsfri ) : ?>
									<span class="hjp-f-pris-exkl">Momsfri</span>
								<?php elseif ( $exmoms ) : ?>
									<span class="hjp-f-pris-exkl"><?php echo $har_pris ? esc_html( hjp_format_kr( $row['pris'] ) ) : ''; ?><?php if ( $har_pris ) : ?><span class="hjp-f-sr"> exklusive moms</span><?php endif; ?></span>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
				<ul class="hjp-f-rader">
					<?php foreach ( $grupp['rader'] as $row ) : ?>
						<li class="hjp-f-rad">
							<span class="hjp-f-namn">
								<?php echo esc_html( $row['namn'] ); ?>
								<?php if ( ! empty( $row['period'] ) ) : ?>
									<span class="hjp-f-period"><?php echo esc_html( $row['period'] ); ?></span>
								<?php endif; ?>
							</span>
							<span class="hjp-f-pris">
								<?php if ( '' !== $row['pris'] ) : ?>
									<span class="hjp-f-inkl"><?php echo esc_html( hjp_format_kr( hjp_pris_inkl( $row, $moms ) ) ); ?></span>
									<?php if ( $exmoms ) : ?>
										<span class="hjp-f-exkl"><?php echo esc_html( hjp_format_kr( $row['pris'] ) ); ?><span class="hjp-f-exkl-text"><?php echo empty( $row['momsfri'] ) ? ' exkl. moms' : ' momsfri'; ?></span></span>
									<?php endif; ?>
								<?php else : ?>
									<span class="hjp-f-inkl">Pris på förfrågan</span>
								<?php endif; ?>
							</span>
						</li>
					<?php endforeach; ?>
				</ul>
				<?php endif; ?>
			</section>
		<?php endforeach; ?>
		<?php
		$noter = array_filter( array_map( 'trim', explode( "\n", (string) $data['noter'] ) ) );
		if ( 'nej' !== $atts['noter'] && $noter ) :
			?>
			<ul class="hjp-f-noter">
				<?php foreach ( $noter as $not ) : ?>
					<li><?php echo esc_html( $not ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
	<?php
	return trim( ob_get_clean() );
}

/**
 * [hjuviks_aktuellt] – vad som gäller i hamnen just nu och nästa datum, efter dagens datum
 * i sajtens tidszon. Säsong 1 april–31 oktober, vinterplatsavtal senast 1 oktober,
 * vinterplats 1 november–31 mars.
 */
function hjp_aktuellt_lage( $manad, $dag ) {
	if ( $manad >= 11 || $manad <= 3 ) {
		return array(
			'nu'      => 'Vintersäsong',
			'nu_text' => '1 november till 31 mars',
			'nasta'   => '1 april',
			'n_text'  => 'Säsongen börjar',
		);
	}
	if ( $manad < 10 || ( 10 === $manad && 1 === $dag ) ) {
		return array(
			'nu'      => 'Båtsäsong',
			'nu_text' => '1 april till 31 oktober',
			'nasta'   => ( 10 === $manad ) ? 'I dag, 1 oktober' : '1 oktober',
			'n_text'  => 'Sista dag att begära vinterplats',
		);
	}
	return array(
		'nu'      => 'Båtsäsong',
		'nu_text' => '1 april till 31 oktober',
		'nasta'   => '31 oktober',
		'n_text'  => 'Båtar utan vinterplatsavtal ska vara upptagna',
	);
}

add_shortcode( 'hjuviks_aktuellt', function () {
	wp_enqueue_style( 'hjp-front' );
	$lage = hjp_aktuellt_lage( (int) wp_date( 'n' ), (int) wp_date( 'j' ) );
	ob_start();
	?>
	<div class="hjp-aktuellt">
		<div class="hjp-akt-del">
			<span class="hjp-akt-etikett">Just nu</span>
			<span class="hjp-akt-rubrik"><?php echo esc_html( $lage['nu'] ); ?></span>
			<span class="hjp-akt-text"><?php echo esc_html( $lage['nu_text'] ); ?></span>
		</div>
		<div class="hjp-akt-del">
			<span class="hjp-akt-etikett">Nästa</span>
			<span class="hjp-akt-rubrik"><?php echo esc_html( $lage['nasta'] ); ?></span>
			<span class="hjp-akt-text"><?php echo esc_html( $lage['n_text'] ); ?></span>
		</div>
	</div>
	<?php
	return trim( ob_get_clean() );
} );

/**
 * Elementors atomära text-widgetar rensar bort tabeller och klasser ur
 * kortkoders utdata. Därför ersätts [hjuviks_prislista] i den färdiga
 * sidans HTML i stället – skriv kortkoden som vanlig text i valfri widget.
 */
function hjp_replace_in_html( $html ) {
	if ( ! is_string( $html ) ) {
		return $html;
	}
	// [hjuviks_sasong] i valfri text (till exempel rubriken "Prislista [hjuviks_sasong]") blir
	// säsongen från fältet "Gäller för säsong" i prislistans admin.
	if ( false !== strpos( $html, '[hjuviks_sasong]' ) ) {
		$data = hjp_get_data();
		$html = str_replace( '[hjuviks_sasong]', esc_html( isset( $data['sasong'] ) ? $data['sasong'] : '' ), $html );
	}
	if ( false === strpos( $html, '[hjuviks_prislista' ) && false === strpos( $html, '[hjuviks_aktuellt' ) ) {
		return $html;
	}
	$kor = function ( $m ) {
		$attrs = html_entity_decode( $m[2], ENT_QUOTES, 'UTF-8' );
		$attrs = str_replace( array( '”', '“', '″', '„' ), '"', $attrs );
		$attrs = wp_strip_all_tags( $attrs );
		// Elementor kan göra mellanslaget efter kortkodens namn till ett hårt mellanslag.
		$attrs = trim( preg_replace( '/[\s\x{00A0}]+/u', ' ', $attrs ) );
		return do_shortcode( '[' . $m[1] . ( '' === $attrs ? '' : ' ' . $attrs ) . ']' );
	};
	// Först kortkoder som ensamma fyller ett stycke: stycket tas bort, eftersom en lista inte får ligga i en <p>.
	$html = preg_replace_callback( '/<p[^>]*>\s*\[(hjuviks_prislista|hjuviks_aktuellt)([^\]]*)\]\s*<\/p>/', $kor, $html );
	return preg_replace_callback( '/\[(hjuviks_prislista|hjuviks_aktuellt)([^\]]*)\]/', $kor, $html );
}
add_filter( 'elementor/frontend/the_content', 'hjp_replace_in_html', 20 );
add_filter( 'the_content', 'hjp_replace_in_html', 99 );

/**
 * Länk till prislistan direkt från tilläggslistan.
 */
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=hjuviks-prislista' ) ) . '">Redigera prislistan</a>' );
	return $links;
} );
