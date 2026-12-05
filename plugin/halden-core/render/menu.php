<?php
/**
 * The menu, from the Dish post type: sticky course index, dietary filters,
 * and a floating photograph that follows the cursor over each dish (inline thumbnails on touch).
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;

$a       = $attributes;
$courses = halden_courses();
$diets   = get_terms( array( 'taxonomy' => 'halden_diet', 'hide_empty' => true ) );
$diets   = is_wp_error( $diets ) ? array() : $diets;
?>
<section <?php echo halden_wrapper( 'h-menu', array( 'data-h-menu' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<header class="h-menu__head">
		<h2 class="h-menu__title is-style-reveal"><?php echo esc_html( $a['heading'] ); ?></h2>
		<p class="h-menu__intro"><?php echo esc_html( $a['intro'] ); ?></p>
	</header>

	<div class="h-menu__bar">
		<nav class="h-menu__courses" aria-label="<?php esc_attr_e( 'Courses', 'halden-core' ); ?>">
			<?php foreach ( $courses as $c ) : ?>
				<a href="#course-<?php echo esc_attr( $c->slug ); ?>" data-h-course="<?php echo esc_attr( $c->slug ); ?>"><?php echo esc_html( $c->name ); ?></a>
			<?php endforeach; ?>
		</nav>
		<?php if ( $a['showFilters'] && $diets ) : ?>
			<div class="h-menu__filters" role="group" aria-label="<?php esc_attr_e( 'Dietary filters', 'halden-core' ); ?>">
				<span class="h-menu__filter-label"><?php esc_html_e( 'Show only', 'halden-core' ); ?></span>
				<?php foreach ( $diets as $t ) : ?>
					<button type="button" class="h-chip" aria-pressed="false" data-h-diet="<?php echo esc_attr( $t->slug ); ?>"><abbr title="<?php echo esc_attr( $t->name ); ?>"><?php echo esc_html( halden_diet_abbr( $t ) ); ?></abbr> <?php echo esc_html( $t->name ); ?></button>
				<?php endforeach; ?>
				<span class="h-menu__count" aria-live="polite" data-h-count></span>
			</div>
		<?php endif; ?>
	</div>

	<div class="h-menu__list">
		<?php foreach ( $courses as $c ) : ?>
			<?php
			$dishes = halden_dishes( array( 'tax_query' => array( array( 'taxonomy' => 'halden_course', 'field' => 'term_id', 'terms' => $c->term_id ) ) ) );
			if ( ! $dishes ) {
				continue;
			}
			?>
			<section class="h-course" id="course-<?php echo esc_attr( $c->slug ); ?>" data-h-course-section="<?php echo esc_attr( $c->slug ); ?>">
				<div class="h-course__label">
					<h3 class="h-course__name"><?php echo esc_html( $c->name ); ?></h3>
					<?php if ( $c->description ) : ?><p class="h-course__desc"><?php echo esc_html( $c->description ); ?></p><?php endif; ?>
				</div>
				<ul class="h-course__items">
					<?php foreach ( $dishes as $d ) : ?>
						<li class="h-dish" id="dish-<?php echo (int) $d['id']; ?>" data-diet="<?php echo esc_attr( implode( ' ', wp_list_pluck( $d['diet'], 'slug' ) ) ); ?>" data-img="<?php echo esc_url( $d['image'] ); ?>" data-alt="<?php echo esc_attr( $d['alt'] ); ?>" tabindex="0">
							<?php if ( $d['imageSm'] ) : ?>
								<span class="h-dish__thumb"><img src="<?php echo esc_url( $d['imageSm'] ); ?>" alt="<?php echo esc_attr( $d['alt'] ); ?>" loading="lazy" decoding="async"></span>
							<?php endif; ?>
							<div class="h-dish__body">
								<div class="h-dish__line">
									<h4 class="h-dish__name"><?php echo esc_html( $d['title'] ); ?><?php if ( $d['signature'] ) : ?> <span class="h-dish__sig"><?php esc_html_e( 'Signature', 'halden-core' ); ?></span><?php endif; ?></h4>
									<span class="h-dish__dots" aria-hidden="true"></span>
									<span class="h-dish__price"><?php echo esc_html( $d['priceText'] ); ?></span>
								</div>
								<p class="h-dish__desc"><?php echo esc_html( $d['desc'] ); ?></p>
								<?php if ( $d['diet'] || $d['origin'] ) : ?>
									<p class="h-dish__tags">
										<?php foreach ( $d['diet'] as $t ) : ?>
											<abbr class="h-tag" title="<?php echo esc_attr( $t['name'] ); ?>"><?php echo esc_html( $t['abbr'] ); ?></abbr>
										<?php endforeach; ?>
										<?php if ( $d['origin'] ) : ?><span class="h-dish__origin"><?php echo esc_html( $d['origin'] ); ?></span><?php endif; ?>
									</p>
								<?php endif; ?>
							</div>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endforeach; ?>
		<p class="h-menu__empty" hidden data-h-empty><?php esc_html_e( 'Nothing matches every filter — our kitchen can adapt most dishes, so mention it when you book.', 'halden-core' ); ?></p>
	</div>

	<?php if ( $diets ) : ?>
		<p class="h-menu__legend">
			<?php foreach ( $diets as $t ) : ?>
				<span><abbr class="h-tag" title="<?php echo esc_attr( $t->name ); ?>"><?php echo esc_html( halden_diet_abbr( $t ) ); ?></abbr> <?php echo esc_html( $t->name ); ?></span>
			<?php endforeach; ?>
			<span class="h-menu__note"><?php esc_html_e( 'Please tell your server about any allergy. A 20% service charge is shared by the whole team.', 'halden-core' ); ?></span>
		</p>
	<?php endif; ?>

	<figure class="h-preview" aria-hidden="true"><div class="h-preview__frame"><img alt="" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" decoding="async"></div></figure>
</section>
