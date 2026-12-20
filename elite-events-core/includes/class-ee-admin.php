<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EE_Admin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'register_dashboard_widget' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
	}

	public static function register_menu() {
		add_menu_page(
			'Elite Events — Кокпит',
			'Elite Events',
			'manage_options',
			'elite-events',
			array( __CLASS__, 'render_cockpit_page' ),
			'dashicons-calendar-alt',
			25
		);

		add_submenu_page(
			'elite-events',
			'Кокпит — Elite Events',
			'Кокпит',
			'manage_options',
			'elite-events',
			array( __CLASS__, 'render_cockpit_page' )
		);

		add_submenu_page(
			'elite-events',
			'Подесувања — Elite Events',
			'Подесувања',
			'manage_options',
			'elite-events-settings',
			array( __CLASS__, 'render_settings_page' )
		);
	}

	public static function enqueue_admin_assets( $hook ) {
		if ( 'toplevel_page_elite-events' !== $hook && 'index.php' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'ee-google-fonts',
			'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;1,400&family=Manrope:wght@400;500;600&display=swap',
			array(),
			null
		);

		wp_enqueue_style(
			'ee-cockpit',
			EE_CORE_URL . 'assets/css/ee-cockpit.css',
			array(),
			EE_CORE_VERSION
		);

		if ( 'toplevel_page_elite-events' === $hook ) {
			wp_enqueue_script(
				'ee-cockpit',
				EE_CORE_URL . 'assets/js/ee-cockpit.js',
				array(),
				EE_CORE_VERSION,
				true
			);
			wp_localize_script(
				'ee-cockpit',
				'EE_COCKPIT',
				array(
					'restUrl'  => untrailingslashit( rest_url( 'elite-events/v1' ) ),
					'homeUrl'  => untrailingslashit( home_url( '/' ) ),
					'adminUrl' => admin_url( 'admin.php?page=elite-events' ),
					'nonce'    => wp_create_nonce( 'wp_rest' ),
					'mode'     => 'wp-admin',
					'data'     => EE_Data::get_all_for_js(),
				)
			);
		}
	}

	public static function register_dashboard_widget() {
		wp_add_dashboard_widget(
			'ee_dashboard_widget',
			'Elite Events — Преглед на Кокпит',
			array( __CLASS__, 'render_dashboard_widget' )
		);
	}

	public static function render_dashboard_widget() {
		$payload = EE_DB::get_owner_payload();
		$users   = $payload['users'];
		$plans   = $payload['plans'];
		$inqs    = $payload['inquiries'];
		$now     = $payload['now'];

		$owner_map = array();
		foreach ( $payload['owner'] as $o ) {
			$owner_map[ $o['email'] ] = $o;
		}

		$orders     = array();
		$new_orders = 0;
		$revenue    = 0;
		$online     = 0;

		foreach ( $users as $u ) {
			if ( $now - (int) $u['lastSeen'] < 300000 ) {
				$online++;
			}
		}

		foreach ( $plans as $p ) {
			if ( 'sent' === $p['status'] || 'changed' === $p['status'] ) {
				$ost = isset( $owner_map[ $p['email'] ]['status'] ) ? $owner_map[ $p['email'] ]['status'] : 'Нова';
				if ( 'Нова' === $ost ) {
					$new_orders++;
				}
				if ( 'Откажана' !== $ost ) {
					$revenue += (int) ( $p['guestsGoal'] ?? 0 ) * EE_Data::get_menu_price( $p['menu'] ?? '' );
				}
				$p['_owner_status'] = $ost;
				$orders[]           = $p;
			}
		}

		$rev_fmt = number_format( $revenue, 0, ',', '.' ) . ' ден.';
		?>
		<div class="ee-dash-widget">
			<div class="ee-dash-kpis">
				<div><span>Клиенти</span><strong><?php echo esc_html( count( $users ) ); ?></strong></div>
				<div><span>Онлајн</span><strong><?php echo esc_html( $online ); ?></strong></div>
				<div><span>Нарачки</span><strong><?php echo esc_html( count( $orders ) ); ?></strong><small><?php echo esc_html( $new_orders ); ?> нови</small></div>
				<div><span>Прашања</span><strong><?php echo esc_html( count( $inqs ) ); ?></strong></div>
			</div>
			<p class="ee-dash-rev">Проценет промет: <strong><?php echo esc_html( $rev_fmt ); ?></strong></p>
			<?php if ( ! empty( $orders ) ) : ?>
				<ul class="ee-dash-list">
					<?php foreach ( array_slice( $orders, 0, 4 ) as $ord ) : ?>
						<li>
							<span><strong><?php echo esc_html( $ord['name'] ); ?></strong> · <?php echo esc_html( $ord['date'] ?: 'Без датум' ); ?></span>
							<span class="ee-dash-pill"><?php echo esc_html( $ord['_owner_status'] ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<p style="margin:12px 0 0;display:flex;gap:8px;">
				<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=elite-events' ) ); ?>">Отвори Кокпит</a>
				<a class="button" href="<?php echo esc_url( home_url( '/kokpit' ) ); ?>" target="_blank">Јавен /kokpit</a>
			</p>
		</div>
		<?php
	}

	public static function render_cockpit_page() {
		?>
		<div class="wrap ee-admin-wrap">
			<div id="ee-kokpit-root" class="ee-mount ee-mount-admin"></div>
		</div>
		<?php
	}

	public static function render_settings_page() {
		$notice = '';
		if ( isset( $_POST['ee_save_settings'] ) && check_admin_referer( 'ee_settings_nonce' ) ) {
			if ( ! empty( $_POST['ee_kokpit_password'] ) ) {
				update_option( 'ee_kokpit_password', sanitize_text_field( wp_unslash( $_POST['ee_kokpit_password'] ) ) );
				$notice = 'Лозинката за /kokpit е зачувана.';
			}
		}
		if ( isset( $_POST['ee_reseed_demo'] ) && check_admin_referer( 'ee_settings_nonce' ) ) {
			EE_DB::seed_demo_data_if_empty( true );
			$notice = 'Демо податоците се повторно вчитани.';
		}

		$current_pass = (string) get_option( 'ee_kokpit_password', 'EliteEvents2026' );
		?>
		<div class="wrap">
			<h1>Elite Events — Подесувања</h1>
			<?php if ( $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $notice ); ?></p></div>
			<?php endif; ?>

			<form method="post" style="max-width:600px;background:#fff;padding:24px;border:1px solid #dcdcde;margin-top:16px;">
				<?php wp_nonce_field( 'ee_settings_nonce' ); ?>
				<h2>Лозинка за јавниот Кокпит (/kokpit)</h2>
				<p class="description">Администраторите најавени во wp-admin имаат директен пристап, а тимот може да се најавува и преку <a href="<?php echo esc_url( home_url( '/kokpit' ) ); ?>" target="_blank"><?php echo esc_html( home_url( '/kokpit' ) ); ?></a>.</p>
				<table class="form-table">
					<tr>
						<th scope="row"><label for="ee_kokpit_password">Лозинка</label></th>
						<td><input name="ee_kokpit_password" id="ee_kokpit_password" type="text" class="regular-text" value="<?php echo esc_attr( $current_pass ); ?>" required /></td>
					</tr>
				</table>
				<p class="submit">
					<button type="submit" name="ee_save_settings" class="button button-primary">Зачувај подесувања</button>
					<button type="submit" name="ee_reseed_demo" class="button" style="margin-left:8px;" onclick="return confirm('Ова ќе ги замени тековните записи со демо податоци. Продолжи?');">Ресетирај демо податоци</button>
				</p>
			</form>

			<div style="max-width:600px;background:#fff;padding:24px;border:1px solid #dcdcde;margin-top:20px;">
				<h2>WordPress REST API &amp; Страници</h2>
				<p><strong>REST Namespace:</strong> <code><?php echo esc_html( rest_url( 'elite-events/v1/' ) ); ?></code></p>
				<ul style="list-style:disc;padding-left:20px;">
					<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank">Почетна (/)</a></li>
					<li><a href="<?php echo esc_url( home_url( '/prostor' ) ); ?>" target="_blank">Простор (/prostor)</a></li>
					<li><a href="<?php echo esc_url( home_url( '/kalendar' ) ); ?>" target="_blank">Слободни датуми (/kalendar)</a></li>
					<li><a href="<?php echo esc_url( home_url( '/galerija' ) ); ?>" target="_blank">Галерија (/galerija)</a></li>
					<li><a href="<?php echo esc_url( home_url( '/najava' ) ); ?>" target="_blank">Најава (/najava)</a></li>
					<li><a href="<?php echo esc_url( home_url( '/planer' ) ); ?>" target="_blank">Мој планер (/planer)</a></li>
					<li><a href="<?php echo esc_url( home_url( '/kontakt' ) ); ?>" target="_blank">Контакт (/kontakt)</a></li>
					<li><a href="<?php echo esc_url( home_url( '/kokpit' ) ); ?>" target="_blank">Кокпит (/kokpit)</a></li>
				</ul>
			</div>
		</div>
		<?php
	}
}
