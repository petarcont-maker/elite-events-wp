<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EE_REST {

	const NS = 'elite-events/v1';

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	public static function register_routes() {
		register_rest_route(
			self::NS,
			'/auth',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'handle_auth' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NS,
			'/plan',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'handle_get_plan' ),
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'handle_save_plan' ),
					'permission_callback' => '__return_true',
				),
			)
		);

		register_rest_route(
			self::NS,
			'/ping',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'handle_ping' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NS,
			'/inquiry',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'handle_inquiry' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NS,
			'/booked-dates',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'handle_booked_dates' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NS,
			'/owner/login',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'handle_owner_login' ),
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'handle_owner_logout' ),
					'permission_callback' => '__return_true',
				),
			)
		);

		register_rest_route(
			self::NS,
			'/owner/data',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'handle_owner_data' ),
				'permission_callback' => array( __CLASS__, 'check_owner_auth' ),
			)
		);

		register_rest_route(
			self::NS,
			'/owner/update',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'handle_owner_update' ),
				'permission_callback' => array( __CLASS__, 'check_owner_auth' ),
			)
		);
	}

	private static function owner_cookie_token() {
		$pass = (string) get_option( 'ee_kokpit_password', 'EliteEvents2026' );
		return hash_hmac( 'sha256', 'ee_owner_' . $pass, wp_salt( 'auth' ) );
	}

	public static function check_owner_auth() {
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}
		if ( isset( $_COOKIE['ee_owner_session'] ) && hash_equals( self::owner_cookie_token(), sanitize_text_field( wp_unslash( $_COOKIE['ee_owner_session'] ) ) ) ) {
			return true;
		}
		return new WP_Error( 'ee_unauthorized', 'Потребна е најава.', array( 'status' => 401 ) );
	}

	private static function verify_client( $email, $token ) {
		global $wpdb;
		$email = strtolower( sanitize_email( $email ) );
		$token = sanitize_text_field( $token );
		if ( empty( $email ) || empty( $token ) ) {
			return null;
		}
		$row = $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM ' . EE_DB::table_clients() . ' WHERE email = %s', $email ),
			ARRAY_A
		);
		if ( ! $row || ! hash_equals( (string) $row['token'], $token ) ) {
			return null;
		}
		return $row;
	}

	public static function handle_auth( WP_REST_Request $req ) {
		global $wpdb;
		$body     = $req->get_json_params();
		$mode     = isset( $body['mode'] ) ? sanitize_text_field( $body['mode'] ) : 'login';
		$email    = isset( $body['email'] ) ? strtolower( sanitize_email( trim( $body['email'] ) ) ) : '';
		$password = isset( $body['password'] ) ? (string) $body['password'] : '';
		$name     = isset( $body['name'] ) ? sanitize_text_field( trim( $body['name'] ) ) : '';

		if ( ! is_email( $email ) || strlen( $password ) < 4 ) {
			return new WP_REST_Response( array( 'error' => 'Внесете валидна е-пошта и лозинка (најмалку 4 знаци).' ), 400 );
		}

		$now = EE_DB::now_ms();
		$row = $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM ' . EE_DB::table_clients() . ' WHERE email = %s', $email ),
			ARRAY_A
		);

		if ( 'register' === $mode ) {
			if ( empty( $name ) ) {
				return new WP_REST_Response( array( 'error' => 'Внесете име и презиме.' ), 400 );
			}
			if ( $row ) {
				return new WP_REST_Response( array( 'error' => 'Веќе постои профил со оваа е-пошта.' ), 409 );
			}
			$token = wp_generate_password( 32, false, false );
			$wpdb->insert(
				EE_DB::table_clients(),
				array(
					'name'          => $name,
					'email'         => $email,
					'password_hash' => wp_hash_password( $password ),
					'token'         => $token,
					'created_at'    => $now,
					'last_login'    => $now,
					'last_seen'     => $now,
					'logins'        => 1,
					'last_page'     => '/planer',
				)
			);
			EE_DB::log_activity( 'register', $name, $email );

			return new WP_REST_Response(
				array(
					'name'  => $name,
					'email' => $email,
					'token' => $token,
				),
				200
			);
		}

		// Login
		if ( ! $row || ! wp_check_password( $password, $row['password_hash'] ) ) {
			return new WP_REST_Response( array( 'error' => 'Погрешна е-пошта или лозинка.' ), 401 );
		}

		$wpdb->update(
			EE_DB::table_clients(),
			array(
				'last_login' => $now,
				'last_seen'  => $now,
				'logins'     => (int) $row['logins'] + 1,
			),
			array( 'id' => (int) $row['id'] )
		);
		EE_DB::log_activity( 'login', $row['name'], $email );

		return new WP_REST_Response(
			array(
				'name'  => $row['name'],
				'email' => $row['email'],
				'token' => $row['token'],
			),
			200
		);
	}

	public static function handle_get_plan( WP_REST_Request $req ) {
		global $wpdb;
		$email = (string) $req->get_param( 'email' );
		$token = (string) $req->get_param( 'token' );
		$user  = self::verify_client( $email, $token );
		if ( ! $user ) {
			return new WP_REST_Response( array( 'error' => 'Unauthorized' ), 401 );
		}

		$row = $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM ' . EE_DB::table_plans() . ' WHERE client_email = %s', $user['email'] ),
			ARRAY_A
		);
		if ( ! $row ) {
			return new WP_REST_Response( array( 'plan' => null ), 200 );
		}

		$plan = json_decode( $row['plan_json'], true );
		return new WP_REST_Response( array( 'plan' => is_array( $plan ) ? $plan : null ), 200 );
	}

	public static function handle_save_plan( WP_REST_Request $req ) {
		global $wpdb;
		$body  = $req->get_json_params();
		$email = isset( $body['email'] ) ? (string) $body['email'] : '';
		$token = isset( $body['token'] ) ? (string) $body['token'] : '';
		$plan  = isset( $body['plan'] ) && is_array( $body['plan'] ) ? $body['plan'] : null;

		$user = self::verify_client( $email, $token );
		if ( ! $user || ! $plan ) {
			return new WP_REST_Response( array( 'error' => 'Unauthorized' ), 401 );
		}

		$now      = EE_DB::now_ms();
		$existing = $wpdb->get_row(
			$wpdb->prepare( 'SELECT id, status, sent_at FROM ' . EE_DB::table_plans() . ' WHERE client_email = %s', $user['email'] ),
			ARRAY_A
		);

		$status      = isset( $plan['status'] ) ? sanitize_text_field( $plan['status'] ) : 'draft';
		$sent_at     = ! empty( $plan['sentAt'] ) ? sanitize_text_field( $plan['sentAt'] ) : null;
		$event_type  = isset( $plan['type'] ) ? sanitize_text_field( $plan['type'] ) : 'svadbi';
		$title       = isset( $plan['title'] ) ? sanitize_text_field( $plan['title'] ) : '';
		$event_date  = isset( $plan['date'] ) ? sanitize_text_field( $plan['date'] ) : '';
		$start_time  = isset( $plan['start'] ) ? sanitize_text_field( $plan['start'] ) : '18:00';
		$end_time    = isset( $plan['end'] ) ? sanitize_text_field( $plan['end'] ) : '01:00';
		$guests_goal = isset( $plan['guestsGoal'] ) ? (int) $plan['guestsGoal'] : 120;
		$menu_id     = isset( $plan['menu'] ) ? sanitize_text_field( $plan['menu'] ) : 'klasik';
		$guests_cnt  = isset( $plan['guests'] ) && is_array( $plan['guests'] ) ? count( $plan['guests'] ) : 0;

		$plan['updatedAt'] = $now;

		$data = array(
			'client_email' => $user['email'],
			'client_name'  => $user['name'],
			'event_type'   => $event_type,
			'title'        => $title,
			'event_date'   => $event_date,
			'start_time'   => $start_time,
			'end_time'     => $end_time,
			'guests_goal'  => $guests_goal,
			'menu_id'      => $menu_id,
			'status'       => $status,
			'sent_at'      => $sent_at,
			'updated_at'   => $now,
			'plan_json'    => wp_json_encode( $plan, JSON_UNESCAPED_UNICODE ),
		);

		if ( $existing ) {
			$wpdb->update( EE_DB::table_plans(), $data, array( 'id' => (int) $existing['id'] ) );
		} else {
			$data['owner_status'] = 'Нова';
			$data['owner_note']   = '';
			$wpdb->insert( EE_DB::table_plans(), $data );
		}

		// Update client last_seen
		$wpdb->update(
			EE_DB::table_clients(),
			array( 'last_seen' => $now, 'last_page' => '/planer' ),
			array( 'id' => (int) $user['id'] )
		);

		// Log plan_sent activity if newly sent
		$was_sent = $existing && 'sent' === $existing['status'] && $existing['sent_at'] === $sent_at;
		if ( 'sent' === $status && ! $was_sent ) {
			EE_DB::log_activity( 'plan_sent', $user['name'], $user['email'], $event_date, $event_type, $guests_cnt );
		}

		return new WP_REST_Response( array( 'ok' => true, 'updatedAt' => $now ), 200 );
	}

	public static function handle_ping( WP_REST_Request $req ) {
		global $wpdb;
		$body  = $req->get_json_params();
		$email = isset( $body['email'] ) ? (string) $body['email'] : '';
		$token = isset( $body['token'] ) ? (string) $body['token'] : '';
		$page  = isset( $body['page'] ) ? sanitize_text_field( $body['page'] ) : '/';

		$user = self::verify_client( $email, $token );
		if ( ! $user ) {
			return new WP_REST_Response( array( 'ok' => false ), 200 );
		}

		$wpdb->update(
			EE_DB::table_clients(),
			array(
				'last_seen' => EE_DB::now_ms(),
				'last_page' => $page,
			),
			array( 'id' => (int) $user['id'] )
		);

		return new WP_REST_Response( array( 'ok' => true ), 200 );
	}

	public static function handle_inquiry( WP_REST_Request $req ) {
		global $wpdb;
		$body  = $req->get_json_params();
		$first = isset( $body['first'] ) ? sanitize_text_field( $body['first'] ) : '';
		$last  = isset( $body['last'] ) ? sanitize_text_field( $body['last'] ) : '';
		$email = isset( $body['email'] ) ? sanitize_email( $body['email'] ) : '';
		$phone = isset( $body['phone'] ) ? sanitize_text_field( $body['phone'] ) : '';
		$event = isset( $body['event'] ) ? sanitize_text_field( $body['event'] ) : '';
		$date  = isset( $body['date'] ) ? sanitize_text_field( $body['date'] ) : '';
		$msg   = isset( $body['message'] ) ? sanitize_textarea_field( $body['message'] ) : '';
		$name  = trim( $first . ' ' . $last );

		if ( empty( $name ) || ! is_email( $email ) ) {
			return new WP_REST_Response( array( 'error' => 'Внесете име и валидна е-пошта.' ), 400 );
		}

		$now = EE_DB::now_ms();
		$wpdb->insert(
			EE_DB::table_inquiries(),
			array(
				'first_name' => $first,
				'last_name'  => $last,
				'full_name'  => $name,
				'email'      => $email,
				'phone'      => $phone,
				'event_type' => $event,
				'event_date' => $date,
				'message'    => $msg,
				'created_at' => $now,
			)
		);
		EE_DB::log_activity( 'inquiry', $name, $email, $date, $event );

		return new WP_REST_Response( array( 'ok' => true ), 200 );
	}

	public static function handle_booked_dates() {
		global $wpdb;
		$rows = $wpdb->get_col(
			"SELECT DISTINCT event_date FROM " . EE_DB::table_plans() . " WHERE event_date != '' AND status IN ('sent','changed') AND owner_status IN ('Потврдена','Платена капара')"
		);
		return new WP_REST_Response( array( 'dates' => array_values( array_filter( $rows ) ) ), 200 );
	}

	public static function handle_owner_login( WP_REST_Request $req ) {
		$body = $req->get_json_params();
		$pass = isset( $body['password'] ) ? (string) $body['password'] : '';
		$expected = (string) get_option( 'ee_kokpit_password', 'EliteEvents2026' );

		if ( ! hash_equals( $expected, $pass ) ) {
			return new WP_REST_Response( array( 'error' => 'Погрешна лозинка.' ), 401 );
		}

		setcookie(
			'ee_owner_session',
			self::owner_cookie_token(),
			array(
				'expires'  => time() + DAY_IN_SECONDS * 7,
				'path'     => '/',
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);

		return new WP_REST_Response( array( 'ok' => true ), 200 );
	}

	public static function handle_owner_logout() {
		setcookie(
			'ee_owner_session',
			'',
			array(
				'expires'  => time() - 3600,
				'path'     => '/',
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
		return new WP_REST_Response( array( 'ok' => true ), 200 );
	}

	public static function handle_owner_data() {
		return new WP_REST_Response( EE_DB::get_owner_payload(), 200 );
	}

	public static function handle_owner_update( WP_REST_Request $req ) {
		global $wpdb;
		$body   = $req->get_json_params();
		$email  = isset( $body['email'] ) ? strtolower( sanitize_email( $body['email'] ) ) : '';
		$status = isset( $body['status'] ) ? sanitize_text_field( $body['status'] ) : 'Нова';
		$note   = isset( $body['note'] ) ? sanitize_textarea_field( $body['note'] ) : '';

		if ( empty( $email ) ) {
			return new WP_REST_Response( array( 'error' => 'Недостасува е-пошта.' ), 400 );
		}

		$allowed = EE_Data::get_statuses();
		if ( ! in_array( $status, $allowed, true ) ) {
			$status = 'Нова';
		}

		$wpdb->update(
			EE_DB::table_plans(),
			array(
				'owner_status'     => $status,
				'owner_note'       => $note,
				'owner_updated_at' => EE_DB::now_ms(),
			),
			array( 'client_email' => $email )
		);

		return new WP_REST_Response( array( 'ok' => true ), 200 );
	}
}
