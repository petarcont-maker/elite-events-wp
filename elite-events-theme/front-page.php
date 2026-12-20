<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
?>

<section class="wrap">
	<img class="hero-img" src="<?php echo ee_theme_img( 'hero.jpg' ); ?>" alt="Главната сала на Elite Events"/>
	<div class="hero-text">
		<span class="eyebrow">Простор за настани · Скопје</span>
		<h1>Вашиот настан.<br/><em>Нашата грижа.</em></h1>
		<a class="link" href="#nastani">Изберете настан</a>
	</div>
</section>

<section id="nastani" class="section wrap">
	<div class="center">
		<span class="eyebrow">Што славите?</span>
		<h2 style="margin-top:14px">Изберете го вашиот настан</h2>
	</div>
	<div class="chooser">
		<a class="card" href="<?php echo esc_url( home_url( '/nastani/svadbi' ) ); ?>">
			<img src="<?php echo ee_theme_img( 'svadbi.jpg' ); ?>" alt="Свадби"/>
			<div class="card-label"><b>Свадби</b><span>до 250 гости</span></div>
		</a>
		<a class="card" href="<?php echo esc_url( home_url( '/nastani/biznis' ) ); ?>">
			<img src="<?php echo ee_theme_img( 'biznis.jpg' ); ?>" alt="Бизнис"/>
			<div class="card-label"><b>Бизнис</b><span>до 200 гости</span></div>
		</a>
		<a class="card" href="<?php echo esc_url( home_url( '/nastani/rodendeni' ) ); ?>">
			<img src="<?php echo ee_theme_img( 'rodendeni.jpg' ); ?>" alt="Роденденси"/>
			<div class="card-label"><b>Роденденси</b><span>до 120 гости</span></div>
		</a>
		<a class="card" href="<?php echo esc_url( home_url( '/nastani/rabotilnici' ) ); ?>">
			<img src="<?php echo ee_theme_img( 'rabotilnici.jpg' ); ?>" alt="Работилници"/>
			<div class="card-label"><b>Работилници</b><span>до 60 учесници</span></div>
		</a>
	</div>
	<div class="chips">
		<span class="chip">Гала вечери</span>
		<span class="chip">Матурски вечери</span>
		<span class="chip">Крштевки</span>
		<span class="chip">Baby shower</span>
		<span class="chip">Веридби</span>
		<span class="chip">Промоции на книги</span>
		<span class="chip">Дегустации на вино</span>
		<span class="chip">Изложби</span>
		<span class="chip">Team building</span>
		<span class="chip">Лансирање производи</span>
		<span class="chip">Кулинарски курсеви</span>
		<span class="chip">Co-working</span>
	</div>
</section>

<section class="wrap">
	<div class="stats">
		<div class="stat"><b>250</b><span>гости на банкет</span></div>
		<div class="stat"><b>4</b><span>простории</span></div>
		<div class="stat"><b>1</b><span>тим за сè</span></div>
	</div>
</section>

<section class="section wrap">
	<div class="center">
		<span class="eyebrow">Ние се грижиме за</span>
		<h2 style="margin-top:14px">Сè на едно место</h2>
	</div>
	<div class="services">
		<div class="service">
			<img src="<?php echo ee_theme_img( 'tim.jpg' ); ?>" alt=""/>
			<h3>Организација</h3>
			<p>Еден координатор од прв ден.</p>
		</div>
		<div class="service">
			<img src="<?php echo ee_theme_img( 'svadba-detail.jpg' ); ?>" alt=""/>
			<h3>Декор по тема</h3>
			<p>Цвеќе, маси, светла, бои.</p>
		</div>
		<div class="service">
			<img src="<?php echo ee_theme_img( 'ketering.jpg' ); ?>" alt=""/>
			<h3>Кетеринг</h3>
			<p>Наша кујна, ваше мени.</p>
		</div>
		<div class="service">
			<img src="<?php echo ee_theme_img( 'kafule.jpg' ); ?>" alt=""/>
			<h3>Кафуле</h3>
			<p>Отворено секој ден.</p>
		</div>
	</div>
</section>

<section class="section wrap" style="padding-top:0">
	<div class="split">
		<img src="<?php echo ee_theme_img( 'planer.jpg' ); ?>" alt="Планирање настан онлајн"/>
		<div>
			<span class="eyebrow">Личен онлајн планер</span>
			<h2 style="margin-top:14px">Планирајте од дома.</h2>
			<div class="steps">
				<div class="step">
					<span class="n">01</span>
					<div><b>Изберете датум</b><p>Видете кои денови се слободни.</p></div>
				</div>
				<div class="step">
					<span class="n">02</span>
					<div><b>Отворете профил</b><p>Гости, маси, мени, музика, тема.</p></div>
				</div>
				<div class="step">
					<span class="n">03</span>
					<div><b>Испратете до тимот</b><p>Ние го подготвуваме сè. Вие доаѓате на настанот.</p></div>
				</div>
			</div>
			<a class="btn" href="<?php echo esc_url( home_url( '/najava' ) ); ?>">Отвори планер</a>
		</div>
	</div>
</section>

<section class="section wrap" style="padding-top:0">
	<div class="center">
		<span class="eyebrow">Минати настани</span>
		<h2 style="margin-top:14px">Од нашата сала</h2>
	</div>
	<div class="strip">
		<img src="<?php echo ee_theme_img( 'gala.jpg' ); ?>" alt=""/>
		<img src="<?php echo ee_theme_img( 'svadbi.jpg' ); ?>" alt=""/>
		<img src="<?php echo ee_theme_img( 'biznis-detail.jpg' ); ?>" alt=""/>
		<img src="<?php echo ee_theme_img( 'rodenden-detail.jpg' ); ?>" alt=""/>
		<img src="<?php echo ee_theme_img( 'rabotilnica-detail.jpg' ); ?>" alt=""/>
	</div>
	<div class="center" style="margin-top:40px">
		<a class="link" href="<?php echo esc_url( home_url( '/galerija' ) ); ?>">Целата галерија</a>
	</div>
</section>

<section class="wrap">
	<div style="position:relative">
		<img src="<?php echo ee_theme_img( 'nadvor.jpg' ); ?>" alt="" style="width:100%;height:min(70vh, 640px);object-fit:cover"/>
		<div style="position:absolute;inset:0;display:grid;place-items:center;background:rgba(20,16,12,.3)">
			<div class="center" style="color:#fff;display:grid;gap:22px;justify-items:center">
				<h2>Проверете го вашиот датум</h2>
				<a class="btn" style="background:#F3EEE7;color:#26221E;border-color:#F3EEE7" href="<?php echo esc_url( home_url( '/kalendar' ) ); ?>">Слободни датуми</a>
			</div>
		</div>
	</div>
</section>

<?php get_footer(); ?>
