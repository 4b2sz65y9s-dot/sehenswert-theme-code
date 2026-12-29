<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
<section class="wrap">
<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>
	<article <?php post_class(); ?>>
		<h1 class="sw"><?php the_title(); ?></h1>
		<?php the_content(); ?>
	</article>
<?php endwhile; else : ?>
	<p>Hier ist noch nichts.</p>
<?php endif; ?>
</section>
<?php
get_footer();
