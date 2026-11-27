<?php
/**
 * Renders the statement as HTML in any of the configured languages.
 *
 * @package TBE_Accessibility_Statement
 */

defined( 'ABSPATH' ) || exit;

/**
 * Builds the statement from the stored data and the translated model text.
 */
class TBE_AS_Renderer {

	/**
	 * [tbe_accessibility_statement lang="es"]
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'lang' => '' ), is_array( $atts ) ? $atts : array(), 'tbe_accessibility_statement' );
		$data = TBE_AS_Store::get();
		return self::render( $data, self::resolve_locale( $atts['lang'], $data ) );
	}

	/**
	 * [tbe_accessibility_statement_link lang="es"]Text[/tbe_accessibility_statement_link]
	 *
	 * @param array|string $atts    Shortcode attributes.
	 * @param string|null  $content Link text.
	 * @return string
	 */
	public static function link_shortcode( $atts, $content = null ) {
		$atts   = shortcode_atts( array( 'lang' => '' ), is_array( $atts ) ? $atts : array(), 'tbe_accessibility_statement_link' );
		$data   = TBE_AS_Store::get();
		$locale = self::resolve_locale( $atts['lang'], $data );
		$id     = isset( $data['pages'][ $locale ] ) ? (int) $data['pages'][ $locale ] : 0;
		if ( ! $id || 'publish' !== get_post_status( $id ) ) {
			return '';
		}
		$state = self::switch_to( $locale );
		$text  = null !== $content && '' !== trim( $content ) ? wp_strip_all_tags( $content ) : __( 'Accessibility statement', 'tbe-accessibility-statement' );
		self::restore( $state );
		return sprintf( '<a href="%s">%s</a>', esc_url( get_permalink( $id ) ), esc_html( $text ) );
	}

	/**
	 * Picks the language to render: the one asked for, or the current one
	 * of the page (Polylang and WPML are taken into account).
	 *
	 * @param string $requested Requested language, may be empty.
	 * @param array  $data      Statement data.
	 * @return string
	 */
	public static function resolve_locale( $requested, array $data ) {
		if ( '' === trim( (string) $requested ) ) {
			if ( function_exists( 'pll_current_language' ) ) {
				$requested = (string) pll_current_language( 'locale' );
			} elseif ( has_filter( 'wpml_current_language' ) ) {
				$requested = (string) apply_filters( 'wpml_current_language', '' );
			} else {
				$requested = is_admin() ? TBE_AS_Store::site_locale() : get_locale();
			}
		}
		return TBE_AS_Store::match_locale( $requested, $data['languages'] );
	}

	/**
	 * Renders the full statement.
	 *
	 * @param array  $data   Statement data.
	 * @param string $locale Locale to render.
	 * @return string HTML.
	 */
	public static function render( array $data, $locale ) {
		$state = self::switch_to( $locale );
		$html  = self::build( $data, $locale );
		self::restore( $state );
		return $html;
	}

	/**
	 * Switches WordPress and the plugin translations to a locale.
	 *
	 * @param string $locale Locale.
	 * @return array State to pass to self::restore().
	 */
	private static function switch_to( $locale ) {
		$state = array(
			'previous' => tbe_as_current_locale(),
			'switched' => false,
		);
		if ( $state['previous'] !== $locale || determine_locale() !== $locale ) {
			$state['switched'] = (bool) switch_to_locale( $locale );
		}
		tbe_as_use_locale( $locale );
		return $state;
	}

	/**
	 * Goes back to the locale used before self::switch_to().
	 *
	 * @param array $state State returned by self::switch_to().
	 * @return void
	 */
	private static function restore( array $state ) {
		if ( $state['switched'] ) {
			restore_previous_locale();
		}
		tbe_as_use_locale( $state['previous'] );
	}

	/**
	 * Builds the HTML of the statement in the current locale.
	 *
	 * @param array  $data   Statement data.
	 * @param string $locale Locale whose free text is used.
	 * @return string
	 */
	private static function build( array $data, $locale ) {
		$h   = (int) $data['heading_level'];
		$sub = min( 6, $h + 1 );
		$org = esc_html( $data['org_name'] );
		$out = array();

		$scope = self::text( $data, 'scope', $locale );
		if ( '' === $scope ) {
			$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
			/* translators: %s: host name of the website, such as example.com. */
			$scope = esc_html( sprintf( __( 'the website %s', 'tbe-accessibility-statement' ), $host ) );
		}

		$law = self::law( $data );
		if ( '' !== $law ) {
			/* translators: 1: organisation name, 2: what the statement covers, such as "the website example.com", 3: name of the law. */
			$intro = sprintf( esc_html__( '%1$s is committed to making %2$s accessible, in accordance with %3$s.', 'tbe-accessibility-statement' ), $org, $scope, esc_html( $law ) );
		} else {
			/* translators: 1: organisation name, 2: what the statement covers, such as "the website example.com". */
			$intro = sprintf( esc_html__( '%1$s is committed to making %2$s accessible to everyone.', 'tbe-accessibility-statement' ), $org, $scope );
		}
		$out[] = '<p>' . $intro . '</p>';
		/* translators: %s: what the statement covers, such as "the website example.com". */
		$out[] = '<p>' . sprintf( esc_html__( 'This accessibility statement applies to %s.', 'tbe-accessibility-statement' ), $scope ) . '</p>';

		// Compliance status.
		$standard = esc_html( self::standard( $data['standard'] ) );
		$out[]    = self::heading( $h, __( 'Compliance status', 'tbe-accessibility-statement' ) );
		switch ( $data['status'] ) {
			case 'full':
				/* translators: %s: name of the standard, such as "level AA of the Web Content Accessibility Guidelines (WCAG) 2.2". */
				$out[] = '<p>' . sprintf( esc_html__( 'This website is fully compliant with %s.', 'tbe-accessibility-statement' ), $standard ) . '</p>';
				break;
			case 'partial':
				/* translators: %s: name of the standard. */
				$out[] = '<p>' . sprintf( esc_html__( 'This website is partially compliant with %s, due to the exceptions and the lack of compliance described below.', 'tbe-accessibility-statement' ), $standard ) . '</p>';
				break;
			case 'non':
				/* translators: %s: name of the standard. */
				$out[] = '<p>' . sprintf( esc_html__( 'This website is not compliant with %s. The exceptions and the lack of compliance are described below.', 'tbe-accessibility-statement' ), $standard ) . '</p>';
				break;
			default:
				/* translators: %s: name of the standard. */
				$out[] = '<p>' . sprintf( esc_html__( 'We are evaluating this website against %s, so we do not declare a conformance level yet.', 'tbe-accessibility-statement' ), $standard ) . ' ' . esc_html__( 'When the evaluation is complete we will publish the result, the list of content that is not yet accessible and the plan to fix it.', 'tbe-accessibility-statement' ) . '</p>';
		}

		// Content that is not accessible.
		if ( 'full' !== $data['status'] ) {
			$groups = array(
				'noncompliance' => __( 'Lack of compliance with the requirements', 'tbe-accessibility-statement' ),
				'burden'        => __( 'Disproportionate burden', 'tbe-accessibility-statement' ),
				'scope'         => __( 'Content outside the scope of the applicable legislation', 'tbe-accessibility-statement' ),
			);
			$lists  = array();
			foreach ( $groups as $reason => $title ) {
				$lines = array();
				foreach ( $data['items'] as $item ) {
					if ( $item['reason'] !== $reason ) {
						continue;
					}
					$line = self::item_text( $item, $locale );
					if ( '' !== $line ) {
						$lines[] = '<li>' . $line . '</li>';
					}
				}
				if ( $lines ) {
					$lists[] = self::heading( $sub, $title ) . '<ul>' . implode( '', $lines ) . '</ul>';
				}
			}
			if ( $lists || 'evaluation' === $data['status'] ) {
				$out[] = self::heading( $h, __( 'Content that is not accessible', 'tbe-accessibility-statement' ) );
				if ( $lists ) {
					$out[] = '<p>' . esc_html__( 'The content listed below is not accessible for the following reasons.', 'tbe-accessibility-statement' ) . '</p>';
					$out[] = implode( '', $lists );
				} else {
					$out[] = '<p>' . esc_html__( 'We will publish this list when the evaluation is complete.', 'tbe-accessibility-statement' ) . '</p>';
				}
			}
		}

		// Preparation.
		$out[] = self::heading( $h, __( 'Preparation of this statement', 'tbe-accessibility-statement' ) );
		$prep  = array();
		if ( '' !== $data['prepared_date'] ) {
			/* translators: %s: date. */
			$prep[] = sprintf( esc_html__( 'We prepared this statement on %s.', 'tbe-accessibility-statement' ), self::date( $data['prepared_date'] ) );
		}
		$evaluator = esc_html( $data['evaluator'] );
		if ( 'third' === $data['method'] ) {
			$prep[] = '' !== $evaluator
				/* translators: %s: name of the company or person who did the assessment. */
				? sprintf( esc_html__( 'We based it on an assessment carried out by a third party, %s.', 'tbe-accessibility-statement' ), $evaluator )
				: esc_html__( 'We based it on an assessment carried out by a third party.', 'tbe-accessibility-statement' );
		} elseif ( 'both' === $data['method'] ) {
			$prep[] = '' !== $evaluator
				/* translators: 1: organisation name, 2: name of the third party. */
				? sprintf( esc_html__( 'We based it on a self-assessment carried out by %1$s and an assessment carried out by a third party, %2$s.', 'tbe-accessibility-statement' ), $org, $evaluator )
				/* translators: %s: organisation name. */
				: sprintf( esc_html__( 'We based it on a self-assessment carried out by %s and an assessment carried out by a third party.', 'tbe-accessibility-statement' ), $org );
		} else {
			/* translators: %s: organisation name. */
			$prep[] = sprintf( esc_html__( 'We based it on a self-assessment carried out by %s.', 'tbe-accessibility-statement' ), $org );
		}
		$out[]   = '<p>' . implode( ' ', $prep ) . '</p>';
		$details = self::text( $data, 'method_details', $locale );
		if ( '' !== $details ) {
			$out[] = wpautop( $details );
		}
		$review = '';
		if ( '' !== $data['last_review_date'] && $data['last_review_date'] !== $data['prepared_date'] ) {
			/* translators: %s: date. */
			$review = sprintf( esc_html__( 'We last reviewed it on %s.', 'tbe-accessibility-statement' ), self::date( $data['last_review_date'] ) ) . ' ';
		}
		$out[] = '<p>' . $review . esc_html__( 'We review it at least once a year and whenever we make significant changes to the website.', 'tbe-accessibility-statement' ) . '</p>';

		// Feedback and contact.
		$out[]    = self::heading( $h, __( 'Feedback and contact details', 'tbe-accessibility-statement' ) );
		$out[]    = '<p>' . esc_html__( 'If you find an accessibility barrier, or you need any content in an accessible format, please tell us.', 'tbe-accessibility-statement' ) . '</p>';
		$channels = array();
		if ( '' !== $data['contact_email'] ) {
			$channels[] = '<li>' . esc_html__( 'Email:', 'tbe-accessibility-statement' ) . ' <a href="mailto:' . esc_attr( antispambot( $data['contact_email'] ) ) . '">' . esc_html( antispambot( $data['contact_email'] ) ) . '</a></li>';
		}
		if ( '' !== $data['contact_phone'] ) {
			$tel        = preg_replace( '/[^0-9+]/', '', $data['contact_phone'] );
			$channels[] = '<li>' . esc_html__( 'Phone:', 'tbe-accessibility-statement' ) . ' <a href="tel:' . esc_attr( $tel ) . '">' . esc_html( $data['contact_phone'] ) . '</a></li>';
		}
		if ( '' !== $data['contact_form_url'] ) {
			$channels[] = '<li><a href="' . esc_url( $data['contact_form_url'] ) . '">' . esc_html__( 'Contact form', 'tbe-accessibility-statement' ) . '</a></li>';
		}
		if ( $channels ) {
			$out[] = '<ul>' . implode( '', $channels ) . '</ul>';
		}
		$reply = esc_html__( 'Please include the address of the page and a description of the problem.', 'tbe-accessibility-statement' );
		if ( $data['response_days'] > 0 ) {
			$days   = (int) $data['response_days'];
			/* translators: %d: number of working days. */
			$reply .= ' ' . esc_html( sprintf( _n( 'We will reply within %d working day.', 'We will reply within %d working days.', $days, 'tbe-accessibility-statement' ), $days ) );
		}
		$out[] = '<p>' . $reply . '</p>';

		// Enforcement procedure.
		$body     = self::text( $data, 'enforcement_body', $locale );
		$proc     = self::text( $data, 'enforcement_text', $locale );
		$url      = $data['enforcement_url'];
		$is_spain = 'es' === $data['country'];
		if ( '' !== $body || '' !== $proc || '' !== $url || 'public' === $data['sector'] ) {
			$out[] = self::heading( $h, __( 'Enforcement procedure', 'tbe-accessibility-statement' ) );
			if ( '' !== $proc ) {
				$out[] = wpautop( $proc );
			} elseif ( 'public' === $data['sector'] && $is_spain ) {
				$out[] = '<p>' . esc_html__( 'If you are not satisfied with our reply to your communication or complaint, you can start the claim procedure set out in Royal Decree 1112/2018, of 7 September, on the accessibility of the websites and mobile applications of the public sector.', 'tbe-accessibility-statement' ) . '</p>';
			} else {
				$out[] = '<p>' . esc_html__( 'If you are not satisfied with our reply, you can contact the enforcement body.', 'tbe-accessibility-statement' ) . '</p>';
			}
			if ( '' !== $body || '' !== $url ) {
				$name  = '' !== $body ? $body : esc_html( $url );
				$label = '' !== $url ? '<a href="' . esc_url( $url ) . '">' . $name . '</a>' : $name;
				$out[] = '<p>' . esc_html__( 'Enforcement body:', 'tbe-accessibility-statement' ) . ' ' . $label . '</p>';
			}
		}

		// Additional information.
		$additional = self::text( $data, 'additional', $locale );
		if ( '' !== $additional ) {
			$out[] = self::heading( $h, __( 'Additional information', 'tbe-accessibility-statement' ) );
			$out[] = wpautop( $additional );
		}

		$lang = str_replace( '_', '-', $locale );
		$html = '<div class="tbe-accessibility-statement" lang="' . esc_attr( $lang ) . '">' . implode( "\n", $out ) . '</div>';

		/**
		 * Filters the HTML of the statement.
		 *
		 * @param string $html   HTML.
		 * @param array  $data   Statement data.
		 * @param string $locale Locale.
		 */
		return (string) apply_filters( 'tbe_as_statement_html', $html, $data, $locale );
	}

	/**
	 * One line of the list of content that is not accessible.
	 *
	 * @param array  $item   Item.
	 * @param string $locale Locale.
	 * @return string
	 */
	private static function item_text( array $item, $locale ) {
		$text = isset( $item['text'][ $locale ] ) ? $item['text'][ $locale ] : '';
		if ( '' === $text ) {
			return '';
		}
		$text  = rtrim( $text );
		$parts = array( preg_match( '/[.!?:]$/u', $text ) ? $text : $text . '.' );
		if ( '' !== $item['criterion'] ) {
			/* translators: %s: number of a WCAG success criterion, such as 1.4.3. */
			$parts[] = esc_html( sprintf( __( 'WCAG success criterion %s.', 'tbe-accessibility-statement' ), $item['criterion'] ) );
		}
		if ( '' !== $item['fix_date'] ) {
			/* translators: %s: date. */
			$parts[] = sprintf( esc_html__( 'We plan to fix it by %s.', 'tbe-accessibility-statement' ), self::date( $item['fix_date'] ) );
		}
		return implode( ' ', $parts );
	}

	/**
	 * Free text of a field in a locale, already safe for output.
	 *
	 * @param array  $data   Statement data.
	 * @param string $field  Field.
	 * @param string $locale Locale.
	 * @return string
	 */
	private static function text( array $data, $field, $locale ) {
		$value = isset( $data['text'][ $field ][ $locale ] ) ? (string) $data['text'][ $field ][ $locale ] : '';
		return wp_kses( $value, TBE_AS_Store::allowed_html() );
	}

	/**
	 * Name of the law the statement refers to, in the current locale.
	 *
	 * @param array $data Statement data.
	 * @return string
	 */
	private static function law( array $data ) {
		$spain = 'es' === $data['country'];
		if ( 'wad' === $data['framework'] ) {
			return $spain
				? __( 'Royal Decree 1112/2018, of 7 September, on the accessibility of the websites and mobile applications of the public sector', 'tbe-accessibility-statement' )
				: __( 'Directive (EU) 2016/2102 on the accessibility of the websites and mobile applications of public sector bodies', 'tbe-accessibility-statement' );
		}
		if ( 'eaa' === $data['framework'] ) {
			return $spain
				? __( 'Law 11/2023, of 8 May, which transposes Directive (EU) 2019/882 on the accessibility requirements for products and services', 'tbe-accessibility-statement' )
				: __( 'Directive (EU) 2019/882 on the accessibility requirements for products and services (European Accessibility Act)', 'tbe-accessibility-statement' );
		}
		return '';
	}

	/**
	 * Name of a standard, in the current locale.
	 *
	 * @param string $standard Standard key.
	 * @return string
	 */
	public static function standard( $standard ) {
		switch ( $standard ) {
			case 'wcag21aa':
				return __( 'level AA of the Web Content Accessibility Guidelines (WCAG) 2.1', 'tbe-accessibility-statement' );
			case 'en301549':
				return __( 'the harmonised standard EN 301 549 V3.2.1 (2021-03), which includes level AA of WCAG 2.1', 'tbe-accessibility-statement' );
			default:
				return __( 'level AA of the Web Content Accessibility Guidelines (WCAG) 2.2', 'tbe-accessibility-statement' );
		}
	}

	/**
	 * A heading at a given level.
	 *
	 * @param int    $level Level.
	 * @param string $text  Text.
	 * @return string
	 */
	private static function heading( $level, $text ) {
		return sprintf( '<h%1$d>%2$s</h%1$d>', (int) $level, esc_html( $text ) );
	}

	/**
	 * A date in the long format of the current locale, inside a time element.
	 * Month names come from the plugin translations, so they are right even
	 * when WordPress does not have the language installed.
	 *
	 * @param string $ymd Date in Y-m-d.
	 * @return string
	 */
	private static function date( $ymd ) {
		list( $year, $month, $day ) = array_map( 'intval', explode( '-', $ymd ) );
		$months = array(
			1  => _x( 'January', 'month name', 'tbe-accessibility-statement' ),
			2  => _x( 'February', 'month name', 'tbe-accessibility-statement' ),
			3  => _x( 'March', 'month name', 'tbe-accessibility-statement' ),
			4  => _x( 'April', 'month name', 'tbe-accessibility-statement' ),
			5  => _x( 'May', 'month name', 'tbe-accessibility-statement' ),
			6  => _x( 'June', 'month name', 'tbe-accessibility-statement' ),
			7  => _x( 'July', 'month name', 'tbe-accessibility-statement' ),
			8  => _x( 'August', 'month name', 'tbe-accessibility-statement' ),
			9  => _x( 'September', 'month name', 'tbe-accessibility-statement' ),
			10 => _x( 'October', 'month name', 'tbe-accessibility-statement' ),
			11 => _x( 'November', 'month name', 'tbe-accessibility-statement' ),
			12 => _x( 'December', 'month name', 'tbe-accessibility-statement' ),
		);
		/* translators: long date. 1: day of the month, 2: name of the month, 3: year. */
		$text = sprintf( __( '%1$d %2$s %3$d', 'tbe-accessibility-statement' ), $day, isset( $months[ $month ] ) ? $months[ $month ] : '', $year );
		return '<time datetime="' . esc_attr( $ymd ) . '">' . esc_html( $text ) . '</time>';
	}
}
