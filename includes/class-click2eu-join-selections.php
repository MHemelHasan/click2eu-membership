<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Normalization and validation for the Join Us selection purchase snapshot. */
final class Click2EU_Join_Selections {
	const MAX_CATEGORIES = 3;

	public static function work_countries() {
		return array(
			'DE' => 'Germany', 'NL' => 'Netherlands', 'AT' => 'Austria',
			'BE' => 'Belgium', 'IE' => 'Ireland', 'SE' => 'Sweden',
			'NO' => 'Norway', 'DK' => 'Denmark', 'FR' => 'France',
			'ES' => 'Spain', 'IT' => 'Italy', 'PT' => 'Portugal',
			'PL' => 'Poland', 'CZ' => 'Czechia', 'SI' => 'Slovenia',
			'HR' => 'Croatia', 'RS' => 'Serbia', 'MK' => 'North Macedonia',
			'ME' => 'Montenegro', 'XK' => 'Kosovo', 'AL' => 'Albania',
			'AE' => 'United Arab Emirates', 'QA' => 'Qatar', 'CA' => 'Canada',
		);
	}

	public static function candidate_countries() {
		if ( ! class_exists( 'WC_Countries' ) ) {
			return array();
		}
		$countries = function_exists( 'WC' ) && WC()->countries ? WC()->countries : new WC_Countries();
		$allowed   = $countries->get_allowed_countries();
		return is_array( $allowed ) ? $allowed : array();
	}

	private static function normalize_codes( $raw ) {
		if ( ! is_array( $raw ) || count( $raw ) > 100 ) {
			return new WP_Error( 'invalid_selection_payload', __( 'The submitted selection is invalid.', 'click2eu-membership' ) );
		}
		$codes = array();
		foreach ( $raw as $value ) {
			if ( ! is_scalar( $value ) ) {
				return new WP_Error( 'invalid_selection_payload', __( 'The submitted selection is invalid.', 'click2eu-membership' ) );
			}
			$code = strtoupper( sanitize_text_field( wp_unslash( (string) $value ) ) );
			if ( '' !== $code && ! in_array( $code, $codes, true ) ) {
				$codes[] = $code;
			}
		}
		return $codes;
	}

	public static function validate_work_countries( $raw ) {
		$codes = self::normalize_codes( $raw );
		if ( is_wp_error( $codes ) || ! $codes ) {
			return is_wp_error( $codes ) ? $codes : new WP_Error( 'invalid_work_countries', __( 'Select at least one work country.', 'click2eu-membership' ) );
		}
		$allowed = self::work_countries();
		foreach ( $codes as $code ) {
			if ( ! isset( $allowed[ $code ] ) ) {
				return new WP_Error( 'invalid_work_countries', __( 'One or more work countries are invalid.', 'click2eu-membership' ) );
			}
		}
		return array( 'codes' => $codes, 'labels' => array_map( static function ( $code ) use ( $allowed ) { return $allowed[ $code ]; }, $codes ) );
	}

	public static function validate_categories( $raw ) {
		if ( ! is_array( $raw ) || count( $raw ) > 20 ) {
			return new WP_Error( 'invalid_categories', __( 'Select between one and three job categories.', 'click2eu-membership' ) );
		}
		$ids = array();
		foreach ( $raw as $value ) {
			if ( ! is_scalar( $value ) ) {
				return new WP_Error( 'invalid_categories', __( 'The job-category selection is invalid.', 'click2eu-membership' ) );
			}
			$id = absint( $value );
			if ( $id && ! in_array( $id, $ids, true ) ) {
				$ids[] = $id;
			}
		}
		if ( ! $ids || count( $ids ) > self::MAX_CATEGORIES || ! taxonomy_exists( Click2EU_Category_Access::JOB_TAXONOMY ) ) {
			return new WP_Error( 'invalid_categories', __( 'Select between one and three job categories.', 'click2eu-membership' ) );
		}
		$labels = array();
		foreach ( $ids as $id ) {
			$term = get_term( $id, Click2EU_Category_Access::JOB_TAXONOMY );
			if ( ! $term || is_wp_error( $term ) || Click2EU_Category_Access::JOB_TAXONOMY !== $term->taxonomy ) {
				return new WP_Error( 'invalid_categories', __( 'One or more job categories are invalid.', 'click2eu-membership' ) );
			}
			$labels[] = sanitize_text_field( $term->name );
		}
		return array( 'ids' => $ids, 'labels' => $labels );
	}

	public static function validate_candidate_country( $raw ) {
		$code    = strtoupper( sanitize_text_field( wp_unslash( is_scalar( $raw ) ? (string) $raw : '' ) ) );
		$allowed = self::candidate_countries();
		return $code && isset( $allowed[ $code ] )
			? array( 'code' => $code, 'label' => sanitize_text_field( $allowed[ $code ] ) )
			: new WP_Error( 'invalid_candidate_country', __( 'Select a valid country of residence.', 'click2eu-membership' ) );
	}

	public static function membership_category_ids( $membership ) {
		$ids = array();
		if ( is_object( $membership ) && ! empty( $membership->category_term_ids ) ) {
			$decoded = json_decode( $membership->category_term_ids, true );
			if ( is_array( $decoded ) ) {
				$ids = array_values( array_unique( array_filter( array_map( 'absint', $decoded ) ) ) );
			}
		}
		if ( ! $ids && is_object( $membership ) && ! empty( $membership->category_term_id ) ) {
			$ids[] = absint( $membership->category_term_id );
		}
		return array_slice( $ids, 0, self::MAX_CATEGORIES );
	}

	public static function membership_category_labels( $membership ) {
		$labels = array();
		if ( is_object( $membership ) && ! empty( $membership->category_labels ) ) {
			$decoded = json_decode( $membership->category_labels, true );
			if ( is_array( $decoded ) ) {
				$labels = array_values( array_filter( array_map( 'sanitize_text_field', $decoded ) ) );
			}
		}
		if ( ! $labels && is_object( $membership ) && ! empty( $membership->category_label ) ) {
			$labels[] = sanitize_text_field( $membership->category_label );
		}
		return array_slice( $labels, 0, self::MAX_CATEGORIES );
	}

	public static function category_sets_equal( $left, $right ) {
		$left  = array_values( array_unique( array_filter( array_map( 'absint', (array) $left ) ) ) );
		$right = array_values( array_unique( array_filter( array_map( 'absint', (array) $right ) ) ) );
		sort( $left, SORT_NUMERIC );
		sort( $right, SORT_NUMERIC );
		return $left === $right;
	}

	public static function order_snapshot( $order ) {
		if ( ! $order || ! method_exists( $order, 'get_meta' ) ) {
			return array();
		}
		return array(
			'work_country_codes'     => (array) $order->get_meta( '_click2eu_work_country_codes', true ),
			'work_country_labels'    => (array) $order->get_meta( '_click2eu_work_country_labels', true ),
			'candidate_country'      => sanitize_text_field( $order->get_meta( '_click2eu_candidate_country', true ) ),
			'candidate_country_label'=> sanitize_text_field( $order->get_meta( '_click2eu_candidate_country_label', true ) ),
		);
	}
}
