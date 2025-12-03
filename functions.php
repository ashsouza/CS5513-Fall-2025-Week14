<?php
    // interpreted on server by php interpreter

    // 1) tell wp api to load our parent theme's css styles
    // A) calling a built-function in wp api named add_action() that extend the wp api with custom code
    //    add_action() takes 2 args: string for the apo hook we want to extend, string name of custom function
    add_action('wp_enqueue_scripts', 'enqueue_parent_styles');

    // B) define our own custom function that holds the code we are using to extend the wp api
    function enqueue_parent_styles() {
        wp_enqueue_style( 'parent-style', get_template_directory_uri() . '/style.css' );
    }

    // 2) tell wp api to register a new REST URL endpoint
    // A) calling built-in add_action() to extend the wp api with custom code
    add_action( 'rest_api_init', 'register_my_route' );

    // B) our custome function to register the new REST endpoint URL
    function register_my_route() {
        // register_rest_rout() takes 3 arguments
        // 1) root url for our rest route
        // 2) rest of our URL for our REST route, including any URL parameter we want to get
        // 3) associative array with two named elements, 'methods' and 'callback'
        register_rest_route(
            'twentytwentyone-child/v1',
            '/latest_posts/(?P<category_id>\d+)',
            array(
                'methods' => 'GET',
                'callback' => 'get_latest_posts_by_category'
            )
        );
    }

    // 3) define our custom callback function the WP will run when the REST API endpoint URL we defined is received
    function get_latest_posts_by_category($request) {
        // we need to get out of the $request the category_id value WP passed us
        $args = array(
            'category' => $request['category_id']
        );
        // now we can call the built-in function in the wp api named get_posts()
        // get_posts() takes a single associative array as an argument
        $posts = get_posts( $args );

        // check to make sure wp returned at least one post
        if ( empty($posts) ) {
            return new WP_Error (
                'empty_category',
                'There are no posts to display',
                array('status' => 404)
            );
        }

        // if we make it to her. ep_get_posts() returned at least one post
        // so let us send back the data for the found post(s)
        $response = new WP_REST_Response($posts);
        $response -> set_status(200); // HTTP OK status code

        // now we send back the rest response object filled up with all of the posts we found
        return $response;
    }

   
    // week 13

    // tell wp api to register a new REST URL endpoint
    add_action( 'rest_api_init', 'register_my_route2' );
    // our custome function to register the new REST endpoint URL
    function register_my_route2() {
        register_rest_route(
            'twentytwentyone-child/v1',
            '/special',
            array(
                'methods' => 'GET',
                'callback' => 'get_posts_via_sql'
            )
        );
    }
    // custom callback function the WP will run when the REST API endpoint URL we defined is received
    function get_posts_via_sql() {
        // 1) we need to get access to the $wpdb glboal variable
        global $wpdb;

        // 2) get wordpress sql table prefix string to use in query, type "wp_"
        $pre = $wpdb -> prefix;

        // 3) define a sql query string that uses inner join to merge results across two tables
        // EXAMPLE: $query = "SELECT * FROM wp_posts";
        // EXAMPLE: $query = "SELECT * FROM " . $pre . "posts";
        //
        // SELECT wp_posts.ID, wp_posts.post_date, wp_posts.post_title, wp_posts.post_content, wp_users.user_login
        //   FROM wp_posts
        //   INNER JOIN wp_users
        //   ON wp_posts.post_author = wp_users.ID
        //   WHERE wp_posts.post_status = 'publish';
        $query = "SELECT " . $pre . "posts.ID, ";
        $query .= $pre . "posts.post_date, ";
        $query .= $pre . "posts.post_title, ";
        $query .= $pre . "posts.post_content, ";
        $query .= $pre . "users.user_login ";
        $query .= "FROM " . $pre . "posts ";
        $query .= "INNER JOIN " . $pre . "users ";
        $query .= "ON " . $pre . "posts.post_author = " . $pre . "users.ID ";
        $query .= "WHERE " . $pre . "posts.post_status = 'publish'";

        // 4) send the sql query via built-in method get_results() in the $wpdb glbal object
        $results = $wpdb -> get_results( $query );

        // 5) send back the data for the found post(s) using wp rest api
        $response = new WP_REST_Response($results);
        $response -> set_status(200);

        return $response;
    }

// week 14

    // tell wp api to register a new REST URL endpoint
    add_action( 'rest_api_init', 'register_my_route3' );
    // our custome function to register the new REST endpoint URL
    function register_my_route3() {
        register_rest_route(
            'twentytwentyone-child/v1',
            '/largeparrots',
            array(
                'methods' => 'GET',
                'callback' => 'get_largeparrots_via_sql'
            )
        );
    }
    // custom callback function the WP will run when the REST API endpoint URL we defined is received
    function get_largeparrots_via_sql() {
        // 1) we need to get access to the $wpdb glboal variable
        global $wpdb;

        // 2) get wordpress sql table prefix string to use in query, type "wp_"
        $pre = $wpdb -> prefix;

        // 3) define a sql query string that uses inner join to merge results across two tables

        $query = "SELECT " . $pre . "posts.ID, ";
        $query .= $pre . "posts.post_date, ";
        $query .= $pre . "posts.post_title, ";
        $query .= "MAX(CASE WHEN " . $pre . "postmeta.meta_key = 'product_name' THEN " . $pre . "postmeta.meta_value END) AS product_name, ";
        $query .= "MAX(CASE WHEN " . $pre . "postmeta.meta_key = 'price' THEN " . $pre . "postmeta.meta_value END) AS price, ";
        $query .= "MAX(CASE WHEN " . $pre . "postmeta.meta_key = 'description' THEN " . $pre . "postmeta.meta_value END) AS description, ";
        $query .= "MAX(CASE WHEN " . $pre . "postmeta.meta_key = 'sku' THEN " . $pre . "postmeta.meta_value END) AS sku ";
        $query .= "FROM " . $pre . "posts ";
        $query .= "LEFT JOIN " . $pre . "postmeta ON " . $pre . "posts.ID = " . $pre . "postmeta.post_id ";
        $query .= "WHERE " . $pre . "posts.post_type = 'largeparrot' ";
        $query .= "AND " . $pre . "posts.post_status = 'publish' ";
        $query .= "GROUP BY " . $pre . "posts.ID, " . $pre . "posts.post_date, " . $pre . "posts.post_title";

        // 4) send the sql query via built-in method get_results() in the $wpdb glbal object
        $results = $wpdb -> get_results( $query );

        // 5) send back the data for the found post(s) using wp rest api
        $response = new WP_REST_Response($results);
        $response -> set_status(200);

        return $response;
    }

    // week 14

    // tell wp api to register a new REST URL endpoint
    add_action( 'rest_api_init', 'register_my_route4' );
    // our custome function to register the new REST endpoint URL
    function register_my_route4() {
        register_rest_route(
            'twentytwentyone-child/v1',
            '/mediumparrots',
            array(
                'methods' => 'GET',
                'callback' => 'get_mediumparrots_via_sql'
            )
        );
    }
    // custom callback function the WP will run when the REST API endpoint URL we defined is received
    function get_mediumparrots_via_sql() {
        // 1) we need to get access to the $wpdb glboal variable
        global $wpdb;

        // 2) get wordpress sql table prefix string to use in query, type "wp_"
        $pre = $wpdb -> prefix;

        // 3) define a sql query string that uses inner join to merge results across two tables

        $query = "SELECT " . $pre . "posts.ID, ";
        $query .= $pre . "posts.post_date, ";
        $query .= $pre . "posts.post_title, ";
        $query .= "MAX(CASE WHEN " . $pre . "postmeta.meta_key = 'product_name' THEN " . $pre . "postmeta.meta_value END) AS product_name, ";
        $query .= "MAX(CASE WHEN " . $pre . "postmeta.meta_key = 'price' THEN " . $pre . "postmeta.meta_value END) AS price, ";
        $query .= "MAX(CASE WHEN " . $pre . "postmeta.meta_key = 'description' THEN " . $pre . "postmeta.meta_value END) AS description, ";
        $query .= "MAX(CASE WHEN " . $pre . "postmeta.meta_key = 'sku' THEN " . $pre . "postmeta.meta_value END) AS sku ";
        $query .= "FROM " . $pre . "posts ";
        $query .= "LEFT JOIN " . $pre . "postmeta ON " . $pre . "posts.ID = " . $pre . "postmeta.post_id ";
        $query .= "WHERE " . $pre . "posts.post_type = 'mediumparrot' ";
        $query .= "AND " . $pre . "posts.post_status = 'publish' ";
        $query .= "GROUP BY " . $pre . "posts.ID, " . $pre . "posts.post_date, " . $pre . "posts.post_title";

        // 4) send the sql query via built-in method get_results() in the $wpdb glbal object
        $results = $wpdb -> get_results( $query );

        // 5) send back the data for the found post(s) using wp rest api
        $response = new WP_REST_Response($results);
        $response -> set_status(200);

        return $response;
    }


// week 14

    // tell wp api to register a new REST URL endpoint
    add_action( 'rest_api_init', 'register_my_route5' );
    // our custome function to register the new REST endpoint URL
    function register_my_route5() {
        register_rest_route(
            'twentytwentyone-child/v1',
            '/smallparrots',
            array(
                'methods' => 'GET',
                'callback' => 'get_smallparrots_via_sql'
            )
        );
    }
    // custom callback function the WP will run when the REST API endpoint URL we defined is received
    function get_smallparrots_via_sql() {
        // 1) we need to get access to the $wpdb glboal variable
        global $wpdb;

        // 2) get wordpress sql table prefix string to use in query, type "wp_"
        $pre = $wpdb -> prefix;

        // 3) define a sql query string that uses inner join to merge results across two tables

        $query = "SELECT " . $pre . "posts.ID, ";
        $query .= $pre . "posts.post_date, ";
        $query .= $pre . "posts.post_title, ";
        $query .= "MAX(CASE WHEN " . $pre . "postmeta.meta_key = 'product_name' THEN " . $pre . "postmeta.meta_value END) AS product_name, ";
        $query .= "MAX(CASE WHEN " . $pre . "postmeta.meta_key = 'price' THEN " . $pre . "postmeta.meta_value END) AS price, ";
        $query .= "MAX(CASE WHEN " . $pre . "postmeta.meta_key = 'description' THEN " . $pre . "postmeta.meta_value END) AS description, ";
        $query .= "MAX(CASE WHEN " . $pre . "postmeta.meta_key = 'sku' THEN " . $pre . "postmeta.meta_value END) AS sku ";
        $query .= "FROM " . $pre . "posts ";
        $query .= "LEFT JOIN " . $pre . "postmeta ON " . $pre . "posts.ID = " . $pre . "postmeta.post_id ";
        $query .= "WHERE " . $pre . "posts.post_type = 'smallparrot' ";
        $query .= "AND " . $pre . "posts.post_status = 'publish' ";
        $query .= "GROUP BY " . $pre . "posts.ID, " . $pre . "posts.post_date, " . $pre . "posts.post_title";

        // 4) send the sql query via built-in method get_results() in the $wpdb glbal object    
        $results = $wpdb -> get_results( $query );

        // 5) send back the data for the found post(s) using wp rest api
        $response = new WP_REST_Response($results);
        $response -> set_status(200);

        return $response;
    }


    // add two new custom post types via wp api
    function add_custom_post_types() {
        // post type names 'contact'
        register_post_type(
            'contact',
            array(
                'labels' => array(
                'name' => __('Contacts', 'textdomain'),
                'singular_name' => __('Contact', 'textdomain')
                ),
                'public' => true,
                'has_archive' => true
            )
        );
        // post type names 'product'
        register_post_type(
            'product',
            array(
                'labels' => array(
                'name' => __('Products', 'textdomain'),
                'singular_name' => __('Product', 'textdomain')
                ),
                'public' => true,
                'has_archive' => true
            )
        );
    }
    add_action('init', 'add_custom_post_types');
?>