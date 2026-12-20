<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EE_Data {

	public static function get_events() {
		return array(
			array(
				'slug'     => 'svadbi',
				'name'     => 'Свадби',
				'img'      => 'svadbi.jpg',
				'detail'   => 'svadba-detail.jpg',
				'lead'     => 'Од првиот танц до последната здравица.',
				'capacity' => 'до 250 гости',
				'includes' => array(
					array( 'Тема и декор', 'Цвеќе, свеќи, маси и бои по ваш избор.' ),
					array( 'Кетеринг', 'Мени од 4 или 5 сладови, торта и бар.' ),
					array( 'Распоред на маси', 'Секој гостин со име на своето место.' ),
					array( 'Музика', 'Бенд, DJ или гудачки квартет.' ),
				),
				'gallery'  => array( 'svadba-detail.jpg', 'ketering.jpg', 'hero.jpg' ),
			),
			array(
				'slug'     => 'biznis',
				'name'     => 'Бизнис',
				'img'      => 'biznis.jpg',
				'detail'   => 'biznis-detail.jpg',
				'lead'     => 'Конференции, состаноци и лансирања.',
				'capacity' => 'до 200 гости',
				'includes' => array(
					array( 'Техника', 'Платно, проектор, озвучување и микрофони.' ),
					array( 'Кафе пауза', 'Кафе, свежи пецива и лесен ручек.' ),
					array( 'Распоред', 'Театар, училишен, U-маса или банкет.' ),
					array( 'Регистрација', 'Листа на учесници и беџови на влез.' ),
				),
				'gallery'  => array( 'biznis-detail.jpg', 'teatar.jpg', 'coworking.jpg' ),
			),
			array(
				'slug'     => 'rodendeni',
				'name'     => 'Роденденси',
				'img'      => 'rodendeni.jpg',
				'detail'   => 'rodenden-detail.jpg',
				'lead'     => 'За деца, за возрасни, за секоја возраст.',
				'capacity' => 'до 120 гости',
				'includes' => array(
					array( 'Тематска декорација', 'Балони, маси и бои по ваша тема.' ),
					array( 'Торта и слатки', 'Торта по нарачка и слатка маса.' ),
					array( 'Аниматори', 'Програма за деца и фотограф.' ),
					array( 'Мени', 'Детско и возрасно мени, пијалоци.' ),
				),
				'gallery'  => array( 'rodenden-detail.jpg', 'rodendeni.jpg', 'kafule.jpg' ),
			),
			array(
				'slug'     => 'rabotilnici',
				'name'     => 'Работилници',
				'img'      => 'rabotilnici.jpg',
				'detail'   => 'rabotilnica-detail.jpg',
				'lead'     => 'Мастеркласови, курсеви и креативни вечери.',
				'capacity' => 'до 60 учесници',
				'includes' => array(
					array( 'Простор', 'Долги маси, природна светлина, опрема.' ),
					array( 'Материјали', 'Подготвени места за секој учесник.' ),
					array( 'Пријави', 'Листа на учесници и потсетници.' ),
					array( 'Освежување', 'Кафе, чај и закуска од кафулето.' ),
				),
				'gallery'  => array( 'rabotilnica-detail.jpg', 'rabotilnici.jpg', 'coworking.jpg' ),
			),
		);
	}

	public static function get_event_by_slug( $slug ) {
		foreach ( self::get_events() as $ev ) {
			if ( $ev['slug'] === $slug ) {
				return $ev;
			}
		}
		return null;
	}

	public static function get_rooms() {
		return array(
			array(
				'name'  => 'Главна сала',
				'img'   => 'hero.jpg',
				'size'  => '420 m²',
				'seats' => array( 'banket' => 250, 'koktel' => 300, 'teatar' => 200, 'uciliste' => 120 ),
			),
			array(
				'name'  => 'Салон',
				'img'   => 'teatar.jpg',
				'size'  => '140 m²',
				'seats' => array( 'banket' => 70, 'koktel' => 100, 'teatar' => 80, 'uciliste' => 40 ),
			),
			array(
				'name'  => 'Кафуле и ресторан',
				'img'   => 'kafule.jpg',
				'size'  => '90 m²',
				'seats' => array( 'banket' => 40, 'koktel' => 60, 'teatar' => 0, 'uciliste' => 0 ),
			),
			array(
				'name'  => 'Co-working',
				'img'   => 'coworking.jpg',
				'size'  => '110 m²',
				'seats' => array( 'banket' => 0, 'koktel' => 0, 'teatar' => 0, 'uciliste' => 24 ),
			),
		);
	}

	public static function get_layouts() {
		return array(
			array( 'id' => 'banket', 'name' => 'Банкет' ),
			array( 'id' => 'koktel', 'name' => 'Коктел' ),
			array( 'id' => 'teatar', 'name' => 'Театар' ),
			array( 'id' => 'uciliste', 'name' => 'Училишен' ),
		);
	}

	public static function get_gallery() {
		return array(
			array( 'img' => 'svadbi.jpg', 'tag' => 'svadbi' ),
			array( 'img' => 'biznis.jpg', 'tag' => 'biznis' ),
			array( 'img' => 'rodenden-detail.jpg', 'tag' => 'rodendeni' ),
			array( 'img' => 'gala.jpg', 'tag' => 'svadbi' ),
			array( 'img' => 'rabotilnici.jpg', 'tag' => 'rabotilnici' ),
			array( 'img' => 'svadba-detail.jpg', 'tag' => 'svadbi' ),
			array( 'img' => 'biznis-detail.jpg', 'tag' => 'biznis' ),
			array( 'img' => 'rodendeni.jpg', 'tag' => 'rodendeni' ),
			array( 'img' => 'rabotilnica-detail.jpg', 'tag' => 'rabotilnici' ),
			array( 'img' => 'ketering.jpg', 'tag' => 'svadbi' ),
			array( 'img' => 'teatar.jpg', 'tag' => 'biznis' ),
			array( 'img' => 'tim.jpg', 'tag' => 'svadbi' ),
		);
	}

	public static function get_menus() {
		return array(
			array( 'id' => 'klasik', 'name' => 'Класик', 'price' => '1.900 ден. / гостин', 'priceNum' => 1900, 'items' => 'Предјадење, супа, главно јадење, десерт' ),
			array( 'id' => 'premium', 'name' => 'Премиум', 'price' => '2.600 ден. / гостин', 'priceNum' => 2600, 'items' => '5 слада, сомелиер, слатка маса' ),
			array( 'id' => 'koktel', 'name' => 'Коктел', 'price' => '1.400 ден. / гостин', 'priceNum' => 1400, 'items' => 'Finger food, канапеа, мини десерти' ),
			array( 'id' => 'kafe', 'name' => 'Кафе пауза', 'price' => '450 ден. / гостин', 'priceNum' => 450, 'items' => 'Кафе, чај, пецива, овошје' ),
		);
	}

	public static function get_menu_price( $menu_id ) {
		foreach ( self::get_menus() as $m ) {
			if ( $m['id'] === $menu_id ) {
				return (int) $m['priceNum'];
			}
		}
		return 0;
	}

	public static function get_themes() {
		return array(
			array( 'id' => 'klasicno', 'name' => 'Класично', 'colors' => array( '#F4EFE6', '#D9CBB4', '#8A7A62' ) ),
			array( 'id' => 'rustik', 'name' => 'Рустик', 'colors' => array( '#E9E2D2', '#A3936F', '#5E6B4E' ) ),
			array( 'id' => 'moderno', 'name' => 'Модерно', 'colors' => array( '#FFFFFF', '#BDBDBD', '#222222' ) ),
			array( 'id' => 'glamur', 'name' => 'Гламур', 'colors' => array( '#1F1B16', '#C8A96A', '#F2E6CF' ) ),
			array( 'id' => 'pastelno', 'name' => 'Пастелно', 'colors' => array( '#F6E3E1', '#DCE7E0', '#E8DDF0' ) ),
		);
	}

	public static function get_music() {
		return array(
			array( 'dj', 'DJ', 'Модерна музика, светла' ),
			array( 'bend', 'Бенд', 'Жива музика, 4 члена' ),
			array( 'kvartet', 'Гудачки квартет', 'За пречек и вечера' ),
			array( 'playlist', 'Ваша листа', 'Ние ја пуштаме' ),
		);
	}

	public static function get_drinks() {
		return array( 'Вино', 'Пенливо', 'Пиво', 'Ракија', 'Коктели', 'Безалкохолни', 'Кафе бар' );
	}

	public static function get_statuses() {
		return array( 'Нова', 'Во разговор', 'Потврдена', 'Платена капара', 'Завршена', 'Откажана' );
	}

	public static function get_all_for_js() {
		return array(
			'events'   => self::get_events(),
			'rooms'    => self::get_rooms(),
			'layouts'  => self::get_layouts(),
			'gallery'  => self::get_gallery(),
			'menus'    => self::get_menus(),
			'themes'   => self::get_themes(),
			'music'    => self::get_music(),
			'drinks'   => self::get_drinks(),
			'statuses' => self::get_statuses(),
		);
	}
}
