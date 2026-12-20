<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$slug  = sanitize_key( get_query_var( 'ee_nastan' ) );
$event = class_exists( 'EE_Data' ) ? EE_Data::get_event_by_slug( $slug ) : null;
if ( ! $event ) {
	wp_safe_redirect( home_url( '/' ) );
	exit;
}

$others = array_filter(
	EE_Data::get_events(),
	function ( $e ) use ( $slug ) {
		return $e['slug'] !== $slug;
	}
);

get_header();
?>

<section class="wrap">
	<img class="hero-img" src="<?php echo ee_theme_img( $event['img'] ); ?>" alt="<?php echo esc_attr( $event['name'] ); ?>" style="object-position:center 35%"/>
	<div class="hero-text">
		<span class="eyebrow"><?php echo esc_html( $event['capacity'] ); ?></span>
		<h1><?php echo esc_html( $event['name'] ); ?></h1>
		<p class="muted" style="font-size:18px"><?php echo esc_html( $event['lead'] ); ?></p>
	</div>
</section>

<section class="section wrap" style="padding-top:30px">
	<div class="center"><span class="eyebrow">Што е вклучено</span></div>
	<div class="includes">
		<?php foreach ( $event['includes'] as $i => $inc ) : ?>
			<div class="inc">
				<span class="n">0<?php echo esc_html( $i + 1 ); ?></span>
				<b><?php echo esc_html( $inc[0] ); ?></b>
				<p><?php echo esc_html( $inc[1] ); ?></p>
			</div>
		<?php endforeach; ?>
	</div>
</section>

<section class="wrap">
	<div class="trio">
		<?php foreach ( $event['gallery'] as $img_file ) : ?>
			<img src="<?php echo ee_theme_img( $img_file ); ?>" alt=""/>
		<?php endforeach; ?>
	</div>
</section>

<section class="section wrap">
	<div class="split">
		<div>
			<span class="eyebrow">Како функционира</span>
			<h2 style="margin-top:14px">Три чекори до вашиот настан.</h2>
			<div class="steps">
				<div class="step"><span class="n">01</span><div><b>Датум</b><p>Изберете слободен ден во календарот.</p></div></div>
				<div class="step"><span class="n">02</span><div><b>Планер</b><p>Внесете гости, маси, мени и музика онлајн.</p></div></div>
				<div class="step"><span class="n">03</span><div><b>Ние</b><p>Тимот подготвува сè. Вие само уживате.</p></div></div>
			</div>
			<div style="display:flex;gap:12px;flex-wrap:wrap">
				<a class="btn" href="<?php echo esc_url( home_url( '/kalendar?tip=' . $event['slug'] ) ); ?>">Проверете датум</a>
				<a class="btn ghost" href="<?php echo esc_url( home_url( '/prostor' ) ); ?>">Види простор</a>
			</div>
		</div>
		<img src="<?php echo ee_theme_img( $event['detail'] ); ?>" alt=""/>
	</div>
</section>

<section class="section wrap" style="padding-top:0">
	<div class="center"><span class="eyebrow">Други настани</span></div>
	<div class="chooser" style="grid-template-columns:repeat(3, 1fr)">
		<?php foreach ( $others as $o ) : ?>
			<a class="card" style="aspect-ratio:4/5" href="<?php echo esc_url( home_url( '/nastani/' . $o['slug'] ) ); ?>">
				<img src="<?php echo ee_theme_img( $o['img'] ); ?>" alt="<?php echo esc_attr( $o['name'] ); ?>"/>
				<div class="card-label"><b><?php echo esc_html( $o['name'] ); ?></b><span><?php echo esc_html( $o['capacity'] ); ?></span></div>
			</a>
		<?php endforeach; ?>
	</div>
</section>

<?php get_footer(); ?>
