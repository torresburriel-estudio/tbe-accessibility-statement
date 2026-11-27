<?php
/**
 * Dashboard screens: edit, preview and pages.
 *
 * @package TBE_Accessibility_Statement
 */

defined( 'ABSPATH' ) || exit;

/**
 * Everything that happens in the WordPress dashboard.
 */
class TBE_AS_Admin {

	const SLUG = 'tbe-accessibility-statement';

	/**
	 * Hook suffix of the settings screen.
	 *
	 * @var string
	 */
	private static $hook = '';

	/**
	 * Registers the hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_tbe_as_save', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_tbe_as_pages', array( __CLASS__, 'handle_pages' ) );
		add_action( 'admin_post_tbe_as_create_page', array( __CLASS__, 'handle_create_page' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'review_notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( TBE_AS_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Adds the screen under Settings.
	 *
	 * @return void
	 */
	public static function menu() {
		self::$hook = (string) add_options_page(
			__( 'Accessibility statement', 'tbe-accessibility-statement' ),
			__( 'Accessibility statement', 'tbe-accessibility-statement' ),
			tbe_as_capability(),
			self::SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Link to the screen from the list of plugins.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		if ( current_user_can( tbe_as_capability() ) ) {
			array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Edit the statement', 'tbe-accessibility-statement' ) . '</a>' );
		}
		return $links;
	}

	/**
	 * Styles and script for the screen.
	 *
	 * @param string $hook Current screen.
	 * @return void
	 */
	public static function assets( $hook ) {
		if ( $hook !== self::$hook ) {
			return;
		}
		wp_enqueue_style( 'tbe-as-admin', TBE_AS_URL . 'admin/admin.css', array(), TBE_AS_VERSION );
		wp_enqueue_script( 'tbe-as-admin', TBE_AS_URL . 'admin/admin.js', array(), TBE_AS_VERSION, true );
		wp_localize_script(
			'tbe-as-admin',
			'tbeAsL10n',
			array(
				/* translators: %d: number of the item in the list. */
				'item'      => __( 'Item %d', 'tbe-accessibility-statement' ),
				/* translators: 1: number of the item, 2: its new position. */
				'moved'     => __( 'Item %1$d moved to position %2$d.', 'tbe-accessibility-statement' ),
				'removed'   => __( 'Item removed.', 'tbe-accessibility-statement' ),
				'added'     => __( 'Item added.', 'tbe-accessibility-statement' ),
			)
		);
	}

	/**
	 * URL of the screen.
	 *
	 * @param string $tab  Tab.
	 * @param array  $args Extra query arguments.
	 * @return string
	 */
	public static function url( $tab = 'edit', array $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::SLUG, 'tab' => $tab ), $args ), admin_url( 'options-general.php' ) );
	}

	/**
	 * Reminder on the dashboard and on the plugins screen when the
	 * statement is more than a year old.
	 *
	 * @return void
	 */
	public static function review_notice() {
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) || ! current_user_can( tbe_as_capability() ) ) {
			return;
		}
		if ( ! TBE_AS_Store::review_overdue( TBE_AS_Store::get() ) ) {
			return;
		}
		printf(
			'<div class="notice notice-warning"><p>%s <a href="%s">%s</a></p></div>',
			esc_html__( 'The accessibility statement has not been reviewed for more than a year.', 'tbe-accessibility-statement' ),
			esc_url( self::url() ),
			esc_html__( 'Review it now', 'tbe-accessibility-statement' )
		);
	}

	/**
	 * Saves the edit form.
	 *
	 * @return void
	 */
	public static function handle_save() {
		if ( ! current_user_can( tbe_as_capability() ) ) {
			wp_die( esc_html__( 'You are not allowed to edit the accessibility statement.', 'tbe-accessibility-statement' ), 403 );
		}
		check_admin_referer( 'tbe_as_save' );

		$input  = isset( $_POST['tbe_as'] ) && is_array( $_POST['tbe_as'] ) ? wp_unslash( $_POST['tbe_as'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated in TBE_AS_Store::validate().
		$result = TBE_AS_Store::validate( $input, TBE_AS_Store::get() );

		if ( $result['errors'] ) {
			set_transient( self::draft_key(), $result, 10 * MINUTE_IN_SECONDS );
			wp_safe_redirect( self::url( 'edit', array( 'tbe-as' => 'errors' ) ) );
			exit;
		}

		TBE_AS_Store::save( $result['data'] );
		delete_transient( self::draft_key() );
		wp_safe_redirect( self::url( 'edit', array( 'tbe-as' => 'saved' ) ) );
		exit;
	}

	/**
	 * Saves which page holds the statement in each language.
	 *
	 * @return void
	 */
	public static function handle_pages() {
		if ( ! current_user_can( tbe_as_capability() ) ) {
			wp_die( esc_html__( 'You are not allowed to edit the accessibility statement.', 'tbe-accessibility-statement' ), 403 );
		}
		check_admin_referer( 'tbe_as_pages' );
		$data  = TBE_AS_Store::get();
		$pages = array();
		$raw   = isset( $_POST['pages'] ) && is_array( $_POST['pages'] ) ? wp_unslash( $_POST['pages'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value is cast to int below.
		foreach ( $data['languages'] as $locale ) {
			$id = isset( $raw[ $locale ] ) ? absint( $raw[ $locale ] ) : 0;
			if ( $id && 'page' === get_post_type( $id ) ) {
				$pages[ $locale ] = $id;
			}
		}
		$data['pages'] = $pages;
		TBE_AS_Store::save( $data );
		wp_safe_redirect( self::url( 'pages', array( 'tbe-as' => 'saved' ) ) );
		exit;
	}

	/**
	 * Creates a draft page with the statement in one language.
	 *
	 * @return void
	 */
	public static function handle_create_page() {
		if ( ! current_user_can( tbe_as_capability() ) || ! current_user_can( 'edit_pages' ) ) {
			wp_die( esc_html__( 'You are not allowed to edit the accessibility statement.', 'tbe-accessibility-statement' ), 403 );
		}
		check_admin_referer( 'tbe_as_create_page' );
		$data   = TBE_AS_Store::get();
		$locale = isset( $_POST['locale'] ) ? sanitize_text_field( wp_unslash( $_POST['locale'] ) ) : '';
		if ( ! in_array( $locale, $data['languages'], true ) ) {
			wp_safe_redirect( self::url( 'pages' ) );
			exit;
		}

		$previous = tbe_as_current_locale();
		tbe_as_use_locale( $locale );
		$title = __( 'Accessibility statement', 'tbe-accessibility-statement' );
		tbe_as_use_locale( $previous );

		$code = sprintf( '[tbe_accessibility_statement lang="%s"]', $locale );
		$id   = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'draft',
				'post_title'   => $title,
				'post_content' => "<!-- wp:shortcode -->\n" . $code . "\n<!-- /wp:shortcode -->",
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			wp_safe_redirect( self::url( 'pages', array( 'tbe-as' => 'page-error' ) ) );
			exit;
		}
		if ( function_exists( 'pll_set_post_language' ) && function_exists( 'pll_languages_list' ) ) {
			$slugs   = pll_languages_list( array( 'fields' => 'slug' ) );
			$locales = pll_languages_list( array( 'fields' => 'locale' ) );
			$index   = array_search( $locale, (array) $locales, true );
			if ( false !== $index && isset( $slugs[ $index ] ) ) {
				pll_set_post_language( $id, $slugs[ $index ] );
			}
		}
		$data['pages'][ $locale ] = (int) $id;
		TBE_AS_Store::save( $data );
		wp_safe_redirect( self::url( 'pages', array( 'tbe-as' => 'page-created' ) ) );
		exit;
	}

	/**
	 * Key of the transient that keeps a form with errors.
	 *
	 * @return string
	 */
	private static function draft_key() {
		return 'tbe_as_draft_' . get_current_user_id();
	}

	/**
	 * Renders the screen.
	 *
	 * @return void
	 */
	public static function render_page() {
		if ( ! current_user_can( tbe_as_capability() ) ) {
			return;
		}
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'edit'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- navigation only.
		$tab  = in_array( $tab, array( 'edit', 'preview', 'pages' ), true ) ? $tab : 'edit';
		$tabs = array(
			'edit'    => __( 'Statement', 'tbe-accessibility-statement' ),
			'preview' => __( 'Preview', 'tbe-accessibility-statement' ),
			'pages'   => __( 'Pages', 'tbe-accessibility-statement' ),
		);
		echo '<div class="wrap tbe-as">';
		echo '<h1>' . esc_html__( 'Accessibility statement', 'tbe-accessibility-statement' ) . '</h1>';
		echo '<nav class="nav-tab-wrapper" aria-label="' . esc_attr__( 'Sections of the accessibility statement', 'tbe-accessibility-statement' ) . '">';
		foreach ( $tabs as $key => $label ) {
			printf(
				'<a href="%s" class="nav-tab%s"%s>%s</a>',
				esc_url( self::url( $key ) ),
				$key === $tab ? ' nav-tab-active' : '',
				$key === $tab ? ' aria-current="page"' : '',
				esc_html( $label )
			);
		}
		echo '</nav>';
		call_user_func( array( __CLASS__, 'tab_' . $tab ) );
		echo '</div>';
	}

	/**
	 * The status message after a redirect.
	 *
	 * @return string
	 */
	private static function status_flag() {
		return isset( $_GET['tbe-as'] ) ? sanitize_key( wp_unslash( $_GET['tbe-as'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
	}

	/**
	 * Edit tab.
	 *
	 * @return void
	 */
	private static function tab_edit() {
		$data   = TBE_AS_Store::get();
		$errors = array();
		$flag   = self::status_flag();
		if ( 'errors' === $flag ) {
			$draft = get_transient( self::draft_key() );
			if ( is_array( $draft ) && isset( $draft['data'], $draft['errors'] ) ) {
				$data   = array_merge( $data, $draft['data'] );
				$errors = $draft['errors'];
			}
		}
		$by_field = array();
		foreach ( $errors as $error ) {
			$by_field[ $error[0] ][] = $error[1];
		}

		if ( $errors ) {
			echo '<div class="notice notice-error inline tbe-as-error-summary" tabindex="-1" id="tbe-as-error-summary"><h2>';
			echo esc_html( sprintf( /* translators: %d: number of problems. */ _n( 'The statement has not been saved because there is %d problem:', 'The statement has not been saved because there are %d problems:', count( $errors ), 'tbe-accessibility-statement' ), count( $errors ) ) );
			echo '</h2><ul>';
			foreach ( $errors as $error ) {
				printf( '<li><a href="#%s">%s</a></li>', esc_attr( $error[0] ), esc_html( $error[1] ) );
			}
			echo '</ul></div>';
		} elseif ( 'saved' === $flag ) {
			echo '<div class="notice notice-success inline" role="status"><p>' . esc_html__( 'The statement has been saved.', 'tbe-accessibility-statement' ) . ' <a href="' . esc_url( self::url( 'preview' ) ) . '">' . esc_html__( 'See the preview', 'tbe-accessibility-statement' ) . '</a></p></div>';
		}
		if ( ! $errors ) {
			foreach ( TBE_AS_Store::warnings( $data ) as $warning ) {
				echo '<div class="notice notice-warning inline"><p>' . esc_html( $warning ) . '</p></div>';
			}
		}

		echo '<p class="tbe-as-intro">' . esc_html__( 'Fill in the data and the plugin writes the statement following the European model statement. Fields marked as required are needed for a complete statement.', 'tbe-accessibility-statement' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" novalidate>';
		echo '<input type="hidden" name="action" value="tbe_as_save">';
		wp_nonce_field( 'tbe_as_save' );

		// Organisation and languages.
		self::open_section( __( 'Organisation and languages', 'tbe-accessibility-statement' ) );
		self::text_input( 'org_name', __( 'Name of the organisation', 'tbe-accessibility-statement' ), $data['org_name'], $by_field, array( 'required' => true ) );
		self::text_input(
			'languages',
			__( 'Languages of the statement', 'tbe-accessibility-statement' ),
			implode( ', ', $data['languages'] ),
			$by_field,
			array(
				'required'    => true,
				'description' => __( 'Locale codes separated by commas, for example es_ES, en_GB. After saving a new language, its fields appear in this form.', 'tbe-accessibility-statement' ),
				'class'       => 'regular-text code',
			)
		);
		self::localized_field( 'scope', __( 'What the statement covers', 'tbe-accessibility-statement' ), $data, $by_field, __( 'Write it so it fits in a sentence, for example “the website example.com”. If you leave it empty, the plugin uses the address of this website.', 'tbe-accessibility-statement' ) );
		self::close_section();

		// Legal framework.
		self::open_section( __( 'Legal framework', 'tbe-accessibility-statement' ) );
		self::radios(
			'sector',
			__( 'Type of organisation', 'tbe-accessibility-statement' ),
			$data['sector'],
			array(
				'private' => __( 'Private company or organisation', 'tbe-accessibility-statement' ),
				'public'  => __( 'Public sector body', 'tbe-accessibility-statement' ),
			)
		);
		self::radios(
			'framework',
			__( 'Law the statement refers to', 'tbe-accessibility-statement' ),
			$data['framework'],
			array(
				'none' => __( 'None. It is a voluntary commitment', 'tbe-accessibility-statement' ),
				'wad'  => __( 'Web Accessibility Directive, Directive (EU) 2016/2102, for public sector bodies', 'tbe-accessibility-statement' ),
				'eaa'  => __( 'European Accessibility Act, Directive (EU) 2019/882, for some products and services', 'tbe-accessibility-statement' ),
			)
		);
		self::radios(
			'country',
			__( 'Country', 'tbe-accessibility-statement' ),
			$data['country'],
			array(
				'es'    => __( 'Spain. The statement names the Spanish law that transposes the directive', 'tbe-accessibility-statement' ),
				'other' => __( 'Another country. The statement names the European directive', 'tbe-accessibility-statement' ),
			)
		);
		self::close_section();

		// Compliance.
		self::open_section( __( 'Compliance status', 'tbe-accessibility-statement' ) );
		self::radios(
			'standard',
			__( 'Standard', 'tbe-accessibility-statement' ),
			$data['standard'],
			array(
				'wcag22aa' => __( 'WCAG 2.2, level AA', 'tbe-accessibility-statement' ),
				'wcag21aa' => __( 'WCAG 2.1, level AA', 'tbe-accessibility-statement' ),
				'en301549' => __( 'EN 301 549 V3.2.1, which includes WCAG 2.1 level AA', 'tbe-accessibility-statement' ),
			)
		);
		self::radios(
			'status',
			__( 'Status', 'tbe-accessibility-statement' ),
			$data['status'],
			array(
				'evaluation' => __( 'Under evaluation. No conformance level is declared yet', 'tbe-accessibility-statement' ),
				'full'       => __( 'Fully compliant', 'tbe-accessibility-statement' ),
				'partial'    => __( 'Partially compliant', 'tbe-accessibility-statement' ),
				'non'        => __( 'Not compliant', 'tbe-accessibility-statement' ),
			)
		);
		self::close_section();

		// Content that is not accessible.
		self::open_section( __( 'Content that is not accessible', 'tbe-accessibility-statement' ), 'tbe-as-items-section' );
		echo '<p class="description">' . esc_html__( 'List each problem once. The statement groups them by reason. If the website is fully compliant, the list is not shown.', 'tbe-accessibility-statement' ) . '</p>';
		echo '<div class="tbe-as-items" data-tbe-as-items>';
		foreach ( array_values( $data['items'] ) as $index => $item ) {
			self::item_row( $index, $item, $data['languages'], $by_field );
		}
		echo '</div>';
		echo '<template id="tbe-as-item-template">';
		self::item_row( '__INDEX__', array(), $data['languages'], array() );
		echo '</template>';
		echo '<p><button type="button" class="button" data-tbe-as-add>' . esc_html__( 'Add content that is not accessible', 'tbe-accessibility-statement' ) . '</button></p>';
		echo '<div class="screen-reader-text" aria-live="polite" data-tbe-as-live></div>';
		self::close_section();

		// Preparation.
		self::open_section( __( 'Preparation of the statement', 'tbe-accessibility-statement' ) );
		self::text_input( 'prepared_date', __( 'Date of preparation', 'tbe-accessibility-statement' ), $data['prepared_date'], $by_field, array( 'type' => 'date', 'required' => true, 'class' => '' ) );
		self::text_input(
			'last_review_date',
			__( 'Date of the last review', 'tbe-accessibility-statement' ),
			$data['last_review_date'],
			$by_field,
			array(
				'type'        => 'date',
				'class'       => '',
				'description' => __( 'Update it every time you review the statement. The plugin reminds you when it is more than a year old.', 'tbe-accessibility-statement' ),
			)
		);
		self::radios(
			'method',
			__( 'Method used to prepare it', 'tbe-accessibility-statement' ),
			$data['method'],
			array(
				'self'  => __( 'Self-assessment by the organisation', 'tbe-accessibility-statement' ),
				'third' => __( 'Assessment by a third party', 'tbe-accessibility-statement' ),
				'both'  => __( 'Both', 'tbe-accessibility-statement' ),
			)
		);
		self::text_input( 'evaluator', __( 'Name of the third party', 'tbe-accessibility-statement' ), $data['evaluator'], $by_field, array( 'description' => __( 'Only if a third party has assessed the website.', 'tbe-accessibility-statement' ) ) );
		self::localized_field( 'method_details', __( 'How the evaluation is done', 'tbe-accessibility-statement' ), $data, $by_field, __( 'Optional. Tools, manual checks, pages reviewed.', 'tbe-accessibility-statement' ), true );
		self::close_section();

		// Contact.
		self::open_section( __( 'Feedback and contact details', 'tbe-accessibility-statement' ) );
		echo '<p class="description">' . esc_html__( 'Give at least one of these three.', 'tbe-accessibility-statement' ) . '</p>';
		self::text_input( 'contact_email', __( 'Email address', 'tbe-accessibility-statement' ), $data['contact_email'], $by_field, array( 'type' => 'email', 'autocomplete' => 'off' ) );
		self::text_input( 'contact_phone', __( 'Phone number', 'tbe-accessibility-statement' ), $data['contact_phone'], $by_field, array( 'type' => 'tel' ) );
		self::text_input( 'contact_form_url', __( 'Address of the contact form', 'tbe-accessibility-statement' ), $data['contact_form_url'], $by_field, array( 'type' => 'url', 'class' => 'large-text' ) );
		self::text_input(
			'response_days',
			__( 'Maximum time to reply, in working days', 'tbe-accessibility-statement' ),
			$data['response_days'] ? (string) $data['response_days'] : '',
			$by_field,
			array(
				'type'        => 'number',
				'class'       => 'small-text',
				'min'         => '0',
				'max'         => '90',
				'description' => __( 'Leave it empty if you do not want to commit to a time.', 'tbe-accessibility-statement' ),
			)
		);
		self::close_section();

		// Enforcement.
		self::open_section( __( 'Enforcement procedure', 'tbe-accessibility-statement' ) );
		echo '<p class="description">' . esc_html__( 'Required for public sector bodies. For private organisations it is optional, and the section only appears if you fill something in.', 'tbe-accessibility-statement' ) . '</p>';
		self::localized_field( 'enforcement_text', __( 'How to start the procedure', 'tbe-accessibility-statement' ), $data, $by_field, __( 'If you leave it empty, public sector bodies in Spain get a standard text that refers to Royal Decree 1112/2018.', 'tbe-accessibility-statement' ), true );
		self::localized_field( 'enforcement_body', __( 'Name of the enforcement body', 'tbe-accessibility-statement' ), $data, $by_field, '' );
		self::text_input( 'enforcement_url', __( 'Web address of the enforcement body', 'tbe-accessibility-statement' ), $data['enforcement_url'], $by_field, array( 'type' => 'url', 'class' => 'large-text' ) );
		self::close_section();

		// Additional.
		self::open_section( __( 'Additional information', 'tbe-accessibility-statement' ) );
		self::localized_field( 'additional', __( 'Additional information', 'tbe-accessibility-statement' ), $data, $by_field, __( 'Optional. For example, your commitment to accessibility or the plan to fix the problems.', 'tbe-accessibility-statement' ), true );
		self::text_input(
			'heading_level',
			__( 'Level of the headings', 'tbe-accessibility-statement' ),
			(string) $data['heading_level'],
			$by_field,
			array(
				'type'        => 'number',
				'class'       => 'small-text',
				'min'         => '2',
				'max'         => '5',
				'description' => __( 'The sections of the statement use this heading level, 2 by default, because the page title is the level 1 heading.', 'tbe-accessibility-statement' ),
			)
		);
		self::close_section();

		submit_button( __( 'Save the statement', 'tbe-accessibility-statement' ) );
		echo '</form>';
	}

	/**
	 * One item of the list of content that is not accessible.
	 *
	 * @param int|string $index     Position, or a placeholder for the template.
	 * @param array      $item      Item data.
	 * @param array      $languages Locales.
	 * @param array      $by_field  Errors by field id.
	 * @return void
	 */
	private static function item_row( $index, array $item, array $languages, array $by_field ) {
		$item   = array_merge(
			array(
				'reason'    => 'noncompliance',
				'criterion' => '',
				'fix_date'  => '',
				'text'      => array(),
			),
			$item
		);
		$base   = 'tbe-as-item-' . $index;
		$name   = 'tbe_as[items][' . $index . ']';
		$number = is_int( $index ) ? $index + 1 : 0;
		echo '<fieldset class="tbe-as-item" data-tbe-as-item>';
		/* translators: %d: number of the item in the list. */
		echo '<legend data-tbe-as-legend>' . esc_html( sprintf( __( 'Item %d', 'tbe-accessibility-statement' ), $number ) ) . '</legend>';

		echo '<p><label for="' . esc_attr( $base . '-reason' ) . '">' . esc_html__( 'Reason', 'tbe-accessibility-statement' ) . '</label><br>';
		echo '<select id="' . esc_attr( $base . '-reason' ) . '" name="' . esc_attr( $name . '[reason]' ) . '">';
		$reasons = array(
			'noncompliance' => __( 'Lack of compliance with the requirements', 'tbe-accessibility-statement' ),
			'burden'        => __( 'Disproportionate burden', 'tbe-accessibility-statement' ),
			'scope'         => __( 'Outside the scope of the applicable legislation', 'tbe-accessibility-statement' ),
		);
		foreach ( $reasons as $value => $label ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $value ), selected( $item['reason'], $value, false ), esc_html( $label ) );
		}
		echo '</select></p>';

		foreach ( $languages as $locale ) {
			$id = $base . '-text' . ( $locale === $languages[0] ? '' : '-' . $locale );
			/* translators: %s: name of a language. */
			$label = sprintf( __( 'Description (%s)', 'tbe-accessibility-statement' ), TBE_AS_Store::language_name( $locale ) );
			$value = isset( $item['text'][ $locale ] ) ? $item['text'][ $locale ] : '';
			self::control( $id, $label, $name . '[text][' . $locale . ']', $value, $by_field, array( 'textarea' => true, 'rows' => 2, 'lang' => $locale ) );
		}

		echo '<div class="tbe-as-item-row">';
		self::control(
			$base . '-criterion',
			__( 'WCAG success criterion', 'tbe-accessibility-statement' ),
			$name . '[criterion]',
			$item['criterion'],
			$by_field,
			array(
				'class'       => 'tbe-as-criterion code',
				'description' => __( 'Optional. For example 1.4.3.', 'tbe-accessibility-statement' ),
				'inputmode'   => 'decimal',
			)
		);
		self::control(
			$base . '-fix_date',
			__( 'Planned fix date', 'tbe-accessibility-statement' ),
			$name . '[fix_date]',
			$item['fix_date'],
			$by_field,
			array(
				'type'        => 'date',
				'class'       => '',
				'description' => __( 'Optional.', 'tbe-accessibility-statement' ),
			)
		);
		echo '</div>';

		echo '<p class="tbe-as-item-actions">';
		echo '<button type="button" class="button" data-tbe-as-up>' . esc_html__( 'Move up', 'tbe-accessibility-statement' ) . '</button> ';
		echo '<button type="button" class="button" data-tbe-as-down>' . esc_html__( 'Move down', 'tbe-accessibility-statement' ) . '</button> ';
		echo '<button type="button" class="button button-link-delete" data-tbe-as-remove>' . esc_html__( 'Remove', 'tbe-accessibility-statement' ) . '</button>';
		echo '</p>';
		echo '</fieldset>';
	}

	/**
	 * Preview tab: the statement in every language.
	 *
	 * @return void
	 */
	private static function tab_preview() {
		$data = TBE_AS_Store::get();
		echo '<p>' . esc_html__( 'This is how the statement looks with the saved data. On the website it takes the styles of your theme.', 'tbe-accessibility-statement' ) . '</p>';
		foreach ( $data['languages'] as $locale ) {
			echo '<section class="tbe-as-preview" aria-labelledby="tbe-as-preview-' . esc_attr( $locale ) . '">';
			echo '<h2 id="tbe-as-preview-' . esc_attr( $locale ) . '">' . esc_html( TBE_AS_Store::language_name( $locale ) ) . '</h2>';
			echo '<div class="tbe-as-preview-body">' . TBE_AS_Renderer::render( $data, $locale ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the renderer.
			echo '</section>';
		}
	}

	/**
	 * Pages tab: which page shows the statement in each language.
	 *
	 * @return void
	 */
	private static function tab_pages() {
		$data = TBE_AS_Store::get();
		$flag = self::status_flag();
		if ( 'saved' === $flag ) {
			echo '<div class="notice notice-success" role="status"><p>' . esc_html__( 'The pages have been saved.', 'tbe-accessibility-statement' ) . '</p></div>';
		} elseif ( 'page-created' === $flag ) {
			echo '<div class="notice notice-success" role="status"><p>' . esc_html__( 'The page has been created as a draft. Review it and publish it when it is ready.', 'tbe-accessibility-statement' ) . '</p></div>';
		} elseif ( 'page-error' === $flag ) {
			echo '<div class="notice notice-error" role="alert"><p>' . esc_html__( 'The page could not be created.', 'tbe-accessibility-statement' ) . '</p></div>';
		}

		echo '<p>' . esc_html__( 'Put the shortcode of each language in the page that shows the statement, or let the plugin create a draft page for you. Choose here which page is which, so the link shortcode knows where to point.', 'tbe-accessibility-statement' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="tbe_as_pages">';
		wp_nonce_field( 'tbe_as_pages' );
		echo '<table class="form-table" role="presentation"><tbody>';
		foreach ( $data['languages'] as $locale ) {
			$id = 'tbe-as-page-' . $locale;
			echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( TBE_AS_Store::language_name( $locale ) ) . '</label></th><td>';
			wp_dropdown_pages(
				array(
					'name'              => 'pages[' . esc_attr( $locale ) . ']',
					'id'                => esc_attr( $id ),
					'selected'          => isset( $data['pages'][ $locale ] ) ? (int) $data['pages'][ $locale ] : 0,
					'show_option_none'  => esc_html__( 'No page', 'tbe-accessibility-statement' ),
					'option_none_value' => '0',
					'post_status'       => array( 'publish', 'draft', 'private' ),
				)
			);
			echo '<p class="description">' . esc_html__( 'Shortcode:', 'tbe-accessibility-statement' ) . ' <code>[tbe_accessibility_statement lang="' . esc_html( $locale ) . '"]</code></p>';
			echo '</td></tr>';
		}
		echo '</tbody></table>';
		submit_button( __( 'Save the pages', 'tbe-accessibility-statement' ) );
		echo '</form>';

		echo '<h2>' . esc_html__( 'Create a page', 'tbe-accessibility-statement' ) . '</h2>';
		foreach ( $data['languages'] as $locale ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="tbe-as-inline-form">';
			echo '<input type="hidden" name="action" value="tbe_as_create_page">';
			echo '<input type="hidden" name="locale" value="' . esc_attr( $locale ) . '">';
			wp_nonce_field( 'tbe_as_create_page' );
			/* translators: %s: name of a language. */
			submit_button( sprintf( __( 'Create a draft page in %s', 'tbe-accessibility-statement' ), TBE_AS_Store::language_name( $locale ) ), 'secondary', 'submit', false );
			echo '</form> ';
		}

		echo '<h2>' . esc_html__( 'Link to the statement', 'tbe-accessibility-statement' ) . '</h2>';
		echo '<p>' . esc_html__( 'The statement has to be easy to find from every page. Put this shortcode in the footer and it links to the page of the current language:', 'tbe-accessibility-statement' ) . ' <code>[tbe_accessibility_statement_link]</code></p>';
	}

	/**
	 * Opens a section of the form.
	 *
	 * @param string $title Title.
	 * @param string $id    Optional id.
	 * @return void
	 */
	private static function open_section( $title, $id = '' ) {
		echo '<section class="tbe-as-section"' . ( $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . '><h2>' . esc_html( $title ) . '</h2>';
	}

	/**
	 * Closes a section of the form.
	 *
	 * @return void
	 */
	private static function close_section() {
		echo '</section>';
	}

	/**
	 * A top-level text input.
	 *
	 * @param string $field    Field name.
	 * @param string $label    Label.
	 * @param string $value    Value.
	 * @param array  $by_field Errors by field id.
	 * @param array  $args     Options.
	 * @return void
	 */
	private static function text_input( $field, $label, $value, array $by_field, array $args = array() ) {
		self::control( 'tbe-as-' . $field, $label, 'tbe_as[' . $field . ']', $value, $by_field, $args );
	}

	/**
	 * A field with one input per language.
	 *
	 * @param string $field       Field name.
	 * @param string $label       Label of the group.
	 * @param array  $data        Statement data.
	 * @param array  $by_field    Errors by field id.
	 * @param string $description Help text.
	 * @param bool   $multiline   Whether it is a textarea.
	 * @return void
	 */
	private static function localized_field( $field, $label, array $data, array $by_field, $description, $multiline = false ) {
		$desc_id = 'tbe-as-' . $field . '-description';
		echo '<fieldset class="tbe-as-localized"' . ( $description ? ' aria-describedby="' . esc_attr( $desc_id ) . '"' : '' ) . '><legend>' . esc_html( $label ) . '</legend>';
		if ( $description ) {
			echo '<p class="description" id="' . esc_attr( $desc_id ) . '">' . esc_html( $description ) . '</p>';
		}
		foreach ( $data['languages'] as $locale ) {
			$value = isset( $data['text'][ $field ][ $locale ] ) ? $data['text'][ $field ][ $locale ] : '';
			self::control(
				'tbe-as-' . $field . '-' . $locale,
				TBE_AS_Store::language_name( $locale ),
				'tbe_as[text][' . $field . '][' . $locale . ']',
				$value,
				$by_field,
				array(
					'textarea' => $multiline,
					'rows'     => 4,
					'lang'     => $locale,
					'class'    => 'large-text',
				)
			);
		}
		echo '</fieldset>';
	}

	/**
	 * A group of radio buttons.
	 *
	 * @param string $field   Field name.
	 * @param string $legend  Legend.
	 * @param string $current Current value.
	 * @param array  $options Value => label.
	 * @return void
	 */
	private static function radios( $field, $legend, $current, array $options ) {
		echo '<fieldset class="tbe-as-radios"><legend>' . esc_html( $legend ) . '</legend>';
		foreach ( $options as $value => $label ) {
			$id = 'tbe-as-' . $field . '-' . $value;
			printf(
				'<p><input type="radio" id="%1$s" name="tbe_as[%2$s]" value="%3$s"%4$s> <label for="%1$s">%5$s</label></p>',
				esc_attr( $id ),
				esc_attr( $field ),
				esc_attr( $value ),
				checked( $current, $value, false ),
				esc_html( $label )
			);
		}
		echo '</fieldset>';
	}

	/**
	 * A labelled input or textarea with its description and errors.
	 *
	 * @param string $id       Element id.
	 * @param string $label    Label.
	 * @param string $name     Name attribute.
	 * @param string $value    Value.
	 * @param array  $by_field Errors by field id.
	 * @param array  $args     Options.
	 * @return void
	 */
	private static function control( $id, $label, $name, $value, array $by_field, array $args = array() ) {
		$args     = array_merge(
			array(
				'type'         => 'text',
				'class'        => 'regular-text',
				'textarea'     => false,
				'rows'         => 3,
				'required'     => false,
				'description'  => '',
				'lang'         => '',
				'min'          => '',
				'max'          => '',
				'inputmode'    => '',
				'autocomplete' => '',
			),
			$args
		);
		$errors   = isset( $by_field[ $id ] ) ? $by_field[ $id ] : array();
		$describe = array();
		echo '<div class="tbe-as-control' . ( $errors ? ' tbe-as-has-error' : '' ) . '">';
		echo '<label for="' . esc_attr( $id ) . '">' . esc_html( $label );
		if ( $args['required'] ) {
			echo ' <span class="tbe-as-required">' . esc_html__( '(required)', 'tbe-accessibility-statement' ) . '</span>';
		}
		echo '</label>';
		if ( $args['description'] ) {
			$describe[] = $id . '-help';
			echo '<p class="description" id="' . esc_attr( $id . '-help' ) . '">' . esc_html( $args['description'] ) . '</p>';
		}
		foreach ( $errors as $i => $message ) {
			$describe[] = $id . '-error-' . $i;
			echo '<p class="tbe-as-error" id="' . esc_attr( $id . '-error-' . $i ) . '"><span class="dashicons dashicons-warning" aria-hidden="true"></span> <strong>' . esc_html__( 'Error:', 'tbe-accessibility-statement' ) . '</strong> ' . esc_html( $message ) . '</p>';
		}
		$attrs  = ' id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"';
		$attrs .= $args['class'] ? ' class="' . esc_attr( $args['class'] ) . '"' : '';
		$attrs .= $args['lang'] ? ' lang="' . esc_attr( str_replace( '_', '-', $args['lang'] ) ) . '"' : '';
		$attrs .= $describe ? ' aria-describedby="' . esc_attr( implode( ' ', $describe ) ) . '"' : '';
		$attrs .= $errors ? ' aria-invalid="true"' : '';
		$attrs .= $args['required'] ? ' aria-required="true"' : '';
		if ( $args['textarea'] ) {
			echo '<textarea' . $attrs . ' rows="' . (int) $args['rows'] . '">' . esc_textarea( (string) $value ) . '</textarea>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attributes escaped above.
		} else {
			$attrs .= '' !== $args['min'] ? ' min="' . esc_attr( $args['min'] ) . '"' : '';
			$attrs .= '' !== $args['max'] ? ' max="' . esc_attr( $args['max'] ) . '"' : '';
			$attrs .= $args['inputmode'] ? ' inputmode="' . esc_attr( $args['inputmode'] ) . '"' : '';
			$attrs .= $args['autocomplete'] ? ' autocomplete="' . esc_attr( $args['autocomplete'] ) . '"' : '';
			echo '<input type="' . esc_attr( $args['type'] ) . '"' . $attrs . ' value="' . esc_attr( (string) $value ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attributes escaped above.
		}
		echo '</div>';
	}
}
