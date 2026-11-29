<?php

class Meow_MGL_Skeleton {

	public function __construct() {
		// Constructor logic if needed
	}

	// The skeleton is the gallery's real layout, built server-side: the same layout classes as the
	// JS gallery (so the stylesheet lays it out), the same per-gallery rules as its goober styles,
	// and one placeholder per image, sized from the image's own ratio. When the JS gallery takes its
	// place, nothing moves. $id is the gallery's class_id; the skeleton uses "<id>-skeleton".
	public function get_skeleton_html( $layout, $gallery_options, $images, $atts = [] ) {
		$id = $gallery_options['class_id'] . '-skeleton';
		$loader = $this->infinite_loader( $layout, $gallery_options, $images );
		switch ( $layout ) {
			case 'square': $html = $this->get_square_skeleton( $id, $gallery_options, $images ) . $loader; break;
			case 'tiles': $html = $this->get_tiles_skeleton( $id, $gallery_options, $images ) . $loader; break;
			case 'masonry': $html = $this->get_masonry_skeleton( $id, $gallery_options, $images ) . $loader; break;
			case 'justified': $html = $this->get_justified_skeleton( $id, $gallery_options, $images ) . $loader; break;
			case 'cascade': $html = $this->get_cascade_skeleton( $id, $gallery_options, $images ) . $loader; break;
			case 'horizontal': $html = $this->get_horizontal_skeleton( $id, $gallery_options, $images ); break;
			case 'carousel': $html = $this->get_carousel_skeleton( $id, $gallery_options, $images, $atts ); break;
			case 'map':
				// ponytail: a block of the map's height, not verified (the sandbox images have no GPS data).
				$html = '<div class="mgl-skeleton-canvas" style="height:' . (float)( $gallery_options['map_height'] ?? 400 ) . 'px"></div>';
				break;
			default:
				return '';
		}
		// The items of the gallery are styled <figure> (position:relative; margin:0, whatever the theme
		// does to figures), with the Design Tool's class and border when it is on.
		// (Not by #id: the layouts' own margins, by #id, must win.)
		$css = '.mgl-gallery-skeleton figure.mgl-item{position:relative;margin:0}';
		if ( !empty( $gallery_options['stylish_enabled'] ) ) {
			$html = str_replace( '<figure class="mgl-item"', '<figure class="mgl-item is-stylish"', $html );
			$border = (float)( $gallery_options['stylish_border_width'] ?? 0 );
			if ( $border > 0 ) $css .= "#$id .mgl-item.is-stylish{border:{$border}px solid transparent}";
		}
		return $this->wrap( "<style>$css</style>" . $html );
	}

	// data-mgl-exact tells run.js this skeleton matches the gallery (pages cached with an older
	// skeleton get swapped at once).
	private function wrap( $html ) {
		return '<div class="mgl-gallery-skeleton" data-mgl-exact="1" aria-hidden="true">' . $html . '</div>';
	}

	// The infinite scroll's loader or "Load more" button, which MeowGallery renders under the vertical
	// layouts while images remain to be loaded. Same element, same classes, so the same height.
	private function infinite_loader( $layout, $o, $images ) {
		$vertical = in_array( $layout, [ 'tiles', 'masonry', 'justified', 'square', 'cascade' ], true );
		if ( !$vertical || empty( $o['infinite'] ) || count( $images ) >= count( (array)( $o['image_ids'] ?? [] ) ) ) {
			return '';
		}
		$loading = $o['loading'] ?? null;
		if ( $loading === 'button-loader' ) {
			return '<button class="mgl-button-loader" tabindex="-1">Load more</button>';
		}
		// Same as MeowGallery.js, which adds "undefined" as a class when the option is not set.
		$class = $loading === 'none' ? '' : ( $loading === null ? 'undefined' : $loading );
		return '<div class="mgl-infinite-scroll ' . esc_attr( $class ) . '"><div class="mgl-loading"></div></div>';
	}

	private function placeholder() {
		return '<div class="mgl-skeleton-canvas" style="width:100%;height:100%"></div>';
	}

	// Mirrors MeowSquare + the square rules of MeowGallery.styled.js.
	private function get_square_skeleton( $id, $o, $images ) {
		$columns = max( 1, (int)$o['square_columns'] );
		$half = (float)$o['square_gutter'] / 2;
		$css = "#$id{margin:-{$half}px}#$id .mgl-item{width:calc(100% / $columns);padding-bottom:calc(100% / $columns)}";
		if ( $columns > 3 ) $css .= "@media screen and (max-width:768px){#$id .mgl-item{width:33.33%;padding-bottom:33.33%}}";
		if ( $columns > 2 ) $css .= "@media screen and (max-width:460px){#$id .mgl-item{width:50%;padding-bottom:50%}}";
		if ( $columns > 1 ) $css .= "@media screen and (max-width:360px){#$id .mgl-item{width:100%;padding-bottom:100%}}";
		$css .= "#$id .mgl-item .mgl-icon{padding:{$half}px}";
		$items = str_repeat( '<figure class="mgl-item" style="margin:0"><div class="mgl-icon">' . $this->placeholder() . '</div></figure>', count( $images ) );
		return "<style>$css</style><div id=\"$id\" class=\"mgl-square\">$items</div>";
	}

	// Height / width, as the JS knows it before the image loads (imageRatio in MeowMasonry.js).
	private function ratio( $image ) {
		$w = $image['meta']['width'] ?? 0;
		$h = $image['meta']['height'] ?? 0;
		return ( $w && $h ) ? $h / $w : 1;
	}

	// The intrinsic size of the gallery's <img>: its width/height attributes, which are those of the
	// size used (1024x614 for a 1500x900 original), so the ratio can differ slightly from the meta.
	private function img_size( $image ) {
		$html = $image['img_html'] ?? '';
		if ( preg_match( '/<img[^>]*\swidth="(\d+)"[^>]*\sheight="(\d+)"/', $html, $m ) && $m[1] && $m[2] ) {
			return [ (int)$m[1], (int)$m[2] ];
		}
		return [ (int)( $image['meta']['width'] ?? 1 ) ?: 1, (int)( $image['meta']['height'] ?? 1 ) ?: 1 ];
	}

	// Stands where the gallery has its <img> (inside .mgl-icon > .mgl-img-container) and behaves like
	// it: a <canvas> is a replaced element too, with the same intrinsic size (so the same ratio, and
	// the same way of shrinking in a flex or grid cell), and lazy-loaders and lightboxes leave it
	// alone. $style is what the layout's stylesheet applies to its <img>.
	private function image_placeholder( $image, $style ) {
		list( $w, $h ) = $this->img_size( $image );
		return "<div class=\"mgl-img-container\"><canvas class=\"mgl-skeleton-canvas\" width=\"$w\" height=\"$h\" style=\"$style\"></canvas></div>";
	}

	// Column counts of the masonry for each width (MeowGallery.styled.js: 2 under 800px, 1 under 600px).
	private function masonry_variants( $columns ) {
		// The 2 columns apply under 800px even when the gallery has only 1 (same as the JS).
		$variants = [ $columns => '(min-width:800.02px)' ];
		$variants[2] = isset( $variants[2] ) ? $variants[2] . ',(min-width:600.02px) and (max-width:800px)' : '(min-width:600.02px) and (max-width:800px)';
		$variants[1] = isset( $variants[1] ) ? $variants[1] . ',(max-width:600px)' : '(max-width:600px)';
		return $variants;
	}

	// Mirrors MeowMasonry + the masonry rules of MeowGallery.styled.js. With infinite scroll the
	// gallery uses its stable layout (columns picked from the images' ratios, see MeowMasonry.js):
	// here, real columns holding the same images. Otherwise, the CSS columns, with the images in the
	// "left to right" order when that option is on.
	private function get_masonry_skeleton( $id, $o, $images ) {
		$columns = max( 1, (int)$o['masonry_columns'] );
		$half = (float)$o['masonry_gutter'] / 2;
		$left_to_right = !empty( $o['masonry_left_to_right'] );
		$stable = !empty( $o['infinite'] ) && empty( $o['is_preview'] );
		$images = array_values( $images );
		// .mgl-masonry .mgl-item .mgl-icon img in layout-masonry.less.
		$item = function( $image ) { return '<figure class="mgl-item"><div class="mgl-icon">' . $this->image_placeholder( $image, 'width:100%;height:auto;vertical-align:middle' ) . '</div></figure>'; };
		$css = "#$id .mgl-masonry{margin:-{$half}px}#$id .mgl-item{padding:{$half}px}#$id .mgl-v{display:none!important}";
		$html = '';
		foreach ( $this->masonry_variants( $columns ) as $count => $media ) {
			$css .= "@media $media{#$id .mgl-v-$count{display:" . ( $stable ? 'flex' : 'block' ) . '!important}}';
			if ( $stable ) {
				$cols = array_fill( 0, $count, '' );
				$ratios = array_fill( 0, $count, 0 );
				foreach ( $images as $index => $image ) {
					$column = $left_to_right ? $index % $count : array_search( min( $ratios ), $ratios );
					$cols[ $column ] .= $item( $image );
					$ratios[ $column ] += $this->ratio( $image );
				}
				$html .= "<div class=\"mgl-masonry mgl-v mgl-v-$count\" style=\"column-count:auto\">";
				foreach ( $cols as $col ) {
					$html .= '<div style="flex:1;min-width:0">' . $col . '</div>';
				}
				$html .= '</div>';
				continue;
			}
			// reorderImagesLeftToRight() in MeowMasonry.js.
			$ordered = $images;
			if ( $left_to_right && $count > 1 ) {
				$ordered = [];
				for ( $c = 0; $c < $count; $c++ ) {
					foreach ( $images as $index => $image ) {
						if ( $index % $count === $c ) $ordered[] = $image;
					}
				}
			}
			$html .= "<div class=\"mgl-masonry mgl-v mgl-v-$count\" style=\"column-count:$count\">";
			foreach ( $ordered as $image ) $html .= $item( $image );
			$html .= '</div>';
		}
		return "<style>$css</style><div id=\"$id\">$html</div>";
	}

	// justifiedColumns in context.js.
	private static $justified_columns = [
		'high' => [ 'desktop' => 4, 'tablet' => 3, 'mobile' => 2 ],
		'medium' => [ 'desktop' => 3, 'tablet' => 2, 'mobile' => 2 ],
		'low' => [ 'desktop' => 1, 'tablet' => 1, 'mobile' => 1 ],
	];

	// Mirrors MeowJustified + the justified rules of MeowGallery.styled.js: a grid of N columns, or
	// (one column) the flex rows sized by --w/--h and --rh. N depends on the density per device
	// (mobile <= 460 < tablet <= 768 < desktop): one structure per distinct N.
	private function get_justified_skeleton( $id, $o, $images ) {
		$half = (float)$o['justified_gutter'] / 2;
		$densities = [
			'desktop' => [ $o['justified_density'] ?? 'high', '(min-width:769px)' ],
			'tablet' => [ $o['justified_density_tablet'] ?? 'medium', '(min-width:461px) and (max-width:768px)' ],
			'mobile' => [ $o['justified_density_mobile'] ?? 'low', '(max-width:460px)' ],
		];
		$variants = [];
		foreach ( $densities as $device => list( $density, $media ) ) {
			$n = self::$justified_columns[ $density ][ $device ] ?? 1;
			$variants[ $n ][] = $media;
		}
		$css = "#$id .mgl-justified{margin:-{$half}px}#$id .mgl-item{margin:{$half}px}#$id .mgl-v{display:none!important}";
		$html = '';
		foreach ( $variants as $n => $medias ) {
			$grid = $n > 1;
			$css .= '@media ' . implode( ',', $medias ) . "{#$id .mgl-v-$n{display:" . ( $grid ? 'grid' : 'flex' ) . '!important}}';
			$html .= '<div class="mgl-justified mgl-v mgl-v-' . $n . ( $grid ? ' mgl-justified-grid' : '' ) .
				'" style="--rh:' . (float)$o['justified_row_height'] . 'px;--columns:' . $n . ';--mgl-gutter:' . (float)$o['justified_gutter'] . 'px">';
			foreach ( $images as $image ) {
				$html .= '<figure class="mgl-item" style="--w:' . (int)( $image['meta']['width'] ?? 1 ) . ';--h:' . (int)( $image['meta']['height'] ?? 1 ) . '"><div class="mgl-icon">' . $this->image_placeholder( $image, 'display:block;width:100%;height:auto;max-width:100%' ) . '</div></figure>';
			}
			$html .= '</div>';
		}
		return "<style>$css</style><div id=\"$id\">$html</div>";
	}

	// Mirrors MeowCascade (two portraits in a row, anything else alone; note that it tests w >= h, not
	// w > h) + the cascade rules of MeowGallery.styled.js.
	private function get_cascade_skeleton( $id, $o, $images ) {
		$half = (float)$o['cascade_gutter'] / 2;
		$images = array_values( $images );
		$portrait = function( $image ) { return ( $image['meta']['width'] ?? 0 ) < ( $image['meta']['height'] ?? 0 ); };
		$html = '';
		for ( $i = 0; $i < count( $images ); ) {
			$pair = isset( $images[ $i + 1 ] ) && $portrait( $images[ $i ] ) && $portrait( $images[ $i + 1 ] );
			$row = $pair ? [ $images[ $i ], $images[ $i + 1 ] ] : [ $images[ $i ] ];
			$layout = $pair ? '2-ii' : ( $portrait( $images[ $i ] ) ? '1-i' : '1-o' );
			$html .= "<div class=\"mgl-row mgl-layout-$layout\">";
			foreach ( $row as $j => $image ) {
				$html .= '<div class="mgl-box ' . chr( 97 + $j ) . '"><figure class="mgl-item"><div class="mgl-icon">' . $this->image_placeholder( $image, 'display:block;width:100%;height:100%;max-width:100%;max-height:100%' ) . '</div></figure></div>';
			}
			$html .= '</div>';
			$i += count( $row );
		}
		$css = "#$id .mgl-cascade{margin:-{$half}px}#$id .mgl-box{padding:{$half}px}";
		return "<style>$css</style><div id=\"$id\"><div class=\"mgl-cascade\">$html</div></div>";
	}

	// Mirrors MeowHorizontal + the horizontal rules of MeowGallery.styled.js: one track of the image
	// height, the images side by side (their width follows their ratio), scrolling like the gallery.
	private function get_horizontal_skeleton( $id, $o, $images ) {
		$height = (float)$o['horizontal_image_height'];
		$half = (float)$o['horizontal_gutter'] / 2;
		$items = '';
		foreach ( $images as $image ) {
			// .meow-horizontal-track img in layout-horizontal.less.
			$items .= '<figure class="mgl-item"><div class="mgl-icon">' . $this->image_placeholder( $image, 'height:100%;width:auto;max-width:none' ) . '</div></figure>';
		}
		$css = "#$id{min-height:{$height}px}#$id .meow-horizontal-track{height:{$height}px;overflow:hidden}#$id .mgl-item{padding:0 {$half}px}";
		return "<style>$css</style><div id=\"$id\" class=\"mgl-horizontal\"><div class=\"meow-horizontal-track\">$items</div></div>";
	}

	// Mirrors the outer box of MeowCarousel: the track (the slides move, so it is only a block of the
	// image height) and the navigation below it, dots and thumbnails, with their real classes. The
	// captions (when on) show the current slide's text, which cannot be known here.
	private function get_carousel_skeleton( $id, $o, $images, $atts ) {
		// getAttributeValue() in MeowCarousel.js: an attribute wins over the option.
		$flag = function( $name, $default ) use ( $atts ) {
			return array_key_exists( $name, $atts ) ? ( $atts[ $name ] === 'true' || $atts[ $name ] === '1' || $atts[ $name ] === true ) : !empty( $default );
		};
		$hero = !empty( $atts['hero'] );
		$dots = !$hero && $flag( 'dot', $o['carousel_dot_nav_enabled'] ?? true );
		$thumbnails = !$hero && $flag( 'thumbnail', $o['carousel_thumbnail_nav_enabled'] ?? false );
		$compact = $hero || $flag( 'compact', $o['carousel_compact'] ?? false );
		$height = (float)$o['carousel_image_height'];
		$position = ( $compact ? ' meow-inside-top' : '' ) . ( count( $images ) > 25 ? ' meow-nowrap' : '' );
		$html = '<div class="meow-carousel-track"><div class="mgl-skeleton-canvas" style="height:100%"></div></div>';
		// Only the active caption shows: at first, the first image's.
		$captions = $hero ? 'none' : ( $atts['captions'] ?? $o['captions'] ?? 'none' );
		if ( $captions !== 'none' ) {
			$first = reset( $images );
			$caption = $first['caption'] ?? '';
			$html .= '<div class="meow-carousel-caption-container' . ( $compact ? ' meow-inside-bottom-text' : '' ) . '">' .
				( $caption !== '' ? '<div class="meow-carousel-caption active"><p>' . wp_kses_post( $caption ) . '</p></div>' : '' ) . '</div>';
		}
		if ( $thumbnails ) {
			$html .= "<div class=\"meow-carousel-nav-thumbnails-container$position\">";
			foreach ( $images as $image ) {
				$html .= '<div class="meow-carousel-nav-thumbnail"><canvas class="mgl-skeleton-canvas" width="50" height="50" style="width:50px;height:50px;border-radius:5px"></canvas></div>';
			}
			$html .= '</div>';
		}
		if ( $dots ) {
			$html .= "<div class=\"meow-carousel-nav-dots-container$position\">" . str_repeat( '<div class="meow-carousel-nav-dot"><span></span></div>', count( $images ) ) . '</div>';
		}
		$css = "#$id{min-height:{$height}px}#$id .meow-carousel-track{height:{$height}px}";
		return "<style>$css</style><div id=\"$id\" class=\"mgl-carousel\">$html</div>";
	}

	// tilesRowClasses in context.js.
	private static $tiles_row_classes = [
		'high' => [ 'o', 'i', 'oo', 'ii', 'oi', 'io', 'ooo', 'oii', 'ooi', 'ioo', 'oio', 'ioi', 'iio', 'iii',
			'iooo', 'oioo', 'ooio', 'oooi', 'iiii', 'oooo', 'ioooo', 'ooioo', 'ooooi', 'iiooo', 'iooio', 'ooiio',
			'ooioi', 'oooii', 'oiioo', 'oiooi', 'iiioo', 'iiooi', 'iooii', 'ooiii' ],
		'medium' => [ 'o', 'i', 'oo', 'ii', 'oi', 'io', 'ooo', 'oii', 'ooi', 'ioo', 'oio', 'ioi', 'iio', 'iii' ],
		'low' => [ 'o', 'i' ],
	];

	// The rows of MeowTiles (its `rows` memo): same grouping, same last-row rebalance, same
	// rotation of the 'oooo' variants. Returns the row layouts ('ooi', 'oooo-v1', ...).
	private function get_tiles_rows( $images, $density ) {
		$allowed = self::$tiles_row_classes[ $density ] ?? self::$tiles_row_classes['high'];
		$rows = [];
		$row = '';
		$last = count( $images ) - 1;
		foreach ( array_values( $images ) as $index => $image ) {
			$supposed = $row . $image['orientation'];
			if ( in_array( $supposed, $allowed, true ) ) {
				$row = $supposed;
			}
			else {
				$rows[] = $row;
				$row = $image['orientation'];
			}
			if ( $index === $last ) {
				$rows[] = $row;
			}
		}
		$count = count( $rows );
		if ( $count >= 2 && strlen( $rows[ $count - 1 ] ) === 1 && strlen( $rows[ $count - 2 ] ) > 2 ) {
			$rows[ $count - 1 ] = substr( $rows[ $count - 2 ], -1 ) . $rows[ $count - 1 ];
			$rows[ $count - 2 ] = substr( $rows[ $count - 2 ], 0, -1 );
		}
		$variant = 0;
		foreach ( $rows as &$layout ) {
			if ( $layout === 'oooo' ) {
				if ( $variant === 3 ) $variant = 0;
				$layout = 'oooo-v' . $variant++;
			}
		}
		return $rows;
	}

	// Mirrors MeowTiles + the tiles rules of MeowGallery.styled.js. The rows depend on the density,
	// which MeowTiles picks per device from window.innerWidth (mobile <= 460 < tablet <= 768 <
	// desktop): one structure per distinct density, shown by the matching media queries. The gutter
	// follows MeowGallery's own viewport types (mobile < 768 <= tablet < 1024 <= desktop).
	private function get_tiles_skeleton( $id, $o, $images ) {
		// The densities and gutters can come from the shortcode (density="", gutter=""), and end up
		// in class names and in the <style>: only known densities and numbers get through.
		$density = function( $value ) { return isset( self::$tiles_row_classes[ $value ] ) ? $value : 'high'; };
		$devices = [
			'desktop' => [ 'density' => $density( $o['tiles_density'] ?? '' ), 'media' => '(min-width:769px)' ],
			'tablet' => [ 'density' => $density( $o['tiles_density_tablet'] ?? '' ), 'media' => '(min-width:461px) and (max-width:768px)' ],
			'mobile' => [ 'density' => $density( $o['tiles_density_mobile'] ?? '' ), 'media' => '(max-width:460px)' ],
		];
		$css = '';
		$html = '';
		foreach ( array_unique( array_column( $devices, 'density' ) ) as $density ) {
			$medias = [];
			foreach ( $devices as $device ) {
				if ( $device['density'] === $density ) $medias[] = $device['media'];
			}
			$css .= "#$id .mgl-tiles-$density{display:none!important}@media " . implode( ',', $medias ) . "{#$id .mgl-tiles-$density{display:block!important}}";
			$html .= "<div class=\"mgl-tiles mgl-tiles-$density\">";
			foreach ( $this->get_tiles_rows( $images, $density ) as $layout ) {
				$html .= '<div class="mgl-row mgl-layout-' . strlen( explode( '-', $layout )[0] ) . '-' . $layout . '">';
				for ( $i = 0; $i < strlen( explode( '-', $layout )[0] ); $i++ ) {
					$html .= '<div class="mgl-box ' . chr( 97 + $i ) . '"><figure class="mgl-item"><div class="mgl-icon">' . $this->placeholder() . '</div></figure></div>';
				}
				$html .= '</div>';
			}
			$html .= '</div>';
		}
		$gutters = [
			'' => $o['tiles_gutter'],
			'(min-width:768px) and (max-width:1023.98px)' => $o['tiles_gutter_tablet'],
			'(max-width:767.98px)' => $o['tiles_gutter_mobile'],
		];
		foreach ( $gutters as $media => $gutter ) {
			$gutter = (float)$gutter;
			$half = $gutter / 2;
			$rule = "#$id .mgl-tiles{margin:-{$half}px;width:calc(100% + {$gutter}px)}#$id .mgl-box{padding:{$half}px}";
			$css .= $media ? "@media $media{" . $rule . '}' : $rule;
		}
		return "<style>$css</style><div id=\"$id\">$html</div>";
	}

}
