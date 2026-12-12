<?php

class Meow_MGL_Rest
{
	private $core;
	private $namespace = 'meow-gallery/v1';

	// Gallery attributes that decide *which* media a gallery shows. They must never be taken from
	// an untrusted request: see rest_load_gallery_collection().
	private static $source_atts = [
		'collection', 'id', 'ids', 'include', 'tags', 'posts', 'latest_posts', 'attachments',
		'rml', 'wplr-collection', 'wplr-collections', 'wplr-folder', 'wplr-recursive', 'wplr-thumbnails',
		'wplr-keyword', 'wplr-keywords', 'wplr-keywords-and', 'meow',
	];

	public function __construct( $core ) {
    $this->core = $core;

		// FOR DEBUG
		// For experiencing the UI behavior on a slower install.
		// sleep( 1 );
		// For experiencing the UI behavior on a buggy install.
		// trigger_error( "Error", E_USER_ERROR );
		// trigger_error( "Warning", E_USER_WARNING );
		// trigger_error( "Notice", E_USER_NOTICE );
		// trigger_error( "Deprecated", E_USER_DEPRECATED );

		add_action( 'rest_api_init', array( $this, 'rest_api_init' ) );
	}


	function rest_api_init( ) {

		// Settings
		register_rest_route( $this->namespace, '/update_option/', array(
			'methods' => 'POST',
			'permission_callback' => array( $this->core, 'can_access_settings' ),
			'callback' => array( $this, 'rest_update_option' )
		) );
		register_rest_route( $this->namespace, '/all_settings/', array(
			'methods' => 'GET',
			'permission_callback' => array( $this->core, 'can_access_settings' ),
			'callback' => array( $this, 'rest_all_settings' )
		) );
		register_rest_route( $this->namespace, '/reset_options', array(
			'methods' => 'POST',
			'permission_callback' => array( $this->core, 'can_access_settings' ),
			'callback' => array( $this, 'rest_reset_options' )
		) );


		// Gallery Manager
		register_rest_route( $this->namespace, '/latest_photos', array(
			'methods' => 'GET',
			'permission_callback' => array( $this->core, 'can_access_settings' ),
			'callback' => array( $this, 'rest_latest_photos' ),
			'args' => array(
				'search' => array( 'required' => false ),
				'offset' => array( 'required' => false, 'default' => 0 ),
				'except' => array( 'required' => false ),
			)
		) );
		register_rest_route( $this->namespace, '/save_shortcode', array(
			'methods' => 'POST',
			'permission_callback' => array( $this->core, 'can_access_settings' ),
			'callback' => array( $this, 'rest_save_shortcode' ),
		) );
		register_rest_route( $this->namespace, '/remove_shortcode', array(
			'methods' => 'POST',
			'permission_callback' => array( $this->core, 'can_access_settings' ),
			'callback' => array( $this, 'rest_remove_shortcode' ),
		) );
		register_rest_route( $this->namespace, '/update_gallery_rank', array(
			'methods' => 'POST',
			'permission_callback' => array( $this->core, 'can_access_settings' ),
			'callback' => array( $this, 'rest_update_gallery_rank' ),
		) );
		register_rest_route( $this->namespace, '/reorder', array(
			'methods' => 'POST',
			'permission_callback' => array( $this->core, 'can_access_settings' ),
			'callback' => array( $this, 'rest_reorder' ),
		) );
		register_rest_route( $this->namespace, '/layout_preview', array(
			'methods' => 'POST',
			'permission_callback' => array( $this->core, 'can_access_settings' ),
			'callback' => array( $this, 'rest_layout_preview' ),
		) );
		register_rest_route( $this->namespace, '/usage', array(
			'methods' => 'POST',
			'permission_callback' => array( $this->core, 'can_access_features' ),
			'callback' => array( $this, 'rest_usage' ),
		) );
		register_rest_route( $this->namespace, '/rml_folders', array(
			'methods' => 'GET',
			'permission_callback' => array( $this->core, 'can_access_settings' ),
			'callback' => array( $this, 'rest_rml_folders' ),
		) );

		
		register_rest_route( $this->namespace, '/fetch_shortcodes', array(
			'methods' => 'POST',
			'permission_callback' => array( $this->core, 'can_access_features' ),
			'callback' => array( $this, 'rest_fetch_shortcodes' ),
		) );
		register_rest_route( $this->namespace, '/fetch_gallery_items', array(
			'methods' => 'POST',
			'permission_callback' => array( $this->core, 'can_access_features' ),
			'callback' => array( $this, 'rest_fetch_gallery_items' ),
		) );

		

		//Collection Manager
		register_rest_route( $this->namespace, '/save_collection', array(
			'methods' => 'POST',
			'permission_callback' => array( $this->core, 'can_access_settings' ),
			'callback' => array( $this, 'rest_save_collection' ),
		) );
		register_rest_route( $this->namespace, '/remove_collection', array(
			'methods' => 'POST',
			'permission_callback' => array( $this->core, 'can_access_settings' ),
			'callback' => array( $this, 'rest_remove_collection' ),
		) );

		register_rest_route( $this->namespace, '/fetch_collections', array(
			'methods' => 'POST',
			'permission_callback' => array( $this->core, 'can_access_features' ),
			'callback' => array( $this, 'rest_fetch_collections' ),
		) );
		
		register_rest_route( $this->namespace, '/load_gallery_collection', array(
			'methods' => 'POST',
			'permission_callback' => '__return_true',
			'callback' => array( $this, 'rest_load_gallery_collection' ),
		) );

		// Gutenberg Block
		register_rest_route( $this->namespace, '/preview', array(
			'methods' => 'POST',
			'permission_callback' => array( $this->core, 'can_access_features' ),
			'callback' => array( $this, 'preview' ),
		) );

		// Gallery
		register_rest_route( $this->namespace, '/images/', array(
			'methods' => 'POST',
			'permission_callback' => array( $this, 'can_load_images' ),
			'callback' => array( $this, 'rest_images' )
		) );

		register_rest_route( $this->namespace, '/fetch_posts', array(
			'methods' => 'POST',
			'permission_callback' => array( $this->core, 'can_access_features' ),
			'callback' => array( $this, 'rest_fetch_posts' ),
			'args' => array(
				'search' => array( 'required' => false ),
				'offset' => array( 'required' => false, 'default' => 0 ),
				'limit' => array( 'required' => false, 'default' => 10 ),
			)
		) );
	}

	// The /images/ route feeds the infinite scroll and nothing else: when it is off (the default,
	// and always in the free version) the gallery is rendered whole and the front-end never calls
	// this. It has to stay open to visitors when infinite scroll IS on, but leaving it open
	// everywhere exposed the title, caption and URL of any attachment ID, including attachments of
	// posts that are not published.
	public function can_load_images() {
		$infinite = class_exists( 'MeowPro_MGL_Core' ) && Meow_MGL_Core::get_plugin_option( 'infinite', false );
		return apply_filters( 'mgl_allow_load_images', (bool) $infinite );
	}

	function preview( WP_REST_Request $request ) {
		$params = $request->get_body( );
		$params = json_decode( $params );
		$params->ids = implode( ',', $params->ids );
		$atts = ( array ) $params;

		$full = !empty( $atts['full'] );
		unset( $atts['full'] );

		$is_collection = isset( $atts['collection'] ) && !empty( $atts['collection'] );
		$wplr_folder_collection = absint( $atts['wplr-folder-collection'] ?? 0 );
		unset( $atts['wplr-folder-collection'] );
		if ( $is_collection ) {
			$html = $this->core->render_collection( $atts['collection'] );
			$counts = [ 'total' => 0, 'shown' => 0 ];
		} else if ( $wplr_folder_collection ) {
			$html = $this->core->render_wplr_folder_collection( $wplr_folder_collection, true );
			$counts = [ 'total' => 0, 'shown' => 0 ];
		} else {
			$this->core->last_preview_counts = [ 'total' => 0, 'shown' => 0 ];
			if ( $full ) {
				$this->core->preview_cutoff = PHP_INT_MAX;
			}
			$html = $this->core->gallery( $atts, [ 'isPreview' => true ] );
			$counts = $this->core->last_preview_counts;
		}

		
		return new WP_REST_Response( [
			'success' => true,
			'data'    => $html,
			'total'   => intval( $counts['total'] ),
			'shown'   => intval( $counts['shown'] ),
		], 200 );
	}

	function rest_load_gallery_collection( $request ) {
		try {
			$params = $request->get_json_params( );
			$gallery_id = $params['id'] ?? '';
			$search_slug = $params['search_slug'] ?? '';
			$gallery_atts = $params['gallery_atts'] ?? array();
			$gallery_atts = is_array( $gallery_atts ) ? $gallery_atts : array();

			$key = [
				'gallery_id' => 'id',
				'wplr_collection_id' => 'wplr-collection',
				'rml' => 'rml',
			];

			// This route is public (visitors open galleries from a collection), so everything it
			// receives is untrusted. The gallery to render is decided by 'search_slug' + 'id'
			// only: the caller-supplied attributes are stripped of anything that could point the
			// gallery at other content. Without this, 'collection' could be used to inject
			// arbitrary shortcodes (reported by JunHee CHO, 2026-09).
			if ( !isset( $key[ $search_slug ] ) ) {
				return new WP_REST_Response( [ 'success' => false, 'message' => __( 'Unknown gallery source.', MGL_DOMAIN ) ], 400 );
			}
			$gallery_atts = array_diff_key( $gallery_atts, array_flip( self::$source_atts ) );

			// The RML source is a folder path, the others are identifiers.
			if ( $search_slug !== 'rml' ) {
				$gallery_id = Meow_MGL_Core::sanitize_id( $gallery_id );
				if ( $gallery_id === '' ) {
					return new WP_REST_Response( [ 'success' => false, 'message' => __( 'Invalid gallery ID.', MGL_DOMAIN ) ], 400 );
				}
			}

			$shortcode_atts = array();
			$shortcode_atts[ $key[$search_slug] ] = $gallery_id;
			$shortcode_atts = [...$shortcode_atts, ...$gallery_atts];

			$html = $this->core->gallery( $shortcode_atts, [ 'isPreview' => false, 'isRest' => true ] );
			$mwlData = json_encode( $this->core->get_rewritten_mwl_data( ) );
			return new WP_REST_Response( [ 'success' => true, 'data' => $html, 'mwl_data' => $mwlData ], 200 );
		}
		catch ( Exception $e ) {
			return new WP_REST_Response( [ 'success' => false, 'message' => $e->getMessage( ) ], 500 );
		}
	}

	function rest_all_settings( ) {
		return new WP_REST_Response( [ 'success' => true, 'data' => $this->core->get_all_options( ) ], 200 );
	}

	function rest_rml_folders( ) {
		if ( ! Meow_MGL_RML::is_available() ) {
			return new WP_REST_Response( [ 'success' => true, 'available' => false, 'data' => [] ], 200 );
		}
		return new WP_REST_Response( [ 'success' => true, 'available' => true, 'data' => Meow_MGL_RML::get_all_folders() ], 200 );
	}

	function rest_reset_options( ) {
		$this->core->reset_options( );
		return new WP_REST_Response( [ 'success' => true, 'options' => $this->core->get_all_options( ) ], 200 );
	}

	function rest_save_shortcode( $request ) {
		try {
			global $wpdb;
			$params = $request->get_json_params( );

			$id = $params['id'];
			$medias = Meow_MGL_Core::normalize_medias( $params['medias'] ?? null );
			$name = $params['name'];
			$layout = $params['layout'];
			$description = $params['description'];
			$posts = $params['posts'];
			$latest_posts = $params['latest_posts'];
			$tags = $params['tags'];
			$dynamic_source = $params['dynamic_source'];
			$lead_image_id = $params['lead_image_id'];
			$order_by = $params['order_by'];
			$is_post_mode = $params['is_post_mode'];
			$is_hero_mode = $params['is_hero_mode'];
			$rml = $params['rml'] ?? null;

			if ( !$name ) {
				throw new Exception( __( 'Please enter a name for your shortcode.', MGL_DOMAIN ));
			}

			if ( !$is_post_mode && empty( $medias['thumbnail_ids'] ) ) {
				throw new Exception( __( 'Please select at least one image.', MGL_DOMAIN ));
			}

			if ( $is_post_mode && $dynamic_source === 'posts' && ( !$posts && !$latest_posts )) {
				throw new Exception( __( 'Please select at least one post.', MGL_DOMAIN ));
			}

			if ( $is_post_mode && $dynamic_source === 'tags' && !$tags ) {
				throw new Exception( __( 'Please enter at least one tag.', MGL_DOMAIN ));
			}

			if ( $is_post_mode && $dynamic_source === 'rml' && empty( $rml ) ) {
				throw new Exception( __( 'Please select a Real Media Library folder.', MGL_DOMAIN ));
			}

			if ( $is_hero_mode && !$is_post_mode ) {
				throw new Exception( __( 'Hero mode is only available for post mode.', MGL_DOMAIN ));
			}

			if ( !$id || $id == '' ) {
				$id = $this->core->generate_uniqid( 10 );
			}

			$shortcodes_table = $wpdb->prefix . 'mgl_gallery_shortcodes';
			Meow_MGL_Migrations::check_db();

			// Check if the record exists
			$exists = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT( * ) FROM $shortcodes_table WHERE id = %s", $id ));
			
			$data = [
				'name' => $name,
				'description' => $description,
				'layout' => $layout,
				'medias' => serialize( $medias ),
				'lead_image_id' => $lead_image_id,
				'order_by' => $order_by,
				'is_post_mode' => $is_post_mode ? 1 : 0,
				'is_hero_mode' => $is_hero_mode ? 1 : 0,
				'posts' => $posts ? serialize( $posts ) : null,
				'latest_posts' => $latest_posts,
				'tags' => serialize( $tags ),
				'dynamic_source' => $dynamic_source,
				'rml' => $rml
			];
			
			if ( $exists ) {
				// Update existing record
				$wpdb->update(
					$shortcodes_table,
					$data,
					['id' => $id]
				);
			} else {
				// Insert new record
				$data['id'] = $id;
				$data['pref_rank'] = 1 + (int) $wpdb->get_var( "SELECT MAX( pref_rank ) FROM $shortcodes_table" );
				$wpdb->insert( $shortcodes_table, $data );
			}
			

			return new WP_REST_Response( ['success' => true, 'message' => 'Shortcode created.'], 200 );
		} catch ( Exception $e ) {
			return new WP_REST_Response( ['success' => false, 'message' => $e->getMessage( )], 500 );
		}
	}

	function rest_remove_collection( $request ) {
		try {
			global $wpdb;
			$params = $request->get_json_params( );
			$id = $params['id'];
			
			$collections_table = $wpdb->prefix . 'mgl_collections';
			Meow_MGL_Migrations::check_db();

			$wpdb->delete( $collections_table, ['id' => $id] );
			
			
			return new WP_REST_Response( ['success' => true, 'message' => 'Collection removed.'], 200 );
		} catch ( Exception $e ) {
			return new WP_REST_Response( ['success' => false, 'message' => $e->getMessage( )], 500 );
		}
	}

	function rest_save_collection( $request ) {
		try {
			global $wpdb;
			$params = $request->get_json_params( );

			$id = $params['id'];
			$name = $params['name'];
			$layout = $params['layout'];
			$galleries_ids = $params['galleries_ids'];
			$description = $params['description'];
			
			if ( !$name ) {
				throw new Exception( __( 'Please enter a name for your collection.', MGL_DOMAIN ));
			}

			if ( !$galleries_ids || !count( $galleries_ids )) {
				throw new Exception( __( 'Please select at least one gallery.', MGL_DOMAIN ));
			}

			if ( !$id || $id == '' ) {
				$id = $this->core->generate_uniqid( 10 );
			}

			$collections_table = $wpdb->prefix . 'mgl_collections';
			Meow_MGL_Migrations::check_db();

			// Check if the record exists
			$exists = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT( * ) FROM $collections_table WHERE id = %s", $id ));
			
			$data = [
				'name' => $name,
				'description' => $description,
				'layout' => $layout,
				'galleries_ids' => serialize( $galleries_ids )
			];
			
			if ( $exists ) {
				// Update existing record
				$wpdb->update(
					$collections_table,
					$data,
					['id' => $id]
				);
			} else {
				// Insert new record
				$data['id'] = $id;
				$data['pref_rank'] = 1 + (int) $wpdb->get_var( "SELECT MAX( pref_rank ) FROM $collections_table" );
				$wpdb->insert( $collections_table, $data );
			}
			

			return new WP_REST_Response( ['success' => true, 'message' => 'Collection created.'], 200 );
		} catch ( Exception $e ) {
			return new WP_REST_Response( ['success' => false, 'message' => $e->getMessage( )], 500 );
		}
	}


	function rest_fetch_collections( $request ) {
		try {
			$params = $request->get_json_params( );

			$offset = isset( $params['offset'] ) ? $params['offset'] : 0;
			$limit = isset( $params['limit'] ) ? $params['limit'] : 10;
			$sort_updated = $params['sort']['by']; // desc, asc
			$page = isset( $params['page'] ) ? $params['page'] : 1;
			$order = $sort_updated === 'desc' ? 'DESC' : 'ASC';
			$search = isset( $params['search'] ) ? $params['search'] : '';

			$res = $this->core->get_collections( $offset, $limit, $order, $page, $search );
			$collections = $res['collections'];
			$total = $res['total'];
			
			return new WP_REST_Response( ['success' => true, 'data' => $collections, 'total' => $total], 200 );
		}
		catch ( Exception $e ) {
			return new WP_REST_Response( ['success' => false, 'message' => $e->getMessage( )], 500 );
		}
	}

	function rest_fetch_gallery_items( $request ) {
		try {
			global $wpdb;
			$params = $request->get_json_params( );
			$galleryIds = $params['galleryIds'];
			
			$shortcodes_table = $wpdb->prefix . 'mgl_gallery_shortcodes';
			Meow_MGL_Migrations::check_db();

			$galleries = [];
			if ( !empty( $galleryIds )) {
				$ids_str = "'" . implode( "','", array_map( 'esc_sql', $galleryIds )) . "'";
				$query = "SELECT * FROM $shortcodes_table WHERE id IN ( $ids_str )";
				$results = $wpdb->get_results( $query, ARRAY_A );
				
				foreach ( $results as $gallery ) {
					// Transform database format to match expected format
					$galleries[$gallery['id']] = [
						'name' => $gallery['name'],
						'description' => $gallery['description'],
						'layout' => $gallery['layout'],
						'medias' => Meow_MGL_Core::hydrate_medias( maybe_unserialize( $gallery['medias'] ) ),
						'is_post_mode' => ( bool )$gallery['is_post_mode'],
						'hero' => ( bool )$gallery['is_hero_mode'],
						'posts' => $gallery['posts'] ? unserialize( $gallery['posts'] ) : null,
						'latest_posts' => $gallery['latest_posts'],
						'tags' => unserialize( $gallery['tags'] ),
						'dynamic_source' => $gallery['dynamic_source'],
						'updated' => strtotime( $gallery['updated_at'] )
					];
				}
			}
			
			return new WP_REST_Response( ['success' => true, 'data' => $galleries], 200 );
		} catch ( Exception $e ) {
			return new WP_REST_Response( ['success' => false, 'message' => $e->getMessage( )], 500 );
		}
	}

	function rest_fetch_shortcodes( $request ) {
		try {
			$params = $request->get_json_params( );

			$offset = isset( $params['offset'] ) ? $params['offset'] : 0;
			$limit = isset( $params['limit'] ) ? $params['limit'] : 10;
			$page = isset( $params['page'] ) ? $params['page'] : 1;
			
			$search = isset( $params['search'] ) ? $params['search'] : '';
			
			$sort_by  = $params['sort']['accessor'] ?? null;
			$order_by = strtoupper( $params['sort']['by'] ); // desc, asc

			$res = $this->core->get_galleries( $offset, $limit, $order_by, $sort_by, $page, $search );
			$shortcodes = $res['galleries'];
			$total = $res['total'];
			
			return new WP_REST_Response( ['success' => true, 'data' => $shortcodes, 'total' => $total], 200 );
		}
		catch ( Exception $e ) {
			return new WP_REST_Response( ['success' => false, 'message' => $e->getMessage( )], 500 );
		}
	}

	function rest_remove_shortcode( $request ) {
		try {
			global $wpdb;
			$params = $request->get_json_params( );
			$id = $params['id'];
			
			$shortcodes_table = $wpdb->prefix . 'mgl_gallery_shortcodes';
			Meow_MGL_Migrations::check_db();

			$wpdb->delete( $shortcodes_table, ['id' => $id] );
			
			
			return new WP_REST_Response( ['success' => true, 'message' => 'Shortcode removed.'], 200 );
		} catch ( Exception $e ) {
			return new WP_REST_Response( ['success' => false, 'message' => $e->getMessage( )], 500 );
		}
	}

	function rest_update_gallery_rank( $request ) {
		try {
			global $wpdb;
			$params = $request->get_json_params();
			$id = $params['id'];
			$direction = $params['direction']; // 'up' or 'down'
			
			$shortcodes_table = $wpdb->prefix . 'mgl_gallery_shortcodes';
			Meow_MGL_Migrations::check_db();

			// Get current rank
			$current_rank = $wpdb->get_var( $wpdb->prepare( "SELECT pref_rank FROM $shortcodes_table WHERE id = %s", $id ) );
			$current_rank = intval( $current_rank );
			
			// Calculate new rank (up = higher priority = higher number, down = lower priority = lower number)
			$new_rank = $direction === 'up' ? $current_rank + 1 : $current_rank - 1;
			
			// Update the rank
			$wpdb->update(
				$shortcodes_table,
				['pref_rank' => $new_rank],
				['id' => $id]
			);
			
			return new WP_REST_Response( ['success' => true, 'message' => 'Gallery rank updated.', 'new_rank' => $new_rank], 200 );
		} catch ( Exception $e ) {
			return new WP_REST_Response( ['success' => false, 'message' => $e->getMessage()], 500 );
		}
	}

	// Drag & drop in the managers: moves an entry to the place of another one, in the manual order.
	function rest_reorder( $request ) {
		try {
			global $wpdb;
			$params = $request->get_json_params();
			$id = (string) ( $params['id'] ?? '' );
			$target_id = (string) ( $params['target_id'] ?? '' );
			$is_collection = ( $params['type'] ?? '' ) === 'collection';
			$table = $wpdb->prefix . ( $is_collection ? 'mgl_collections' : 'mgl_gallery_shortcodes' );
			Meow_MGL_Migrations::check_db();

			// Same order as the managers display (see get_galleries / get_collections).
			$ids = $wpdb->get_col( "SELECT id FROM $table ORDER BY pref_rank DESC, updated_at DESC" );
			$from = array_search( $id, $ids, true );
			$to = array_search( $target_id, $ids, true );
			if ( $from === false || $to === false ) {
				throw new Exception( __( 'This entry does not exist anymore.', MGL_DOMAIN ) );
			}
			array_splice( $ids, $from, 1 );
			array_splice( $ids, $to, 0, [ $id ] );

			// ponytail: rewrites every rank, one query per row; move to fractional ranks if a site
			// ever holds thousands of galleries. updated_at = updated_at keeps the dates untouched
			// (the column is ON UPDATE CURRENT_TIMESTAMP).
			$rank = count( $ids );
			foreach ( $ids as $one ) {
				$wpdb->query( $wpdb->prepare(
					"UPDATE $table SET pref_rank = %d, updated_at = updated_at WHERE id = %s", $rank--, $one
				) );
			}

			return new WP_REST_Response( ['success' => true], 200 );
		} catch ( Exception $e ) {
			return new WP_REST_Response( ['success' => false, 'message' => $e->getMessage()], 500 );
		}
	}

	// The sample images of the layout preview: [ width, height ]. Landscapes and portraits (two in a
	// row here and there, for the tiles and the cascade), each with its own size: the settings use
	// that size to number the placeholders.
	private static $preview_images = [
		[ 800, 500 ], [ 750, 500 ], [ 500, 750 ], [ 500, 700 ], [ 800, 450 ], [ 700, 500 ],
		[ 450, 750 ], [ 750, 550 ], [ 900, 500 ], [ 500, 650 ], [ 550, 750 ], [ 650, 500 ],
	];

	// Live preview of a layout, for the settings: the skeleton of a sample gallery (so, the layout
	// exactly as the front-end builds it), with the saved options and, on top, the values being
	// typed (options: only this layout's own, as numbers, booleans or densities). Saves nothing.
	function rest_layout_preview( $request ) {
		try {
			$params = $request->get_json_params();
			$layout = sanitize_key( $params['layout'] ?? '' );
			if ( !in_array( $layout, [ 'tiles', 'masonry', 'justified', 'square', 'cascade', 'horizontal', 'carousel', 'map' ], true ) ) {
				throw new Exception( __( 'This layout has no preview.', MGL_DOMAIN ) );
			}

			$options = $this->core->get_all_options();
			foreach ( (array)( $params['options'] ?? [] ) as $key => $value ) {
				if ( !is_string( $key ) || strpos( $key, $layout . '_' ) !== 0 ) {
					continue;
				}
				if ( is_bool( $value ) || in_array( $value, [ 'low', 'medium', 'high' ], true ) ) {
					$options[ $key ] = $value;
				}
				else if ( is_numeric( $value ) ) {
					$options[ $key ] = max( 0, min( 2000, (float)$value ) );
				}
			}
			// Same fallbacks as the settings: a device without its own value follows the desktop.
			foreach ( [ 'tiles_gutter', 'tiles_density', 'justified_density' ] as $key ) {
				foreach ( [ '_tablet', '_mobile' ] as $device ) {
					if ( empty( $options[ $key . $device ] ) && !is_numeric( $options[ $key . $device ] ?? null ) ) {
						$options[ $key . $device ] = $options[ $key ] ?? null;
					}
				}
			}
			// A handful of images cannot show more columns than that.
			foreach ( [ 'masonry_columns', 'square_columns' ] as $key ) {
				$options[ $key ] = max( 1, min( 12, (int)( $options[ $key ] ?? 1 ) ) );
			}
			$options['class_id'] = 'mgl-layout-preview';
			// The layout alone, without the Design Tool. (Infinite Scroll stays as it is set: the
			// masonry orders its images differently with it.)
			$options['stylish_enabled'] = false;

			// The cascade is tall (one image, or two portraits, per row): it starts with the two
			// portraits, so its two kinds of rows show without scrolling.
			$sizes = self::$preview_images;
			if ( $layout === 'cascade' ) {
				$sizes = array_merge( array_slice( $sizes, 2 ), array_slice( $sizes, 0, 2 ) );
			}
			$images = array_map( function( $size ) {
				return [
					'meta' => [ 'width' => $size[0], 'height' => $size[1] ],
					'orientation' => $size[0] > $size[1] ? 'o' : 'i',
				];
			}, $sizes );

			$skeleton = new Meow_MGL_Skeleton();
			return new WP_REST_Response( [
				'success' => true,
				'html' => $skeleton->get_skeleton_html( $layout, $options, $images ),
				'images' => $sizes,
			], 200 );
		} catch ( Exception $e ) {
			return new WP_REST_Response( ['success' => false, 'message' => $e->getMessage()], 500 );
		}
	}

	// Where a gallery or a collection of the managers is used: the posts (of any type) mentioning its ID
	// in their content or in their meta (page builders keep their content there), and, for a gallery,
	// the collections it belongs to.
	function rest_usage( $request ) {
		try {
			global $wpdb;
			$params = $request->get_json_params();
			$id = sanitize_text_field( (string) ( $params['id'] ?? '' ) );
			// The IDs are unique enough (10+ characters) to be looked for as they are, whatever the
			// shortcode, block or page builder around them.
			if ( strlen( $id ) < 8 ) {
				throw new Exception( __( 'This ID cannot be looked for.', MGL_DOMAIN ) );
			}
			$like = '%' . $wpdb->esc_like( $id ) . '%';
			$usage = [];

			// ponytail: two LIKE scans, the one on postmeta is slow on huge sites; fine for a dialog
			// opened on demand. Widgets and theme options are not looked at.
			$where = "post_type NOT IN ( 'revision', 'attachment', 'nav_menu_item' ) AND post_status NOT IN ( 'trash', 'auto-draft', 'inherit' )";
			$post_ids = $wpdb->get_col( $wpdb->prepare(
				"SELECT ID FROM $wpdb->posts WHERE $where AND post_content LIKE %s
				UNION SELECT p.ID FROM $wpdb->posts p INNER JOIN $wpdb->postmeta m ON m.post_id = p.ID
				WHERE $where AND m.meta_value LIKE %s LIMIT 100", $like, $like
			) );
			foreach ( $post_ids as $post_id ) {
				$post = get_post( $post_id );
				if ( !$post || !current_user_can( 'edit_post', $post->ID ) ) {
					continue;
				}
				$type = get_post_type_object( $post->post_type );
				$usage[] = [
					'id' => $post->ID,
					'title' => get_the_title( $post ),
					'kind' => $type ? $type->labels->singular_name : $post->post_type,
					'status' => $post->post_status,
					'view' => $type && $type->public ? get_permalink( $post ) : null,
					'edit' => get_edit_post_link( $post->ID, 'raw' ),
				];
			}

			if ( ( $params['type'] ?? '' ) !== 'collection' ) {
				Meow_MGL_Migrations::check_db();
				$collections = $wpdb->get_results( $wpdb->prepare(
					"SELECT id, name FROM {$wpdb->prefix}mgl_collections WHERE galleries_ids LIKE %s", $like
				) );
				foreach ( $collections as $collection ) {
					$usage[] = [ 'id' => $collection->id, 'title' => $collection->name, 'kind' => 'Collection',
						'status' => null, 'view' => null, 'edit' => null ];
				}
			}

			return new WP_REST_Response( ['success' => true, 'data' => $usage], 200 );
		} catch ( Exception $e ) {
			return new WP_REST_Response( ['success' => false, 'message' => $e->getMessage()], 500 );
		}
	}

	function rest_latest_photos( $request ) {

		$search = trim( $request->get_param( 'search' ) );
		$offset = absint( $request->get_param( 'offset' ) );
		// Was concatenated raw into the LIMIT clause (SQL injection, reported by Wordfence).
		$limit = absint( $request->get_param( 'limit' ) );
		$limit = $limit > 0 ? min( $limit, 100 ) : 24;

		$except = json_decode( trim( $request->get_param( 'except' ) ), true );
		$unusedImages = trim( $request->get_param( 'unusedImages' ) );

		global $wpdb;
		$searchPlaceholder = $search ? '%' . $search . '%' : '';
		$where_search_clause = $search ? $wpdb->prepare(
			"AND ( p.post_title LIKE %s OR p.post_content LIKE %s OR p.post_name LIKE %s ) ",
			$searchPlaceholder,
			$searchPlaceholder,
			$searchPlaceholder
		) : '';
		$where_search_clause .= $except && count( $except ) ? $wpdb->prepare(
			"AND p.ID NOT IN ( " . implode( ', ', array_fill( 0, count( $except ), '%s' )) . " )", $except
		) : '';
		$join_clause = '';
		if ( $unusedImages ) {
			// Every image used by a gallery, read from the galleries table (this used to read the
			// old 'mgl_shortcodes' option, which isn't written anymore since the migration).
			$shortcodes_table = $wpdb->prefix . 'mgl_gallery_shortcodes';
			Meow_MGL_Migrations::check_db();

			$used_thumbnail_ids = [];
			foreach ( $wpdb->get_col( "SELECT medias FROM $shortcodes_table" ) as $medias ) {
				$medias = Meow_MGL_Core::normalize_medias( maybe_unserialize( $medias ) );
				$used_thumbnail_ids = array_merge( $used_thumbnail_ids, $medias['thumbnail_ids'] );
			}

			// Make sure the IDs are integers
			$used_thumbnail_ids = array_unique( array_map( 'intval', $used_thumbnail_ids ) );

			// Include the NOT IN clause to exclude used thumbnail IDs
			if ( !empty( $used_thumbnail_ids ) ) {
				$placeholders = implode( ',', array_fill( 0, count( $used_thumbnail_ids ), '%d' ) );
				$where_search_clause .= $wpdb->prepare( " AND p.ID NOT IN ( $placeholders ) ", $used_thumbnail_ids );
			}
		}
		$posts = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT p.ID, p.post_title, p.post_mime_type 
				FROM $wpdb->posts p 
				$join_clause
				WHERE p.post_type='attachment' 
				AND p.post_status='inherit' 
				$where_search_clause 
				ORDER BY p.post_modified DESC 
				LIMIT %d, %d", $offset, $limit
			), OBJECT
		);
		$posts_count = ( int )$wpdb->get_var(
			"SELECT COUNT( * )
			FROM $wpdb->posts p 
			$join_clause
			WHERE p.post_type='attachment' 
			AND p.post_status='inherit' 
			$where_search_clause"
		);

		$data = [];
		foreach ( $posts as $post ) {
			$file_url = get_attached_file( $post->ID );

			$mime = $post->post_mime_type;
			$is_video = ( strpos( $mime, 'video' ) !== false );

			$thumbnail_url = $is_video ? wp_get_attachment_url( $post->ID ) : wp_get_attachment_image_url( $post->ID, 'thumbnail' );

			if ( file_exists( $file_url ) ) {
				$data[] = [
					'id' => $post->ID,
					'thumbnail_url' => $thumbnail_url,
					'zoom_url' => wp_get_attachment_image_url( $post->ID, 'large' ),
					'title' => $post->post_title,
					'filename' => basename( $file_url ),
					'size' => size_format( filesize( $file_url ) ),
					'mime' => $mime,
				];
			}
		}
		return new WP_REST_Response( [
			'success' => true,
			'data' => $data,
			'total' => $posts_count
		], 200 );
	}

	function rest_update_option( $request ) {
		try {
			$params = $request->get_json_params( );
			$value = $params['options'];
			$options = $this->core->update_options( $value );
			$success = !!$options;
			$message = __( $success ? 'OK' : "Could not update options.", MGL_DOMAIN );
			return new WP_REST_Response( [ 'success' => $success, 'message' => $message, 'options' => $success ? $options : null ], 200 );
		}
		catch ( Exception $e ) {
			return new WP_REST_Response( [ 'success' => false, 'message' => $e->getMessage( ) ], 500 );
		}
	}

	function rest_images( $request ) {
		$params = $request->get_json_params( );

		$image_ids = $params['imageIds'];
		$atts = $params['atts'];
		$layout = trim( $params['layout'] );
		$size = trim( $params['size'] );

		// A posts gallery (hero) needs each image's post for its title, excerpt and link, on the
		// images loaded by the infinite scroll as much as on the first ones.
		$posts_ids = !empty( $atts['posts'] ) && !empty( $atts['hero'] ) ? $this->core->get_posts_by_image( $atts['posts'] ) : [];

		return new WP_REST_Response( [
			'success' => true,
			'data' => $this->core->get_gallery_images( $image_ids, $atts, $layout, $size, $posts_ids )
		], 200 );
	}

	// Applies WordPress's own visibility rules to a raw posts query: published posts for everyone,
	// other people's drafts only with edit_others_posts, other people's private posts only with
	// read_private_posts, and your own in both cases. 'upload_files' (the capability gating this
	// REST controller) is held by Authors, who must not see the whole site's unpublished content.
	private function get_post_status_clause( $alias = 'p', $post_type = 'post' ) {
		global $wpdb;

		$post_type_object = get_post_type_object( $post_type );
		$read_private_cap = $post_type_object ? $post_type_object->cap->read_private_posts : 'read_private_posts';
		$edit_others_cap = $post_type_object ? $post_type_object->cap->edit_others_posts : 'edit_others_posts';

		$user_id = get_current_user_id();
		$clause = "AND ( $alias.post_status = 'publish'";

		$clause .= current_user_can( $read_private_cap )
			? " OR $alias.post_status = 'private'"
			: $wpdb->prepare( " OR ( $alias.post_status = 'private' AND $alias.post_author = %d )", $user_id );

		$clause .= current_user_can( $edit_others_cap )
			? " OR $alias.post_status = 'draft'"
			: $wpdb->prepare( " OR ( $alias.post_status = 'draft' AND $alias.post_author = %d )", $user_id );

		return $clause . " ) ";
	}

	function rest_fetch_posts( $request ) {
		try {
			$params = $request->get_json_params();
			$search = isset($params['search']) ? $params['search'] : '';
			$offset = isset($params['offset']) ? intval($params['offset']) : 0;
			$limit = isset($params['limit']) ? intval($params['limit']) : 10;

			global $wpdb;
			$searchPlaceholder = $search ? '%' . $search . '%' : '';
			$where_search_clause = $search ? $wpdb->prepare(
				"AND ( p.post_title LIKE %s OR p.post_content LIKE %s OR p.post_name LIKE %s ) ",
				$searchPlaceholder,
				$searchPlaceholder,
				$searchPlaceholder
			) : '';

			// The same clause is used by both queries on purpose: the search also matches
			// post_content, so a count taken over a wider set than the rows would let a user probe
			// the body of posts they cannot read (reported by Kaan Özbek, 2026-09).
			$where_status_clause = $this->get_post_status_clause( 'p' );

			$posts = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT p.ID, p.post_title, p.post_date, p.post_status, u.display_name as author
					FROM $wpdb->posts p 
					LEFT JOIN $wpdb->users u ON p.post_author = u.ID
					WHERE p.post_type = 'post' 
					$where_status_clause
					$where_search_clause 
					ORDER BY p.post_date DESC 
					LIMIT %d, %d", 
					$offset, 
					$limit
				), 
				OBJECT
			);

			$posts_count = (int)$wpdb->get_var(
				"SELECT COUNT(*)
				FROM $wpdb->posts p 
				WHERE p.post_type = 'post' 
				$where_status_clause
				$where_search_clause"
			);

			$data = array_map(function($post) {
				return [
					'id' => $post->ID,
					'title' => $post->post_title,
					'date' => $post->post_date,
					'author' => $post->author,
					'status' => $post->post_status
				];
			}, $posts);

			return new WP_REST_Response([
				'success' => true,
				'data' => $data,
				'total' => $posts_count
			], 200);
		} catch (Exception $e) {
			return new WP_REST_Response(['success' => false, 'message' => $e->getMessage()], 500);
		}
	}

}

?>