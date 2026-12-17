<?php
namespace WoolentorOptions\Api;

use WP_REST_Controller;
use WP_REST_Server;
use WP_Error;

/**
 * Ajax Select Field Handler
 */
class Ajax_Select extends WP_REST_Controller {

    /**
     * Constructor
     */
    public function __construct() {
        $this->namespace = 'woolentoropt/v1';
        $this->rest_base = 'ajax-select';
    }

    /**
     * Register Routes
     */
    public function register_routes() {
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/search',
            [
                [
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => [$this, 'search_posts'],
                    'permission_callback' => [$this, 'permissions_check'],
                ]
            ]
        );

        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/titles',
            [
                [
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => [$this, 'get_titles'],
                    'permission_callback' => [$this, 'permissions_check'],
                ]
            ]
        );
    }

    /**
     * Permission Check
     */
    public function permissions_check( $request ) {
        if ( ! current_user_can( 'manage_options' ) ) {
            return new WP_Error(
                'rest_forbidden',
                esc_html__( 'You do not have permissions to access this resource.', 'woolentor' ),
                [ 'status' => 401 ]
            );
        }
        return true;
    }

    /**
     * Search posts by keyword
     */
    public function search_posts( $request ) {
        if ( isset( $request['source'] ) && 'template' === $request['source'] ) {
            return $this->search_templates( $request );
        }

        $search_term = isset( $request['s'] ) ? sanitize_text_field( $request['s'] ) : '';
        $post_type   = isset( $request['post_type'] ) ? sanitize_text_field( $request['post_type'] ) : 'product';

        $load_default = ! empty( $request['load_default'] );

        if ( empty( $search_term ) && ! $load_default ) {
            return rest_ensure_response( [ 'results' => [] ] );
        }

        $query_args = [
            'post_type'      => $post_type,
            'post_status'    => 'publish',
            'posts_per_page' => 20,
            'fields'         => 'ids',
            'no_found_rows'  => true,
        ];

        if ( ! empty( $search_term ) ) {
            $query_args['s'] = $search_term;
        } else {
            // Initial list shown when the dropdown opens.
            $query_args['orderby'] = 'title';
            $query_args['order']   = 'ASC';
        }

        $query = new \WP_Query( $query_args );

        $results = [];
        if ( $query->have_posts() ) {
            foreach ( $query->posts as $post_id ) {
                $results[] = [
                    'id'   => $post_id,
                    'text' => get_the_title( $post_id ),
                ];
            }
        }

        return rest_ensure_response( [ 'results' => $results ] );
    }

    /**
     * Get titles for given post IDs
     */
    public function get_titles( $request ) {
        $ids       = isset( $request['ids'] ) ? array_map( 'absint', (array) $request['ids'] ) : [];

        if ( isset( $request['source'] ) && 'template' === $request['source'] ) {
            $results = [];
            foreach ( $ids as $id ) {
                $post = get_post( $id );
                if ( $post && in_array( $post->post_type, [ 'woolentor-template', 'elementor_library' ], true ) && 'publish' === $post->post_status ) {
                    $results[] = $this->format_template( $post );
                }
            }
            return rest_ensure_response( [ 'results' => $results ] );
        }

        $post_type = isset( $request['post_type'] ) ? sanitize_text_field( $request['post_type'] ) : 'product';

        $results = [];
        foreach ( $ids as $id ) {
            $post = get_post( $id );
            if ( $post && $post->post_type === $post_type && $post->post_status === 'publish' ) {
                $results[] = [
                    'id'   => $id,
                    'text' => $post->post_title,
                ];
            }
        }

        return rest_ensure_response( [ 'results' => $results ] );
    }

    /**
     * Search WooLentor and Elementor templates for a template picker field.
     * WooLentor templates can be limited to template types (e.g. single, cart).
     */
    protected function search_templates( $request ) {
        $search_term = isset( $request['s'] ) ? sanitize_text_field( $request['s'] ) : '';
        $types       = isset( $request['template_type'] ) ? array_values( array_filter( array_map( 'sanitize_key', (array) $request['template_type'] ) ) ) : [];

        $results = array_merge(
            $this->query_templates( 'woolentor-template', $search_term, $types ),
            $this->query_templates( 'elementor_library', $search_term )
        );

        return rest_ensure_response( [ 'results' => $results ] );
    }

    /**
     * Query one template post type.
     */
    protected function query_templates( $post_type, $search_term, $types = [] ) {
        $args = [
            'post_type'              => $post_type,
            'post_status'            => 'publish',
            'posts_per_page'         => 50,
            'ignore_sticky_posts'    => true,
            'no_found_rows'          => true,
            'update_post_term_cache' => false,
        ];

        if ( '' !== $search_term ) {
            $args['s'] = $search_term;
        } else {
            $args['orderby'] = 'title';
            $args['order']   = 'ASC';
        }

        // Same filter as woolentor_wltemplate_list().
        if ( ! empty( $types ) ) {
            $args['meta_key']     = 'woolentor_template_meta_type';
            $args['meta_value']   = $types;
            $args['meta_compare'] = 'IN';
        }

        $query   = new \WP_Query( $args );
        $results = [];
        foreach ( $query->posts as $post ) {
            $results[] = $this->format_template( $post );
        }

        return $results;
    }

    /**
     * Template option, labelled like the classic template select.
     */
    protected function format_template( $post ) {
        if ( 'elementor_library' === $post->post_type ) {
            return [
                'id'    => $post->ID,
                'text'  => $post->post_title . ' (' . get_post_meta( $post->ID, '_elementor_template_type', true ) . ')',
                'group' => 'elementor',
            ];
        }

        return [
            'id'    => $post->ID,
            'text'  => $post->post_title,
            'group' => 'woolentor',
        ];
    }
}
