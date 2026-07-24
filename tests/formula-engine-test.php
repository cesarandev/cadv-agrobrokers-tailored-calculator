<?php
/**
 * Minimal engine assertions without loading WordPress.
 */

define( 'CADV_TT_TESTING', true );
require_once dirname( __DIR__ ) . '/includes/class-cadv-tt-formula-engine.php';

function cadv_tt_assert( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
}

$base = array(
	'crop'           => 'palma',
	'stage'          => 'production',
	'application'    => 'soil',
	'n_level'        => 'medium',
	'p_level'        => 'medium',
	'k_level'        => 'medium',
	'exclude_boron'  => false,
	'exclude_copper' => false,
);

$first  = CADV_TT_Formula_Engine::calculate( $base );
$second = CADV_TT_Formula_Engine::calculate( $base );

cadv_tt_assert( $first === $second, 'The same input must be deterministic.' );
cadv_tt_assert( 45 === $first['grade_total'], 'The demonstration grade must preserve its configured sum.' );
cadv_tt_assert( null === $first['dose_per_hectare'], 'The engine must never calculate a dose per hectare.' );
cadv_tt_assert( null === $first['total_quantity'], 'The engine must never calculate a total quantity.' );
cadv_tt_assert( 'simulation' === $first['status'], 'The technical status must be simulation.' );
cadv_tt_assert( 5 === count( $first['evidence_status'] ), 'The result must explain technical readiness.' );

$high_n            = $base;
$high_n['n_level'] = 'high';
$reduced_n         = CADV_TT_Formula_Engine::calculate( $high_n );
cadv_tt_assert( $reduced_n['n'] < $first['n'], 'A high N reading must reduce its relative simulation weight.' );

$fertigation                = $base;
$fertigation['application'] = 'fertigation';
$fertigation_result         = CADV_TT_Formula_Engine::calculate( $fertigation );
$water_requirement_found    = false;

foreach ( $fertigation_result['missing_requirements'] as $requirement ) {
	if ( false !== stripos( $requirement, 'agua' ) ) {
		$water_requirement_found = true;
	}
}

cadv_tt_assert( $water_requirement_found, 'Fertigation must request water and irrigation data.' );
fwrite( STDOUT, "PASS: formula engine safeguards verified.\n" );
