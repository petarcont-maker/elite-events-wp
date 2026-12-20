<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EE_DB {

	public static function table_clients() {
		global $wpdb;
		return $wpdb->prefix . 'ee_clients';
	}

	public static function table_plans() {
		global $wpdb;
		return $wpdb->prefix . 'ee_plans';
	}

	public static function table_inquiries() {
		global $wpdb;
		return $wpdb->prefix . 'ee_inquiries';
	}

	public static function table_activity() {
		global $wpdb;
		return $wpdb->prefix . 'ee_activity';
	}

	public static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();

		$sql_clients = "CREATE TABLE " . self::table_clients() . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			name VARCHAR(191) NOT NULL,
			email VARCHAR(191) NOT NULL,
			password_hash VARCHAR(255) NOT NULL,
			token VARCHAR(64) NOT NULL,
			created_at BIGINT UNSIGNED NOT NULL DEFAULT 0,
			last_login BIGINT UNSIGNED NOT NULL DEFAULT 0,
			last_seen BIGINT UNSIGNED NOT NULL DEFAULT 0,
			logins INT UNSIGNED NOT NULL DEFAULT 1,
			last_page VARCHAR(191) NOT NULL DEFAULT '',
			PRIMARY KEY (id),
			UNIQUE KEY email (email)
		) $charset;";

		$sql_plans = "CREATE TABLE " . self::table_plans() . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			client_email VARCHAR(191) NOT NULL,
			client_name VARCHAR(191) NOT NULL DEFAULT '',
			event_type VARCHAR(64) NOT NULL DEFAULT 'svadbi',
			title VARCHAR(255) NOT NULL DEFAULT '',
			event_date VARCHAR(32) NOT NULL DEFAULT '',
			start_time VARCHAR(16) NOT NULL DEFAULT '18:00',
			end_time VARCHAR(16) NOT NULL DEFAULT '01:00',
			guests_goal INT UNSIGNED NOT NULL DEFAULT 120,
			menu_id VARCHAR(64) NOT NULL DEFAULT 'klasik',
			status VARCHAR(32) NOT NULL DEFAULT 'draft',
			sent_at VARCHAR(64) DEFAULT NULL,
			updated_at BIGINT UNSIGNED NOT NULL DEFAULT 0,
			plan_json LONGTEXT NOT NULL,
			owner_status VARCHAR(64) NOT NULL DEFAULT 'Нова',
			owner_note TEXT,
			owner_updated_at BIGINT UNSIGNED NOT NULL DEFAULT 0,
			PRIMARY KEY (id),
			UNIQUE KEY client_email (client_email)
		) $charset;";

		$sql_inquiries = "CREATE TABLE " . self::table_inquiries() . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			first_name VARCHAR(120) NOT NULL DEFAULT '',
			last_name VARCHAR(120) NOT NULL DEFAULT '',
			full_name VARCHAR(255) NOT NULL DEFAULT '',
			email VARCHAR(191) NOT NULL DEFAULT '',
			phone VARCHAR(64) NOT NULL DEFAULT '',
			event_type VARCHAR(120) NOT NULL DEFAULT '',
			event_date VARCHAR(32) NOT NULL DEFAULT '',
			message TEXT,
			created_at BIGINT UNSIGNED NOT NULL DEFAULT 0,
			PRIMARY KEY (id)
		) $charset;";

		$sql_activity = "CREATE TABLE " . self::table_activity() . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			type VARCHAR(64) NOT NULL,
			who VARCHAR(191) NOT NULL DEFAULT '',
			email VARCHAR(191) NOT NULL DEFAULT '',
			event_date VARCHAR(32) NOT NULL DEFAULT '',
			event_type VARCHAR(120) NOT NULL DEFAULT '',
			guests_count INT UNSIGNED NOT NULL DEFAULT 0,
			created_at BIGINT UNSIGNED NOT NULL DEFAULT 0,
			PRIMARY KEY (id),
			KEY created_at (created_at)
		) $charset;";

		dbDelta( $sql_clients );
		dbDelta( $sql_plans );
		dbDelta( $sql_inquiries );
		dbDelta( $sql_activity );
	}

	public static function now_ms() {
		return (int) round( microtime( true ) * 1000 );
	}

	public static function default_banket_tables() {
		$tables = array();
		for ( $r = 0; $r < 3; $r++ ) {
			for ( $c = 0; $c < 5; $c++ ) {
				$tables[] = array(
					'id'    => 't' . ( count( $tables ) + 1 ),
					'shape' => 'round',
					'seats' => 10,
					'x'     => 230 + 145 * $c,
					'y'     => 200 + 135 * $r,
				);
			}
		}
		return $tables;
	}

	public static function log_activity( $type, $who, $email = '', $event_date = '', $event_type = '', $guests_count = 0, $timestamp_ms = null ) {
		global $wpdb;
		$wpdb->insert(
			self::table_activity(),
			array(
				'type'         => sanitize_text_field( $type ),
				'who'          => sanitize_text_field( $who ),
				'email'        => sanitize_email( $email ),
				'event_date'   => sanitize_text_field( $event_date ),
				'event_type'   => sanitize_text_field( $event_type ),
				'guests_count' => (int) $guests_count,
				'created_at'   => null !== $timestamp_ms ? (int) $timestamp_ms : self::now_ms(),
			)
		);
	}

	public static function seed_demo_data_if_empty( $force = false ) {
		global $wpdb;
		if ( ! $force ) {
			$count = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::table_clients() );
			if ( $count > 0 ) {
				return;
			}
		} else {
			$wpdb->query( 'DELETE FROM ' . self::table_clients() );
			$wpdb->query( 'DELETE FROM ' . self::table_plans() );
			$wpdb->query( 'DELETE FROM ' . self::table_inquiries() );
			$wpdb->query( 'DELETE FROM ' . self::table_activity() );
		}

		$now = self::now_ms();
		$day = 86400000;
		$hr  = 3600000;

		$demo_pass = wp_hash_password( 'demo1234' );

		// Clients
		$clients = array(
			array(
				'name'       => 'Ана Петровска',
				'email'      => 'ana@test.mk',
				'created_at' => $now - 5 * $day,
				'last_login' => $now - 2 * $hr,
				'last_seen'  => $now - 2 * $hr,
				'logins'     => 3,
				'last_page'  => '/planer',
			),
			array(
				'name'       => 'Стефан Ристов',
				'email'      => 'stefan@test.mk',
				'created_at' => $now - 3 * $day,
				'last_login' => $now - 5 * $hr,
				'last_seen'  => $now - 5 * $hr,
				'logins'     => 2,
				'last_page'  => '/kalendar',
			),
			array(
				'name'       => 'Сара Пецова',
				'email'      => 'sara@test.mk',
				'created_at' => $now - 1 * $day,
				'last_login' => $now - 15 * 60000,
				'last_seen'  => $now - 15 * 60000,
				'logins'     => 1,
				'last_page'  => '/planer',
			),
		);

		foreach ( $clients as $c ) {
			$wpdb->insert(
				self::table_clients(),
				array(
					'name'          => $c['name'],
					'email'         => $c['email'],
					'password_hash' => $demo_pass,
					'token'         => wp_generate_password( 32, false, false ),
					'created_at'    => $c['created_at'],
					'last_login'    => $c['last_login'],
					'last_seen'     => $c['last_seen'],
					'logins'        => $c['logins'],
					'last_page'     => $c['last_page'],
				)
			);
		}

		// Ana's submitted wedding plan
		$ana_plan = array(
			'type'       => 'svadbi',
			'date'       => '2027-06-12',
			'start'      => '18:00',
			'end'        => '01:00',
			'guestsGoal' => 120,
			'title'      => 'Свадба на Ана и Марко',
			'guests'     => array(
				array( 'id' => 1001, 'first' => 'Марија', 'last' => 'Николова', 'group' => 'Семејство', 'table' => 't1', 'rsvp' => 'доаѓа' ),
				array( 'id' => 1002, 'first' => 'Петар', 'last' => 'Јовановски', 'group' => 'Семејство', 'table' => 't1', 'rsvp' => 'доаѓа' ),
				array( 'id' => 1003, 'first' => 'Елена', 'last' => 'Стојанова', 'group' => 'Пријатели', 'table' => 't2', 'rsvp' => 'чека' ),
				array( 'id' => 1004, 'first' => 'Иван', 'last' => 'Трајков', 'group' => 'Пријатели', 'table' => '', 'rsvp' => 'чека' ),
			),
			'tables'     => self::default_banket_tables(),
			'menu'       => 'premium',
			'diet'       => array( 'veg' => 6, 'vegan' => 2, 'kids' => 8, 'allergy' => 'ореви' ),
			'drinks'     => array( 'Вино', 'Пенливо', 'Коктели' ),
			'music'      => 'bend',
			'firstSong'  => 'Perfect — Ed Sheeran',
			'playlist'   => 'Македонска класика + модерни поп хитови',
			'theme'      => 'klasicno',
			'flowers'    => 'Бели рози и маслинови гранки',
			'decorNotes' => 'Свеќи на сите маси и дрвена табла за добредојде.',
			'timeline'   => array(
				array( 't' => '18:00', 'what' => 'Пречек на гостите со аперитив' ),
				array( 't' => '19:00', 'what' => 'Влез на младенците и прв танц' ),
				array( 't' => '19:30', 'what' => 'Свечена вечера' ),
				array( 't' => '23:00', 'what' => 'Сечење на тортата' ),
			),
			'status'     => 'sent',
			'sentAt'     => gmdate( 'c', (int) ( ( $now - 2 * $day ) / 1000 ) ),
			'updatedAt'  => $now - 2 * $day,
		);

		$wpdb->insert(
			self::table_plans(),
			array(
				'client_email'     => 'ana@test.mk',
				'client_name'      => 'Ана Петровска',
				'event_type'       => 'svadbi',
				'title'            => $ana_plan['title'],
				'event_date'       => $ana_plan['date'],
				'start_time'       => $ana_plan['start'],
				'end_time'         => $ana_plan['end'],
				'guests_goal'      => $ana_plan['guestsGoal'],
				'menu_id'          => $ana_plan['menu'],
				'status'           => 'sent',
				'sent_at'          => $ana_plan['sentAt'],
				'updated_at'       => $ana_plan['updatedAt'],
				'plan_json'        => wp_json_encode( $ana_plan, JSON_UNESCAPED_UNICODE ),
				'owner_status'     => 'Потврдена',
				'owner_note'       => 'Капара 30% до 1 март.',
				'owner_updated_at' => $now - 1 * $day,
			)
		);

		// Sara's draft/sent birthday plan
		$sara_plan = array(
			'type'       => 'rodendeni',
			'date'       => '2027-04-17',
			'start'      => '19:00',
			'end'        => '00:00',
			'guestsGoal' => 80,
			'title'      => '30-ти роденден на Сара',
			'guests'     => array(
				array( 'id' => 2001, 'first' => 'Бојан', 'last' => 'Митревски', 'group' => 'Пријатели', 'table' => 't1', 'rsvp' => 'доаѓа' ),
				array( 'id' => 2002, 'first' => 'Теодора', 'last' => 'Илиевска', 'group' => 'Колеги', 'table' => 't1', 'rsvp' => 'чека' ),
			),
			'tables'     => self::default_banket_tables(),
			'menu'       => 'koktel',
			'diet'       => array( 'veg' => 4, 'vegan' => 0, 'kids' => 0, 'allergy' => '' ),
			'drinks'     => array( 'Пенливо', 'Коктели', 'Вино' ),
			'music'      => 'dj',
			'firstSong'  => '',
			'playlist'   => 'House & disco',
			'theme'      => 'glamur',
			'flowers'    => 'Црни и златни акценти',
			'decorNotes' => 'Фото ќош со неонски натпис.',
			'timeline'   => array(
				array( 't' => '19:00', 'what' => 'Пречек на гостите' ),
				array( 't' => '20:30', 'what' => 'Коктел и музика' ),
			),
			'status'     => 'sent',
			'sentAt'     => gmdate( 'c', (int) ( ( $now - 6 * $hr ) / 1000 ) ),
			'updatedAt'  => $now - 6 * $hr,
		);

		$wpdb->insert(
			self::table_plans(),
			array(
				'client_email'     => 'sara@test.mk',
				'client_name'      => 'Сара Пецова',
				'event_type'       => 'rodendeni',
				'title'            => $sara_plan['title'],
				'event_date'       => $sara_plan['date'],
				'start_time'       => $sara_plan['start'],
				'end_time'         => $sara_plan['end'],
				'guests_goal'      => $sara_plan['guestsGoal'],
				'menu_id'          => $sara_plan['menu'],
				'status'           => 'sent',
				'sent_at'          => $sara_plan['sentAt'],
				'updated_at'       => $sara_plan['updatedAt'],
				'plan_json'        => wp_json_encode( $sara_plan, JSON_UNESCAPED_UNICODE ),
				'owner_status'     => 'Нова',
				'owner_note'       => '',
				'owner_updated_at' => 0,
			)
		);

		// Inquiry
		$wpdb->insert(
			self::table_inquiries(),
			array(
				'first_name' => 'Марко',
				'last_name'  => 'Илиев',
				'full_name'  => 'Марко Илиев',
				'email'      => 'marko@firma.mk',
				'phone'      => '+389 71 222 333',
				'event_type' => 'Бизнис',
				'event_date' => '2027-03-18',
				'message'    => 'Конференција за 150 луѓе, ни треба проектор и кафе пауза.',
				'created_at' => $now - 4 * $hr,
			)
		);

		// Activity feed
		self::log_activity( 'register', 'Ана Петровска', 'ana@test.mk', '', '', 0, $now - 5 * $day );
		self::log_activity( 'plan_sent', 'Ана Петровска', 'ana@test.mk', '2027-06-12', 'svadbi', 4, $now - 2 * $day );
		self::log_activity( 'register', 'Стефан Ристов', 'stefan@test.mk', '', '', 0, $now - 3 * $day );
		self::log_activity( 'register', 'Сара Пецова', 'sara@test.mk', '', '', 0, $now - 1 * $day );
		self::log_activity( 'plan_sent', 'Сара Пецова', 'sara@test.mk', '2027-04-17', 'rodendeni', 2, $now - 6 * $hr );
		self::log_activity( 'inquiry', 'Марко Илиев', 'marko@firma.mk', '2027-03-18', 'Бизнис', 0, $now - 4 * $hr );
	}

	public static function get_owner_payload() {
		global $wpdb;

		$client_rows = $wpdb->get_results( 'SELECT name, email, created_at, last_login, last_seen, logins, last_page FROM ' . self::table_clients() . ' ORDER BY last_seen DESC', ARRAY_A );
		$users       = array();
		foreach ( $client_rows as $r ) {
			$users[] = array(
				'name'      => $r['name'],
				'email'     => $r['email'],
				'createdAt' => (int) $r['created_at'],
				'lastLogin' => (int) $r['last_login'],
				'lastSeen'  => (int) $r['last_seen'],
				'logins'    => (int) $r['logins'],
				'lastPage'  => $r['last_page'],
			);
		}

		$plan_rows = $wpdb->get_results( 'SELECT * FROM ' . self::table_plans() . ' ORDER BY updated_at DESC', ARRAY_A );
		$plans     = array();
		$owner     = array();
		foreach ( $plan_rows as $r ) {
			$decoded = json_decode( $r['plan_json'], true );
			if ( ! is_array( $decoded ) ) {
				$decoded = array();
			}
			$decoded['email']     = $r['client_email'];
			$decoded['name']      = $r['client_name'];
			$decoded['status']    = $r['status'];
			$decoded['sentAt']    = $r['sent_at'];
			$decoded['updatedAt'] = (int) $r['updated_at'];
			$plans[]              = $decoded;

			$owner[] = array(
				'email'     => $r['client_email'],
				'status'    => $r['owner_status'] ?: 'Нова',
				'note'      => $r['owner_note'] ?: '',
				'updatedAt' => (int) $r['owner_updated_at'],
			);
		}

		$inq_rows  = $wpdb->get_results( 'SELECT * FROM ' . self::table_inquiries() . ' ORDER BY created_at DESC', ARRAY_A );
		$inquiries = array();
		foreach ( $inq_rows as $r ) {
			$inquiries[] = array(
				'id'      => (int) $r['id'],
				'first'   => $r['first_name'],
				'last'    => $r['last_name'],
				'name'    => $r['full_name'],
				'email'   => $r['email'],
				'phone'   => $r['phone'],
				'event'   => $r['event_type'],
				'date'    => $r['event_date'],
				'message' => $r['message'],
				't'       => (int) $r['created_at'],
			);
		}

		$act_rows = $wpdb->get_results( 'SELECT * FROM ' . self::table_activity() . ' ORDER BY created_at DESC LIMIT 100', ARRAY_A );
		$activity = array();
		foreach ( $act_rows as $r ) {
			$item = array(
				't'     => (int) $r['created_at'],
				'type'  => $r['type'],
				'who'   => $r['who'],
				'email' => $r['email'],
			);
			if ( ! empty( $r['event_date'] ) ) {
				$item['date'] = $r['event_date'];
			}
			if ( ! empty( $r['event_type'] ) ) {
				$item['event'] = $r['event_type'];
			}
			if ( ! empty( $r['guests_count'] ) ) {
				$item['guests'] = (int) $r['guests_count'];
			}
			$activity[] = $item;
		}

		return array(
			'users'     => $users,
			'plans'     => $plans,
			'owner'     => $owner,
			'inquiries' => $inquiries,
			'activity'  => $activity,
			'now'       => self::now_ms(),
		);
	}
}
