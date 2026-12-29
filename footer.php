<?php defined( 'ABSPATH' ) || exit; ?>
</main>
<footer class="fuss wrap">
	<p class="sw">SEHENSWERT</p>
	<p>Magazin für Kunst in Münster, Münsterland und Osnabrück</p>
	<nav aria-label="Rechtliches">
		<?php wp_nav_menu( array( 'theme_location' => 'fuss', 'container' => false, 'fallback_cb' => false ) ); ?>
	</nav>
</footer>
<?php wp_footer(); ?>
</body>
</html>
