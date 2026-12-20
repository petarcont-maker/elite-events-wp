<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$is_kokpit = is_page( 'kokpit' );
?>
</main>
<?php if ( ! $is_kokpit ) : ?>
<footer class="footer">
	<div class="wrap">
		<div class="footer-grid">
			<div>
				<div class="logo" style="margin-bottom:18px">Elite Events</div>
				<p style="max-width:300px;opacity:0.7">Вашиот настан. Нашата грижа. Простор и тим за свадби, бизнис настани, роденденси и работилници.</p>
			</div>
			<div>
				<h4>Настани</h4>
				<a href="<?php echo esc_url( home_url( '/nastani/svadbi' ) ); ?>">Свадби</a>
				<a href="<?php echo esc_url( home_url( '/nastani/biznis' ) ); ?>">Бизнис</a>
				<a href="<?php echo esc_url( home_url( '/nastani/rodendeni' ) ); ?>">Роденденси</a>
				<a href="<?php echo esc_url( home_url( '/nastani/rabotilnici' ) ); ?>">Работилници</a>
			</div>
			<div>
				<h4>Посетете</h4>
				<a href="<?php echo esc_url( home_url( '/prostor' ) ); ?>">Простор</a>
				<a href="<?php echo esc_url( home_url( '/kalendar' ) ); ?>">Слободни датуми</a>
				<a href="<?php echo esc_url( home_url( '/galerija' ) ); ?>">Галерија</a>
				<a href="<?php echo esc_url( home_url( '/planer' ) ); ?>">Мој планер</a>
				<a href="<?php echo esc_url( home_url( '/kokpit' ) ); ?>">За тимот</a>
			</div>
			<div>
				<h4>Контакт</h4>
				<p>ул. Македонија бр. 1, Скопје</p>
				<a href="tel:+38970123456">+389 70 123 456</a>
				<a href="mailto:info@eliteevents.mk">info@eliteevents.mk</a>
				<a href="https://instagram.com" target="_blank" rel="noreferrer">Instagram</a>
				<a href="https://tiktok.com" target="_blank" rel="noreferrer">TikTok</a>
			</div>
		</div>
		<div class="footer-bottom">
			<span>© <?php echo esc_html( gmdate( 'Y' ) ); ?> Elite Events</span>
			<span>Пон–Нед · 09:00–23:00</span>
		</div>
	</div>
</footer>
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
