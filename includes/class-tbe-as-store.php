<?php
/**
 * Storage, defaults and validation of the statement data.
 *
 * @package TBE_Accessibility_Statement
 */

defined( 'ABSPATH' ) || exit;

/**
 * Keeps the statement in a single option and validates everything that goes in.
 */
class TBE_AS_Store {

	const OPTION = 'tbe_as_settings';

	const SECTORS    = array( 'private', 'public' );
	const FRAMEWORKS = array( 'none', 'wad', 'eaa' );
	const COUNTRIES  = array( 'es', 'other' );
	const STANDARDS  = array( 'wcag22aa', 'wcag21aa', 'en301549' );
	const STATUSES   = array( 'evaluation', 'full', 'partial', 'non' );
	const METHODS    = array( 'self', 'third', 'both' );
	const REASONS    = array( 'noncompliance', 'burden', 'scope' );

	/**
	 * Fields that hold free text in each language. Value: true when the field
	 * accepts several paragraphs.
	 */
	const TEXT_FIELDS = array(
		'scope'            => false,
		'method_details'   => true,
		'enforcement_body' => false,
		'enforcement_text' => true,
		'additional'       => true,
	);

	/**
	 * Default data for a fresh install.
	 *
	 * @return array
	 */
	public static function defaults() {
		$languages = array_values( array_unique( array( self::site_locale(), 'en_GB' ) ) );
		return array(
			'version'          => 1,
			'languages'        => $languages,
			'org_name'         => (string) get_bloginfo( 'name' ),
			'sector'           => 'private',
			'framework'        => 'none',
			'country'          => 0 === strpos( self::site_locale(), 'es_' ) ? 'es' : 'other',
			'standard'         => 'wcag22aa',
			'status'           => 'evaluation',
			'items'            => array(),
			'prepared_date'    => '',
			'last_review_date' => '',
			'method'           => 'self',
			'evaluator'        => '',
			'contact_email'    => (string) get_option( 'admin_email' ),
			'contact_phone'    => '',
			'contact_form_url' => '',
			'response_days'    => 0,
			'enforcement_url'  => '',
			'heading_level'    => 2,
			'text'             => array_fill_keys( array_keys( self::TEXT_FIELDS ), array() ),
			'pages'            => array(),
		);
	}

	/**
	 * The stored data merged over the defaults.
	 *
	 * @return array
	 */
	public static function get() {
		$stored = get_option( self::OPTION, array() );
		$data   = array_merge( self::defaults(), is_array( $stored ) ? $stored : array() );
		foreach ( array_keys( self::TEXT_FIELDS ) as $field ) {
			if ( ! isset( $data['text'][ $field ] ) || ! is_array( $data['text'][ $field ] ) ) {
				$data['text'][ $field ] = array();
			}
		}
		if ( empty( $data['languages'] ) ) {
			$data['languages'] = array( self::site_locale() );
		}
		return $data;
	}

	/**
	 * Saves already validated data.
	 *
	 * @param array $data Validated data.
	 * @return void
	 */
	public static function save( array $data ) {
		update_option( self::OPTION, $data, false );
	}

	/**
	 * The site locale, ignoring the language of the current user.
	 *
	 * @return string
	 */
	public static function site_locale() {
		$locale = (string) get_option( 'WPLANG' );
		return '' === $locale ? 'en_US' : $locale;
	}

	/**
	 * Readable name of a locale, in its own language.
	 *
	 * @param string $locale Locale code.
	 * @return string
	 */
	public static function language_name( $locale ) {
		$names = array(
			'ca'    => 'Català',
			'de_DE' => 'Deutsch',
			'en_GB' => 'English (UK)',
			'en_US' => 'English (US)',
			'es_ES' => 'Español',
			'es_MX' => 'Español de México',
			'eu'    => 'Euskara',
			'fr_FR' => 'Français',
			'gl_ES' => 'Galego',
			'it_IT' => 'Italiano',
			'nl_NL' => 'Nederlands',
			'pt_PT' => 'Português',
			'pt_BR' => 'Português do Brasil',
		);
		return isset( $names[ $locale ] ) ? $names[ $locale ] : $locale;
	}

	/**
	 * Finds which configured language matches a requested one. Accepts
	 * a full locale (es_ES), a language code (es) or a BCP 47 tag (en-GB).
	 *
	 * @param string $requested Requested language.
	 * @param array  $languages Configured locales.
	 * @return string The matching locale, or the first configured one.
	 */
	public static function match_locale( $requested, array $languages ) {
		$requested = str_replace( '-', '_', trim( (string) $requested ) );
		if ( '' !== $requested ) {
			foreach ( $languages as $locale ) {
				if ( strtolower( $locale ) === strtolower( $requested ) ) {
					return $locale;
				}
			}
			$prefix = strtolower( strtok( $requested, '_' ) );
			foreach ( $languages as $locale ) {
				if ( strtolower( strtok( $locale, '_' ) ) === $prefix ) {
					return $locale;
				}
			}
		}
		return (string) reset( $languages );
	}

	/**
	 * Validates the data sent by the edit form.
	 *
	 * @param array $input Raw input, already unslashed.
	 * @param array $current Data currently stored, used for keys the form does not send.
	 * @return array { data: array, errors: array of [field_id, message] }
	 */
	public static function validate( array $input, array $current ) {
		$errors = array();
		$data   = $current;

		$languages = array();
		$raw_langs = isset( $input['languages'] ) ? (string) $input['languages'] : '';
		foreach ( preg_split( '/[\s,;]+/', $raw_langs ) as $locale ) {
			$locale = trim( $locale );
			if ( '' === $locale ) {
				continue;
			}
			if ( ! preg_match( '/^[a-z]{2,3}(_[A-Z]{2})?(_[a-z]+)?$/', $locale ) ) {
				$errors[] = array(
					'tbe-as-languages',
					/* translators: %s: what the person typed. */
					sprintf( __( '“%s” is not a valid locale code. Use codes such as es_ES or en_GB.', 'tbe-accessibility-statement' ), $locale ),
				);
				continue;
			}
			$languages[] = $locale;
		}
		$languages = array_values( array_unique( $languages ) );
		if ( empty( $languages ) && empty( $errors ) ) {
			$errors[] = array( 'tbe-as-languages', __( 'Add at least one language.', 'tbe-accessibility-statement' ) );
		}
		$data['languages'] = $languages ? $languages : $current['languages'];

		$data['org_name'] = sanitize_text_field( isset( $input['org_name'] ) ? $input['org_name'] : '' );
		if ( '' === $data['org_name'] ) {
			$errors[] = array( 'tbe-as-org_name', __( 'Write the name of the organisation.', 'tbe-accessibility-statement' ) );
		}

		$data['sector']    = self::pick( $input, 'sector', self::SECTORS );
		$data['framework'] = self::pick( $input, 'framework', self::FRAMEWORKS );
		$data['country']   = self::pick( $input, 'country', self::COUNTRIES );
		$data['standard']  = self::pick( $input, 'standard', self::STANDARDS );
		$data['status']    = self::pick( $input, 'status', self::STATUSES );
		$data['method']    = self::pick( $input, 'method', self::METHODS );
		$data['evaluator'] = sanitize_text_field( isset( $input['evaluator'] ) ? $input['evaluator'] : '' );

		$level                 = isset( $input['heading_level'] ) ? (int) $input['heading_level'] : 2;
		$data['heading_level'] = min( 5, max( 2, $level ) );

		foreach ( array( 'prepared_date', 'last_review_date' ) as $field ) {
			$value = isset( $input[ $field ] ) ? trim( (string) $input[ $field ] ) : '';
			if ( '' !== $value && ! self::is_date( $value ) ) {
				$errors[] = array( 'tbe-as-' . $field, __( 'Use a valid date.', 'tbe-accessibility-statement' ) );
				$value    = sanitize_text_field( $value );
			}
			$data[ $field ] = $value;
		}
		if ( '' === $data['prepared_date'] && ! self::has_error( $errors, 'tbe-as-prepared_date' ) ) {
			$errors[] = array( 'tbe-as-prepared_date', __( 'Write the date on which the statement was prepared.', 'tbe-accessibility-statement' ) );
		}
		if ( self::is_date( $data['prepared_date'] ) && self::is_date( $data['last_review_date'] ) && $data['last_review_date'] < $data['prepared_date'] ) {
			$errors[] = array( 'tbe-as-last_review_date', __( 'The last review cannot be earlier than the date of preparation.', 'tbe-accessibility-statement' ) );
		}

		$email = isset( $input['contact_email'] ) ? trim( (string) $input['contact_email'] ) : '';
		if ( '' !== $email && ! is_email( $email ) ) {
			$errors[] = array( 'tbe-as-contact_email', __( 'The email address is not valid.', 'tbe-accessibility-statement' ) );
		}
		$data['contact_email'] = is_email( $email ) ? sanitize_email( $email ) : sanitize_text_field( $email );

		$phone = isset( $input['contact_phone'] ) ? trim( (string) $input['contact_phone'] ) : '';
		if ( '' !== $phone && ! preg_match( '/^\+?[0-9 ().-]{6,20}$/', $phone ) ) {
			$errors[] = array( 'tbe-as-contact_phone', __( 'The phone number can only have digits, spaces, brackets, dots, hyphens and a leading plus sign.', 'tbe-accessibility-statement' ) );
		}
		$data['contact_phone'] = sanitize_text_field( $phone );

		foreach ( array( 'contact_form_url', 'enforcement_url' ) as $field ) {
			$url = isset( $input[ $field ] ) ? trim( (string) $input[ $field ] ) : '';
			if ( '' !== $url && ! self::is_web_url( $url ) ) {
				$errors[] = array( 'tbe-as-' . $field, __( 'Use a web address that starts with https:// or http://.', 'tbe-accessibility-statement' ) );
				$data[ $field ] = sanitize_text_field( $url );
				continue;
			}
			$data[ $field ] = '' === $url ? '' : esc_url_raw( $url, array( 'http', 'https' ) );
		}

		if ( '' === $email && '' === $phone && '' === trim( (string) ( isset( $input['contact_form_url'] ) ? $input['contact_form_url'] : '' ) ) ) {
			$errors[] = array( 'tbe-as-contact_email', __( 'Give at least one way to contact you: an email address, a phone number or a contact form.', 'tbe-accessibility-statement' ) );
		}

		$days                  = isset( $input['response_days'] ) ? (int) $input['response_days'] : 0;
		$data['response_days'] = min( 90, max( 0, $days ) );

		$text = array();
		foreach ( self::TEXT_FIELDS as $field => $multiline ) {
			$text[ $field ] = isset( $current['text'][ $field ] ) && is_array( $current['text'][ $field ] ) ? $current['text'][ $field ] : array();
			foreach ( $data['languages'] as $locale ) {
				$value                     = isset( $input['text'][ $field ][ $locale ] ) ? (string) $input['text'][ $field ][ $locale ] : '';
				$text[ $field ][ $locale ] = self::clean_text( $value, $multiline );
			}
		}
		$data['text'] = $text;

		$items     = array();
		$raw_items = isset( $input['items'] ) && is_array( $input['items'] ) ? array_values( $input['items'] ) : array();
		foreach ( $raw_items as $raw ) {
			if ( ! is_array( $raw ) ) {
				continue;
			}
			$index  = count( $items );
			$number = $index + 1;
			$item   = array(
				'reason'    => self::pick( $raw, 'reason', self::REASONS ),
				'criterion' => isset( $raw['criterion'] ) ? sanitize_text_field( $raw['criterion'] ) : '',
				'fix_date'  => isset( $raw['fix_date'] ) ? sanitize_text_field( $raw['fix_date'] ) : '',
				'text'      => array(),
			);
			$has_text = false;
			foreach ( $data['languages'] as $locale ) {
				$value                    = isset( $raw['text'][ $locale ] ) ? self::clean_text( (string) $raw['text'][ $locale ], false ) : '';
				$item['text'][ $locale ] = $value;
				$has_text                 = $has_text || '' !== $value;
			}
			if ( ! $has_text && '' === $item['criterion'] && '' === $item['fix_date'] ) {
				continue;
			}
			if ( ! $has_text ) {
				$errors[] = array(
					'tbe-as-item-' . $index . '-text',
					/* translators: %d: number of the item in the list. */
					sprintf( __( 'Item %d: describe the content that is not accessible.', 'tbe-accessibility-statement' ), $number ),
				);
			}
			if ( '' !== $item['criterion'] && ! preg_match( '/^[1-4]\.[0-9]{1,2}\.[0-9]{1,2}$/', $item['criterion'] ) ) {
				$errors[] = array(
					'tbe-as-item-' . $index . '-criterion',
					/* translators: %d: number of the item in the list. */
					sprintf( __( 'Item %d: write the success criterion as numbers, for example 1.4.3.', 'tbe-accessibility-statement' ), $number ),
				);
			}
			if ( '' !== $item['fix_date'] && ! self::is_date( $item['fix_date'] ) ) {
				$errors[] = array(
					'tbe-as-item-' . $index . '-fix_date',
					/* translators: %d: number of the item in the list. */
					sprintf( __( 'Item %d: use a valid date.', 'tbe-accessibility-statement' ), $number ),
				);
			}
			$items[] = $item;
		}
		$data['items'] = $items;

		return array(
			'data'   => $data,
			'errors' => $errors,
		);
	}

	/**
	 * Problems that do not stop saving but make the statement incomplete.
	 *
	 * @param array $data Statement data.
	 * @return string[]
	 */
	public static function warnings( array $data ) {
		$warnings = array();
		if ( in_array( $data['status'], array( 'partial', 'non' ), true ) && empty( $data['items'] ) ) {
			$warnings[] = __( 'The website is declared partially compliant or not compliant, but no content that is not accessible has been listed.', 'tbe-accessibility-statement' );
		}
		if ( 'public' === $data['sector'] && '' === $data['enforcement_url'] && '' === implode( '', $data['text']['enforcement_body'] ) && '' === implode( '', $data['text']['enforcement_text'] ) ) {
			$warnings[] = __( 'Public sector statements must explain the enforcement procedure and give the contact details of the enforcement body.', 'tbe-accessibility-statement' );
		}
		if ( self::review_overdue( $data ) ) {
			$warnings[] = __( 'The statement has not been reviewed for more than a year. Check it and update the date of the last review.', 'tbe-accessibility-statement' );
		}
		return $warnings;
	}

	/**
	 * Whether the statement is more than a year old.
	 *
	 * @param array $data Statement data.
	 * @return bool
	 */
	public static function review_overdue( array $data ) {
		$date = '' !== $data['last_review_date'] ? $data['last_review_date'] : $data['prepared_date'];
		if ( '' === $date ) {
			return false;
		}
		$limit = gmdate( 'Y-m-d', strtotime( '-1 year', current_time( 'timestamp', true ) ) );
		return $date < $limit;
	}

	/**
	 * Picks an allowed value from the input, or the first allowed value.
	 *
	 * @param array  $input   Input.
	 * @param string $key     Key.
	 * @param array  $allowed Allowed values.
	 * @return string
	 */
	private static function pick( array $input, $key, array $allowed ) {
		$value = isset( $input[ $key ] ) ? (string) $input[ $key ] : '';
		return in_array( $value, $allowed, true ) ? $value : $allowed[0];
	}

	/**
	 * Whether the list of errors already has one for a field.
	 *
	 * @param array  $errors Errors.
	 * @param string $field  Field id.
	 * @return bool
	 */
	private static function has_error( array $errors, $field ) {
		foreach ( $errors as $error ) {
			if ( $error[0] === $field ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether a string is a real date in Y-m-d format.
	 *
	 * @param string $value Value.
	 * @return bool
	 */
	public static function is_date( $value ) {
		if ( ! is_string( $value ) || ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m ) ) {
			return false;
		}
		return checkdate( (int) $m[2], (int) $m[3], (int) $m[1] );
	}

	/**
	 * Whether a string is an http or https address with a host.
	 *
	 * @param string $url Value.
	 * @return bool
	 */
	private static function is_web_url( $url ) {
		$parts = wp_parse_url( $url );
		return is_array( $parts ) && isset( $parts['scheme'], $parts['host'] ) && in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true );
	}

	/**
	 * Cleans free text. Allows links and basic emphasis; multiline fields
	 * also keep line breaks.
	 *
	 * @param string $value     Text.
	 * @param bool   $multiline Whether line breaks are kept.
	 * @return string
	 */
	public static function clean_text( $value, $multiline ) {
		$value = wp_kses( $value, self::allowed_html() );
		$value = trim( str_replace( "\r", '', $value ) );
		if ( ! $multiline ) {
			$value = preg_replace( '/\s+/', ' ', $value );
		}
		return $value;
	}

	/**
	 * Tags allowed in free text.
	 *
	 * @return array
	 */
	public static function allowed_html() {
		return array(
			'a'      => array(
				'href'     => true,
				'hreflang' => true,
				'lang'     => true,
			),
			'strong' => array(),
			'em'     => array(),
			'abbr'   => array( 'title' => true ),
			'span'   => array( 'lang' => true ),
		);
	}
}
